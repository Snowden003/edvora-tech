<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Activity;
use App\Models\Certificate;
use App\Models\CompletedLesson;
use App\Models\Event;
use App\Models\Notification;
use App\Models\Point;
use App\Models\QuizAttempt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class StudentDashboardApiController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        // Auto-close expired courses (throttled like the web dashboard).
        if (Cache::add('cron_close_expired_courses', 1, 600)) {
            \App\Models\Course::closeExpiredCourses();
        }

        $enrollments = $user->enrollments()
            ->with(['course.category', 'course.lessons'])
            ->where('status', 'active')
            ->latest()
            ->take(5)
            ->get();

        $bannedEnrollments = $user->enrollments()
            ->with(['course.teacher'])
            ->where('status', 'banned')
            ->get();

        $lessonIds = $enrollments->flatMap(fn ($e) => $e->course?->lessons->pluck('id') ?? collect())->unique();
        $completedIds = CompletedLesson::where('user_id', $user->id)
            ->whereIn('lesson_id', $lessonIds)
            ->pluck('lesson_id')
            ->flip();

        foreach ($enrollments as $enrollment) {
            $course = $enrollment->course;
            $total = $course?->lessons->count() ?? 0;
            if ($total === 0) {
                $enrollment->progress_percentage = 0;
                continue;
            }
            $done = $course->lessons->filter(fn ($l) => $completedIds->has($l->id))->count();
            $enrollment->progress_percentage = (int) round(($done / $total) * 100);
        }

        $upcomingEvents = Event::where('start_date', '>=', now())
            ->orderBy('start_date')
            ->take(3)
            ->get();

        $leaderboard = Point::query()
            ->selectRaw('user_id, SUM(amount) as xp')
            ->with('user')
            ->groupBy('user_id')
            ->orderByDesc('xp')
            ->take(5)
            ->get();

        $achievements = $user->achievements()->get();

        $activities = $user->activities()
            ->where('type', '!=', 'test_activity')
            ->where('message', 'not like', 'Test%')
            ->latest()
            ->take(5)
            ->get();

        $certificates = Certificate::with('course')
            ->where('user_id', $user->id)
            ->latest('issued_at')
            ->get();

        if ($certificates->isEmpty()) {
            $completedEnrollments = $user->enrollments()
                ->with('course')
                ->where(function ($q) {
                    $q->where('status', 'completed')
                        ->orWhere('progress_percentage', 100);
                })
                ->latest()
                ->get();
        } else {
            $completedEnrollments = collect();
        }

        $stats = $this->dashboardStats($user);
        $weeklyProgress = $this->weeklyProgress($user);
        $courseStats = $this->courseStats($user);
        $examStats = $this->examStats($user);

        $notifications = Notification::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        $scoreHistory = $user->points()->take(10)->get();
        $unreadNotifCount = Notification::where('user_id', $user->id)->unread()->count();

        return $this->ok([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar_url' => $user->publicAvatarUrl(),
            ],
            'level' => $user->level(),
            'stats' => $stats,
            'enrollments' => $enrollments->map(function ($enrollment) {
                $course = $enrollment->course;
                return [
                    'id' => $enrollment->id,
                    'status' => $enrollment->status,
                    'progress_percentage' => (int) $enrollment->progress_percentage,
                    'course' => [
                        'id' => $course?->id,
                        'title' => $course?->title,
                        'slug' => $course?->slug,
                        'duration_hours' => $course?->duration_hours,
                        'category' => $course?->category ? ['name' => $course->category->name] : null,
                        'thumbnail' => $course?->thumbnail
                            ? (str_starts_with($course->thumbnail, 'http') ? $course->thumbnail : asset('storage/' . ltrim($course->thumbnail, '/')))
                            : null,
                    ],
                ];
            })->values(),
            'banned_enrollments' => $bannedEnrollments->map(fn ($banned) => [
                'id' => $banned->id,
                'course_title' => $banned->course?->title,
                'teacher_name' => $banned->course?->teacher?->name ?? 'Instructor',
            ])->values(),
            'upcoming_events' => $upcomingEvents->map(fn ($e) => [
                'id' => $e->id,
                'title' => $e->title,
                'slug' => $e->slug,
                'start_date' => $e->start_date ? $e->start_date->format('M d, Y \a\t g:i A') : '',
                'start_date_iso' => $e->start_date?->toISOString(),
                'type' => $e->type,
            ])->values(),
            'leaderboard' => $leaderboard->map(fn ($entry, $idx) => [
                'rank' => $idx + 1,
                'user_id' => $entry->user_id,
                'name' => $entry->user?->name,
                'avatar' => $entry->user?->publicAvatarUrl(),
                'xp' => (int) $entry->xp,
                'is_me' => $entry->user_id === $user->id,
            ])->values(),
            'achievements' => $achievements->map(fn ($a) => [
                'id' => $a->id,
                'title' => $a->title,
                'description' => $a->description,
                'icon' => $a->icon,
                'color' => $a->color,
                'points' => (int) ($a->points ?? 0),
                'earned_at' => ($a->pivot->earned_at ?? null)
                    ? \Carbon\Carbon::parse($a->pivot->earned_at)->format('M d, Y')
                    : now()->format('M d, Y'),
            ])->values(),
            'certificates' => $certificates->map(fn ($c) => [
                'id' => $c->id,
                'title' => $c->title,
                'certificate_number' => $c->certificate_number,
                'issued_at' => $c->issued_at ? $c->issued_at->format('M d, Y') : $c->created_at->format('M d, Y'),
                'course_title' => $c->course?->title,
            ])->values(),
            'completed_enrollments' => $completedEnrollments->map(fn ($e) => [
                'id' => $e->id,
                'course_title' => $e->course?->title,
            ])->values(),
            'weekly_progress' => $weeklyProgress,
            'course_stats' => $courseStats,
            'exam_stats' => $examStats,
            'activities' => $activities->map(fn ($a) => [
                'id' => $a->id,
                'message' => $a->message,
                'type' => $a->type,
                'icon' => $a->icon,
                'color' => $a->color,
                'created_at' => $a->created_at?->diffForHumans(),
                'created_at_iso' => $a->created_at?->toISOString(),
            ])->values(),
            'notifications' => $notifications->map(fn ($n) => [
                'id' => $n->id,
                'type' => $n->type,
                'title' => $n->title,
                'message' => $n->message,
                'icon' => $n->icon,
                'is_read' => (bool) $n->is_read,
                'created_at' => $n->created_at?->diffForHumans(),
                'created_at_iso' => $n->created_at?->toISOString(),
            ])->values(),
            'unread_notifications_count' => $unreadNotifCount,
            'score_history' => $scoreHistory->map(fn ($p) => [
                'id' => $p->id,
                'amount' => (int) $p->amount,
                'reason' => $p->reason,
                'type' => $p->type,
                'created_at' => $p->created_at?->format('M d, Y H:i'),
                'created_at_iso' => $p->created_at?->toISOString(),
            ])->values(),
        ]);
    }

    private function dashboardStats($user): array
    {
        $enrollmentCounts = $user->enrollments()
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN status = 'completed' OR progress_percentage >= 100 THEN 1 ELSE 0 END) as completed")
            ->first();

        $totalCourses = (int) ($enrollmentCounts->total ?? 0);
        $completedCourses = (int) ($enrollmentCounts->completed ?? 0);
        $activeCourses = max(0, $totalCourses - $completedCourses);

        $quizCounts = QuizAttempt::where('user_id', $user->id)
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN passed = 1 THEN 1 ELSE 0 END) as passed')
            ->first();

        $totalExams = (int) ($quizCounts->total ?? 0);
        $passedExams = (int) ($quizCounts->passed ?? 0);

        $totalScore = $user->totalScore();

        return [
            'total_courses' => $totalCourses,
            'completed_courses' => $completedCourses,
            'active_courses' => $activeCourses,
            'total_exams' => $totalExams,
            'passed_exams' => $passedExams,
            'current_streak' => $this->calculateStreak($user),
            'total_xp' => $totalScore,
            'total_score' => $totalScore,
            'earned_points' => $user->earnedPoints(),
            'deducted_points' => $user->deductedPoints(),
            'rank' => $user->leaderboardRank(),
            'certificates' => $completedCourses,
            'completion_rate' => $totalCourses > 0 ? (int) round(($completedCourses / $totalCourses) * 100) : 0,
        ];
    }

    private function calculateStreak($user): int
    {
        $activities = $user->activities()
            ->where('created_at', '>=', now()->subDays(30))
            ->select(DB::raw('DATE(created_at) as date'))
            ->distinct()
            ->pluck('date')
            ->toArray();

        if (empty($activities)) {
            return 0;
        }

        $activityDates = array_map(fn ($date) => strtotime($date), $activities);
        rsort($activityDates);

        $streak = 0;
        $today = strtotime(date('Y-m-d'));
        $yesterday = strtotime('-1 day', $today);
        $lastActivity = $activityDates[0];

        if ($lastActivity != $today && $lastActivity != $yesterday) {
            return 0;
        }

        $expectedDate = $lastActivity;
        foreach ($activityDates as $date) {
            if ($date == $expectedDate || $date == strtotime('+1 day', $expectedDate)) {
                $streak++;
                $expectedDate = strtotime('-1 day', max($date, $expectedDate));
            } elseif ($date < strtotime('-1 day', $expectedDate)) {
                break;
            }
        }

        return $streak;
    }

    private function weeklyProgress($user): array
    {
        $startDate = now()->subDays(6)->startOfDay();
        $activities = $user->activities()
            ->where('created_at', '>=', $startDate)
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
            ->groupBy('date')
            ->pluck('count', 'date');

        $labels = [];
        $data = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = now()->subDays($i);
            $labels[] = $d->format('D');
            $data[] = (int) ($activities[$d->toDateString()] ?? 0);
        }

        return ['labels' => $labels, 'data' => $data];
    }

    private function courseStats($user): array
    {
        return [
            'completed' => $user->enrollments()->where('progress_percentage', 100)->count(),
            'in_progress' => $user->enrollments()->where('progress_percentage', '>', 0)->where('progress_percentage', '<', 100)->count(),
            'not_started' => $user->enrollments()->where('progress_percentage', 0)->count(),
        ];
    }

    private function examStats($user): array
    {
        $attempts = QuizAttempt::where('user_id', $user->id);

        return [
            'total' => $attempts->count(),
            'passed' => $attempts->clone()->where('passed', true)->count(),
            'failed' => $attempts->clone()->where('passed', false)->count(),
            'avg_score' => round((float) ($attempts->clone()->avg('score') ?? 0), 1),
        ];
    }
}
