<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\NotificationController;
use App\Mail\EnrollmentApproved;
use App\Mail\EnrollmentRejected;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\EnrollmentRequest;
use App\Models\Point;
use App\Models\TeacherReferralRecord;
use App\Models\User;
use App\Services\ScoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class TeacherEnrollmentApiController extends TeacherApiController
{
    /**
     * GET /api/v1/teacher/enrollment-requests
     * Mirrors EnrollmentRequestController@index.
     */
    public function index(Request $request): JsonResponse
    {
        $this->ensureReady($request);
        $user = $request->user();

        $courseIds = Course::where('teacher_id', $user->id)->pluck('id');
        $activeTab = $request->get('tab', 'enrolled') === 'requests' ? 'requests' : 'enrolled';
        $courses = Course::where('teacher_id', $user->id)->get(['id', 'title', 'slug', 'status', 'enrolled_count']);

        $perPage = min(max((int) $request->get('per_page', 15), 1), 50);

        // 1. Enrolled students
        $enrollQuery = Enrollment::with(['user.studentProfile', 'course'])
            ->whereIn('course_id', $courseIds);

        if ($courseId = $request->get('course_id')) {
            $enrollQuery->where('course_id', $courseId);
        }
        if (($status = $request->get('status')) && $activeTab === 'enrolled') {
            $enrollQuery->where('status', $status);
        }
        if ($search = $request->get('search')) {
            $enrollQuery->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $enrollments = $enrollQuery->latest()->paginate($perPage)->withQueryString();

        $enrollmentsPayload = $enrollments->getCollection()->map(function (Enrollment $en) {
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
                'user' => $this->studentBrief($en->user),
            ];
        })->values();

        // 2. Enrollment requests
        $requestQuery = EnrollmentRequest::with(['user.studentProfile', 'course'])
            ->whereIn('course_id', $courseIds);

        if ($courseId = $request->get('course_id')) {
            $requestQuery->where('course_id', $courseId);
        }
        if (($status = $request->get('status')) && $activeTab === 'requests') {
            $requestQuery->where('status', $status);
        }
        if ($search = $request->get('search')) {
            $requestQuery->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $requests = $requestQuery->latest()->paginate($perPage)->withQueryString();

        $requestsPayload = $requests->getCollection()->map(function (EnrollmentRequest $req) {
            return [
                'id' => $req->id,
                'user_id' => $req->user_id,
                'course_id' => $req->course_id,
                'status' => $req->status,
                'student_message' => $req->student_message,
                'rejection_reason' => $req->rejection_reason,
                'reviewed_at' => $req->reviewed_at?->toISOString(),
                'created_at' => $req->created_at?->toISOString(),
                'time_ago' => $req->created_at?->diffForHumans(),
                'course' => $req->course ? [
                    'id' => $req->course->id,
                    'title' => $req->course->title,
                    'slug' => $req->course->slug,
                ] : null,
                'user' => $this->studentBrief($req->user),
            ];
        })->values();

        return $this->ok([
            'active_tab' => $activeTab,
            'courses' => $courses,
            'enrollments' => [
                'data' => $enrollmentsPayload,
                'meta' => [
                    'current_page' => $enrollments->currentPage(),
                    'last_page' => $enrollments->lastPage(),
                    'per_page' => $enrollments->perPage(),
                    'total' => $enrollments->total(),
                ],
            ],
            'requests' => [
                'data' => $requestsPayload,
                'meta' => [
                    'current_page' => $requests->currentPage(),
                    'last_page' => $requests->lastPage(),
                    'per_page' => $requests->perPage(),
                    'total' => $requests->total(),
                ],
            ],
            'stats' => [
                'pending_count' => EnrollmentRequest::whereIn('course_id', $courseIds)->where('status', 'pending')->count(),
                'requests_total_count' => EnrollmentRequest::whereIn('course_id', $courseIds)->count(),
                'enrolled_total_count' => Enrollment::whereIn('course_id', $courseIds)->count(),
                'active_enrolled_count' => Enrollment::whereIn('course_id', $courseIds)->where('status', 'active')->count(),
                'completed_count' => Enrollment::whereIn('course_id', $courseIds)->where('status', 'completed')->count(),
                'total_points_awarded' => (int) Point::whereIn('course_id', $courseIds)->where('amount', '>', 0)->sum('amount'),
            ],
            'filters' => [
                'search' => (string) $request->get('search', ''),
                'course_id' => (string) $request->get('course_id', ''),
                'status' => (string) $request->get('status', ''),
            ],
        ]);
    }

    /**
     * GET /api/v1/teacher/enrollment-requests/{enrollmentRequest}/student
     */
    public function studentProfileByRequest(Request $request, int $enrollmentRequest): JsonResponse
    {
        $this->ensureReady($request);
        $teacher = $request->user();
        $courseIds = Course::where('teacher_id', $teacher->id)->pluck('id');

        $enrollmentRequest = EnrollmentRequest::with('user.studentProfile', 'course')->findOrFail($enrollmentRequest);

        if (! $courseIds->contains($enrollmentRequest->course_id)) {
            abort(403, 'Access denied.');
        }

        return $this->ok(
            $this->buildFullStudentProfile($enrollmentRequest->user, $courseIds, $enrollmentRequest)
        );
    }

    /**
     * GET /api/v1/teacher/students/{user}/profile
     */
    public function studentProfile(Request $request, int $user): JsonResponse
    {
        $this->ensureReady($request);
        $teacher = $request->user();
        $courseIds = Course::where('teacher_id', $teacher->id)->pluck('id');

        $student = User::with('studentProfile')->findOrFail($user);

        $isEnrolled = Enrollment::where('user_id', $student->id)->whereIn('course_id', $courseIds)->exists();
        $hasRequest = EnrollmentRequest::where('user_id', $student->id)->whereIn('course_id', $courseIds)->exists();

        if (! $isEnrolled && ! $hasRequest && ! $teacher->isAdmin()) {
            abort(403, 'Unauthorized access to student profile.');
        }

        return $this->ok($this->buildFullStudentProfile($student, $courseIds));
    }

    /**
     * POST /api/v1/teacher/students/{user}/points/adjust
     * Mirrors EnrollmentRequestController@adjustPoints.
     */
    public function adjustPoints(Request $request, int $user): JsonResponse
    {
        $this->ensureReady($request);
        $teacher = $request->user();
        $courseIds = Course::where('teacher_id', $teacher->id)->pluck('id');

        $student = User::with('studentProfile')->findOrFail($user);

        $isEnrolled = Enrollment::where('user_id', $student->id)->whereIn('course_id', $courseIds)->exists();
        if (! $isEnrolled && ! $teacher->isAdmin()) {
            return $this->fail('Unauthorized. This student is not enrolled in any of your courses.', 403);
        }

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'not_in:0'],
            'reason' => ['required', 'string', 'max:500'],
            'course_id' => ['nullable', 'integer'],
        ]);

        $amount = (int) $validated['amount'];
        $reason = $validated['reason'];
        $courseId = $validated['course_id'] ?? null;

        if ($courseId && ! $courseIds->contains($courseId) && ! $teacher->isAdmin()) {
            $courseId = null;
        }
        if (! $courseId) {
            $courseId = Enrollment::where('user_id', $student->id)
                ->whereIn('course_id', $courseIds)
                ->value('course_id');
        }

        $point = ScoreService::adjust(
            user: $student,
            amount: $amount,
            type: 'manual',
            reason: $reason,
            courseId: $courseId,
            createdBy: $teacher,
            notify: true
        );

        $fresh = $student->fresh();

        return $this->ok([
            'new_score' => $fresh->totalScore(),
            'new_total' => $fresh->totalScore(),
            'earned_points' => $fresh->earnedPoints(),
            'deducted_points' => $fresh->deductedPoints(),
            'point' => [
                'id' => $point->id,
                'amount' => (int) $point->amount,
                'reason' => $point->reason,
                'type' => $point->type,
                'created_by' => $teacher->name,
                'created_at' => $point->created_at?->toISOString(),
                'date' => $point->created_at?->format('M d, Y - H:i'),
                'relative_date' => 'Just now',
            ],
        ], ($amount > 0 ? "Added +{$amount}" : 'Deducted ' . abs($amount)) . " points for {$student->name}.");
    }

    /**
     * POST /api/v1/teacher/enrollment-requests/{enrollmentRequest}/approve
     */
    public function approve(Request $request, int $enrollmentRequest): JsonResponse
    {
        $this->ensureReady($request);
        $teacher = $request->user();
        $courseIds = Course::where('teacher_id', $teacher->id)->pluck('id');

        $enrollmentRequest = EnrollmentRequest::with(['user', 'course'])->findOrFail($enrollmentRequest);

        if (! $courseIds->contains($enrollmentRequest->course_id)) {
            abort(403, 'Access denied.');
        }

        if (! $enrollmentRequest->isPending()) {
            return $this->fail('This request has already been reviewed.', 422);
        }

        if ($enrollmentRequest->course->isCompleted()) {
            return $this->fail('This course has ended. You cannot approve enrollments for completed courses.', 422);
        }

        $enrollmentRequest->update([
            'status' => 'approved',
            'reviewed_at' => now(),
        ]);

        $enrollment = Enrollment::firstOrCreate([
            'user_id' => $enrollmentRequest->user_id,
            'course_id' => $enrollmentRequest->course_id,
        ], [
            'status' => 'active',
            'progress_percentage' => 0,
        ]);

        if ($enrollment->status !== 'active') {
            $enrollment->update(['status' => 'active']);
        }

        $enrollmentRequest->course->increment('enrolled_count');

        TeacherReferralRecord::where('course_id', $enrollmentRequest->course_id)
            ->where('user_id', $enrollmentRequest->user_id)
            ->update(['status' => 'enrolled', 'enrolled_at' => now()]);

        try {
            Mail::to($enrollmentRequest->user->email)->send(
                new EnrollmentApproved($enrollmentRequest->user, $enrollmentRequest->course)
            );
        } catch (\Throwable $e) {
            report($e);
        }

        try {
            NotificationController::notifyEnrollmentApproved(
                $enrollmentRequest->user_id,
                $enrollmentRequest->course->title,
                $enrollmentRequest->course->slug
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return $this->ok([
            'request' => [
                'id' => $enrollmentRequest->id,
                'status' => 'approved',
                'reviewed_at' => $enrollmentRequest->reviewed_at?->toISOString(),
            ],
            'enrollment' => [
                'id' => $enrollment->id,
                'status' => $enrollment->status,
            ],
        ], 'Student has been approved and notified via email.');
    }

    /**
     * POST /api/v1/teacher/enrollment-requests/{enrollmentRequest}/reject
     */
    public function reject(Request $request, int $enrollmentRequest): JsonResponse
    {
        $this->ensureReady($request);
        $teacher = $request->user();
        $courseIds = Course::where('teacher_id', $teacher->id)->pluck('id');

        $enrollmentRequest = EnrollmentRequest::with(['user', 'course'])->findOrFail($enrollmentRequest);

        if (! $courseIds->contains($enrollmentRequest->course_id)) {
            abort(403, 'Access denied.');
        }

        if (! $enrollmentRequest->isPending()) {
            return $this->fail('This request has already been reviewed.', 422);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $reason = $validated['reason'];

        $enrollmentRequest->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'reviewed_at' => now(),
        ]);

        try {
            Mail::to($enrollmentRequest->user->email)->send(
                new EnrollmentRejected($enrollmentRequest->user, $enrollmentRequest->course, $reason)
            );
        } catch (\Throwable $e) {
            report($e);
        }

        try {
            NotificationController::notifyEnrollmentRejected(
                $enrollmentRequest->user_id,
                $enrollmentRequest->course->title,
                $reason
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return $this->ok([
            'request' => [
                'id' => $enrollmentRequest->id,
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'reviewed_at' => $enrollmentRequest->reviewed_at?->toISOString(),
            ],
        ], 'Request rejected. Student has been notified via email.');
    }

    /**
     * Build the full student profile payload used by the web modal.
     */
    private function buildFullStudentProfile(User $student, $teacherCourseIds, ?EnrollmentRequest $pendingRequest = null): array
    {
        $profile = $student->studentProfile;

        $enrollments = Enrollment::with('course:id,title,slug,thumbnail')
            ->where('user_id', $student->id)
            ->get()
            ->map(fn (Enrollment $en) => [
                'course_id' => $en->course_id,
                'course_title' => $en->course?->title ?? 'Course',
                'status' => $en->status,
                'progress' => (int) ($en->progress_percentage ?? 0),
                'is_teacher_course' => $teacherCourseIds->contains($en->course_id),
                'enrolled_at' => $en->created_at?->format('M d, Y') ?? 'N/A',
            ])
            ->values();

        $pointsHistory = Point::where('user_id', $student->id)
            ->with('creator:id,name')
            ->latest()
            ->take(15)
            ->get()
            ->map(fn (Point $pt) => [
                'id' => $pt->id,
                'amount' => (int) $pt->amount,
                'reason' => $pt->reason ?? 'Manual adjustment',
                'type' => $pt->type ?? 'manual',
                'created_by' => $pt->creator?->name ?? 'Instructor',
                'date' => $pt->created_at?->format('M d, Y - H:i') ?? '',
                'relative_date' => $pt->created_at?->diffForHumans() ?? '',
            ])
            ->values();

        $teacherCourses = Course::whereIn('id', $teacherCourseIds)
            ->whereHas('enrollments', fn ($q) => $q->where('user_id', $student->id))
            ->get(['id', 'title']);

        $avatar = $this->avatarUrl($student);
        if (! $avatar && $profile?->profile_photo) {
            $avatar = asset('storage/' . ltrim($profile->profile_photo, '/'));
        }
        if (! $avatar) {
            $avatar = 'https://ui-avatars.com/api/?name=' . urlencode($student->name) . '&size=150';
        }

        return [
            'id' => $student->id,
            'name' => $student->name,
            'email' => $student->email,
            'phone' => $profile?->phone_number ?? $student->phone ?? null,
            'avatar' => $avatar,
            'avatar_url' => $avatar,
            'bio' => $student->bio ?? $profile?->about_me ?? null,
            'department' => $student->department,
            'status' => $student->status ?? 'active',
            'role' => $student->role ?? 'student',
            'joined_at' => $student->created_at?->format('M d, Y') ?? 'N/A',
            'email_verified' => (bool) $student->email_verified_at,

            // Gamification
            'total_score' => $student->totalScore(),
            'xp' => $student->totalScore(),
            'earned_points' => $student->earnedPoints(),
            'deducted_points' => $student->deductedPoints(),
            'points_history' => $pointsHistory,

            // Courses
            'enrolled_courses_count' => $enrollments->count(),
            'enrollments' => $enrollments,
            'teacher_courses' => $teacherCourses,
            'request_status' => $pendingRequest?->status,

            // Personal information
            'profile_complete' => $profile ? (bool) $profile->is_complete : false,
            'first_name' => $profile?->first_name,
            'last_name' => $profile?->last_name,
            'father_name' => $profile?->father_name,
            'mother_name' => $profile?->mother_name,
            'nickname' => $profile?->nickname,
            'gender' => $profile?->gender,
            'date_of_birth' => $profile?->date_of_birth?->format('Y-m-d'),
            'marital_status' => $profile?->marital_status,
            'blood_type' => $profile?->blood_type,
            'national_id' => $profile?->national_id,
            'passport_number' => $profile?->passport_number,
            'whatsapp_number' => $profile?->whatsapp_number,

            // Address
            'province' => $profile?->province,
            'district' => $profile?->district,
            'current_address' => $profile?->current_address,
            'permanent_address' => $profile?->permanent_address,
            'postal_code' => $profile?->postal_code,

            // Academic
            'education_level' => $profile?->last_education_level,
            'school_name' => $profile?->last_school_name,
            'university_name' => $profile?->university_name,
            'field_of_study' => $profile?->field_of_study,
            'graduation_year' => $profile?->graduation_year,
            'gpa' => $profile?->gpa,
            'other_certifications' => $profile?->other_certifications,

            // Emergency contact
            'emergency_contact_name' => $profile?->emergency_contact_name,
            'emergency_contact_phone' => $profile?->emergency_contact_phone,
            'emergency_contact_relation' => $profile?->emergency_contact_relation,

            // Skills & about
            'skills' => $profile?->skills,
            'languages' => $profile?->languages,
            'about_me' => $profile?->about_me,
        ];
    }
}
