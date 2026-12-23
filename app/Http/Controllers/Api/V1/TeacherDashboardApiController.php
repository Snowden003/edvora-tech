<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\NotificationController;
use App\Mail\TeacherApplicationSubmitted;
use App\Models\Category;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\EnrollmentRequest;
use App\Models\Notification;
use App\Models\Point;
use App\Models\Teacher;
use App\Models\TeacherReferralRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class TeacherDashboardApiController extends TeacherApiController
{
    /**
     * GET /api/v1/teacher/dashboard
     * Mirrors TeacherDashboardController@index (Inertia "Teacher/Dashboard").
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user || $user->role !== 'teacher') {
            return $this->fail('Access denied.', 403);
        }

        $user->load('teacher');

        // Step 1: never submitted profile → mobile shows the onboarding flow.
        if (! $user->hasSubmittedTeacherProfile()) {
            return $this->ok([
                'needs_onboarding' => true,
                'has_submitted_profile' => false,
                'is_pending' => false,
                'is_active_teacher' => false,
                'user' => $this->userPayload($user),
                'unread_notifications_count' => Notification::where('user_id', $user->id)->unread()->count(),
                'stats' => (object) [],
                'courses' => [],
                'enrolled_students' => ['data' => [], 'meta' => [], 'links' => []],
                'filters' => [
                    'search' => (string) $request->get('search', ''),
                    'course_id' => (string) $request->get('course_id', ''),
                    'status' => (string) $request->get('status', ''),
                ],
                'chart_data' => [
                    'status_counts' => ['active' => 0, 'draft' => 0, 'completed' => 0, 'archived' => 0],
                    'labels' => [],
                    'students' => [],
                    'ratings' => [],
                ],
                'today_sessions' => [],
                'recent_enrollments' => [],
                'notifications' => [],
                'pending_requests_count' => 0,
            ]);
        }

        $teacher = $user->teacher;
        $courses = Course::with('category')->where('teacher_id', $user->id)->get();
        $courseIds = $courses->pluck('id');

        $totalStudents = (int) $courses->sum('enrolled_count');
        $activeCourses = $courses->whereIn('status', ['active', 'published']);
        $avgRating = (float) ($courses->where('rating', '>', 0)->avg('rating') ?? 0);
        $totalReferrals = TeacherReferralRecord::where('teacher_id', $user->id)
            ->whereIn('status', ['registered', 'enrolled'])
            ->count();

        $enrolledTotalCount = Enrollment::whereIn('course_id', $courseIds)->count();
        $activeEnrolledCount = Enrollment::whereIn('course_id', $courseIds)->where('status', 'active')->count();
        $completedCount = Enrollment::whereIn('course_id', $courseIds)->where('status', 'completed')->count();
        $totalPointsAwarded = (int) Point::whereIn('course_id', $courseIds)->where('amount', '>', 0)->sum('amount');

        $statusCounts = [
            'active' => $activeCourses->count(),
            'draft' => $courses->where('status', 'draft')->count(),
            'completed' => $courses->where('status', 'completed')->count(),
            'archived' => $courses->where('status', 'archived')->count(),
        ];

        $coursesList = $courses->map(fn (Course $c) => $this->courseSummary($c))->values();

        // Today's class sessions
        $todaySessions = ClassSession::whereIn('course_id', $courseIds)
            ->whereDate('started_at', now()->toDateString())
            ->with('course:id,title')
            ->orderBy('started_at')
            ->get()
            ->map(fn (ClassSession $s) => [
                'id' => $s->id,
                'course_id' => $s->course_id,
                'title' => $s->title ?? 'Live Class Session',
                'course_title' => $s->course?->title ?? 'Course',
                'started_at' => $s->started_at?->format('H:i') ?? '',
                'started_at_iso' => $s->started_at?->toISOString(),
                'duration' => (int) ($s->duration_minutes ?? 60),
                'status' => $s->status,
            ])
            ->values();

        // Recent enrollments for this teacher's courses
        $recentEnrollments = DB::table('enrollments')
            ->join('users', 'users.id', '=', 'enrollments.user_id')
            ->join('courses', 'courses.id', '=', 'enrollments.course_id')
            ->whereIn('courses.id', $courseIds)
            ->select(
                'enrollments.id',
                'enrollments.course_id',
                'users.id as user_id',
                'users.name as student_name',
                'users.avatar as student_avatar',
                'courses.title as course_title',
                'enrollments.created_at'
            )
            ->orderByDesc('enrollments.created_at')
            ->limit(5)
            ->get()
            ->map(fn ($e) => [
                'id' => $e->id,
                'user_id' => $e->user_id,
                'course_id' => $e->course_id,
                'student_name' => $e->student_name,
                'student_avatar' => $e->student_avatar
                    ? (str_starts_with($e->student_avatar, 'http')
                        ? $e->student_avatar
                        : asset('storage/' . ltrim($e->student_avatar, '/')))
                    : null,
                'course_title' => $e->course_title,
                'created_at' => $e->created_at ? \Carbon\Carbon::parse($e->created_at)->toISOString() : null,
                'time_ago' => $e->created_at ? \Carbon\Carbon::parse($e->created_at)->diffForHumans() : '',
            ])
            ->values();

        // Enrolled Students Query with search & filtering
        $enrollQuery = Enrollment::with(['user.studentProfile', 'course'])
            ->whereIn('course_id', $courseIds);

        if ($courseFilter = $request->get('course_id')) {
            $enrollQuery->where('course_id', $courseFilter);
        }
        if ($statusFilter = $request->get('status')) {
            $enrollQuery->where('status', $statusFilter);
        }
        if ($search = $request->get('search')) {
            $enrollQuery->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $perPage = min(max((int) $request->get('per_page', 12), 1), 50);
        $enrollmentsPaginated = $enrollQuery->latest()->paginate($perPage)->withQueryString();

        $enrolledStudents = $enrollmentsPaginated->through(function (Enrollment $en) {
            $studentUser = $en->user;

            return [
                'id' => $en->id,
                'user_id' => $en->user_id,
                'course_id' => $en->course_id,
                'status' => $en->status ?? 'active',
                'progress_percentage' => (int) ($en->progress_percentage ?? 0),
                'created_at' => $en->created_at?->toISOString(),
                'enrolled_date_formatted' => $en->created_at?->format('Y/m/d') ?? 'N/A',
                'course' => $en->course ? [
                    'id' => $en->course->id,
                    'title' => $en->course->title,
                    'slug' => $en->course->slug,
                ] : null,
                'user' => $this->studentBrief($studentUser),
            ];
        });

        $notifications = Notification::where('user_id', $user->id)
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (Notification $n) => [
                'id' => $n->id,
                'type' => $n->type,
                'title' => $n->title,
                'message' => $n->message,
                'data' => $n->data,
                'is_read' => (bool) $n->is_read,
                'read_at' => $n->read_at?->toISOString(),
                'created_at' => $n->created_at?->toISOString(),
                'time_ago' => $n->created_at?->diffForHumans(),
            ])
            ->values();

        $pendingRequests = EnrollmentRequest::whereIn('course_id', $courseIds)
            ->where('status', 'pending')
            ->count();

        return $this->ok([
            'needs_onboarding' => false,
            'has_submitted_profile' => true,
            'is_pending' => $user->isPendingApproval(),
            'is_active_teacher' => $user->isActiveTeacher(),
            'user' => $this->userPayload($user),
            'unread_notifications_count' => Notification::where('user_id', $user->id)->unread()->count(),
            'stats' => [
                'enrolled_total_count' => $enrolledTotalCount,
                'active_enrolled_count' => $activeEnrolledCount,
                'completed_count' => $completedCount,
                'total_points_awarded' => $totalPointsAwarded,
                'total_students' => $totalStudents,
                'total_courses' => $courses->count(),
                'active_courses' => $activeCourses->count(),
                'avg_rating' => round($avgRating, 1),
                'total_referrals' => $totalReferrals,
                'pending_requests_count' => $pendingRequests,
            ],
            'courses' => $coursesList,
            'enrolled_students' => [
                'data' => $enrolledStudents->items(),
                'meta' => [
                    'current_page' => $enrollmentsPaginated->currentPage(),
                    'last_page' => $enrollmentsPaginated->lastPage(),
                    'per_page' => $enrollmentsPaginated->perPage(),
                    'total' => $enrollmentsPaginated->total(),
                ],
            ],
            'filters' => [
                'search' => (string) $request->get('search', ''),
                'course_id' => (string) $request->get('course_id', ''),
                'status' => (string) $request->get('status', ''),
            ],
            'chart_data' => [
                'status_counts' => $statusCounts,
                'labels' => $courses->pluck('title')->map(fn ($t) => mb_strlen($t) > 22 ? mb_substr($t, 0, 22) . '...' : $t)->values(),
                'students' => $courses->pluck('enrolled_count')->map(fn ($v) => (int) ($v ?? 0))->values(),
                'ratings' => $courses->pluck('rating')->map(fn ($v) => round((float) ($v ?? 0), 1))->values(),
            ],
            'today_sessions' => $todaySessions,
            'recent_enrollments' => $recentEnrollments,
            'notifications' => $notifications,
            'pending_requests_count' => $pendingRequests,
        ]);
    }

    /**
     * GET /api/v1/teacher/onboarding
     */
    public function onboarding(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->load('teacher');

        return $this->ok([
            'needs_onboarding' => ! $user->hasSubmittedTeacherProfile(),
            'has_submitted_profile' => $user->hasSubmittedTeacherProfile(),
            'is_pending' => $user->isPendingApproval(),
            'user' => $this->userPayload($user),
            'departments' => [
                'Programming', 'Web Development', 'Cyber Security', 'Data Science',
                'Mobile Development', 'Design', 'DevOps', 'Database',
                'AI & Machine Learning', 'Other',
            ],
            'specializations' => [
                'Full Stack Web Development', 'Frontend Development', 'Backend Development',
                'Mobile App Development', 'Game Development', 'Embedded Systems',
                'Machine Learning', 'Data Science', 'Cyber Security', 'Cloud Computing',
                'DevOps & SRE', 'Database Administration', 'UI/UX Design',
                'Software Architecture', 'Blockchain Development', 'Other',
            ],
            'meta' => [
                'min_bio_length' => 50,
                'max_bio_length' => 1000,
                'max_skills' => 10,
            ],
        ]);
    }

    /**
     * POST /api/v1/teacher/onboarding (multipart/form-data supported)
     */
    public function submitOnboarding(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'bio' => ['required', 'string', 'min:50', 'max:1000'],
            'department' => ['required', 'string', 'max:255'],
            'experience_years' => ['required', 'string', 'max:100'],
            'specialization' => ['required', 'string', 'max:255'],
            'expertise' => ['required', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:20'],
            'linkedin' => ['nullable', 'url', 'max:255'],
            'github' => ['nullable', 'url', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ]);

        $skills = array_values(array_filter(array_map('trim', explode(',', $validated['expertise']))));
        if (count($skills) > 10) {
            return $this->fail('You can select up to 10 skills only.', 422, [
                'expertise' => ['You can select up to 10 skills only.'],
            ]);
        }

        $user = $request->user();

        $avatarPath = $user->avatar;
        if ($request->hasFile('avatar')) {
            $avatarPath = $request->file('avatar')->store('avatars', 'public');
        }

        $cvPath = $user->cv_path;
        if ($request->hasFile('cv')) {
            $cvPath = $request->file('cv')->store('cvs', 'public');
        }

        $user->update([
            'name' => $validated['name'],
            'bio' => $validated['bio'],
            'department' => $validated['department'],
            'experience_years' => $validated['experience_years'],
            'phone' => $validated['phone'] ?? $user->phone,
            'avatar' => $avatarPath,
            'cv_path' => $cvPath,
            'status' => 'pending',
        ]);

        Teacher::updateOrCreate(
            ['user_id' => $user->id],
            [
                'specialization' => $validated['specialization'],
                'expertise' => implode(', ', $skills),
                'years_of_experience' => (int) preg_replace('/[^0-9]/', '', $validated['experience_years']),
                'linkedin' => $validated['linkedin'] ?? null,
                'github' => $validated['github'] ?? null,
                'website' => $validated['website'] ?? null,
                'is_verified' => false,
            ]
        );

        try {
            Mail::to($user->email)->send(new TeacherApplicationSubmitted($user->fresh('teacher')));
        } catch (\Throwable $e) {
            report($e);
        }

        $fresh = $user->fresh(['teacher']);

        return $this->ok([
            'onboarding_submitted' => true,
            'is_pending' => $fresh->isPendingApproval(),
            'has_submitted_profile' => $fresh->hasSubmittedTeacherProfile(),
            'user' => $this->userPayload($fresh),
        ], 'Your teacher application has been submitted and is pending admin approval.', 201);
    }

    /**
     * GET /api/v1/teacher/courses
     * Mirrors TeacherDashboardController@yourCourses.
     */
    public function courses(Request $request): JsonResponse
    {
        $this->ensureReady($request);
        $user = $request->user();

        $query = Course::with('category')->where('teacher_id', $user->id);

        if ($search = $request->get('search')) {
            $query->where('title', 'like', "%{$search}%");
        }
        if ($category = $request->get('category')) {
            $query->whereHas('category', fn ($q) => $q->where('name', $category));
        }

        $perPage = min(max((int) $request->get('per_page', 9), 1), 50);
        $courses = $query->withCount('lessons')->latest()->paginate($perPage)->withQueryString();

        $categories = Category::select('id', 'name', 'slug')->get();
        $allCourses = Course::where('teacher_id', $user->id)->get();

        return $this->ok([
            'courses' => $courses->getCollection()->map(fn (Course $c) => $this->courseSummary($c))->values(),
            'meta' => [
                'current_page' => $courses->currentPage(),
                'last_page' => $courses->lastPage(),
                'per_page' => $courses->perPage(),
                'total' => $courses->total(),
            ],
            'categories' => $categories,
            'filters' => [
                'search' => (string) $request->get('search', ''),
                'category' => (string) $request->get('category', ''),
            ],
            'stats' => [
                'total_students' => (int) $allCourses->sum('enrolled_count'),
                'total_courses' => $allCourses->count(),
                'avg_rating' => round((float) ($allCourses->where('rating', '>', 0)->avg('rating') ?? 0), 1),
                'active_courses' => $allCourses->where('status', 'active')->count(),
            ],
        ]);
    }
}
