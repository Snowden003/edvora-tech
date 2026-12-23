<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\ScoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuizApiController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $enrolledCourseIds = $user->enrollments()
            ->where('status', '!=', 'banned')
            ->pluck('course_id');

        $quizzes = Quiz::with(['course:id,title,slug', 'lesson:id,title', 'questions:id,quiz_id'])
            ->where('is_published', true)
            ->whereIn('course_id', $enrolledCourseIds)
            ->orderByDesc('created_at')
            ->get();

        $allAttempts = QuizAttempt::where('user_id', $user->id)
            ->whereIn('quiz_id', $quizzes->pluck('id'))
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('quiz_id');

        $quizzesData = $quizzes->map(function (Quiz $quiz) use ($allAttempts) {
            return $this->quizSummary($quiz, $allAttempts->get($quiz->id, collect()));
        });

        $validPercentages = $quizzesData->pluck('user_stats.score_percentage')->filter(fn ($p) => ! is_null($p));

        return $this->ok([
            'quizzes' => $quizzesData->values(),
            'stats' => [
                'total' => $quizzesData->count(),
                'passed' => $quizzesData->where('user_stats.status', 'passed')->count(),
                'in_progress' => $quizzesData->where('user_stats.status', 'in_progress')->count(),
                'exhausted' => $quizzesData->where('user_stats.status', 'exhausted')->count(),
                'available' => $quizzesData->where('user_stats.status', 'available')->count(),
                'total_xp' => (int) $quizzesData->sum('user_stats.earned_xp'),
                'avg_score' => $validPercentages->count() > 0 ? (int) round($validPercentages->average()) : 0,
            ],
        ]);
    }

    public function show(Request $request, int $quizId): JsonResponse
    {
        $user = $request->user();
        $quiz = Quiz::with(['course:id,title,slug', 'lesson:id,title', 'questions'])->find($quizId);

        if (! $quiz || ! $quiz->is_published) {
            return $this->fail('Quiz not found.', 404);
        }

        $enrollment = $quiz->course?->enrollments()->where('user_id', $user->id)->first();

        if (! $enrollment || $enrollment->status === 'banned') {
            return $this->fail('You are not allowed to access this exam.', 403);
        }

        $attempts = QuizAttempt::where('user_id', $user->id)
            ->where('quiz_id', $quiz->id)
            ->orderByDesc('created_at')
            ->get();

        $summary = $this->quizSummary($quiz, $attempts);
        $maxAttempts = (int) ($quiz->max_attempts ?? 1);
        $attemptsLeft = max(0, $maxAttempts - $attempts->count());

        $leaderboard = QuizAttempt::with('user')
            ->where('quiz_id', $quiz->id)
            ->whereNotNull('completed_at')
            ->orderByDesc('score')
            ->orderBy('completed_at')
            ->get()
            ->unique('user_id')
            ->take(10)
            ->values()
            ->map(fn (QuizAttempt $attempt, $index) => [
                'rank' => $index + 1,
                'user_id' => $attempt->user_id,
                'name' => $attempt->user?->name ?? 'Student',
                'avatar' => $attempt->user && method_exists($attempt->user, 'publicAvatarUrl') ? $attempt->user->publicAvatarUrl() : null,
                'score' => (int) $attempt->score,
                'total_points' => (int) $attempt->total_points,
                'earned_xp' => (int) $attempt->earned_xp,
                'is_me' => $attempt->user_id === $user->id,
            ]);

        $questions = $quiz->questions->sortBy('order')->values()->map(fn ($q) => [
            'id' => $q->id,
            'question' => $q->question,
            'type' => $q->type,
            'options' => $q->type === 'true_false' ? ['True', 'False'] : ($q->options ?? []),
            'points' => (int) ($q->points ?? 1),
            'order' => (int) ($q->order ?? 0),
            'blank_count' => count($q->blank_answers ?? []),
        ]);

        return $this->ok([
            ...$summary,
            'description' => $quiz->description,
            'lesson' => $quiz->lesson ? ['id' => $quiz->lesson->id, 'title' => $quiz->lesson->title] : null,
            'questions' => $questions,
            'leaderboard' => $leaderboard,
            'attempts' => $attempts->map(fn (QuizAttempt $a) => [
                'id' => $a->id,
                'score' => (int) $a->score,
                'total_points' => (int) $a->total_points,
                'passed' => (bool) $a->passed,
                'earned_xp' => (int) $a->earned_xp,
                'completed_at' => $a->completed_at?->toIso8601String(),
                'time_ago' => $a->completed_at?->diffForHumans() ?? $a->created_at?->diffForHumans(),
            ])->values(),
            'can_take' => $attemptsLeft > 0,
            'attempts_left' => $attemptsLeft,
        ]);
    }

    public function take(Request $request, int $quizId): JsonResponse
    {
        $user = $request->user();
        $quiz = Quiz::with(['course:id,title,slug', 'questions'])->find($quizId);

        if (! $quiz || ! $quiz->is_published) {
            return $this->fail('Quiz not found.', 404);
        }

        $enrollment = $quiz->course?->enrollments()->where('user_id', $user->id)->first();

        if (! $enrollment || $enrollment->status === 'banned') {
            return $this->fail('You are not enrolled in this course or your access is suspended.', 403);
        }

        $attemptsCount = QuizAttempt::where('user_id', $user->id)->where('quiz_id', $quiz->id)->count();
        $maxAttempts = (int) ($quiz->max_attempts ?? 1);

        if ($attemptsCount >= $maxAttempts) {
            return $this->fail('You have used all attempts for this exam.', 422);
        }

        $questions = $quiz->questions->sortBy('order')->values()->map(fn ($q) => [
            'id' => $q->id,
            'question' => $q->question,
            'type' => $q->type,
            'options' => $q->type === 'true_false' ? ['True', 'False'] : ($q->options ?? []),
            'points' => (int) ($q->points ?? 1),
            'order' => (int) ($q->order ?? 0),
            'blank_count' => count($q->blank_answers ?? []),
        ]);

        return $this->ok([
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'description' => $quiz->description,
                'duration_minutes' => (int) ($quiz->duration_minutes ?? 30),
                'xp_reward' => (int) ($quiz->xp_reward ?? 50),
                'max_attempts' => $maxAttempts,
                'course' => $quiz->course ? [
                    'id' => $quiz->course->id,
                    'title' => $quiz->course->title,
                    'slug' => $quiz->course->slug,
                ] : null,
            ],
            'questions' => $questions,
            'attempts_used' => $attemptsCount,
            'attempts_left' => max(0, $maxAttempts - $attemptsCount),
        ]);
    }

    public function submit(Request $request, int $quizId): JsonResponse
    {
        $user = $request->user();
        $quiz = Quiz::with(['course', 'questions'])->find($quizId);

        if (! $quiz || ! $quiz->is_published) {
            return $this->fail('Quiz not found.', 404);
        }

        $enrollment = $quiz->course?->enrollments()->where('user_id', $user->id)->first();

        if (! $enrollment || $enrollment->status === 'banned') {
            return $this->fail('You are not allowed to submit this exam.', 403);
        }

        $attemptsCount = QuizAttempt::where('user_id', $user->id)->where('quiz_id', $quiz->id)->count();
        $maxAttempts = (int) ($quiz->max_attempts ?? 1);

        if ($attemptsCount >= $maxAttempts) {
            return $this->fail('You have used all attempts for this exam.', 422);
        }

        $validated = $request->validate([
            'answers' => ['required', 'array'],
        ]);

        $answers = $validated['answers'];
        $score = 0;
        $totalPoints = max(1, (int) $quiz->questions->sum('points'));

        foreach ($quiz->questions as $question) {
            if (! isset($answers[$question->id]) && ! array_key_exists((string) $question->id, $answers)) {
                continue;
            }

            $userAnswer = $answers[$question->id] ?? $answers[(string) $question->id];

            if ($question->type === 'fill_in_blank') {
                $correctBlanks = $question->blank_answers ?? [];
                $userBlanks = is_array($userAnswer) ? array_values($userAnswer) : [$userAnswer];
                $correctCount = 0;

                foreach (array_values($correctBlanks) as $index => $correctBlank) {
                    if (isset($userBlanks[$index]) && strcasecmp(trim((string) $userBlanks[$index]), trim((string) $correctBlank)) === 0) {
                        $correctCount++;
                    }
                }

                if (count($correctBlanks) > 0) {
                    $score += $correctCount * ($question->points / count($correctBlanks));
                }
            } elseif ($question->type === 'short_answer') {
                if (is_string($userAnswer) ? trim($userAnswer) !== '' : ! empty($userAnswer)) {
                    $score += $question->points;
                }
            } else {
                if (is_string($userAnswer) && $userAnswer === $question->correct_answer) {
                    $score += $question->points;
                }
            }
        }

        $score = (int) round($score);
        $percentage = $totalPoints > 0 ? ($score / $totalPoints) * 100 : 0;
        $passed = $percentage >= 50;

        $earnedXP = 0;
        if ($score > 0 && $quiz->xp_reward > 0) {
            $earnedXP = $percentage >= 50
                ? (int) $quiz->xp_reward
                : (int) ($quiz->xp_reward * ($percentage / 50));

            if ($earnedXP > 0) {
                ScoreService::adjust(
                    user: $user,
                    amount: $earnedXP,
                    type: 'quiz',
                    reason: "Completed quiz: {$quiz->title}",
                    courseId: $quiz->course_id,
                    createdBy: $user,
                    related: ['type' => Quiz::class, 'id' => $quiz->id],
                    notify: true
                );
            }
        }

        $attempt = QuizAttempt::create([
            'user_id' => $user->id,
            'quiz_id' => $quiz->id,
            'answers' => $answers,
            'score' => $score,
            'total_points' => $totalPoints,
            'passed' => $passed,
            'earned_xp' => $earnedXP,
            'started_at' => now(),
            'completed_at' => now(),
        ]);

        $todayActivity = $user->activities()->whereDate('created_at', now()->toDateString())->first();
        if (! $todayActivity) {
            $user->activities()->create([
                'type' => 'quiz_completed',
                'icon' => 'bi-check-circle',
                'message' => "Completed quiz: {$quiz->title} (+{$earnedXP} XP)",
                'color' => $earnedXP > 0 ? '#22c55e' : '#f59e0b',
            ]);
        }

        return $this->ok([
            'attempt' => [
                'id' => $attempt->id,
                'quiz_id' => $quiz->id,
                'quiz_title' => $quiz->title,
                'score' => $score,
                'total_points' => $totalPoints,
                'percentage' => (int) round($percentage),
                'passed' => $passed,
                'earned_xp' => $earnedXP,
            ],
            'attempts_used' => $attemptsCount + 1,
            'attempts_left' => max(0, $maxAttempts - ($attemptsCount + 1)),
        ], "Quiz completed! You earned {$earnedXP} XP!", 201);
    }

    private function quizSummary(Quiz $quiz, $userAttempts): array
    {
        $attemptsCount = $userAttempts->count();
        $maxAttempts = (int) ($quiz->max_attempts ?? 1);
        $attemptsLeft = max(0, $maxAttempts - $attemptsCount);
        $bestAttempt = $userAttempts->sortByDesc('score')->first();
        $latestAttempt = $userAttempts->first();
        $hasPassed = $userAttempts->where('passed', true)->isNotEmpty();
        $isExhausted = $attemptsCount >= $maxAttempts;

        $status = 'available';
        if ($hasPassed) {
            $status = 'passed';
        } elseif ($isExhausted) {
            $status = 'exhausted';
        } elseif ($attemptsCount > 0) {
            $status = 'in_progress';
        }

        $bestScore = $bestAttempt ? (int) $bestAttempt->score : null;
        $totalPoints = $bestAttempt
            ? (int) $bestAttempt->total_points
            : ($latestAttempt ? (int) $latestAttempt->total_points : max(1, $quiz->questions->count() * 10));
        $scorePercentage = ($bestScore !== null && $totalPoints > 0)
            ? (int) round(($bestScore / $totalPoints) * 100)
            : null;

        return [
            'id' => $quiz->id,
            'title' => $quiz->title,
            'description' => $quiz->description,
            'duration_minutes' => (int) ($quiz->duration_minutes ?? 30),
            'xp_reward' => (int) ($quiz->xp_reward ?? 50),
            'max_attempts' => $maxAttempts,
            'questions_count' => $quiz->questions->count(),
            'course' => [
                'id' => $quiz->course?->id,
                'title' => $quiz->course?->title ?? 'کورس ادوُرا',
                'slug' => $quiz->course?->slug,
            ],
            'lesson' => $quiz->lesson ? [
                'id' => $quiz->lesson->id,
                'title' => $quiz->lesson->title,
            ] : null,
            'user_stats' => [
                'attempts_count' => $attemptsCount,
                'attempts_left' => $attemptsLeft,
                'has_passed' => $hasPassed,
                'is_exhausted' => $isExhausted && ! $hasPassed,
                'status' => $status,
                'best_score' => $bestScore,
                'total_points' => $totalPoints,
                'score_percentage' => $scorePercentage,
                'earned_xp' => (int) $userAttempts->sum('earned_xp'),
                'last_attempt_at' => $latestAttempt?->completed_at?->diffForHumans() ?? $latestAttempt?->created_at?->diffForHumans(),
            ],
        ];
    }
}
