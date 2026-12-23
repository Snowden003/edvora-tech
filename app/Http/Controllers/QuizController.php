<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\QuizAttempt;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Activity;
use App\Services\ScoreService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class QuizController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        if ($user->role === 'teacher') {
            // For teachers, show quizzes from their courses
            $quizzes = Quiz::with(['course', 'attempts', 'questions'])
                ->whereHas('course', function($query) use ($user) {
                    $query->where('teacher_id', $user->id);
                })
                ->orderBy('created_at', 'desc')
                ->get();

            // Completion rate: share of each course's students who took the quiz.
            $completionRates = $quizzes->map(function ($quiz) {
                $totalStudents = $quiz->course?->enrollments()->count() ?? 0;
                $completedStudents = $quiz->attempts
                    ->whereNotNull('completed_at')
                    ->pluck('user_id')
                    ->unique()
                    ->count();

                return $totalStudents > 0 ? ($completedStudents / $totalStudents) * 100 : 0;
            });
            $avgCompletion = $completionRates->count() > 0 ? $completionRates->average() : 0;

            $quizzesData = $quizzes->map(function ($quiz) {
                $completedAttempts = $quiz->attempts->whereNotNull('completed_at');
                $participants = $completedAttempts->pluck('user_id')->unique()->count();

                return [
                    'id' => $quiz->id,
                    'title' => $quiz->title,
                    'description' => $quiz->description,
                    'is_published' => (bool) $quiz->is_published,
                    'status' => $quiz->status,
                    'duration_minutes' => (int) ($quiz->duration_minutes ?? 0),
                    'xp_reward' => (int) ($quiz->xp_reward ?? 0),
                    'max_attempts' => (int) ($quiz->max_attempts ?? 1),
                    'questions_count' => $quiz->questions->count(),
                    'total_participants' => $participants,
                    'attempts_count' => $quiz->attempts->count(),
                    'average_score' => round((float) ($completedAttempts->avg('score') ?? 0), 1),
                    'created_at' => $quiz->created_at?->toISOString(),
                    'course' => $quiz->course ? [
                        'id' => $quiz->course->id,
                        'title' => $quiz->course->title,
                    ] : null,
                ];
            });

            return Inertia::render('Teacher/Quizzes', [
                'quizzes' => $quizzesData->values(),
                'stats' => [
                    'total' => $quizzesData->count(),
                    'published' => $quizzesData->where('is_published', true)->count(),
                    'draft' => $quizzesData->where('is_published', false)->count(),
                    'average_completion' => (int) round($avgCompletion),
                    'total_participants' => $quizzesData->sum('total_participants'),
                ],
            ]);
        }

        // --- STUDENT AREA (Inertia 3D Minimal Modern) ---
        // Fetch active enrolled courses
        $enrolledCourses = $user->enrollments()
            ->where('status', '!=', 'banned')
            ->with('course:id,title,slug')
            ->get()
            ->pluck('course')
            ->filter()
            ->values();

        $enrolledCourseIds = $enrolledCourses->pluck('id');

        $quizzes = Quiz::with([
                'course:id,title,slug',
                'lesson:id,title',
                'questions:id,quiz_id'
            ])
            ->where('is_published', true)
            ->whereIn('course_id', $enrolledCourseIds)
            ->orderBy('created_at', 'desc')
            ->get();

        $quizIds = $quizzes->pluck('id');
        $allAttempts = QuizAttempt::where('user_id', $user->id)
            ->whereIn('quiz_id', $quizIds)
            ->orderBy('created_at', 'desc')
            ->get()
            ->groupBy('quiz_id');

        $quizzesData = $quizzes->map(function ($quiz) use ($allAttempts) {
            $userAttempts = $allAttempts->get($quiz->id, collect());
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
            $totalPoints = $bestAttempt ? (int) $bestAttempt->total_points : ($latestAttempt ? (int) $latestAttempt->total_points : max(1, $quiz->questions->count() * 10));
            $scorePercentage = ($bestScore !== null && $totalPoints > 0) ? round(($bestScore / $totalPoints) * 100) : null;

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
                    'is_exhausted' => $isExhausted && !$hasPassed,
                    'status' => $status,
                    'best_score' => $bestScore,
                    'total_points' => $totalPoints,
                    'score_percentage' => $scorePercentage,
                    'earned_xp' => (int) $userAttempts->sum('earned_xp'),
                    'last_attempt_at' => $latestAttempt?->completed_at?->diffForHumans() ?? $latestAttempt?->created_at?->diffForHumans(),
                ],
            ];
        });

        $totalQuizzes = $quizzesData->count();
        $passedCount = $quizzesData->where('user_stats.status', 'passed')->count();
        $inProgressCount = $quizzesData->where('user_stats.status', 'in_progress')->count();
        $availableCount = $quizzesData->where('user_stats.status', 'available')->count();
        $totalXpEarned = $quizzesData->sum('user_stats.earned_xp');

        $validPercentages = $quizzesData->pluck('user_stats.score_percentage')->filter(fn($p) => !is_null($p));
        $avgScore = $validPercentages->count() > 0 ? round($validPercentages->average()) : 0;

        return Inertia::render('Student/Quizzes', [
            'quizzes' => $quizzesData->values(),
            'courses' => $enrolledCourses->map(fn($c) => ['id' => $c->id, 'title' => $c->title])->values(),
            'stats' => [
                'total' => $totalQuizzes,
                'passed' => $passedCount,
                'in_progress' => $inProgressCount,
                'available' => $availableCount,
                'total_xp' => $totalXpEarned,
                'avg_score' => $avgScore,
            ],
        ]);
    }

    public function show(Quiz $quiz)
    {
        $user = Auth::user();

        if ($user?->role === 'student') {
            $enrollment = $quiz->course->enrollments()->where('user_id', Auth::id())->first();
            if ($enrollment && $enrollment->status === 'banned') {
                abort(403, 'Your access to this course and its exams has been suspended by the instructor.');
            }

            $quiz->load(['questions', 'course', 'attempts' => function($query) {
                $query->where('user_id', Auth::id());
            }]);

            return view('exams.show', compact('quiz'));
        }

        $quiz->load([
            'questions' => fn ($query) => $query->orderBy('order'),
            'course.category',
        ]);

        $completedAttempts = $quiz->attempts()->whereNotNull('completed_at');
        $totalPoints = $quiz->questions->sum('points');

        $leaderboard = $quiz->leaderboard->map(fn ($entry) => [
            'id' => $entry->id,
            'rank' => $entry->rank,
            'best_score' => (int) $entry->best_score,
            'total_points' => (int) $entry->total_points,
            'earned_xp' => (int) $entry->earned_xp,
            'user' => [
                'id' => $entry->user?->id,
                'name' => $entry->user?->name ?? 'دانشجو',
                'avatar_url' => $entry->user?->avatar_url ?? null,
            ],
        ])->values();

        return Inertia::render('Teacher/Quizzes/Show', [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'description' => $quiz->description,
                'is_published' => (bool) $quiz->is_published,
                'status' => $quiz->status,
                'duration_minutes' => (int) ($quiz->duration_minutes ?? 0),
                'xp_reward' => (int) ($quiz->xp_reward ?? 0),
                'max_attempts' => (int) ($quiz->max_attempts ?? 1),
                'created_at' => $quiz->created_at?->toISOString(),
                'course' => $quiz->course ? [
                    'id' => $quiz->course->id,
                    'title' => $quiz->course->title,
                    'category' => $quiz->course->category?->name,
                ] : null,
                'questions' => $quiz->questions->map(fn ($question) => [
                    'id' => $question->id,
                    'question' => $question->question,
                    'type' => $question->type,
                    'options' => $question->options ?? [],
                    'blank_answers' => $question->blank_answers ?? [],
                    'correct_answer' => $question->correct_answer,
                    'points' => (int) ($question->points ?? 1),
                    'order' => (int) ($question->order ?? 0),
                ])->values(),
                'leaderboard' => $leaderboard,
                'statistics' => [
                    'attempts_count' => (clone $completedAttempts)->count(),
                    'participants' => (clone $completedAttempts)->distinct('user_id')->count('user_id'),
                    'average_score' => round((float) ((clone $completedAttempts)->avg('score') ?? 0), 1),
                    'total_points' => (int) $totalPoints,
                ],
            ],
        ]);
    }

    public function take(Quiz $quiz)
    {
        // Check if user is enrolled in the course and not banned
        $enrollment = $quiz->course->enrollments()
            ->where('user_id', Auth::id())
            ->first();

        if (!$enrollment || $enrollment->status === 'banned') {
            abort(403, $enrollment && $enrollment->status === 'banned' 
                ? 'Your access to this course and its exams has been suspended by the instructor.' 
                : 'You are not enrolled in this course');
        }

        $quiz->load('questions');

        return view('exams.take', compact('quiz'));
    }

    public function create()
    {
        $user = Auth::user();
        
        if ($user->role !== 'teacher') {
            abort(403, 'Only teachers can create exams');
        }

        $courses = Course::where('teacher_id', $user->id)->get(['id', 'title']);

        return Inertia::render('Teacher/Quizzes/Create', [
            'courses' => $courses->map(fn ($course) => [
                'id' => $course->id,
                'title' => $course->title,
            ])->values(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'course_id' => 'required|exists:courses,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration_minutes' => 'nullable|integer|min:1',
            'xp_reward' => 'required|integer|min:0|max:1000',
            'max_attempts' => 'required|integer|min:1',
            'lesson_id' => 'nullable|exists:lessons,id',
        ]);

        $quiz = Quiz::create([
            'course_id' => $request->course_id,
            'lesson_id' => $request->lesson_id,
            'title' => $request->title,
            'description' => $request->description,
            'duration_minutes' => $request->duration_minutes ?? 60,
            'xp_reward' => $request->xp_reward,
            'max_attempts' => $request->max_attempts,
            'is_published' => false,
        ]);

        return redirect()->route('teacher.exams.questions', $quiz)
            ->with('success', 'آزمون با موفقیت ساخته شد. حالا سؤال‌های آن را اضافه کنید.');
    }

    public function edit(Quiz $quiz)
    {
        $user = Auth::user();
        
        if ($user->role !== 'teacher' || $quiz->course->teacher_id !== $user->id) {
            abort(403, 'Unauthorized');
        }

        $courses = Course::where('teacher_id', $user->id)->get(['id', 'title']);

        return Inertia::render('Teacher/Quizzes/Edit', [
            'courses' => $courses->map(fn ($course) => [
                'id' => $course->id,
                'title' => $course->title,
            ])->values(),
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'description' => $quiz->description,
                'duration_minutes' => $quiz->duration_minutes,
                'xp_reward' => $quiz->xp_reward ?? 50,
                'max_attempts' => $quiz->max_attempts ?? 1,
                'is_published' => (bool) $quiz->is_published,
                'questions_count' => $quiz->questions()->count(),
                'course' => $quiz->course ? [
                    'id' => $quiz->course->id,
                    'title' => $quiz->course->title,
                ] : null,
            ],
        ]);
    }

    public function update(Request $request, Quiz $quiz)
    {
        $user = Auth::user();
        
        if ($user->role !== 'teacher' || $quiz->course->teacher_id !== $user->id) {
            abort(403, 'Unauthorized');
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration_minutes' => 'nullable|integer|min:1',
            'xp_reward' => 'required|integer|min:0|max:1000',
            'max_attempts' => 'required|integer|min:1',
        ]);

        $quiz->update($request->only(['title', 'description', 'duration_minutes', 'xp_reward', 'max_attempts']));

        return redirect()->route('teacher.exams.show', $quiz)
            ->with('success', 'آزمون با موفقیت به‌روزرسانی شد.');
    }

    public function questions(Quiz $quiz)
    {
        $user = Auth::user();
        
        if ($user->role !== 'teacher' || $quiz->course->teacher_id !== $user->id) {
            abort(403, 'Unauthorized');
        }

        $quiz->load([
            'questions' => fn ($query) => $query->orderBy('order'),
            'course',
        ]);

        return Inertia::render('Teacher/Quizzes/Questions', [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'description' => $quiz->description,
                'is_published' => (bool) $quiz->is_published,
                'duration_minutes' => (int) ($quiz->duration_minutes ?? 0),
                'xp_reward' => (int) ($quiz->xp_reward ?? 0),
                'max_attempts' => (int) ($quiz->max_attempts ?? 1),
                'course' => $quiz->course ? [
                    'id' => $quiz->course->id,
                    'title' => $quiz->course->title,
                ] : null,
                'questions' => $quiz->questions->map(fn ($question) => [
                    'id' => $question->id,
                    'question' => $question->question,
                    'type' => $question->type,
                    'options' => array_values($question->options ?? []),
                    'blank_answers' => array_values($question->blank_answers ?? []),
                    'correct_answer' => $question->correct_answer,
                    'points' => (int) ($question->points ?? 1),
                    'order' => (int) ($question->order ?? 0),
                ])->values(),
            ],
        ]);
    }

    public function storeQuestion(Request $request, Quiz $quiz)
    {
        $user = Auth::user();
        
        if ($user->role !== 'teacher' || $quiz->course->teacher_id !== $user->id) {
            abort(403, 'Unauthorized');
        }

        $request->validate([
            'question' => 'required|string',
            'type' => 'required|in:multiple_choice,true_false,short_answer,fill_in_blank',
            'options' => 'sometimes|required_if:type,multiple_choice|array',
            'blank_answers' => 'sometimes|required_if:type,fill_in_blank|array',
            'correct_answer' => 'nullable|string',
        ]);

        // Filter out empty options
        $options = null;
        if ($request->type === 'multiple_choice' && $request->has('options')) {
            $options = array_filter($request->options, fn($opt) => !empty($opt));
        }

        // Filter out empty blank answers
        $blankAnswers = null;
        if ($request->type === 'fill_in_blank' && $request->has('blank_answers')) {
            $blankAnswers = array_filter($request->blank_answers, fn($ans) => !empty($ans));
        }

        // For fill_in_blank, use first blank answer as correct_answer if not provided
        $correctAnswer = $request->correct_answer;
        if ($request->type === 'fill_in_blank' && empty($correctAnswer) && !empty($blankAnswers)) {
            $correctAnswer = $blankAnswers[0] ?? null;
        }

        QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'question' => $request->question,
            'type' => $request->type,
            'options' => $options,
            'blank_answers' => $blankAnswers,
            'correct_answer' => $correctAnswer,
            'points' => 1,
            'order' => $quiz->questions()->count() + 1,
        ]);

        return redirect()->route('teacher.exams.questions', $quiz)
            ->with('success', 'سؤال با موفقیت اضافه شد.');
    }

    public function destroyQuestion(Quiz $quiz, QuizQuestion $question)
    {
        $user = Auth::user();

        if ($user->role !== 'teacher' || $quiz->course->teacher_id !== $user->id || $question->quiz_id !== $quiz->id) {
            abort(403, 'Unauthorized');
        }

        $question->delete();

        return redirect()->route('teacher.exams.questions', $quiz)
            ->with('success', 'سؤال با موفقیت حذف شد.');
    }

    public function publish(Quiz $quiz)
    {
        $user = Auth::user();
        
        if ($user->role !== 'teacher' || $quiz->course->teacher_id !== $user->id) {
            abort(403, 'Unauthorized');
        }

        if ($quiz->questions()->count() === 0) {
            return redirect()->route('teacher.exams.questions', $quiz)
                ->with('error', 'برای انتشار آزمون باید حداقل یک سؤال اضافه کنید.');
        }

        $quiz->update(['is_published' => true]);

        // Notify enrolled students
        $course = $quiz->course;
        $enrolledUserIds = $course->enrollments()->where('status', 'active')->pluck('user_id');
        foreach ($enrolledUserIds as $studentId) {
            NotificationController::notifyExamPublished($studentId, $course->title, $quiz->title, $quiz->id, $course->slug);
        }

        return redirect()->route('teacher.exams.show', $quiz)
            ->with('success', 'آزمون با موفقیت منتشر شد.');
    }

    public function submit(Request $request, Quiz $quiz)
    {
        $enrollment = $quiz->course->enrollments()
            ->where('user_id', Auth::id())
            ->first();

        if (!$enrollment || $enrollment->status === 'banned') {
            abort(403, 'Your access to this course and its exams has been suspended.');
        }

        $request->validate([
            'answers' => 'required|array',
        ]);

        $answers = $request->answers;
        $score = 0;
        $totalPoints = $quiz->questions->sum('points');

        foreach ($quiz->questions as $question) {
            if (!isset($answers[$question->id])) {
                continue;
            }

            $userAnswer = $answers[$question->id];

            if ($question->type === 'fill_in_blank') {
                // Check fill in the blank answers
                $correctBlanks = $question->blank_answers ?? [];
                $userBlanks = is_array($userAnswer) ? $userAnswer : [$userAnswer];

                $correctCount = 0;
                foreach ($correctBlanks as $index => $correctBlank) {
                    if (isset($userBlanks[$index])) {
                        // Case-insensitive comparison, trimmed
                        if (strcasecmp(trim($userBlanks[$index]), trim($correctBlank)) === 0) {
                            $correctCount++;
                        }
                    }
                }

                // Award partial points based on correct blanks
                if (count($correctBlanks) > 0) {
                    $blankPoints = $question->points / count($correctBlanks);
                    $score += $correctCount * $blankPoints;
                }
            } elseif ($question->type === 'short_answer') {
                // For short answer, check if the answer contains key words (simple implementation)
                // Teacher can manually review later
                // For now, mark as correct if any answer provided
                if (!empty($userAnswer)) {
                    $score += $question->points;
                }
            } else {
                // Multiple choice and true/false - exact match
                if ($userAnswer === $question->correct_answer) {
                    $score += $question->points;
                }
            }
        }

        // Award XP based on completion (if student answered at least one question correctly)
        $earnedXP = 0;
        if ($score > 0 && $quiz->xp_reward > 0) {
            // Calculate percentage score and award proportional XP
            $percentage = ($score / $totalPoints) * 100;
            if ($percentage >= 50) {
                $earnedXP = $quiz->xp_reward;
            } else {
                // Partial XP for scores below 50%
                $earnedXP = (int)($quiz->xp_reward * ($percentage / 50));
            }

            // Add XP to user's profile through the scoring system
            $user = Auth::user();
            if ($user && $earnedXP > 0) {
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
            'user_id' => Auth::id(),
            'quiz_id' => $quiz->id,
            'answers' => $answers,
            'score' => $score,
            'total_points' => $totalPoints,
            'earned_xp' => $earnedXP,
            'started_at' => now(),
            'completed_at' => now(),
        ]);

        // Log activity for streak (only once per day)
        $user = Auth::user();
        $todayActivity = $user->activities()
            ->whereDate('created_at', now()->toDateString())
            ->first();

        if (!$todayActivity) {
            $user->activities()->create([
                'type'    => 'quiz_completed',
                'icon'    => 'bi-check-circle',
                'message' => "Completed quiz: {$quiz->title} (+{$earnedXP} XP)",
                'color'   => $earnedXP > 0 ? '#22c55e' : '#f59e0b',
            ]);
        }

        return redirect()->route('student.exams.show', $quiz)
            ->with('success', "Quiz completed! You earned {$earnedXP} XP!");
    }

    public function destroy(Quiz $quiz)
    {
        $user = Auth::user();

        if ($user->role !== 'teacher' || $quiz->course->teacher_id !== $user->id) {
            abort(403, 'Unauthorized');
        }

        // Delete related attempts and questions first
        $quiz->attempts()->delete();
        $quiz->questions()->delete();
        $quiz->delete();

        return redirect()->route('teacher.exams.index')
            ->with('success', 'آزمون با موفقیت حذف شد.');
    }
}
