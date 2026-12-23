<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\NotificationController;
use App\Mail\StudentCourseBanned;
use App\Mail\StudentCourseUnbanned;
use App\Models\ClassNote;
use App\Models\ClassSession;
use App\Models\CourseMessage;
use App\Models\CompletedLesson;
use App\Models\Course;
use App\Models\CourseDocument;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Point;
use App\Models\ScoringRule;
use App\Models\SessionAttendance;
use App\Models\TeacherReferral;
use App\Models\User;
use App\Services\GeminiService;
use App\Services\ScoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class TeacherCourseApiController extends TeacherApiController
{
    /**
     * GET /api/v1/teacher/courses/{id}
     * Mirrors TeacherDashboardController@courseDetail.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $this->ensureReady($request);
        $user = $request->user();

        $course = Course::with([
            'category',
            'teacher',
            'lessons' => fn ($q) => $q->orderBy('order'),
        ])->where('teacher_id', $user->id)->findOrFail($id);

        $enrollmentRows = DB::table('enrollments')
            ->join('users', 'users.id', '=', 'enrollments.user_id')
            ->where('enrollments.course_id', $id)
            ->select(
                'users.id',
                'users.name',
                'users.email',
                'users.avatar',
                'enrollments.status',
                'enrollments.progress_percentage',
                'enrollments.created_at as enrolled_at'
            )
            ->get();

        $enrollments = $enrollmentRows->map(fn ($row) => [
            'id' => $row->id,
            'user_id' => $row->id,
            'name' => $row->name,
            'email' => $row->email,
            'avatar_url' => $row->avatar
                ? (str_starts_with($row->avatar, 'http') ? $row->avatar : asset('storage/' . ltrim($row->avatar, '/')))
                : null,
            'status' => $row->status ?? 'active',
            'progress_percentage' => (int) ($row->progress_percentage ?? 0),
            'enrolled_at' => $row->enrolled_at,
            'enrolled_date_formatted' => $row->enrolled_at ? \Carbon\Carbon::parse($row->enrolled_at)->format('Y/m/d') : null,
        ])->values();

        $reviews = DB::table('reviews')
            ->where('reviews.course_id', $id)
            ->select('reviews.rating', 'reviews.comment', 'reviews.created_at', 'reviews.is_approved', 'reviews.likes_count', 'reviews.dislikes_count')
            ->orderByDesc('reviews.created_at')
            ->get()
            ->map(fn ($r) => [
                'rating' => (int) $r->rating,
                'comment' => $r->comment,
                'created_at' => $r->created_at ? \Carbon\Carbon::parse($r->created_at)->toISOString() : null,
                'created_at_formatted' => $r->created_at ? \Carbon\Carbon::parse($r->created_at)->format('Y/m/d') : null,
                'is_approved' => (bool) $r->is_approved,
                'likes_count' => (int) ($r->likes_count ?? 0),
                'dislikes_count' => (int) ($r->dislikes_count ?? 0),
            ])
            ->values();

        $documents = CourseDocument::with('lesson')
            ->where('course_id', $id)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (CourseDocument $doc) => $this->serializeDocument($doc))
            ->values();

        // Auto-close any active sessions older than 3 minutes with 0 attendees
        ClassSession::checkAndCloseExpiredSessions($id);

        $activeSession = ClassSession::where('course_id', $id)
            ->where('status', 'active')
            ->latest()
            ->first();

        $activeSessionParticipants = $activeSession
            ? SessionAttendance::where('session_id', $activeSession->id)->count()
            : 0;

        $pastSessions = ClassSession::with(['attendances.user', 'lesson'])
            ->where('course_id', $id)
            ->where('status', 'ended')
            ->orderByDesc('started_at')
            ->get();

        // Only count conducted sessions (attended, not cancelled) in attendance summary
        $conductedSessions = $pastSessions->where('is_cancelled', false)->filter(function ($s) {
            return ($s->attendances && $s->attendances->count() > 0) || ($s->attendees_count > 0);
        });
        $sessionIds = $conductedSessions->pluck('id')->values();

        $attendanceRows = DB::table('session_attendances')
            ->whereIn('session_id', $sessionIds)
            ->select('user_id', 'session_id', 'status')
            ->get();

        $attendanceSummary = $enrollmentRows->map(function ($en) use ($sessionIds, $attendanceRows) {
            $total = $sessionIds->count();
            $mine = $attendanceRows->where('user_id', $en->id);
            $present = $mine->where('status', 'present')->count();
            $late = $mine->where('status', 'late')->count();
            $absent = max(0, $total - $present - $late);

            return [
                'id' => $en->id,
                'user_id' => $en->id,
                'name' => $en->name,
                'avatar_url' => $en->avatar
                    ? (str_starts_with($en->avatar, 'http') ? $en->avatar : asset('storage/' . ltrim($en->avatar, '/')))
                    : null,
                'total' => $total,
                'present' => $present,
                'late' => $late,
                'absent' => $absent,
                'rate' => $total > 0 ? (int) round((($present + $late) / $total) * 100) : 0,
            ];
        })->values();

        $classNotes = ClassNote::where('course_id', $id)
            ->orderByDesc('class_date')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (ClassNote $n) => [
                'id' => $n->id,
                'class_date' => $n->class_date?->format('Y-m-d'),
                'title' => $n->title,
                'content' => $n->content,
                'created_at' => $n->created_at?->toISOString(),
            ])
            ->values();

        $lessons = $course->lessons()->orderBy('order')->get();
        $completedLessonIds = CompletedLesson::where('user_id', $user->id)
            ->whereIn('lesson_id', $lessons->pluck('id'))
            ->pluck('lesson_id')
            ->all();

        $totalLessons = $lessons->count();
        $completedLessonsCount = count($completedLessonIds);

        $scoringRules = ScoringRule::active()->orderBy('label')->get()
            ->map(fn (ScoringRule $r) => [
                'id' => $r->id,
                'action_name' => $r->action_name,
                'label' => $r->label,
                'type' => $r->type,
                'default_score' => (int) $r->default_score,
                'description' => $r->description,
            ])
            ->values();

        $studentIds = $enrollmentRows->pluck('id');
        $coursePoints = Point::with(['creator', 'user'])
            ->whereIn('user_id', $studentIds)
            ->where(function ($q) use ($course) {
                $q->where('course_id', $course->id)->orWhereNull('course_id');
            })
            ->latest()
            ->take(50)
            ->get()
            ->map(fn (Point $p) => $this->serializePoint($p))
            ->values();

        $referral = TeacherReferral::firstOrCreate(
            ['teacher_id' => $user->id, 'course_id' => $course->id],
            ['code' => TeacherReferral::generateCode($user->id, $course->id)]
        );
        $referralRecords = $referral->records()->with('user.studentProfile')->latest()->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'user_id' => $r->user_id,
                'user_name' => $r->user?->name,
                'user_email' => $r->user?->email,
                'status' => $r->status,
                'registered_at' => $r->registered_at?->toISOString(),
                'enrolled_at' => $r->enrolled_at?->toISOString(),
                'created_at' => $r->created_at?->toISOString(),
            ])
            ->values();

        $pastSessionsPayload = $pastSessions->map(function (ClassSession $s) use ($documents) {
            $docsCount = $documents->filter(function ($d) use ($s) {
                $createdAt = $d['created_at'] ?? null;
                if (! $createdAt || ! $s->started_at) {
                    return false;
                }
                $created = \Carbon\Carbon::parse($createdAt);
                $end = $s->ended_at ?? $s->started_at->copy()->addHours(4);

                return $created->gte($s->started_at) && $created->lte($end);
            })->count();

            return [
                'id' => $s->id,
                'lesson_id' => $s->lesson_id,
                'lesson_title' => $s->lesson?->title,
                'meet_link' => $s->meet_link,
                'status' => $s->status,
                'started_at' => $s->started_at?->toISOString(),
                'ended_at' => $s->ended_at?->toISOString(),
                'date_formatted' => $s->started_at?->format('Y/m/d') ?? '',
                'time_formatted' => $s->started_at?->format('H:i') ?? '',
                'duration' => $s->duration,
                'attendees_count' => (int) ($s->attendees_count ?? 0),
                'participants_count' => $s->attendances?->count() ?? 0,
                'is_cancelled' => (bool) $s->is_cancelled,
                'note' => $s->note,
                'documents_count' => $docsCount,
                'attendances' => ($s->attendances ?? collect())->map(fn ($a) => [
                    'user_id' => $a->user_id,
                    'name' => $a->user?->name,
                    'status' => $a->status,
                    'joined_at' => $a->joined_at?->toISOString(),
                    'left_at' => $a->left_at?->toISOString(),
                ])->values(),
            ];
        })->values();

        return $this->ok([
            'course' => array_merge($this->courseSummary($course), [
                'teacher' => $course->teacher ? [
                    'id' => $course->teacher->id,
                    'name' => $course->teacher->name,
                    'avatar_url' => $this->avatarUrl($course->teacher),
                ] : null,
                'primary_class_start' => $course->primary_class_start,
                'primary_class_end' => $course->primary_class_end,
                'primary_class_days' => $course->primary_class_days,
                'primary_class_note' => $course->primary_class_note,
                'secondary_class_start' => $course->secondary_class_start,
                'secondary_class_end' => $course->secondary_class_end,
                'secondary_class_days' => $course->secondary_class_days,
                'secondary_class_note' => $course->secondary_class_note,
                'start_date' => $course->start_date,
                'end_date' => $course->end_date,
                'min_students' => $course->min_students,
                'max_students' => $course->max_students,
                'auto_start_enabled' => (bool) $course->auto_start_enabled,
            ]),
            'enrollments' => $enrollments,
            'reviews' => $reviews,
            'documents' => $documents,
            'active_session' => $activeSession ? array_merge($this->serializeSession($activeSession), [
                'participants_count' => $activeSessionParticipants,
                'lesson_title' => $activeSession->lesson?->title,
            ]) : null,
            'active_session_participants' => $activeSessionParticipants,
            'past_sessions' => $pastSessionsPayload,
            'attendance_summary' => $attendanceSummary,
            'class_notes' => $classNotes,
            'lessons' => $lessons->map(fn (Lesson $l) => [
                'id' => $l->id,
                'title' => $l->title,
                'description' => $l->description,
                'content' => $l->content,
                'video_url' => $l->video_url,
                'duration_minutes' => $l->duration_minutes,
                'order' => $l->order,
                'is_free' => (bool) $l->is_free,
                'is_completed' => in_array($l->id, $completedLessonIds, true),
            ])->values(),
            'progress' => [
                'total_lessons' => $totalLessons,
                'completed_lessons' => $completedLessonsCount,
                'percent' => $totalLessons > 0 ? (int) round(($completedLessonsCount / $totalLessons) * 100) : 0,
            ],
            'scoring_rules' => $scoringRules,
            'course_points' => $coursePoints,
            'referral' => [
                'id' => $referral->id,
                'code' => $referral->code,
                'invite_url' => $referral->invite_url,
                'clicks_count' => (int) ($referral->clicks_count ?? 0),
                'records_count' => $referralRecords->count(),
            ],
            'referral_records' => $referralRecords,
            'stats' => [
                'students_count' => $enrollmentRows->count(),
                'documents_count' => $documents->count(),
                'reviews_count' => $reviews->count(),
                'reviews_average' => $reviews->count() > 0 ? round((float) $reviews->avg('rating'), 1) : 0,
                'sessions_count' => $pastSessions->count(),
                'points_total' => (int) $coursePoints->sum('amount'),
            ],
        ]);
    }

    /**
     * POST /api/v1/teacher/courses/{id}/toggle-enrollment
     */
    public function toggleEnrollment(Request $request, int $id): JsonResponse
    {
        $this->ensureReady($request);
        $course = $this->ownedCourse($request, $id);

        $course->is_enrollment_closed = ! $course->is_enrollment_closed;
        $course->save();

        return $this->ok([
            'is_enrollment_closed' => (bool) $course->is_enrollment_closed,
        ], $course->is_enrollment_closed
            ? 'Enrollment has been closed for this course.'
            : 'Enrollment has been re-opened for this course.');
    }

    /**
     * POST /api/v1/teacher/courses/{id}/regenerate-referral
     */
    public function regenerateReferral(Request $request, int $id): JsonResponse
    {
        $this->ensureReady($request);
        $user = $request->user();
        $course = $this->ownedCourse($request, $id);

        $newCode = TeacherReferral::generateCode($user->id, $course->id);
        $referral = TeacherReferral::updateOrCreate(
            ['teacher_id' => $user->id, 'course_id' => $course->id],
            ['code' => $newCode]
        );

        return $this->ok([
            'id' => $referral->id,
            'code' => $referral->code,
            'invite_url' => $referral->invite_url,
            'url' => route('referral.join', $referral->code),
        ], 'New invitation link generated successfully!');
    }

    /**
     * POST /api/v1/teacher/courses/{id}/ai-translate
     */
    public function translateWithAi(Request $request, int $id, GeminiService $geminiService): JsonResponse
    {
        $this->ensureReady($request);
        $user = $request->user();

        $query = Course::where('id', $id);
        if ($user->role !== 'admin') {
            $query->where('teacher_id', $user->id);
        }
        $course = $query->firstOrFail();

        $includeLessons = (bool) $request->input('include_lessons', false);
        $save = (bool) $request->input('save', true);

        $lessonsPayload = [];
        if ($includeLessons) {
            foreach ($course->lessons()->orderBy('order')->get(['id', 'title', 'description']) as $lesson) {
                $lessonsPayload[] = [
                    'id' => $lesson->id,
                    'title' => $lesson->title,
                    'description' => $lesson->description ?? '',
                ];
            }
        }

        $result = $geminiService->translateCourseContent($course->title, $course->description, $lessonsPayload);

        if (! ($result['success'] ?? false)) {
            return $this->fail($result['message'] ?? 'خطا در ارتباط با سرویس هوش مصنوعی Gemini.', 422);
        }

        $translated = $result['data'] ?? [];
        $newTitle = trim($translated['title'] ?? '');
        $newDescription = trim($translated['description'] ?? '');

        if ($newTitle === '') {
            return $this->fail('پاسخ معتبری از هوش مصنوعی برای عنوان دوره دریافت نشد.', 422);
        }

        if ($save) {
            $course->title = $newTitle;
            if ($newDescription !== '') {
                $course->description = $newDescription;
            }
            $course->save();

            if (! empty($translated['lessons']) && is_array($translated['lessons'])) {
                foreach ($translated['lessons'] as $tl) {
                    if (! empty($tl['id']) && ! empty($tl['title'])) {
                        Lesson::where('course_id', $course->id)
                            ->where('id', $tl['id'])
                            ->update([
                                'title' => trim($tl['title']),
                                'description' => ! empty($tl['description']) ? trim($tl['description']) : null,
                            ]);
                    }
                }
            }
        }

        return $this->ok([
            'title' => $newTitle,
            'description' => $newDescription,
            'lessons' => $translated['lessons'] ?? [],
        ], 'عنوان و توضیحات دوره با موفقیت توسط هوش مصنوعی Gemini به فارسی ترجمه و ذخیره شد.');
    }

    /**
     * POST /api/v1/teacher/courses/{id}/documents
     */
    public function uploadDocument(Request $request, int $id): JsonResponse
    {
        $this->ensureReady($request);
        $user = $request->user();
        $course = $this->ownedCourse($request, $id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'lesson_id' => ['nullable', 'integer', 'exists:lessons,id'],
            'file' => ['required', 'file', 'mimes:pdf', 'max:3072'],
        ]);

        $file = $request->file('file');
        $path = $file->store('course-documents/' . $id, 'public');

        $document = CourseDocument::create([
            'course_id' => $course->id,
            'lesson_id' => $validated['lesson_id'] ?? null,
            'uploaded_by' => $user->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
        ]);

        try {
            foreach ($course->enrollments()->where('status', 'active')->pluck('user_id') as $studentId) {
                NotificationController::notifyDocumentUploaded($studentId, $course->title, $validated['title'], $course->slug);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $document->load('lesson');

        return $this->ok($this->serializeDocument($document), 'Document uploaded successfully.', 201);
    }

    /**
     * DELETE /api/v1/teacher/courses/{id}/documents/{docId}
     */
    public function deleteDocument(Request $request, int $id, int $docId): JsonResponse
    {
        $this->ensureReady($request);
        $course = $this->ownedCourse($request, $id);

        $doc = CourseDocument::where('course_id', $course->id)->findOrFail($docId);
        Storage::disk('public')->delete($doc->file_path);
        $doc->delete();

        return $this->ok(null, 'Document deleted.');
    }

    /**
     * POST /api/v1/teacher/courses/{id}/sessions/start
     */
    public function startClass(Request $request, int $id): JsonResponse
    {
        $this->ensureReady($request);
        $user = $request->user();
        $course = $this->ownedCourse($request, $id);

        $validated = $request->validate([
            'meet_link' => ['required', 'string', 'max:2048'],
            'lesson_id' => ['nullable', 'integer', 'exists:lessons,id'],
        ]);

        $roomUrl = trim($validated['meet_link']);
        if (! preg_match('~^(?:f|ht)tps?://~i', $roomUrl)) {
            $roomUrl = 'https://' . $roomUrl;
        }

        // End any active sessions first
        ClassSession::where('course_id', $course->id)
            ->where('status', 'active')
            ->update(['status' => 'ended', 'ended_at' => now()]);

        $session = ClassSession::create([
            'course_id' => $course->id,
            'lesson_id' => $validated['lesson_id'] ?? null,
            'started_by' => $user->id,
            'meet_link' => $roomUrl,
            'room_name' => 'Google Meet',
            'status' => 'active',
            'started_at' => now(),
        ]);

        try {
            foreach ($course->enrollments()->where('status', 'active')->pluck('user_id') as $studentId) {
                NotificationController::notifyClassStarted($studentId, $course->title, $roomUrl, $course->slug);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $lesson = $session->lesson_id ? Lesson::find($session->lesson_id) : null;
        $lessonInfo = $lesson ? " (Lesson: {$lesson->title})" : '';

        return $this->ok([
            'session' => $this->serializeSession($session->fresh('lesson')),
        ], "Class started with Google Meet!{$lessonInfo} Students notified.", 201);
    }

    /**
     * POST /api/v1/teacher/courses/{id}/sessions/end
     */
    public function endClass(Request $request, int $id): JsonResponse
    {
        $this->ensureReady($request);
        $user = $request->user();
        $course = $this->ownedCourse($request, $id);

        $validated = $request->validate([
            'attendees_count' => ['nullable', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:300'],
        ]);

        $attendeesCount = is_numeric($validated['attendees_count'] ?? null) ? (int) $validated['attendees_count'] : 0;
        $note = $validated['note'] ?? null;

        $session = ClassSession::where('course_id', $course->id)
            ->where('status', 'active')
            ->first();

        if (! $session) {
            return $this->fail('No active session found.', 404);
        }

        $platformAttendanceCount = SessionAttendance::where('session_id', $session->id)->count();
        $effectiveAttendees = max($attendeesCount, $platformAttendanceCount);
        $hasNoStudents = $effectiveAttendees === 0;

        if ($hasNoStudents && empty($note)) {
            $note = 'Class session ended with no student attendance.';
        }

        $session->update([
            'status' => 'ended',
            'ended_at' => now(),
            'attendees_count' => $effectiveAttendees,
            'is_cancelled' => $hasNoStudents,
            'note' => $note,
        ]);

        if ($hasNoStudents) {
            return $this->ok([
                'session' => $this->serializeSession($session->fresh('lesson')),
                'warning' => true,
                'lesson_completed' => false,
                'completed_count' => 0,
            ], 'Class session ended. No students attended, so the lesson was not marked as completed.');
        }

        try {
            foreach ($course->enrollments()->where('status', 'active')->pluck('user_id') as $sId) {
                NotificationController::notifyClassEnded($sId, $course->title);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $completedCount = 0;
        $lessonInfo = '';

        if ($session->lesson_id) {
            CompletedLesson::firstOrCreate(
                ['user_id' => $user->id, 'lesson_id' => $session->lesson_id],
                ['class_session_id' => $session->id, 'completed_at' => now()]
            );
            $completedCount++;

            $totalLessons = $course->lessons()->count();
            $enrolledStudents = $course->enrollments()->where('status', 'active')->get();
            $lessonIds = $course->lessons()->pluck('id');

            foreach ($enrolledStudents as $studentEnrollment) {
                CompletedLesson::firstOrCreate(
                    ['user_id' => $studentEnrollment->user_id, 'lesson_id' => $session->lesson_id],
                    ['class_session_id' => $session->id, 'completed_at' => now()]
                );
                $completedCount++;

                if ($totalLessons > 0) {
                    $doneCount = CompletedLesson::where('user_id', $studentEnrollment->user_id)
                        ->whereIn('lesson_id', $lessonIds)
                        ->count();
                    $newProgress = (int) round(($doneCount / $totalLessons) * 100);
                    $studentEnrollment->update([
                        'progress_percentage' => $newProgress,
                        'status' => $newProgress >= 100 ? 'completed' : 'active',
                        'completed_at' => $newProgress >= 100 ? now() : null,
                    ]);
                }
            }

            // Log activity for streak (once per day)
            if (! $user->activities()->whereDate('created_at', now()->toDateString())->first()) {
                $lesson = Lesson::find($session->lesson_id);
                $user->activities()->create([
                    'type' => 'lesson_completed',
                    'icon' => 'bi-check-circle-fill',
                    'message' => 'Taught lesson: ' . ($lesson?->title ?? 'Lesson'),
                    'color' => '#22c55e',
                ]);
            }

            $lesson = Lesson::find($session->lesson_id);
            if ($lesson) {
                $lessonInfo = " Lesson '{$lesson->title}' marked as completed for {$completedCount} users.";
            }
        }

        return $this->ok([
            'session' => $this->serializeSession($session->fresh('lesson')),
            'warning' => false,
            'lesson_completed' => $completedCount > 0,
            'completed_count' => $completedCount,
        ], 'Class session ended.' . $lessonInfo);
    }

    /**
     * POST /api/v1/teacher/courses/{id}/sessions/activity
     * Mirrors TeacherDashboardController@updateParticipantActivity.
     */
    public function sessionActivity(Request $request, int $id): JsonResponse
    {
        $this->ensureReady($request);
        $course = $this->ownedCourse($request, $id);

        $validated = $request->validate([
            'session_id' => ['required', 'integer'],
            'count' => ['nullable', 'integer', 'min:0'],
        ]);

        $session = ClassSession::where('course_id', $course->id)->findOrFail($validated['session_id']);
        $session->update([
            'last_participant_at' => now(),
            'participants_count' => max((int) $request->input('count', 1), SessionAttendance::where('session_id', $session->id)->count()),
        ]);

        return $this->ok([
            'session_id' => $session->id,
            'participants_count' => (int) $session->participants_count,
            'last_participant_at' => $session->last_participant_at?->toISOString(),
        ], 'Participant activity updated.');
    }

    /**
     * GET /api/v1/teacher/courses/{id}/sessions/{sessionId}/participants
     */
    public function sessionParticipants(Request $request, int $id, int $sessionId): JsonResponse
    {
        $this->ensureReady($request);
        $course = $this->ownedCourse($request, $id);
        $session = ClassSession::where('course_id', $course->id)->findOrFail($sessionId);

        $attendances = SessionAttendance::with('user')->where('session_id', $session->id)->get();

        return $this->ok([
            'session_id' => $session->id,
            'count' => $attendances->count(),
            'participants' => $attendances->map(fn ($a) => [
                'user_id' => $a->user_id,
                'name' => $a->user?->name,
                'status' => $a->status,
                'joined_at' => $a->joined_at?->toISOString(),
            ])->values(),
        ]);
    }

    /**
     * POST /api/v1/teacher/courses/{id}/sessions/{sessionId}/attendance
     * Mirrors TeacherDashboardController@saveAttendance.
     */
    public function saveAttendance(Request $request, int $id, int $sessionId): JsonResponse
    {
        $this->ensureReady($request);
        $user = $request->user();
        $course = $this->ownedCourse($request, $id);

        $validated = $request->validate([
            'attendance' => ['required', 'array'],
            'attendance.*' => ['in:present,absent,late'],
        ]);

        $session = ClassSession::where('course_id', $course->id)->findOrFail($sessionId);

        foreach ($validated['attendance'] as $userId => $status) {
            if (! in_array($status, ['present', 'absent', 'late'], true)) {
                continue;
            }

            DB::table('session_attendances')->updateOrInsert(
                ['session_id' => $session->id, 'user_id' => $userId],
                ['status' => $status, 'updated_at' => now(), 'created_at' => now()]
            );

            $student = User::where('role', 'student')->find($userId);
            if ($student) {
                // Remove previous attendance points for this session to avoid duplicates
                Point::where('user_id', $student->id)
                    ->where('type', 'like', 'attendance_%')
                    ->where('related_type', ClassSession::class)
                    ->where('related_id', $session->id)
                    ->delete();

                $action = match ($status) {
                    'present' => 'attendance_on_time',
                    'late' => 'attendance_late',
                    'absent' => 'attendance_absent',
                    default => null,
                };

                if ($action) {
                    $reason = match ($status) {
                        'present' => "Present for session #{$session->id}",
                        'late' => "Late for session #{$session->id}",
                        'absent' => "Absent from session #{$session->id}",
                    };

                    ScoreService::award(
                        user: $student,
                        actionName: $action,
                        reason: $reason,
                        courseId: $course->id,
                        createdBy: $user,
                        related: ['type' => ClassSession::class, 'id' => $session->id],
                        notify: false
                    );
                }
            }
        }

        $sessionIds = ClassSession::where('course_id', $course->id)
            ->where('status', 'ended')
            ->pluck('id');

        $enrollments = $course->enrollments()->where('status', 'active')->with('user')->get();

        $summary = $enrollments->map(function ($en) use ($sessionIds) {
            $total = $sessionIds->count();
            $present = DB::table('session_attendances')->whereIn('session_id', $sessionIds)->where('user_id', $en->user_id)->where('status', 'present')->count();
            $late = DB::table('session_attendances')->whereIn('session_id', $sessionIds)->where('user_id', $en->user_id)->where('status', 'late')->count();
            $absent = DB::table('session_attendances')->whereIn('session_id', $sessionIds)->where('user_id', $en->user_id)->where('status', 'absent')->count();
            $rate = $total > 0 ? (int) round((($present + $late) / $total) * 100) : 0;

            return [
                'user_id' => $en->user_id,
                'name' => $en->user?->name,
                'present' => $present,
                'late' => $late,
                'absent' => $absent,
                'total' => $total,
                'rate' => $rate,
            ];
        })->values();

        $overallRate = $summary->count() > 0 ? (int) round($summary->avg('rate')) : 0;
        $riskCount = $summary->where('rate', '<', 60)->count();

        return $this->ok([
            'summary' => $summary,
            'overall_rate' => $overallRate,
            'risk_count' => $riskCount,
        ], 'Attendance saved successfully.');
    }

    // ---- Class notes -------------------------------------------------------

    public function storeNote(Request $request, int $id): JsonResponse
    {
        $this->ensureReady($request);
        $user = $request->user();
        $course = $this->ownedCourse($request, $id);

        $validated = $request->validate([
            'class_date' => ['required', 'date'],
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:3000'],
        ]);

        $note = ClassNote::create([
            'course_id' => $course->id,
            'teacher_id' => $user->id,
            'class_date' => $validated['class_date'],
            'title' => $validated['title'] ?? null,
            'content' => $validated['content'],
        ]);

        try {
            foreach ($course->enrollments()->where('status', 'active')->pluck('user_id') as $studentId) {
                NotificationController::notifyClassNoteAdded($studentId, $course->title, $validated['title'] ?? 'Class note', $course->slug);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $this->ok($this->serializeNote($note), 'Class note saved successfully.', 201);
    }

    public function updateNote(Request $request, int $id, int $noteId): JsonResponse
    {
        $this->ensureReady($request);
        $course = $this->ownedCourse($request, $id);

        $validated = $request->validate([
            'class_date' => ['required', 'date'],
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:3000'],
        ]);

        $note = ClassNote::where('course_id', $course->id)->findOrFail($noteId);
        $note->update([
            'class_date' => $validated['class_date'],
            'title' => $validated['title'] ?? null,
            'content' => $validated['content'],
        ]);

        return $this->ok($this->serializeNote($note), 'Class note updated.');
    }

    public function deleteNote(Request $request, int $id, int $noteId): JsonResponse
    {
        $this->ensureReady($request);
        $course = $this->ownedCourse($request, $id);

        ClassNote::where('course_id', $course->id)->findOrFail($noteId)->delete();

        return $this->ok(null, 'Class note deleted.');
    }

    // ---- Lessons -----------------------------------------------------------

    public function storeLesson(Request $request, int $id): JsonResponse
    {
        $this->ensureReady($request);
        $course = $this->ownedCourse($request, $id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'is_free' => ['nullable', 'boolean'],
        ]);

        $maxOrder = $course->lessons()->max('order') ?? 0;

        $lesson = $course->lessons()->create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'duration_minutes' => $validated['duration_minutes'] ?? null,
            'order' => $maxOrder + 1,
            'is_free' => $request->boolean('is_free'),
        ]);

        return $this->ok($this->serializeLesson($lesson), 'Lesson added successfully.', 201);
    }

    public function updateLesson(Request $request, int $id, int $lessonId): JsonResponse
    {
        $this->ensureReady($request);
        $course = $this->ownedCourse($request, $id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'order' => ['nullable', 'integer', 'min:1'],
            'is_free' => ['nullable', 'boolean'],
        ]);

        $lesson = Lesson::where('course_id', $course->id)->findOrFail($lessonId);
        $lesson->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'duration_minutes' => $validated['duration_minutes'] ?? null,
            'order' => $validated['order'] ?? $lesson->order,
            'is_free' => $request->boolean('is_free'),
        ]);

        return $this->ok($this->serializeLesson($lesson), 'Lesson updated successfully.');
    }

    public function deleteLesson(Request $request, int $id, int $lessonId): JsonResponse
    {
        $this->ensureReady($request);
        $course = $this->ownedCourse($request, $id);

        Lesson::where('course_id', $course->id)->findOrFail($lessonId)->delete();

        return $this->ok(null, 'Lesson deleted successfully.');
    }

    // ---- Students ban / unban ---------------------------------------------

    public function banStudent(Request $request, int $id, int $userId): JsonResponse
    {
        $this->ensureReady($request);
        $teacher = $request->user();
        $course = $this->ownedCourse($request, $id);
        $student = User::findOrFail($userId);

        $enrollment = Enrollment::where('course_id', $course->id)
            ->where('user_id', $student->id)
            ->firstOrFail();

        $enrollment->update(['status' => 'banned']);
        $student->update(['status' => 'banned']);

        $reason = $request->input('reason', 'Access suspended by instructor for policy or academic reasons.');

        try {
            NotificationController::notifyStudentBanned($student->id, $course->title, $teacher->name, $reason);
        } catch (\Throwable $e) {
            report($e);
        }

        if (! empty($student->email)) {
            try {
                Mail::to($student->email)->send(new StudentCourseBanned($student, $course, $teacher, $reason));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $this->ok([
            'enrollment_id' => $enrollment->id,
            'status' => 'banned',
        ], "Student {$student->name} has been banned. An email and notification have been sent.");
    }

    public function unbanStudent(Request $request, int $id, int $userId): JsonResponse
    {
        $this->ensureReady($request);
        $teacher = $request->user();
        $course = $this->ownedCourse($request, $id);
        $student = User::findOrFail($userId);

        $enrollment = Enrollment::where('course_id', $course->id)
            ->where('user_id', $student->id)
            ->firstOrFail();

        $enrollment->update(['status' => 'active']);
        $student->update(['status' => 'active']);

        try {
            NotificationController::notifyStudentUnbanned($student->id, $course->title, $teacher->name);
        } catch (\Throwable $e) {
            report($e);
        }

        if (! empty($student->email)) {
            try {
                Mail::to($student->email)->send(new StudentCourseUnbanned($student, $course, $teacher));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $this->ok([
            'enrollment_id' => $enrollment->id,
            'status' => 'active',
        ], "Student {$student->name} has been reinstated to this course.");
    }

    // ---- Points / scoring --------------------------------------------------

    /**
     * GET /api/v1/teacher/courses/{id}/points
     */
    public function points(Request $request, int $id): JsonResponse
    {
        $this->ensureReady($request);
        $user = $request->user();
        $course = $this->ownedCourse($request, $id);

        $enrollments = $course->enrollments()
            ->where('status', '!=', 'banned')
            ->with('user')
            ->get();

        $studentIds = $enrollments->pluck('user_id');

        $perPage = min(max((int) $request->get('per_page', 50), 1), 100);
        $points = Point::with(['creator', 'user'])
            ->whereIn('user_id', $studentIds)
            ->where(function ($q) use ($course) {
                $q->where('course_id', $course->id)->orWhereNull('course_id');
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        $students = $enrollments->map(function (Enrollment $en) use ($course) {
            $student = $en->user;
            if (! $student) {
                return null;
            }

            return [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'avatar_url' => $this->avatarUrl($student),
                'total_score' => $student->totalScore(),
                'earned_points' => $student->earnedPoints(),
                'deducted_points' => $student->deductedPoints(),
                'rank' => $student->leaderboardRank($course->id),
                'progress_percentage' => (int) ($en->progress_percentage ?? 0),
            ];
        })->filter()->sortBy('name')->values();

        $rules = ScoringRule::active()->orderBy('label')->get()->map(fn (ScoringRule $r) => [
            'id' => $r->id,
            'action_name' => $r->action_name,
            'label' => $r->label,
            'type' => $r->type,
            'default_score' => (int) $r->default_score,
            'description' => $r->description,
        ])->values();

        return $this->ok([
            'course' => $this->courseSummary($course),
            'students' => $students,
            'points' => $points->getCollection()->map(fn (Point $p) => $this->serializePoint($p))->values(),
            'meta' => [
                'current_page' => $points->currentPage(),
                'last_page' => $points->lastPage(),
                'per_page' => $points->perPage(),
                'total' => $points->total(),
            ],
            'rules' => $rules,
        ]);
    }

    /**
     * POST /api/v1/teacher/courses/{id}/points
     */
    public function storePoints(Request $request, int $id): JsonResponse
    {
        $this->ensureReady($request);
        $user = $request->user();
        $course = $this->ownedCourse($request, $id);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'amount' => ['required', 'integer', 'not_in:0'],
            'reason' => ['required', 'string', 'max:500'],
            'type' => ['nullable', 'string', 'max:50'],
        ]);

        $student = User::where('role', 'student')->findOrFail($validated['user_id']);

        // Ensure student is enrolled in this course (and not banned)
        $course->enrollments()
            ->where('user_id', $student->id)
            ->where('status', '!=', 'banned')
            ->firstOrFail();

        $point = ScoreService::adjust(
            user: $student,
            amount: (int) $validated['amount'],
            type: $validated['type'] ?? 'manual',
            reason: $validated['reason'],
            courseId: $course->id,
            createdBy: $user,
            notify: true
        );

        $fresh = $student->fresh();
        $point->load(['creator', 'user']);

        return $this->ok([
            'point' => $this->serializePoint($point),
            'new_score' => $fresh->totalScore(),
            'new_total' => $fresh->totalScore(),
            'earned_points' => $fresh->earnedPoints(),
            'deducted_points' => $fresh->deductedPoints(),
        ], "Points updated for {$student->name}.", 201);
    }

    /**
     * GET /api/v1/teacher/courses/{id}/points/students/{userId}
     */
    public function studentPointsHistory(Request $request, int $id, int $userId): JsonResponse
    {
        $this->ensureReady($request);
        $course = $this->ownedCourse($request, $id);

        $course->enrollments()
            ->where('user_id', $userId)
            ->where('status', '!=', 'banned')
            ->firstOrFail();

        $student = User::with('studentProfile')->findOrFail($userId);

        $perPage = min(max((int) $request->get('per_page', 50), 1), 100);
        $history = Point::with(['creator', 'course'])
            ->where('user_id', $student->id)
            ->where(function ($q) use ($course) {
                $q->where('course_id', $course->id)->orWhereNull('course_id');
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return $this->ok([
            'course' => $this->courseSummary($course),
            'student' => array_merge($this->studentBrief($student) ?? [], [
                'name' => $student->name,
                'total_score' => $student->totalScore(),
                'earned_points' => $student->earnedPoints(),
                'deducted_points' => $student->deductedPoints(),
                'rank' => $student->leaderboardRank(),
            ]),
            'history' => $history->getCollection()->map(fn (Point $p) => array_merge(
                $this->serializePoint($p),
                ['course_title' => $p->course?->title]
            ))->values(),
            'meta' => [
                'current_page' => $history->currentPage(),
                'last_page' => $history->lastPage(),
                'per_page' => $history->perPage(),
                'total' => $history->total(),
            ],
        ]);
    }

    // ---- Course chat -------------------------------------------------------

    public function chatIndex(Request $request, int $id): JsonResponse
    {
        $this->ensureReady($request);
        $course = $this->ownedCourse($request, $id);

        $messages = CourseMessage::with('user:id,name,avatar,role')
            ->where('course_id', $course->id)
            ->latest('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values()
            ->map(fn (CourseMessage $m) => $this->serializeMessage($m, (int) $request->user()->id))
            ->values();

        return $this->ok($messages);
    }

    public function chatStore(Request $request, int $id): JsonResponse
    {
        $this->ensureReady($request);
        $user = $request->user();
        $course = $this->ownedCourse($request, $id);

        $validated = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $message = CourseMessage::create([
            'course_id' => $course->id,
            'user_id' => $user->id,
            'body' => trim($validated['body']),
        ])->load('user:id,name,avatar,role');

        return $this->ok($this->serializeMessage($message, (int) $user->id), 'Message sent.', 201);
    }

    public function chatDestroy(Request $request, int $id, int $messageId): JsonResponse
    {
        $this->ensureReady($request);
        $course = $this->ownedCourse($request, $id);

        $message = CourseMessage::where('course_id', $course->id)
            ->where('id', $messageId)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $message->delete();

        return $this->ok(null, 'Message deleted.');
    }

    public function chatTogglePin(Request $request, int $id, int $messageId): JsonResponse
    {
        $this->ensureReady($request);
        $user = $request->user();
        $course = $this->ownedCourse($request, $id);

        $message = CourseMessage::where('course_id', $course->id)->findOrFail($messageId);
        $message->is_pinned = ! $message->is_pinned;
        $message->save();
        $message->load('user:id,name,avatar,role');

        return $this->ok($this->serializeMessage($message, (int) $user->id), $message->is_pinned ? 'Message pinned.' : 'Message unpinned.');
    }

    private function serializeMessage(CourseMessage $message, int $currentUserId): array
    {
        $avatar = $message->user?->avatar;

        return [
            'id' => $message->id,
            'body' => $message->body,
            'is_pinned' => (bool) $message->is_pinned,
            'is_edited' => (bool) $message->is_edited,
            'created_at' => $message->created_at?->toIso8601String(),
            'updated_at' => $message->updated_at?->toIso8601String(),
            'is_mine' => (int) $message->user_id === $currentUserId,
            'user' => [
                'id' => $message->user_id,
                'name' => $message->user?->name ?? 'User',
                'avatar' => $avatar
                    ? (str_starts_with($avatar, 'http') ? $avatar : asset('storage/' . ltrim($avatar, '/')))
                    : 'https://ui-avatars.com/api/?name=' . urlencode($message->user?->name ?? 'User') . '&size=100&background=1f8fff&color=fff',
                'role' => $message->user?->role,
            ],
        ];
    }

    // ---- Serializers -------------------------------------------------------

    private function serializeSession(ClassSession $session): array
    {
        return [
            'id' => $session->id,
            'course_id' => $session->course_id,
            'lesson_id' => $session->lesson_id,
            'meet_link' => $session->meet_link,
            'room_name' => $session->room_name,
            'status' => $session->status,
            'started_at' => $session->started_at?->toISOString(),
            'started_time' => $session->started_at?->format('H:i'),
            'ended_at' => $session->ended_at?->toISOString(),
            'attendees_count' => (int) ($session->attendees_count ?? 0),
            'is_cancelled' => (bool) $session->is_cancelled,
            'note' => $session->note,
            'duration' => $session->duration,
            'current_duration' => $session->current_duration,
        ];
    }

    private function serializeDocument(CourseDocument $doc): array
    {
        $url = $doc->file_path
            ? (str_starts_with($doc->file_path, 'http') ? $doc->file_path : Storage::disk('public')->url($doc->file_path))
            : null;

        return [
            'id' => $doc->id,
            'course_id' => $doc->course_id,
            'lesson_id' => $doc->lesson_id,
            'lesson_title' => $doc->lesson?->title,
            'title' => $doc->title,
            'description' => $doc->description,
            'file_name' => $doc->file_name,
            'file_path' => $doc->file_path,
            'file_url' => $url,
            'file_size' => $doc->file_size,
            'file_size_formatted' => $doc->file_size_formatted,
            'created_at' => $doc->created_at?->toISOString(),
        ];
    }

    private function serializeNote(ClassNote $note): array
    {
        return [
            'id' => $note->id,
            'class_date' => $note->class_date?->format('Y-m-d'),
            'title' => $note->title,
            'content' => $note->content,
            'created_at' => $note->created_at?->toISOString(),
        ];
    }

    private function serializeLesson(Lesson $lesson): array
    {
        return [
            'id' => $lesson->id,
            'course_id' => $lesson->course_id,
            'title' => $lesson->title,
            'description' => $lesson->description,
            'duration_minutes' => $lesson->duration_minutes,
            'order' => $lesson->order,
            'is_free' => (bool) $lesson->is_free,
        ];
    }

    private function serializePoint(Point $point): array
    {
        return [
            'id' => $point->id,
            'user_id' => $point->user_id,
            'student_name' => $point->user?->name,
            'course_id' => $point->course_id,
            'amount' => (int) $point->amount,
            'reason' => $point->reason,
            'type' => $point->type ?? 'manual',
            'created_by' => $point->creator?->name,
            'created_by_id' => $point->created_by,
            'created_at' => $point->created_at?->toISOString(),
            'date' => $point->created_at?->format('M d, Y - H:i'),
            'relative_date' => $point->created_at?->diffForHumans(),
        ];
    }
}
