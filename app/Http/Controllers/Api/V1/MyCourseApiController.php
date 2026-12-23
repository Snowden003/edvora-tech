<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Category;
use App\Models\ClassNote;
use App\Models\ClassSession;
use App\Models\CompletedLesson;
use App\Models\Course;
use App\Models\CourseDocument;
use App\Models\CourseMessage;
use App\Models\Enrollment;
use App\Models\EnrollmentRequest as EnrollmentRequestModel;
use App\Models\Lesson;
use App\Models\QuizAttempt;
use App\Models\Review;
use App\Models\ReviewLike;
use App\Models\SessionAttendance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class MyCourseApiController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if (Cache::add('cron_close_expired_courses', 1, 600)) {
            Course::closeExpiredCourses();
        }

        $baseQuery = $user->enrollments()->with(['course.category', 'course.lessons']);

        $allCount = (clone $baseQuery)->count();
        $bannedCount = (clone $baseQuery)->where('status', 'banned')->count();

        $completedQuery = function ($q) {
            $q->where('status', '!=', 'banned')->where(function ($sub) {
                $sub->where('status', 'completed')
                    ->orWhere('progress_percentage', 100)
                    ->orWhereHas('course', function ($c) {
                        $c->whereIn('status', ['completed', 'archived'])
                            ->orWhere(fn ($s) => $s->whereNotNull('end_date')->where('end_date', '<', now()->startOfDay()));
                    });
            });
        };

        $inProgressQuery = function ($q) {
            $q->where('status', 'active')
                ->where('progress_percentage', '<', 100)
                ->whereDoesntHave('course', function ($c) {
                    $c->whereIn('status', ['completed', 'archived'])
                        ->orWhere(fn ($s) => $s->whereNotNull('end_date')->where('end_date', '<', now()->startOfDay()));
                });
        };

        $completedCount = (clone $baseQuery)->where($completedQuery)->count();
        $inProgressCount = (clone $baseQuery)->where($inProgressQuery)->count();

        $query = clone $baseQuery;
        $statusFilter = $request->get('status');

        if ($statusFilter === 'completed') {
            $query->where($completedQuery);
        } elseif ($statusFilter === 'in_progress' || $statusFilter === 'active') {
            $query->where($inProgressQuery);
        } elseif ($statusFilter === 'banned') {
            $query->where('status', 'banned');
        }

        if ($search = $request->get('search')) {
            $query->whereHas('course', fn ($q) => $q->where('title', 'like', "%{$search}%"));
        }

        if ($category = $request->get('category')) {
            $query->whereHas('course.category', function ($q) use ($category) {
                $q->where(function ($sub) use ($category) {
                    $sub->where('slug', $category)->orWhere('name', $category);
                });
            });
        }

        $perPage = min(max((int) $request->get('per_page', 9), 1), 100);
        $enrollments = $query->latest()->paginate($perPage)->withQueryString();

        $enrollments->getCollection()->transform(function (Enrollment $enrollment) use ($user) {
            return $this->transformEnrollment($enrollment, $user->id);
        });

        $avgProgress = round((float) ($enrollments->getCollection()->avg('actual_progress') ?? 0));

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $enrollments->getCollection()->map(fn (Enrollment $e) => $this->enrollmentPayload($e))->values(),
            'links' => $enrollments->linkCollection()->toArray(),
            'meta' => [
                'current_page' => $enrollments->currentPage(),
                'last_page' => $enrollments->lastPage(),
                'per_page' => $enrollments->perPage(),
                'total' => $enrollments->total(),
            ],
            'counts' => [
                'all' => $allCount,
                'in_progress' => $inProgressCount,
                'completed' => $completedCount,
                'banned' => $bannedCount,
            ],
            'avg_progress' => (int) $avgProgress,
            'categories' => Category::select('id', 'name', 'slug')->orderBy('name')->get(),
            'filters' => [
                'status' => $statusFilter ?? '',
                'search' => $request->get('search', ''),
                'category' => $request->get('category', ''),
            ],
        ]);
    }

    public function learn(Request $request, string $slug): JsonResponse
    {
        $user = $request->user();
        $course = Course::with(['category', 'teacher', 'lessons'])->where('slug', $slug)->first();

        if (! $course) {
            return $this->fail('Course not found.', 404);
        }

        $enrollment = $user->enrollments()->where('course_id', $course->id)->first();

        if (! $enrollment) {
            return $this->fail('You are not enrolled in this course.', 403);
        }

        if ($enrollment->status === 'banned') {
            return $this->fail('Your access to this course has been suspended by the instructor.', 403);
        }

        $lessons = $course->lessons()->orderBy('order')->get();
        $documents = CourseDocument::with('lesson')->where('course_id', $course->id)->orderByDesc('created_at')->get();
        $classNotes = ClassNote::with('teacher')->where('course_id', $course->id)->orderByDesc('class_date')->orderByDesc('created_at')->get();

        ClassSession::checkAndCloseExpiredSessions($course->id);

        $sessions = ClassSession::with('lesson')->where('course_id', $course->id)->orderByDesc('started_at')->get();
        $activeSession = ClassSession::where('course_id', $course->id)
            ->where('status', 'active')
            ->with('lesson')
            ->latest()
            ->first();

        $quizzes = $course->quizzes()->withCount('questions')->orderByDesc('created_at')->get();
        $quizAttempts = QuizAttempt::where('user_id', $user->id)
            ->whereIn('quiz_id', $quizzes->pluck('id'))
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('quiz_id');

        $completedLessonIds = CompletedLesson::where('user_id', $user->id)
            ->whereIn('lesson_id', $lessons->pluck('id'))
            ->pluck('lesson_id')
            ->toArray();

        $totalLessons = $lessons->count();
        $completedLessonsCount = count($completedLessonIds);
        $progressPercent = $totalLessons > 0 ? (int) round(($completedLessonsCount / $totalLessons) * 100) : 0;

        $totalLearningMinutes = 0;
        foreach ($sessions as $session) {
            if ($session->started_at && $session->ended_at) {
                $totalLearningMinutes += (int) $session->started_at->diffInMinutes($session->ended_at);
            } elseif ($session->started_at && $session->status === 'active') {
                $totalLearningMinutes += (int) $session->started_at->diffInMinutes(now());
            }
        }

        $reviews = Review::with('user')->where('course_id', $course->id)->latest()->get();
        $userReview = $reviews->firstWhere('user_id', $user->id);
        $userReviewLikes = ReviewLike::where('user_id', $user->id)
            ->whereIn('review_id', $reviews->pluck('id'))
            ->pluck('type', 'review_id');

        $courseData = [
            'id' => $course->id,
            'title' => $course->title,
            'slug' => $course->slug,
            'description' => $course->description,
            'thumbnail_url' => $course->thumbnail
                ? (str_starts_with($course->thumbnail, 'http') ? $course->thumbnail : asset('storage/' . ltrim($course->thumbnail, '/')))
                : null,
            'level' => $course->level,
            'category' => $course->category ? ['id' => $course->category->id, 'name' => $course->category->name] : null,
            'teacher' => $course->teacher ? [
                'id' => $course->teacher->id,
                'name' => $course->teacher->name,
                'avatar' => method_exists($course->teacher, 'publicAvatarUrl') ? $course->teacher->publicAvatarUrl() : null,
            ] : null,
            'schedule' => [
                'start_time' => $course->primary_class_start ? \Carbon\Carbon::parse($course->primary_class_start)->format('h:i A') : null,
                'end_time' => $course->primary_class_end ? \Carbon\Carbon::parse($course->primary_class_end)->format('h:i A') : null,
                'days' => $course->primary_class_days ?? [],
                'start_date' => $course->start_date?->format('Y/m/d'),
                'end_date' => $course->end_date?->format('Y/m/d'),
            ],
        ];

        $lessonsData = $lessons->map(fn ($l) => [
            'id' => $l->id,
            'title' => $l->title,
            'description' => $l->description,
            'content' => $l->content,
            'video_url' => $l->video_url,
            'order' => $l->order,
            'duration_minutes' => $l->duration_minutes,
            'is_free' => (bool) $l->is_free,
            'is_completed' => in_array($l->id, $completedLessonIds),
            'documents' => $documents->where('lesson_id', $l->id)->map(fn ($d) => [
                'id' => $d->id,
                'title' => $d->title ?: $d->file_name,
                'file_name' => $d->file_name,
                'file_path' => asset('storage/' . ltrim($d->file_path, '/')),
            ])->values(),
        ]);

        $documentsData = $documents->map(fn ($d) => [
            'id' => $d->id,
            'title' => $d->title ?: $d->file_name,
            'description' => $d->description,
            'file_name' => $d->file_name,
            'file_path' => asset('storage/' . ltrim($d->file_path, '/')),
            'file_size' => $d->file_size,
            'file_size_formatted' => $d->file_size_formatted,
            'lesson_id' => $d->lesson_id,
            'lesson_title' => $d->lesson?->title,
            'created_at' => $d->created_at?->diffForHumans(),
        ]);

        $classNotesData = $classNotes->map(fn ($n) => [
            'id' => $n->id,
            'title' => $n->title,
            'content' => $n->content,
            'class_date' => $n->class_date?->format('M d, Y'),
            'teacher_name' => $n->teacher?->name ?? 'Instructor',
            'created_at' => $n->created_at?->diffForHumans(),
        ]);

        $sessionsData = $sessions->map(fn ($s) => [
            'id' => $s->id,
            'title' => $s->lesson?->title ?? 'جلسه درسی',
            'status' => $s->status,
            'room_name' => $s->room_name,
            'meet_link' => $s->meet_link,
            'started_at' => $s->started_at?->format('Y/m/d H:i'),
            'ended_at' => $s->ended_at?->format('Y/m/d H:i'),
            'duration' => $s->started_at && $s->ended_at ? $s->started_at->diffInMinutes($s->ended_at) : null,
        ]);

        $quizzesData = $quizzes->map(function ($q) use ($quizAttempts) {
            $attempts = $quizAttempts->get($q->id, collect());
            $best = $attempts->sortByDesc('score')->first();
            $latest = $attempts->first();
            $attemptsCount = $attempts->count();
            $maxAttempts = (int) ($q->max_attempts ?? 1);
            $hasPassed = $attempts->where('passed', true)->isNotEmpty();
            $status = $hasPassed ? 'passed' : ($attemptsCount >= $maxAttempts ? 'exhausted' : ($attemptsCount > 0 ? 'in_progress' : 'available'));

            return [
                'id' => $q->id,
                'title' => $q->title,
                'description' => $q->description,
                'duration_minutes' => (int) ($q->duration_minutes ?? 30),
                'xp_reward' => (int) ($q->xp_reward ?? 50),
                'max_attempts' => $maxAttempts,
                'is_published' => (bool) $q->is_published,
                'questions_count' => $q->questions_count ?? 0,
                'attempts_count' => $attemptsCount,
                'status' => $status,
                'attempt' => $best ? [
                    'score' => $best->score,
                    'total_points' => $best->total_points,
                    'passed' => (bool) $best->passed,
                    'earned_xp' => $best->earned_xp,
                    'completed_at' => $best->completed_at?->toISOString(),
                ] : null,
                'last_attempt_at' => $latest?->completed_at?->diffForHumans() ?? $latest?->created_at?->diffForHumans(),
            ];
        });

        $activeSessionData = $activeSession ? [
            'id' => $activeSession->id,
            'title' => $activeSession->lesson?->title ?? 'جلسه درسی',
            'room_name' => $activeSession->room_name,
            'meet_link' => $activeSession->meet_link,
            'lesson' => $activeSession->lesson ? [
                'id' => $activeSession->lesson->id,
                'title' => $activeSession->lesson->title,
                'order' => $activeSession->lesson->order,
            ] : null,
        ] : null;

        $reviewsData = $reviews->map(fn ($r) => [
            'id' => $r->id,
            'rating' => (int) $r->rating,
            'comment' => $r->comment,
            'user_name' => $r->user?->name ?? 'Student',
            'user_avatar' => $r->user && method_exists($r->user, 'publicAvatarUrl') ? $r->user->publicAvatarUrl() : null,
            'created_at' => $r->created_at?->diffForHumans(),
            'likes_count' => (int) ($r->likes_count ?? 0),
            'dislikes_count' => (int) ($r->dislikes_count ?? 0),
            'user_liked' => $userReviewLikes->get($r->id),
        ]);

        return $this->ok([
            'course' => $courseData,
            'enrollment' => [
                'id' => $enrollment->id,
                'status' => $enrollment->status,
                'progress_percentage' => $progressPercent,
            ],
            'lessons' => $lessonsData,
            'documents' => $documentsData,
            'class_notes' => $classNotesData,
            'sessions' => $sessionsData,
            'quizzes' => $quizzesData,
            'active_session' => $activeSessionData,
            'stats' => [
                'total_lessons' => $totalLessons,
                'completed_lessons' => $completedLessonsCount,
                'total_documents' => $documents->count(),
                'total_notes' => $classNotes->count(),
                'total_sessions' => $sessions->count(),
                'total_quizzes' => $quizzes->count(),
                'progress' => $progressPercent,
                'total_learning_hours' => (int) floor($totalLearningMinutes / 60),
                'total_learning_minutes' => (int) ($totalLearningMinutes % 60),
                'total_learning_minutes_raw' => $totalLearningMinutes,
            ],
            'reviews' => $reviewsData,
            'user_review' => $userReview ? [
                'id' => $userReview->id,
                'rating' => (int) $userReview->rating,
                'comment' => $userReview->comment,
            ] : null,
        ]);
    }

    public function toggleLesson(Request $request, string $slug, int $lessonId): JsonResponse
    {
        $user = $request->user();
        $course = Course::where('slug', $slug)->first();

        if (! $course) {
            return $this->fail('Course not found.', 404);
        }

        $enrollment = $user->enrollments()->where('course_id', $course->id)->first();

        if (! $enrollment) {
            return $this->fail('You are not enrolled in this course.', 403);
        }

        if ($enrollment->status === 'banned') {
            return $this->fail('Your access to this course has been suspended by the instructor.', 403);
        }

        $lesson = Lesson::where('id', $lessonId)->where('course_id', $course->id)->first();

        if (! $lesson) {
            return $this->fail('Lesson not found.', 404);
        }

        $existing = CompletedLesson::where('user_id', $user->id)->where('lesson_id', $lesson->id)->first();
        $completed = false;

        if ($existing) {
            $existing->delete();
        } else {
            CompletedLesson::create([
                'user_id' => $user->id,
                'lesson_id' => $lesson->id,
                'completed_at' => now(),
            ]);
            $completed = true;

            $todayActivity = $user->activities()->whereDate('created_at', now()->toDateString())->first();
            if (! $todayActivity) {
                $user->activities()->create([
                    'type' => 'lesson_completed',
                    'icon' => 'bi-check-circle',
                    'message' => "Completed lesson: {$lesson->title}",
                    'color' => '#22c55e',
                ]);
            }
        }

        $total = $course->lessons()->count();
        $done = CompletedLesson::where('user_id', $user->id)
            ->whereIn('lesson_id', $course->lessons()->pluck('id'))
            ->count();
        $progress = $total > 0 ? (int) round(($done / $total) * 100) : 0;
        $enrollment->update(['progress_percentage' => $progress]);

        return $this->ok([
            'lesson_id' => $lesson->id,
            'completed' => $completed,
            'progress_percentage' => $progress,
            'completed_lessons' => $done,
            'total_lessons' => $total,
        ], $completed ? 'Lesson marked as completed.' : 'Lesson marked as incomplete.');
    }

    public function storeReview(Request $request, string $slug): JsonResponse
    {
        $user = $request->user();
        $course = Course::where('slug', $slug)->first();

        if (! $course) {
            return $this->fail('Course not found.', 404);
        }

        if (! $user->enrollments()->where('course_id', $course->id)->exists()) {
            return $this->fail('You must be enrolled to review this course.', 403);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $existing = Review::where('user_id', $user->id)->where('course_id', $course->id)->first();

        if ($existing) {
            $existing->update(['rating' => $validated['rating'], 'comment' => $validated['comment']]);
            $review = $existing;
            $message = 'Review updated successfully.';
        } else {
            $review = Review::create([
                'user_id' => $user->id,
                'course_id' => $course->id,
                'rating' => $validated['rating'],
                'comment' => $validated['comment'],
                'is_approved' => true,
            ]);
            $message = 'Review submitted successfully.';
        }

        $course->update([
            'rating' => round((float) Review::where('course_id', $course->id)->avg('rating'), 1),
            'total_reviews' => Review::where('course_id', $course->id)->count(),
        ]);

        return $this->ok([
            'id' => $review->id,
            'rating' => (int) $review->rating,
            'comment' => $review->comment,
            'user_name' => $user->name,
            'user_avatar' => $user->publicAvatarUrl(),
            'likes_count' => (int) ($review->likes_count ?? 0),
            'dislikes_count' => (int) ($review->dislikes_count ?? 0),
        ], $message, $existing ? 200 : 201);
    }

    public function toggleReviewLike(Request $request, int $reviewId): JsonResponse
    {
        $user = $request->user();
        $review = Review::find($reviewId);

        if (! $review) {
            return $this->fail('Review not found.', 404);
        }

        $validated = $request->validate(['type' => ['required', 'in:like,dislike']]);
        $existing = ReviewLike::where('user_id', $user->id)->where('review_id', $review->id)->first();

        if ($existing) {
            if ($existing->type === $validated['type']) {
                $existing->delete();
                $action = 'removed';
            } else {
                $existing->update(['type' => $validated['type']]);
                $action = 'switched';
            }
        } else {
            ReviewLike::create([
                'user_id' => $user->id,
                'review_id' => $review->id,
                'type' => $validated['type'],
            ]);
            $action = 'added';
        }

        $review->update([
            'likes_count' => $review->likes()->where('type', 'like')->count(),
            'dislikes_count' => $review->likes()->where('type', 'dislike')->count(),
        ]);

        return $this->ok([
            'status' => $action,
            'likes_count' => (int) $review->likes_count,
            'dislikes_count' => (int) $review->dislikes_count,
        ]);
    }

    public function joinSession(Request $request, string $slug): JsonResponse
    {
        $user = $request->user();
        $course = Course::where('slug', $slug)->first();

        if (! $course) {
            return $this->fail('Course not found.', 404);
        }

        $enrollment = $user->enrollments()->where('course_id', $course->id)->first();

        if (! $enrollment || $enrollment->status === 'banned') {
            return $this->fail('You cannot join this class session.', 403);
        }

        $session = ClassSession::where('course_id', $course->id)
            ->where('status', 'active')
            ->latest('started_at')
            ->first();

        if (! $session) {
            return $this->fail('No active class session currently.', 404);
        }

        SessionAttendance::updateOrCreate(
            ['session_id' => $session->id, 'user_id' => $user->id],
            ['status' => 'present', 'joined_at' => now()]
        );

        $session->update([
            'last_participant_at' => now(),
            'participants_count' => SessionAttendance::where('session_id', $session->id)->count(),
        ]);

        return $this->ok([
            'session_id' => $session->id,
            'meet_link' => $session->meet_link,
            'room_name' => $session->room_name,
        ], 'Joined class session.');
    }

    public function chatIndex(Request $request, string $slug): JsonResponse
    {
        $course = Course::where('slug', $slug)->first();

        if (! $course) {
            return $this->fail('Course not found.', 404);
        }

        if (! $this->canParticipate($request->user(), $course)) {
            return $this->fail('You are not a participant of this course chat.', 403);
        }

        $messages = CourseMessage::query()
            ->with('user:id,name,avatar,role')
            ->where('course_id', $course->id)
            ->latest('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values()
            ->map(fn (CourseMessage $message) => $this->messagePayload($message));

        return $this->ok($messages);
    }

    public function chatStore(Request $request, string $slug): JsonResponse
    {
        $course = Course::where('slug', $slug)->first();

        if (! $course) {
            return $this->fail('Course not found.', 404);
        }

        if (! $this->canParticipate($request->user(), $course)) {
            return $this->fail('You are not a participant of this course chat.', 403);
        }

        $validated = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $message = CourseMessage::create([
            'course_id' => $course->id,
            'user_id' => $request->user()->id,
            'body' => trim($validated['body']),
        ])->load('user:id,name,avatar,role');

        return $this->ok($this->messagePayload($message), 'Message sent.', 201);
    }

    public function chatDestroy(Request $request, string $slug, int $messageId): JsonResponse
    {
        $course = Course::where('slug', $slug)->first();

        if (! $course) {
            return $this->fail('Course not found.', 404);
        }

        $user = $request->user();

        if (! $this->canParticipate($user, $course)) {
            return $this->fail('You are not a participant of this course chat.', 403);
        }

        $message = CourseMessage::where('course_id', $course->id)->find($messageId);

        if (! $message) {
            return $this->fail('Message not found.', 404);
        }

        $isAuthor = (int) $message->user_id === (int) $user->id;
        $isTeacher = (int) $course->teacher_id === (int) $user->id;
        $isAdmin = ($user->role ?? null) === 'admin';

        if (! $isAuthor && ! $isTeacher && ! $isAdmin) {
            return $this->fail('You are not allowed to delete this message.', 403);
        }

        $message->delete();

        return $this->ok(null, 'Message deleted.');
    }

    public function checkSession(Request $request, string $slug): JsonResponse
    {
        $course = Course::where('slug', $slug)->first();

        if (! $course) {
            return $this->fail('Course not found.', 404);
        }

        ClassSession::checkAndCloseExpiredSessions($course->id);

        $session = ClassSession::where('course_id', $course->id)
            ->where('status', 'active')
            ->first();

        return $this->ok([
            'is_active' => ! is_null($session),
            'course_slug' => $slug,
            'course_title' => $course->title,
            'room_name' => $session ? 'Google Meet' : null,
            'meet_link' => $session?->meet_link,
            'started_at' => $session?->started_at?->toIso8601String(),
        ]);
    }

    public function leaveSession(Request $request, string $slug): JsonResponse
    {
        $user = $request->user();
        $course = Course::where('slug', $slug)->first();

        if (! $course) {
            return $this->fail('Course not found.', 404);
        }

        $activeSession = ClassSession::where('course_id', $course->id)
            ->where('status', 'active')
            ->first();

        if ($activeSession) {
            $attendance = SessionAttendance::where('session_id', $activeSession->id)
                ->where('user_id', $user->id)
                ->whereNull('left_at')
                ->latest()
                ->first();

            if ($attendance) {
                $attendance->left_at = now();
                if ($attendance->joined_at) {
                    $attendance->duration_minutes = $attendance->joined_at->diffInMinutes(now());
                }
                $attendance->status = 'absent';
                $attendance->save();
            }
        }

        return $this->ok(null, 'You left the class session.');
    }

    public function checkActiveClass(Request $request): JsonResponse
    {
        $user = $request->user();

        ClassSession::checkAndCloseExpiredSessions();

        $enrolledCourseIds = $user->enrollments()
            ->where('status', 'active')
            ->pluck('course_id');

        $session = ClassSession::whereIn('course_id', $enrolledCourseIds)
            ->where('status', 'active')
            ->with('course:id,title,slug')
            ->first();

        if ($session) {
            return $this->ok([
                'has_active_class' => true,
                'course_slug' => $session->course?->slug,
                'course_title' => $session->course?->title,
                'room_name' => 'Google Meet',
                'room_url' => $session->meet_link,
                'started_at' => $session->started_at?->toIso8601String(),
            ]);
        }

        return $this->ok([
            'has_active_class' => false,
            'course_slug' => null,
            'course_title' => null,
        ]);
    }

    public function enrollmentRequestStore(Request $request, string $slug): JsonResponse
    {
        $course = Course::where('slug', $slug)->first();

        if (! $course || $course->status === 'draft') {
            return $this->fail('Course not found.', 404);
        }

        $user = $request->user();

        $profile = $user->studentProfile()->first();
        if (! $profile || ! $profile->is_complete) {
            return $this->fail('You must complete your profile details before enrolling in a course.', 403, [
                'profile' => ['profile_incomplete'],
            ]);
        }

        if ($course->isEnrollmentClosed()) {
            return $this->fail('Enrollment for this course is closed.', 422, [
                'course' => ['enrollment_closed'],
            ]);
        }

        if (Enrollment::where('user_id', $user->id)->where('course_id', $course->id)->exists()) {
            return $this->ok(['status' => 'already_enrolled'], 'You are already enrolled in this course.');
        }

        $conflict = $this->checkScheduleConflict($user, $course);
        if ($conflict) {
            return $this->fail($conflict, 422, ['course' => ['conflict']]);
        }

        $existing = EnrollmentRequestModel::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        if ($existing) {
            if ($existing->status === 'pending') {
                return $this->ok(['status' => 'already_requested', 'request_id' => $existing->id], 'Your request is already pending review.');
            }

            if ($existing->status === 'approved') {
                return $this->ok(['status' => 'already_enrolled'], 'You are already enrolled in this course.');
            }

            if ($existing->status === 'rejected') {
                $existing->update([
                    'status' => 'pending',
                    'student_message' => (string) $request->input('message', ''),
                    'rejection_reason' => null,
                    'reviewed_at' => null,
                ]);

                return $this->ok(['status' => 'requested', 'request_id' => $existing->id], 'Your enrollment request has been re-submitted!');
            }
        }

        $enrollmentRequest = EnrollmentRequestModel::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'student_message' => (string) $request->input('message', ''),
        ]);

        if ($course->teacher_id) {
            \App\Http\Controllers\NotificationController::notifyEnrollmentRequest(
                $course->teacher_id,
                $user->name,
                $course->title,
                $course->id
            );
        }

        return $this->ok(['status' => 'requested', 'request_id' => $enrollmentRequest->id], 'Your enrollment request has been submitted! The instructor will review it.', 201);
    }

    public function enrollmentRequestCancel(Request $request, int $requestId): JsonResponse
    {
        $user = $request->user();
        $enrollmentRequest = EnrollmentRequestModel::find($requestId);

        if (! $enrollmentRequest) {
            return $this->fail('Enrollment request not found.', 404);
        }

        if ((int) $enrollmentRequest->user_id !== (int) $user->id) {
            return $this->fail('You are not allowed to cancel this request.', 403);
        }

        if ($enrollmentRequest->status !== 'pending') {
            return $this->fail('Only pending requests can be cancelled.', 422);
        }

        $enrollmentRequest->delete();

        return $this->ok(null, 'Your enrollment request has been cancelled.');
    }

    public function enrollmentRequestStatus(Request $request, string $slug): JsonResponse
    {
        $course = Course::where('slug', $slug)->first();

        if (! $course) {
            return $this->fail('Course not found.', 404);
        }

        $user = $request->user();
        $enrollment = Enrollment::where('user_id', $user->id)->where('course_id', $course->id)->first();
        $pending = EnrollmentRequestModel::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->latest()
            ->first();

        return $this->ok([
            'is_enrolled' => (bool) $enrollment,
            'enrollment_status' => $enrollment?->status,
            'is_enrollment_closed' => $course->isEnrollmentClosed(),
            'is_full' => $course->isFull(),
            'has_profile' => (bool) ($user->studentProfile?->is_complete),
            'request' => $pending ? [
                'id' => $pending->id,
                'status' => $pending->status,
                'student_message' => $pending->student_message,
                'rejection_reason' => $pending->rejection_reason,
                'created_at' => $pending->created_at?->toIso8601String(),
            ] : null,
        ]);
    }

    private function checkScheduleConflict($user, Course $course): ?string
    {
        if (! $course->primary_class_days || ! $course->primary_class_start || ! $course->primary_class_end) {
            return null;
        }

        $courseDays = is_array($course->primary_class_days)
            ? $course->primary_class_days
            : (array) json_decode((string) $course->primary_class_days, true);

        if (empty($courseDays)) {
            return null;
        }

        $courseStart = $course->primary_class_start;
        $courseEnd = $course->primary_class_end;

        $enrolledCourseIds = Enrollment::where('user_id', $user->id)->pluck('course_id');
        $pendingRequestCourseIds = EnrollmentRequestModel::where('user_id', $user->id)
            ->where('status', 'pending')
            ->pluck('course_id');
        $allCourseIds = $enrolledCourseIds->merge($pendingRequestCourseIds)->unique();

        if ($allCourseIds->isEmpty()) {
            return null;
        }

        $existingCourses = Course::whereIn('id', $allCourseIds)
            ->whereNotNull('primary_class_days')
            ->whereNotNull('primary_class_start')
            ->whereNotNull('primary_class_end')
            ->get();

        foreach ($existingCourses as $existingCourse) {
            if ((int) $existingCourse->id === (int) $course->id) {
                continue;
            }

            $existingDays = is_array($existingCourse->primary_class_days)
                ? $existingCourse->primary_class_days
                : json_decode((string) $existingCourse->primary_class_days, true);

            if (empty($existingDays)) {
                continue;
            }

            $commonDays = array_intersect($courseDays, $existingDays);
            if (empty($commonDays)) {
                continue;
            }

            $s1 = strtotime($courseStart);
            $e1 = strtotime($courseEnd);
            $s2 = strtotime($existingCourse->primary_class_start);
            $e2 = strtotime($existingCourse->primary_class_end);

            if ($s1 < $e2 && $s2 < $e1) {
                $daysList = implode(', ', $commonDays);
                return "Schedule conflict! This course overlaps with \"{$existingCourse->title}\" on {$daysList}. You cannot be in two classes at the same time.";
            }
        }

        return null;
    }

    private function canParticipate($user, Course $course): bool
    {
        if (in_array($user->role, ['admin', 'teacher'], true) && ((int) $course->teacher_id === (int) $user->id || $user->role === 'admin')) {
            return true;
        }

        return $user->enrollments()
            ->where('course_id', $course->id)
            ->where('status', '!=', 'banned')
            ->exists();
    }

    private function messagePayload(CourseMessage $message): array
    {
        $avatar = $message->user?->avatar;
        $userId = $message->user_id;

        return [
            'id' => $message->id,
            'body' => $message->body,
            'is_pinned' => (bool) $message->is_pinned,
            'is_edited' => (bool) $message->is_edited,
            'created_at' => $message->created_at?->toIso8601String(),
            'updated_at' => $message->updated_at?->toIso8601String(),
            'is_mine' => $userId === auth()->id(),
            'user' => [
                'id' => $userId,
                'name' => $message->user?->name ?? 'User',
                'avatar' => $avatar
                    ? (str_starts_with($avatar, 'http') ? $avatar : asset('storage/' . ltrim($avatar, '/')))
                    : 'https://ui-avatars.com/api/?name=' . urlencode($message->user?->name ?? 'User') . '&size=100&background=1f8fff&color=fff',
                'role' => $message->user?->role,
            ],
        ];
    }

    private function transformEnrollment(Enrollment $enrollment, int $userId): Enrollment
    {
        $course = $enrollment->course;
        $lessons = $course?->lessons ?? collect();
        $totalLessons = $lessons->count();

        if ($totalLessons > 0) {
            $completedCount = CompletedLesson::where('user_id', $userId)
                ->whereIn('lesson_id', $lessons->pluck('id'))
                ->count();
            $actualProgress = (int) round(($completedCount / $totalLessons) * 100);
        } else {
            $completedCount = 0;
            $actualProgress = 0;
        }

        $enrollment->setAttribute('actual_progress', $actualProgress);
        $enrollment->setAttribute('completed_lessons_count', $completedCount);
        $enrollment->setAttribute('total_lessons_count', $totalLessons);
        $enrollment->setAttribute('is_course_completed', $enrollment->status === 'completed' || $actualProgress >= 100 || ($course && $course->isCompleted()));

        return $enrollment;
    }

    private function enrollmentPayload(Enrollment $e): array
    {
        $course = $e->course;
        $thumb = $course?->thumbnail
            ? (str_starts_with($course->thumbnail, 'http') ? $course->thumbnail : asset('storage/' . ltrim($course->thumbnail, '/')))
            : null;

        return [
            'id' => $e->id,
            'status' => $e->status,
            'progress_percentage' => (float) ($e->progress_percentage ?? 0),
            'actual_progress' => (int) ($e->actual_progress ?? 0),
            'completed_lessons_count' => (int) ($e->completed_lessons_count ?? 0),
            'total_lessons_count' => (int) ($e->total_lessons_count ?? 0),
            'is_course_completed' => (bool) ($e->is_course_completed ?? false),
            'completed_at' => $e->completed_at?->toISOString(),
            'enrolled_at' => $e->created_at?->toISOString(),
            'course' => $course ? [
                'id' => $course->id,
                'title' => $course->title,
                'slug' => $course->slug,
                'description' => $course->description,
                'thumbnail_url' => $thumb,
                'level' => $course->level,
                'duration_hours' => $course->duration_hours,
                'status' => $course->status,
                'rating' => (float) $course->rating,
                'category' => $course->category ? [
                    'id' => $course->category->id,
                    'name' => $course->category->name,
                    'slug' => $course->category->slug,
                ] : null,
            ] : null,
        ];
    }
}
