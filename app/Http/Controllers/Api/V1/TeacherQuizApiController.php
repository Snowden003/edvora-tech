<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\NotificationController;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeacherQuizApiController extends TeacherApiController
{
    /**
     * GET /api/v1/teacher/quizzes
     */
    public function index(Request $request): JsonResponse
    {
        $this->ensureReady($request);
        $user = $request->user();

        $quizzes = Quiz::with(['course', 'lesson', 'attempts'])
            ->whereHas('course', fn ($q) => $q->where('teacher_id', $user->id))
            ->orderByDesc('created_at')
            ->get();

        $payload = $quizzes->map(fn (Quiz $quiz) => $this->serializeQuiz($quiz))->values();

        $courses = Course::with(['lessons' => fn ($q) => $q->orderBy('order')->get(['id', 'course_id', 'title', 'order'])])
            ->where('teacher_id', $user->id)
            ->get(['id', 'title', 'slug', 'status'])
            ->map(fn (Course $c) => [
                'id' => $c->id,
                'title' => $c->title,
                'slug' => $c->slug,
                'status' => $c->status,
                'lessons' => $c->lessons->map(fn (Lesson $l) => [
                    'id' => $l->id,
                    'title' => $l->title,
                ])->values(),
            ])
            ->values();

        $published = $quizzes->where('is_published', true)->count();

        return $this->ok([
            'quizzes' => $payload,
            'stats' => [
                'total' => $quizzes->count(),
                'published' => $published,
                'draft' => $quizzes->count() - $published,
                'total_questions' => (int) $quizzes->sum(fn (Quiz $q) => $q->questions()->count()),
                'total_attempts' => (int) QuizAttempt::whereIn('quiz_id', $quizzes->pluck('id'))->count(),
                'avg_score' => round((float) ($quizzes->filter(fn (Quiz $q) => $q->attempts->whereNotNull('completed_at')->count() > 0)
                    ->avg(fn (Quiz $q) => $q->attempts->whereNotNull('completed_at')->avg('score')) ?? 0), 1),
            ],
            'courses' => $courses,
        ]);
    }

    /**
     * POST /api/v1/teacher/quizzes
     */
    public function store(Request $request): JsonResponse
    {
        $this->ensureReady($request);
        $user = $request->user();

        $validated = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'xp_reward' => ['required', 'integer', 'min:0', 'max:1000'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:100'],
            'lesson_id' => ['nullable', 'integer', 'exists:lessons,id'],
        ]);

        $course = Course::where('id', $validated['course_id'])->where('teacher_id', $user->id)->first();
        if (! $course) {
            return $this->fail('You can only create quizzes for your own courses.', 422, [
                'course_id' => ['You can only create quizzes for your own courses.'],
            ]);
        }

        if (! empty($validated['lesson_id'])) {
            $lessonBelongs = Lesson::where('id', $validated['lesson_id'])->where('course_id', $course->id)->exists();
            if (! $lessonBelongs) {
                return $this->fail('The selected lesson does not belong to this course.', 422, [
                    'lesson_id' => ['The selected lesson does not belong to this course.'],
                ]);
            }
        }

        $quiz = Quiz::create([
            'course_id' => $course->id,
            'lesson_id' => $validated['lesson_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'duration_minutes' => $validated['duration_minutes'] ?? 60,
            'xp_reward' => $validated['xp_reward'],
            'max_attempts' => $validated['max_attempts'],
            'is_published' => false,
        ]);

        $quiz->load(['course', 'lesson', 'attempts']);

        return $this->ok($this->serializeQuiz($quiz), 'Quiz created successfully! Now add questions.', 201);
    }

    /**
     * GET /api/v1/teacher/quizzes/{quiz}
     */
    public function show(Request $request, int $quiz): JsonResponse
    {
        $this->ensureReady($request);
        $quizModel = $this->ownedQuiz($request, $quiz, ['course', 'lesson', 'questions', 'attempts.user']);

        $attempts = $quizModel->attempts->whereNotNull('completed_at');

        return $this->ok(array_merge($this->serializeQuiz($quizModel), [
            'questions' => $quizModel->questions->sortBy('order')->values()->map(fn (QuizQuestion $q) => $this->serializeQuestion($q))->values(),
            'stats' => [
                'questions_count' => $quizModel->questions->count(),
                'total_points' => (int) $quizModel->questions->sum('points'),
                'attempts_count' => $attempts->count(),
                'participants_count' => $attempts->pluck('user_id')->unique()->count(),
                'average_score' => $attempts->count() > 0 ? round((float) $attempts->avg('score'), 1) : 0,
                'passed_count' => $attempts->where('passed', true)->count(),
            ],
            'recent_attempts' => $attempts->sortByDesc('created_at')->take(15)->values()->map(fn (QuizAttempt $a) => [
                'id' => $a->id,
                'user_id' => $a->user_id,
                'student_name' => $a->user?->name,
                'score' => (float) $a->score,
                'total_points' => (float) $a->total_points,
                'earned_xp' => (int) $a->earned_xp,
                'passed' => (bool) $a->passed,
                'completed_at' => $a->completed_at?->toISOString(),
            ])->values(),
        ]));
    }

    /**
     * PUT /api/v1/teacher/quizzes/{quiz}
     */
    public function update(Request $request, int $quiz): JsonResponse
    {
        $this->ensureReady($request);
        $quizModel = $this->ownedQuiz($request, $quiz);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'xp_reward' => ['required', 'integer', 'min:0', 'max:1000'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:100'],
            'lesson_id' => ['nullable', 'integer', 'exists:lessons,id'],
        ]);

        if (array_key_exists('lesson_id', $validated) && $validated['lesson_id']) {
            $lessonBelongs = Lesson::where('id', $validated['lesson_id'])->where('course_id', $quizModel->course_id)->exists();
            if (! $lessonBelongs) {
                return $this->fail('The selected lesson does not belong to this course.', 422, [
                    'lesson_id' => ['The selected lesson does not belong to this course.'],
                ]);
            }
        }

        $quizModel->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'duration_minutes' => $validated['duration_minutes'] ?? $quizModel->duration_minutes,
            'xp_reward' => $validated['xp_reward'],
            'max_attempts' => $validated['max_attempts'],
            'lesson_id' => array_key_exists('lesson_id', $validated) ? $validated['lesson_id'] : $quizModel->lesson_id,
        ]);

        $quizModel->load(['course', 'lesson', 'attempts']);

        return $this->ok($this->serializeQuiz($quizModel), 'Exam updated successfully!');
    }

    /**
     * DELETE /api/v1/teacher/quizzes/{quiz}
     */
    public function destroy(Request $request, int $quiz): JsonResponse
    {
        $this->ensureReady($request);
        $quizModel = $this->ownedQuiz($request, $quiz);

        $quizModel->attempts()->delete();
        $quizModel->questions()->delete();
        $quizModel->delete();

        return $this->ok(null, 'Quiz deleted successfully!');
    }

    /**
     * GET /api/v1/teacher/quizzes/{quiz}/questions
     */
    public function questions(Request $request, int $quiz): JsonResponse
    {
        $this->ensureReady($request);
        $quizModel = $this->ownedQuiz($request, $quiz, ['course', 'lesson', 'questions']);

        return $this->ok([
            'quiz' => $this->serializeQuiz($quizModel),
            'questions' => $quizModel->questions->sortBy('order')->values()->map(fn (QuizQuestion $q) => $this->serializeQuestion($q))->values(),
        ]);
    }

    /**
     * POST /api/v1/teacher/quizzes/{quiz}/questions
     */
    public function storeQuestion(Request $request, int $quiz): JsonResponse
    {
        $this->ensureReady($request);
        $quizModel = $this->ownedQuiz($request, $quiz);

        $validated = $request->validate([
            'question' => ['required', 'string'],
            'type' => ['required', 'in:multiple_choice,true_false,short_answer,fill_in_blank'],
            'options' => ['sometimes', 'required_if:type,multiple_choice', 'array'],
            'blank_answers' => ['sometimes', 'required_if:type,fill_in_blank', 'array'],
            'correct_answer' => ['nullable', 'string'],
            'points' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $options = null;
        if ($validated['type'] === 'multiple_choice' && $request->has('options')) {
            $options = array_values(array_filter($request->input('options', []), fn ($opt) => $opt !== null && trim((string) $opt) !== ''));
            if (count($options) < 2) {
                return $this->fail('Multiple choice questions need at least two options.', 422, [
                    'options' => ['Multiple choice questions need at least two options.'],
                ]);
            }
        }

        if ($validated['type'] === 'true_false' && ! $request->has('options')) {
            $options = ['True', 'False'];
        }

        $blankAnswers = null;
        if ($validated['type'] === 'fill_in_blank' && $request->has('blank_answers')) {
            $blankAnswers = array_values(array_filter($request->input('blank_answers', []), fn ($ans) => $ans !== null && trim((string) $ans) !== ''));
        }

        $correctAnswer = $validated['correct_answer'] ?? null;
        if ($validated['type'] === 'fill_in_blank' && empty($correctAnswer) && ! empty($blankAnswers)) {
            $correctAnswer = $blankAnswers[0] ?? null;
        }

        $question = QuizQuestion::create([
            'quiz_id' => $quizModel->id,
            'question' => $validated['question'],
            'type' => $validated['type'],
            'options' => $options,
            'blank_answers' => $blankAnswers,
            'correct_answer' => $correctAnswer,
            'points' => $validated['points'] ?? 1,
            'order' => $quizModel->questions()->count() + 1,
        ]);

        return $this->ok($this->serializeQuestion($question), 'Question added successfully!', 201);
    }

    /**
     * DELETE /api/v1/teacher/quizzes/{quiz}/questions/{question}
     */
    public function destroyQuestion(Request $request, int $quiz, int $question): JsonResponse
    {
        $this->ensureReady($request);
        $quizModel = $this->ownedQuiz($request, $quiz);

        QuizQuestion::where('quiz_id', $quizModel->id)->findOrFail($question)->delete();

        return $this->ok(null, 'Question deleted successfully!');
    }

    /**
     * POST /api/v1/teacher/quizzes/{quiz}/publish
     */
    public function publish(Request $request, int $quiz): JsonResponse
    {
        $this->ensureReady($request);
        $quizModel = $this->ownedQuiz($request, $quiz, ['course', 'lesson', 'attempts']);

        if ($quizModel->questions()->count() === 0) {
            return $this->fail('You must add at least one question before publishing.', 422);
        }

        $quizModel->update(['is_published' => true]);

        $course = $quizModel->course;
        if ($course) {
            try {
                foreach ($course->enrollments()->where('status', 'active')->pluck('user_id') as $studentId) {
                    NotificationController::notifyExamPublished($studentId, $course->title, $quizModel->title, $quizModel->id, $course->slug);
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $this->ok($this->serializeQuiz($quizModel), 'Quiz published successfully!');
    }

    // ---- Helpers -----------------------------------------------------------

    private function ownedQuiz(Request $request, int $quizId, array $with = []): Quiz
    {
        $quiz = Quiz::with(array_merge(['course'], $with))->findOrFail($quizId);
        $user = $request->user();

        if (! $quiz->course || (int) $quiz->course->teacher_id !== (int) $user->id) {
            abort(403, 'Unauthorized');
        }

        return $quiz;
    }

    private function serializeQuiz(Quiz $quiz): array
    {
        $questionsCount = $quiz->relationLoaded('questions') ? $quiz->questions->count() : $quiz->questions()->count();
        $attempts = $quiz->relationLoaded('attempts') ? $quiz->attempts : $quiz->attempts()->get();
        $completedAttempts = $attempts->whereNotNull('completed_at');

        return [
            'id' => $quiz->id,
            'course_id' => $quiz->course_id,
            'lesson_id' => $quiz->lesson_id,
            'title' => $quiz->title,
            'description' => $quiz->description,
            'duration_minutes' => (int) ($quiz->duration_minutes ?? 60),
            'xp_reward' => (int) ($quiz->xp_reward ?? 0),
            'max_attempts' => (int) ($quiz->max_attempts ?? 1),
            'is_published' => (bool) $quiz->is_published,
            'status' => $quiz->is_published ? 'published' : 'draft',
            'questions_count' => $questionsCount,
            'attempts_count' => $completedAttempts->count(),
            'participants_count' => $completedAttempts->pluck('user_id')->unique()->count(),
            'average_score' => $completedAttempts->count() > 0 ? round((float) $completedAttempts->avg('score'), 1) : 0,
            'course' => $quiz->course ? [
                'id' => $quiz->course->id,
                'title' => $quiz->course->title,
                'slug' => $quiz->course->slug,
                'teacher_id' => $quiz->course->teacher_id,
            ] : null,
            'lesson' => $quiz->lesson ? [
                'id' => $quiz->lesson->id,
                'title' => $quiz->lesson->title,
            ] : null,
            'created_at' => $quiz->created_at?->toISOString(),
            'updated_at' => $quiz->updated_at?->toISOString(),
        ];
    }

    private function serializeQuestion(QuizQuestion $question): array
    {
        return [
            'id' => $question->id,
            'quiz_id' => $question->quiz_id,
            'question' => $question->question,
            'type' => $question->type,
            'options' => $question->options ?? [],
            'blank_answers' => $question->blank_answers ?? [],
            'correct_answer' => $question->correct_answer,
            'points' => (int) $question->points,
            'order' => (int) $question->order,
        ];
    }
}
