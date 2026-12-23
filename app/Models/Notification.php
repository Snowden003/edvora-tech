<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'title',
        'message',
        'data',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'data' => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function markAsRead()
    {
        $this->update([
            'is_read' => true,
            'read_at' => now(),
        ]);
    }

    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    // Notification types constants
    const TYPE_COURSE_REMINDER = 'course_reminder';
    const TYPE_ADMIN_MESSAGE = 'admin_message';
    const TYPE_STUDENT_MESSAGE = 'student_message';
    const TYPE_MEETING_STATUS = 'meeting_status';
    const TYPE_EXAM_PUBLISHED = 'exam_published';
    const TYPE_CLASS_STARTED = 'class_started';
    const TYPE_CLASS_ENDED = 'class_ended';
    const TYPE_DOCUMENT_UPLOADED = 'document_uploaded';
    const TYPE_CLASS_NOTE_ADDED = 'class_note_added';
    const TYPE_ENROLLMENT_REQUEST = 'enrollment_request';
    const TYPE_ENROLLMENT_APPROVED = 'enrollment_approved';
    const TYPE_ENROLLMENT_REJECTED = 'enrollment_rejected';
    const TYPE_STUDENT_ENROLLED = 'student_enrolled';
    const TYPE_POINTS_EARNED = 'points_earned';
    const TYPE_POINTS_DEDUCTED = 'points_deducted';
    const TYPE_STUDENT_BANNED = 'student_banned';
    const TYPE_STUDENT_UNBANNED = 'student_unbanned';

    public function getIconAttribute()
    {
        return match($this->type) {
            self::TYPE_COURSE_REMINDER => 'bi bi-calendar-event-fill text-primary',
            self::TYPE_ADMIN_MESSAGE => 'bi bi-shield-fill-check text-warning',
            self::TYPE_STUDENT_MESSAGE => 'bi bi-person-fill text-info',
            self::TYPE_MEETING_STATUS => 'bi bi-camera-video-fill text-success',
            self::TYPE_EXAM_PUBLISHED => 'bi bi-pencil-square text-danger',
            self::TYPE_CLASS_STARTED => 'bi bi-camera-video-fill text-success',
            self::TYPE_CLASS_ENDED => 'bi bi-stop-circle-fill text-secondary',
            self::TYPE_DOCUMENT_UPLOADED => 'bi bi-file-earmark-arrow-down-fill text-primary',
            self::TYPE_CLASS_NOTE_ADDED => 'bi bi-sticky-fill text-info',
            self::TYPE_ENROLLMENT_REQUEST => 'bi bi-person-plus-fill text-success',
            self::TYPE_ENROLLMENT_APPROVED => 'bi bi-check-circle-fill text-success',
            self::TYPE_ENROLLMENT_REJECTED => 'bi bi-x-circle-fill text-danger',
            self::TYPE_STUDENT_ENROLLED => 'bi bi-person-check-fill text-primary',
            self::TYPE_POINTS_EARNED => 'bi bi-plus-circle-fill text-success',
            self::TYPE_POINTS_DEDUCTED => 'bi bi-dash-circle-fill text-danger',
            self::TYPE_STUDENT_BANNED => 'bi bi-slash-circle-fill text-danger',
            self::TYPE_STUDENT_UNBANNED => 'bi bi-check-circle-fill text-success',
            default => 'bi bi-bell-fill text-secondary',
        };
    }

    public function getTypeLabelAttribute()
    {
        return match($this->type) {
            self::TYPE_COURSE_REMINDER => 'یادآوری دوره',
            self::TYPE_ADMIN_MESSAGE => 'پیام مدیر',
            self::TYPE_STUDENT_MESSAGE => 'پیام شاگرد',
            self::TYPE_MEETING_STATUS => 'به‌روزرسانی جلسه',
            self::TYPE_EXAM_PUBLISHED => 'آزمون جدید',
            self::TYPE_CLASS_STARTED => 'آغاز کلاس',
            self::TYPE_CLASS_ENDED => 'پایان کلاس',
            self::TYPE_DOCUMENT_UPLOADED => 'سند جدید',
            self::TYPE_CLASS_NOTE_ADDED => 'یادداشت جدید کلاس',
            self::TYPE_ENROLLMENT_REQUEST => 'درخواست ثبت‌نام',
            self::TYPE_ENROLLMENT_APPROVED => 'تأیید ثبت‌نام',
            self::TYPE_ENROLLMENT_REJECTED => 'رد ثبت‌نام',
            self::TYPE_STUDENT_ENROLLED => 'ثبت‌نام شاگرد جدید',
            self::TYPE_POINTS_EARNED => 'امتیاز کسب‌شده',
            self::TYPE_POINTS_DEDUCTED => 'امتیاز کسرشده',
            self::TYPE_STUDENT_BANNED => 'مسدود شدن شاگرد',
            self::TYPE_STUDENT_UNBANNED => 'رفع مسدودی شاگرد',
            default => 'اعلان',
        };
    }

    /**
     * Persian title for display. Older rows were stored with English templates,
     * so known titles are mapped to Persian without touching stored data.
     */
    public function getDisplayTitleAttribute(): string
    {
        $title = (string) $this->title;

        $map = [
            'Class Started' => 'کلاس آغاز شد',
            'New Student Enrolled 🎓' => 'ثبت‌نام شاگرد جدید 🎓',
            'Points Earned' => 'امتیاز کسب شد',
            'Points Deducted' => 'امتیاز کسر شد',
            'New Enrollment Request' => 'درخواست ثبت‌نام جدید',
            'Enrollment Approved! 🎉' => 'ثبت‌نام شما تأیید شد! 🎉',
            'Enrollment Update' => 'به‌روزرسانی ثبت‌نام',
            'Course Access Suspended 🚫' => 'دسترسی به دوره معلق شد 🚫',
            'Course Access Reinstated ✅' => 'دسترسی به دوره بازگردانده شد ✅',
            'Class Starting Soon' => 'کلاس به‌زودی آغاز می‌شود',
            'Meeting Update' => 'به‌روزرسانی جلسه',
            'New Exam Available' => 'آزمون جدید منتشر شد',
            'Class Ended' => 'کلاس پایان یافت',
            'New Document Uploaded' => 'سند جدید آپلود شد',
            'New Class Note' => 'یادداشت جدید کلاس',
        ];

        if (str_starts_with($title, 'New message from ')) {
            return 'پیام جدید از ' . mb_substr($title, mb_strlen('New message from '));
        }

        return $map[$title] ?? $title;
    }

    /**
     * Persian message for display, rebuilt from the stored template when the
     * original row was written in English. Unknown/custom messages pass through.
     */
    public function getDisplayMessageAttribute(): string
    {
        $message = (string) $this->message;

        if (preg_match("/^Your class for '(.*)' has started\. Join now!$/u", $message, $m)) {
            return 'کلاس «' . $m[1] . '» آغاز شد. همین حالا بپیوندید!';
        }
 
        if (preg_match("/^(.*) has enrolled in your course '(.*)'\.$/u", $message, $m)) {
            return $m[1] . ' در دوره «' . $m[2] . '» ثبت‌نام کرد.';
        }
 
        if (preg_match('/^([+-]?\d+) points: (.*)$/u', $message, $m)) {
            return $m[1] . ' امتیاز: ' . $m[2];
        }

        return $message;
    }
}
