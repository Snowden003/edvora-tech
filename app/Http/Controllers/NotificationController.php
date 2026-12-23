<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        
        $notifications = Notification::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $unreadCount = Notification::where('user_id', $user->id)
            ->unread()
            ->count();

        // Students and teachers both use the Inertia notification center so the
        // dashboard sidebar/topbar stay identical during direct visits and SPA navigation.
        if (in_array($user->role, ['student', 'teacher'], true) || $request->header('X-Inertia')) {
            $formattedNotifications = [
                'data' => collect($notifications->items())->map(function ($n) use ($user) {
                    $data = is_array($n->data) ? $n->data : json_decode($n->data ?? '[]', true);
                    $actionUrl = null;
                    $actionText = 'مشاهده';

                    if ($n->type === Notification::TYPE_CLASS_STARTED) {
                        $actionUrl = !empty($data['course_slug'])
                            ? route('student.courses.sessions.join', $data['course_slug'])
                            : ($data['meet_link'] ?? $data['room_url'] ?? null);
                        $actionText = 'ورود به جلسه آنلاین';
                    } elseif ($n->type === Notification::TYPE_ENROLLMENT_REQUEST) {
                        $actionUrl = route('teacher.enrollment-requests') . '?tab=requests';
                        $actionText = 'بررسی درخواست';
                    } elseif ($n->type === Notification::TYPE_STUDENT_ENROLLED) {
                        $actionUrl = route('teacher.enrollment-requests') . '?tab=enrolled';
                        $actionText = 'مشاهده شاگردان';
                    } elseif ($n->type === Notification::TYPE_ENROLLMENT_APPROVED && !empty($data['course_slug'])) {
                        $actionUrl = route('student.courses.learn', $data['course_slug']);
                        $actionText = 'ورود به صنف';
                    } elseif ($n->type === Notification::TYPE_EXAM_PUBLISHED) {
                        $actionUrl = route('student.exams.index');
                        $actionText = 'شرکت در آزمون';
                    } elseif (!empty($data['course_slug'])) {
                        $actionUrl = route('student.courses.learn', $data['course_slug']);
                        $actionText = 'باز کردن دوره';
                    }

                    return [
                        'id'          => $n->id,
                        'type'        => $n->type,
                        'title'       => $n->display_title,
                        'message'     => $n->display_message,
                        'icon'        => $n->icon,
                        'type_label'  => $n->type_label,
                        'data'        => $data,
                        'action_url'  => $actionUrl,
                        'action_text' => $actionText,
                        'is_read'     => (bool) $n->is_read,
                        'created_at'  => $n->created_at ? $n->created_at->toISOString() : now()->toISOString(),
                        'time_ago'    => $n->created_at ? $n->created_at->copy()->locale('fa')->diffForHumans() : 'همین حالا',
                    ];
                }),
                'links' => $notifications->linkCollection()->toArray(),
            ];

            return \Inertia\Inertia::render('Student/Notifications', [
                'notifications' => $formattedNotifications,
                'unreadCount'   => $unreadCount,
            ]);
        }

        return redirect()->route('admin.dashboard');
    }

    public function markAsRead(Notification $notification)
    {
        if ($notification->user_id !== Auth::id()) {
            abort(403);
        }

        $notification->markAsRead();

        return response()->json(['success' => true]);
    }

    public function markAllAsRead()
    {
        Notification::where('user_id', Auth::id())
            ->unread()
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return response()->json(['success' => true]);
    }

    public function unreadCount()
    {
        $count = Notification::where('user_id', Auth::id())
            ->unread()
            ->count();

        return response()->json(['count' => $count]);
    }

    // Check for new notifications since timestamp (for real-time polling)
    public function checkNew(Request $request)
    {
        return $this->liveCheck($request);
    }

    /**
     * Unified real-time polling endpoint for all authenticated users (students & teachers).
     * Returns:
     * - unread_count
     * - notifications (recent unread with rich actionable URLs & icons)
     * - active_class (for students: currently live Google Meet session if any)
     */
    public function liveCheck(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['unread_count' => 0, 'notifications' => [], 'active_class' => null]);
        }

        $since = $request->query('since');

        $unreadCount = Notification::where('user_id', $user->id)
            ->unread()
            ->count();

        $query = Notification::where('user_id', $user->id)
            ->unread()
            ->orderBy('created_at', 'desc');

        if ($since) {
            $query->where('created_at', '>', $since);
        }

        $notifications = $query->limit(10)->get()->map(function ($n) use ($user) {
            $data = is_array($n->data) ? $n->data : json_decode($n->data ?? '[]', true);
            $actionUrl = null;
            $actionText = 'مشاهده';

            if ($n->type === Notification::TYPE_CLASS_STARTED) {
                $actionUrl = !empty($data['course_slug'])
                    ? route('student.courses.sessions.join', $data['course_slug'])
                    : ($data['meet_link'] ?? $data['room_url'] ?? null);
                $actionText = 'ورود به جلسه آنلاین';
            } elseif ($n->type === Notification::TYPE_ENROLLMENT_REQUEST) {
                $actionUrl = route('teacher.enrollment-requests') . '?tab=requests';
                $actionText = 'بررسی درخواست';
            } elseif ($n->type === Notification::TYPE_STUDENT_ENROLLED) {
                $actionUrl = route('teacher.enrollment-requests') . '?tab=enrolled';
                $actionText = 'مشاهده شاگردان';
            } elseif ($n->type === Notification::TYPE_ENROLLMENT_APPROVED && !empty($data['course_slug'])) {
                $actionUrl = route('student.courses.learn', $data['course_slug']);
                $actionText = 'ورود به صنف';
            } elseif ($n->type === Notification::TYPE_EXAM_PUBLISHED) {
                $actionUrl = route('student.exams.index');
                $actionText = 'شرکت در آزمون';
            } elseif (!empty($data['course_slug'])) {
                $actionUrl = route('student.courses.learn', $data['course_slug']);
                $actionText = 'باز کردن دوره';
            }

            return [
                'id'          => $n->id,
                'type'        => $n->type,
                'title'       => $n->display_title,
                'message'     => $n->display_message,
                'icon'        => $n->icon,
                'type_label'  => $n->type_label,
                'data'        => $data,
                'action_url'  => $actionUrl,
                'action_text' => $actionText,
                'is_read'     => (bool) $n->is_read,
                'created_at'  => $n->created_at ? $n->created_at->toISOString() : now()->toISOString(),
                'time_ago'    => $n->created_at ? $n->created_at->copy()->locale('fa')->diffForHumans() : 'همین حالا',
            ];
        });

        // Check if user is a student with an active class session currently running
        $activeClass = null;
        if ($user->role === 'student') {
            // Clean up any abandoned sessions older than 3 minutes without attendees
            \App\Models\ClassSession::checkAndCloseExpiredSessions();

            $enrolledCourseIds = $user->enrollments()
                ->where('status', 'active')
                ->pluck('course_id');

            $activeSession = \App\Models\ClassSession::whereIn('course_id', $enrolledCourseIds)
                ->where('status', 'active')
                ->with('course')
                ->latest('started_at')
                ->first();

            if ($activeSession && $activeSession->course) {
                $activeClass = [
                    'session_id'   => $activeSession->id,
                    'course_id'    => $activeSession->course_id,
                    'course_title' => $activeSession->course->title,
                    'course_slug'  => $activeSession->course->slug,
                    'meet_link'    => $activeSession->meet_link,
                    'join_url'     => route('student.courses.sessions.join', $activeSession->course->slug),
                    'started_at'   => $activeSession->started_at ? $activeSession->started_at->toISOString() : null,
                ];
            }
        }

        return response()->json([
            'unread_count'  => $unreadCount,
            'notifications' => $notifications,
            'active_class'  => $activeClass,
            'timestamp'     => now()->toISOString(),
        ]);
    }

    public function destroy(Notification $notification)
    {
        if ($notification->user_id !== Auth::id()) {
            abort(403);
        }

        $notification->delete();

        return response()->json(['success' => true]);
    }

    public function destroyAll()
    {
        Notification::where('user_id', Auth::id())->delete();

        return response()->json(['success' => true]);
    }

    // Helper methods to create different types of notifications
    public static function createCourseReminder($userId, $courseId, $courseTitle, $startTime)
    {
        return Notification::create([
            'user_id' => $userId,
            'type' => Notification::TYPE_COURSE_REMINDER,
            'title' => 'یادآوری آغاز کلاس',
            'message' => "کلاس «{$courseTitle}» ساعت {$startTime->format('H:i')} (۱۰ دقیقه دیگر) آغاز می‌شود.",
            'data' => [
                'course_id' => $courseId,
                'start_time' => $startTime->toISOString(),
            ],
        ]);
    }

    public static function createAdminMessage($userId, $title, $message)
    {
        return Notification::create([
            'user_id' => $userId,
            'type' => Notification::TYPE_ADMIN_MESSAGE,
            'title' => $title,
            'message' => $message,
            'data' => [],
        ]);
    }

    public static function createStudentMessage($userId, $studentName, $message, $courseId = null)
    {
        return Notification::create([
            'user_id' => $userId,
            'type' => Notification::TYPE_STUDENT_MESSAGE,
            'title' => "پیام جدید از {$studentName}",
            'message' => $message,
            'data' => [
                'student_name' => $studentName,
                'course_id' => $courseId,
            ],
        ]);
    }

    public static function createMeetingStatus($userId, $meetingTitle, $status, $meetingId = null)
    {
        $statusText = match($status) {
            'started' => 'آغاز شد',
            'ended' => 'پایان یافت',
            'cancelled' => 'لغو شد',
            default => 'status updated',
        };

        return Notification::create([
            'user_id' => $userId,
            'type' => Notification::TYPE_MEETING_STATUS,
            'title' => 'به‌روزرسانی جلسه',
            'message' => "جلسه «{$meetingTitle}» {$statusText}.",
            'data' => [
                'meeting_id' => $meetingId,
                'status' => $status,
            ],
        ]);
    }

    public static function notifyExamPublished($userId, $courseTitle, $quizTitle, $quizId, $courseSlug)
    {
        return Notification::create([
            'user_id' => $userId,
            'type' => Notification::TYPE_EXAM_PUBLISHED,
            'title' => 'آزمون جدید منتشر شد',
            'message' => "آزمون جدید «{$quizTitle}» در دوره «{$courseTitle}» منتشر شد.",
            'data' => [
                'quiz_id' => $quizId,
                'course_slug' => $courseSlug,
            ],
        ]);
    }

    public static function notifyClassStarted($userId, $courseTitle, $meetLink, $courseSlug)
    {
        return Notification::create([
            'user_id' => $userId,
            'type' => Notification::TYPE_CLASS_STARTED,
            'title' => 'کلاس آغاز شد',
            'message' => "کلاس «{$courseTitle}» آغاز شد. همین حالا بپیوندید!",
            'data' => [
                'course_slug' => $courseSlug,
                'meet_link' => $meetLink,
                'room_url' => $meetLink,
            ],
        ]);
    }

    public static function notifyDocumentUploaded($userId, $courseTitle, $docTitle, $courseSlug)
    {
        return Notification::create([
            'user_id' => $userId,
            'type' => Notification::TYPE_DOCUMENT_UPLOADED,
            'title' => 'سند جدید آپلود شد',
            'message' => "فایل جدید «{$docTitle}» در دوره «{$courseTitle}» آپلود شد.",
            'data' => [
                'course_slug' => $courseSlug,
            ],
        ]);
    }

    public static function notifyClassNoteAdded($userId, $courseTitle, $noteTitle, $courseSlug)
    {
        return Notification::create([
            'user_id' => $userId,
            'type' => Notification::TYPE_CLASS_NOTE_ADDED,
            'title' => 'یادداشت جدید کلاس',
            'message' => "یادداشت جدید" . ($noteTitle ? " «{$noteTitle}»" : "") . " در دوره «{$courseTitle}» اضافه شد.",
            'data' => [
                'course_slug' => $courseSlug,
            ],
        ]);
    }

    public static function notifyClassEnded($userId, $courseTitle)
    {
        return Notification::create([
            'user_id' => $userId,
            'type'    => Notification::TYPE_CLASS_ENDED,
            'title'   => 'کلاس پایان یافت',
            'message' => "کلاس آنلاین دوره «{$courseTitle}» پایان یافت.",
            'data'    => [
                'course_title' => $courseTitle,
            ],
        ]);
    }

    public static function notifyEnrollmentApproved($studentId, $courseTitle, $courseSlug)
    {
        return Notification::create([
            'user_id' => $studentId,
            'type'    => Notification::TYPE_ENROLLMENT_APPROVED,
            'title'   => 'ثبت‌نام شما تأیید شد! 🎉',
            'message' => "ثبت‌نام شما در دوره «{$courseTitle}» تأیید شد! اکنون به همه درس‌ها و کلاس‌های آنلاین دسترسی دارید.",
            'data'    => [
                'course_title' => $courseTitle,
                'course_slug'  => $courseSlug,
            ],
        ]);
    }

    public static function notifyEnrollmentRejected($studentId, $courseTitle, $reason = null)
    {
        $message = "Your enrollment request for '{$courseTitle}' was not approved.";
        if ($reason) {
            $message .= " Reason: {$reason}";
        }

        return Notification::create([
            'user_id' => $studentId,
            'type'    => Notification::TYPE_ENROLLMENT_REJECTED,
            'title'   => 'به‌روزرسانی ثبت‌نام',
            'message' => $message,
            'data'    => [
                'course_title' => $courseTitle,
                'reason'       => $reason,
            ],
        ]);
    }

    public static function notifyStudentBanned($studentId, $courseTitle, $teacherName, $reason = null)
    {
        $message = "You have been suspended from '{$courseTitle}' by Instructor {$teacherName}.";
        if ($reason) {
            $message .= " Reason: {$reason}";
        }

        return Notification::create([
            'user_id' => $studentId,
            'type'    => Notification::TYPE_STUDENT_BANNED,
            'title'   => 'دسترسی به دوره معلق شد 🚫',
            'message' => $message,
            'data'    => [
                'course_title' => $courseTitle,
                'teacher_name' => $teacherName,
                'reason'       => $reason,
            ],
        ]);
    }

    public static function notifyStudentUnbanned($studentId, $courseTitle, $teacherName)
    {
        return Notification::create([
            'user_id' => $studentId,
            'type'    => Notification::TYPE_STUDENT_UNBANNED,
            'title'   => 'دسترسی به دوره بازگردانده شد ✅',
            'message' => "دسترسی شما به دوره «{$courseTitle}» توسط استاد {$teacherName} بازگردانده شد. می‌توانید یادگیری را ادامه دهید!",
            'data'    => [
                'course_title' => $courseTitle,
                'teacher_name' => $teacherName,
            ],
        ]);
    }

    public static function notifyStudentEnrolled($teacherId, $studentName, $courseTitle, $courseId)
    {
        return Notification::create([
            'user_id' => $teacherId,
            'type'    => Notification::TYPE_STUDENT_ENROLLED,
            'title'   => 'ثبت‌نام شاگرد جدید 🎓',
            'message' => "{$studentName} در دوره «{$courseTitle}» ثبت‌نام کرد.",
            'data'    => [
                'course_id'    => $courseId,
                'course_title' => $courseTitle,
                'student_name' => $studentName,
            ],
        ]);
    }

    public static function notifyEnrollmentRequest($teacherId, $studentName, $courseTitle, $courseId)
    {
        return Notification::create([
            'user_id' => $teacherId,
            'type'    => Notification::TYPE_ENROLLMENT_REQUEST,
            'title'   => 'درخواست ثبت‌نام جدید',
            'message' => "{$studentName} درخواست ثبت‌نام در دوره «{$courseTitle}» را داد.",
            'data'    => [
                'course_id' => $courseId,
            ],
        ]);
    }
}
