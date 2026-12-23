<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Category;
use App\Models\Course;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Bansos (OpenAI-compatible) chat service.
 *
 * Base URL:  http://76.13.135.123:20128/v1
 * API Key:   configured via BANSOS_API_KEY env
 * Model:     teachers
 */
class BansosChatService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected string $model = 'teachers';

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.bansos.base_url') ?: 'http://76.13.135.123:20128/v1', '/');
        $this->apiKey  = trim(config('services.bansos.key') ?: 'sk-73989dd5becbd06a-cv4o3j-ed072b2f');
    }

    /**
     * Send a chat request to Bansos using the "teachers" model.
     *
     * @return array{success: bool, message?: string, model?: string, sources?: array}
     */
    public function chat(string $userMessage, array $history = [], ?string $topic = 'all', ?string $language = 'en'): array
    {
        if (empty($this->apiKey)) {
            return [
                'success' => false,
                'message' => $language === 'fa'
                    ? 'کلید API دستیار هوشمند تنظیم نشده است.'
                    : 'AI assistant API key is not configured.',
                'sources' => [],
            ];
        }

        // Build system instruction with platform context.
        $platformSnapshot = $this->getPlatformSummaryData();
        $scopedData = $this->getScopedTopicContext($topic ?? 'all', $userMessage);

        $langRule = $language === 'fa'
            ? 'قانون زبان: به زبان فارسی پاسخ دهید.'
            : 'Language rule: answer in the same language the user wrote in.';

        $systemInstruction = <<<TXT
        You are the official AI assistant of the Edvora Tech platform (edvoratech.com), helping users with site features, courses, teachers, books, live classes and events.

        {$langRule}

        Platform snapshot:
        - Total courses: {$platformSnapshot['total_courses']}
        - Active course list (title, teacher, level, slug):
        {$platformSnapshot['courses_list_text']}
        - Total teachers: {$platformSnapshot['total_teachers']}
        - Total enrolled students: {$platformSnapshot['total_students']}
        - Completed enrollments: {$platformSnapshot['completed_enrollments']}
        - Total events: {$platformSnapshot['total_events']}
        - Free books: {$platformSnapshot['total_books']}
        - Live classes right now: {$platformSnapshot['active_classes_count']}

        {$scopedData['context']}

        Rules:
        1. Stay on topic: Edvora platform usage, courses, teachers, books, live classes and events.
        2. When recommending courses, include clickable markdown links: [Course title](/courses/slug).
        3. If you cannot answer a question, politely say so and suggest the admin support email.
        TXT;

        // Build OpenAI-style messages.
        $messages = [
            ['role' => 'system', 'content' => $systemInstruction],
        ];

        foreach ($history as $item) {
            $role = in_array($item['role'] ?? '', ['user', 'assistant', 'model'])
                ? $this->mapRole($item['role'])
                : 'user';
            $text = trim($item['text'] ?? ($item['content'] ?? ''));
            if ($text !== '') {
                $messages[] = ['role' => $role, 'content' => $text];
            }
        }

        $messages[] = ['role' => 'user', 'content' => $userMessage];

        // Use the configured model (teachers)
        $result = $this->callChatCompletions($this->model, $messages);

        if ($result['success']) {
            return [
                'success' => true,
                'message' => $result['message'],
                'model'   => $this->model,
                'sources' => $scopedData['sources'] ?? [],
            ];
        }

        return [
            'success' => false,
            'message' => $language === 'fa'
                ? 'سرویس دستیار هوشمند در حال حاضر پاسخگو نیست. لطفاً دقایقی دیگر تلاش کنید.'
                : 'The AI assistant service is currently unavailable. Please try again shortly.',
            'sources' => [],
        ];
    }

    /**
     * Map chat roles to OpenAI-compatible role names.
     */
    protected function mapRole(string $role): string
    {
        return match ($role) {
            'model'   => 'assistant',
            'assistant', 'user' => $role,
            default   => 'user',
        };
    }

    /**
     * Call the OpenAI-compatible /chat/completions endpoint.
     *
     * @param  array<int, array<string, string>>  $messages
     * @return array{success: bool, message?: string, error?: string}
     */
    protected function callChatCompletions(string $model, array $messages): array
    {
        $url = $this->baseUrl . '/chat/completions';

        try {
            $response = Http::withoutVerifying()
                ->timeout(30)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type'  => 'application/json',
                ])
                ->post($url, [
                    'model'    => $model,
                    'messages' => $messages,
                    'temperature' => 0.4,
                    'max_tokens'  => 1500,
                ]);

            if ($response->successful()) {
                $json = $response->json();
                $content = $json['choices'][0]['message']['content'] ?? '';

                if (trim($content) !== '') {
                    return [
                        'success' => true,
                        'message' => trim($content),
                    ];
                }

                Log::warning("Bansos model {$model} returned empty content.");
            } else {
                Log::warning("Bansos model {$model} returned status " . $response->status() . ': ' . $response->body());
            }
        } catch (\Throwable $e) {
            Log::error("Bansos API exception for model {$model}: " . $e->getMessage());
        }

        return ['success' => false];
    }

    /**
     * Gather platform stats for the system prompt.
     */
    protected function getPlatformSummaryData(): array
    {
        $courses = Course::with('teacher:id,name')
            ->where('status', '!=', 'draft')
            ->latest()
            ->limit(15)
            ->get();

        $coursesListText = $courses->map(function ($c) {
            return sprintf(
                '- %s (teacher: %s, level: %s, slug: %s)',
                $c->title,
                $c->teacher?->name ?? 'Edvora',
                $c->level ?? 'all levels',
                $c->slug ?? 'n/a'
            );
        })->implode("\n");

        return [
            'total_courses'   => Course::where('status', '!=', 'draft')->count(),
            'courses_list_text' => $coursesListText,
            'total_teachers'  => User::where('role', 'teacher')->count(),
            'total_students'  => User::where('role', 'student')->count(),
            'completed_enrollments' => \App\Models\Enrollment::where('status', 'completed')->count(),
            'total_events'    => Event::count(),
            'total_books'     => Book::count(),
            'active_classes_count' => \App\Models\ClassSession::where('status', 'active')->count(),
        ];
    }

    /**
     * Gather topic-scoped context for the system prompt.
     *
     * @return array{context: string, sources: array}
     */
    protected function getScopedTopicContext(string $topic, string $userMessage): array
    {
        $sources = [];

        switch (strtolower($topic)) {
            case 'courses':
                $courses = Course::with('teacher:id,name', 'category:id,name')
                    ->where('status', '!=', 'draft')
                    ->latest()
                    ->limit(5)
                    ->get();
                $context = $courses->map(fn ($c) => sprintf(
                    'Course: %s | Teacher: %s | Level: %s | Link: /courses/%s',
                    $c->title,
                    $c->teacher?->name ?? 'Edvora',
                    $c->level ?? 'all levels',
                    $c->slug ?? 'n/a'
                ))->implode("\n");
                $sources[] = 'courses';
                break;

            case 'teachers':
                $teachers = User::where('role', 'teacher')->limit(5)->get();
                $context = $teachers->map(fn ($t) => sprintf(
                    'Teacher: %s | Bio: %s',
                    $t->name,
                    $t->bio ?? 'Edvora instructor'
                ))->implode("\n");
                $sources[] = 'teachers';
                break;

            case 'books':
                $books = Book::latest()->limit(5)->get();
                $context = $books->map(fn ($b) => sprintf(
                    'Book: %s',
                    $b->title ?? 'Free resource'
                ))->implode("\n");
                $sources[] = 'books';
                break;

            case 'events':
                $events = Event::where('start_date', '>=', now())->latest('start_date')->limit(5)->get();
                $context = $events->map(fn ($e) => sprintf(
                    'Event: %s | Starts: %s',
                    $e->title,
                    $e->start_date?->format('Y-m-d H:i') ?? 'n/a'
                ))->implode("\n");
                $sources[] = 'events';
                break;

            default:
                $context = '';
                break;
        }

        return [
            'context' => $context,
            'sources' => $sources,
        ];
    }
}