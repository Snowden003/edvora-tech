<?php

namespace App\Support;

use App\Models\Course;
use Carbon\Carbon;

/**
 * Shared localization helpers for public Blade pages (Home, Courses, Books, Teachers).
 */
class PublicLocalization
{
    public static function isRtl(): bool
    {
        return app()->getLocale() === 'fa';
    }

    public static function levelLabel(?string $level): string
    {
        $normalized = strtolower(trim((string) $level));
        $key = match ($normalized) {
            'beginner' => 'public.level_beginner',
            'intermediate' => 'public.level_intermediate',
            'advanced' => 'public.level_advanced',
            'self-paced', 'self_paced' => 'public.level_self_paced',
            default => null,
        };

        if ($key !== null) {
            return __($key);
        }

        return $level !== null && $level !== '' ? ucfirst($level) : __('public.level_self_paced');
    }

    public static function categoryName(?string $name, ?string $fallback = null): string
    {
        $raw = trim((string) $name);
        if ($raw === '') {
            return $fallback ?? __('public.general');
        }

        if (! self::isRtl()) {
            return $raw;
        }

        $map = [
            'general' => 'عمومی',
            'technology' => 'تکنالوژی',
            'programming' => 'برنامه‌نویسی',
            'web development' => 'انکشاف وب',
            'mobile development' => 'انکشاف موبایل',
            'artificial intelligence' => 'هوش مصنوعی',
            'ai' => 'هوش مصنوعی',
            'data science' => 'علم داده',
            'cyber security' => 'امنیت سایبری',
            'cybersecurity' => 'امنیت سایبری',
            'ui/ux design' => 'طراحی UI/UX',
            'design' => 'طراحی و گرافیک',
            'graphic design' => 'طراحی گرافیک',
            'computer science' => 'علوم کمپیوتر',
            'computer basics' => 'مبانی کمپیوتر',
            'office' => 'برنامه‌های آفیس',
            'microsoft office' => 'مایکروسافت آفیس',
            'database' => 'دیتابیس',
            'networking' => 'شبکه',
            'english' => 'زبان انگلیسی',
            'languages' => 'زبان‌ها',
            'mathematics' => 'ریاضیات',
            'math' => 'ریاضیات',
            'business' => 'تجارت و کارآفرینی',
            'career skills' => 'مهارت‌های مسلکی',
            'freelancing' => 'فریلنسری',
            'software engineering' => 'انجنیری نرم‌افزار',
            'python' => 'پایتون',
        ];

        return $map[strtolower($raw)] ?? $raw;
    }

    public static function translateSetting(?string $value, string $key): string
    {
        $raw = (string) ($value ?? '');
        if (! self::isRtl()) {
            return $raw;
        }

        $knownDefaults = [
            'company_name' => ['Edvora Tech' => 'ادوُرا تِک'],
            'company_tagline' => [
                'Empowering learners worldwide with quality education and innovative teaching methods.' => __('public.footer_default_tagline'),
            ],
            'footer_newsletter_text' => [
                'Get the latest updates on courses, events, and educational content.' => __('public.footer_default_newsletter'),
            ],
            'footer_copyright' => [
                'Edvora Tech. All rights reserved.' => __('public.footer_default_copyright'),
            ],
            'foundation_impact_1_label' => [
                'Course & Curriculum' => __('public.foundation_impact_1_label'),
            ],
            'foundation_impact_1_value' => [
                '100% Free' => __('public.foundation_impact_1_value'),
            ],
            'foundation_impact_2_label' => [
                'Servers & Platform Infra' => __('public.foundation_impact_2_label'),
            ],
            'foundation_impact_2_value' => [
                'Funded by Donors' => __('public.foundation_impact_2_value'),
            ],
            'foundation_quote' => [
                'Empowering one woman with education transforms an entire community.' => __('public.foundation_default_quote'),
            ],
        ];

        return $knownDefaults[$key][$raw] ?? $raw;
    }

    public static function formatDate(Carbon $date, string $format = 'M d, Y'): string
    {
        if (! self::isRtl()) {
            return $date->format($format);
        }

        $months = [
            1 => 'جنوری',
            2 => 'فبروری',
            3 => 'مارچ',
            4 => 'اپریل',
            5 => 'می',
            6 => 'جون',
            7 => 'جولای',
            8 => 'آگست',
            9 => 'سپتمبر',
            10 => 'اکتوبر',
            11 => 'نومبر',
            12 => 'دسمبر',
        ];

        $monthName = $months[(int) $date->format('n')] ?? $date->format('M');

        return match ($format) {
            'M d' => $date->format('j') . ' ' . $monthName,
            'M Y' => $monthName . ' ' . $date->format('Y'),
            default => $date->format('j') . ' ' . $monthName . ' ' . $date->format('Y'),
        };
    }

    public static function courseScheduleRange(Course $course): string
    {
        if ($course->start_date && $course->end_date) {
            return self::formatDate($course->start_date, 'M d') . ' - ' . self::formatDate($course->end_date, 'M d, Y');
        }
        if ($course->start_date) {
            return __('public.starts_on_date', ['date' => self::formatDate($course->start_date, 'M d, Y')]);
        }
        if ($course->end_date) {
            return __('public.ends_on_date', ['date' => self::formatDate($course->end_date, 'M d, Y')]);
        }

        return __('public.flexible_schedule');
    }

    /**
     * Compute localized status pill & countdown copy for a course card or detail hero.
     */
    public static function courseDateStatus(Course $course, bool $detailed = false): array
    {
        $today = Carbon::today();
        $startDate = $course->start_date ? Carbon::parse($course->start_date)->startOfDay() : null;
        $endDate = $course->end_date ? Carbon::parse($course->end_date)->startOfDay() : null;

        $status = [
            'type' => 'open',
            'badge_text' => $detailed ? __('public.open_enrollment') : __('public.open_course'),
            'countdown_text' => __('public.flexible_schedule'),
            'icon' => 'bi bi-lightning-charge-fill',
            'badge_class' => 'bg-info bg-opacity-25 text-info border-0',
            'pulse' => false,
        ];

        if ($startDate && $startDate->greaterThan($today)) {
            $daysUntilStart = (int) $today->diffInDays($startDate, false);
            $status['type'] = 'upcoming';
            $status['icon'] = 'bi bi-rocket-takeoff-fill';
            $status['badge_class'] = 'bg-info bg-opacity-25 text-info border-0';
            $status['pulse'] = true;

            if ($daysUntilStart === 0) {
                $status['badge_text'] = __('public.starts_today');
                $status['countdown_text'] = __('public.starts_today_lower');
            } elseif ($daysUntilStart === 1) {
                $status['badge_text'] = __('public.starts_tomorrow');
                $status['countdown_text'] = __('public.one_day_left_until_start');
            } else {
                $status['badge_text'] = __('public.starts_in_days', ['days' => $daysUntilStart]);
                $status['countdown_text'] = $detailed
                    ? __('public.days_left_until_start', ['days' => $daysUntilStart])
                    : __('public.days_left', ['days' => $daysUntilStart]);
            }
        } elseif (
            (($startDate && $startDate->lessThanOrEqualTo($today)) || $course->started_at !== null || $course->status === 'started')
            && ($endDate && $endDate->greaterThanOrEqualTo($today))
        ) {
            $daysUntilEnd = (int) $today->diffInDays($endDate, false);
            $status['type'] = 'ongoing';
            $status['icon'] = 'bi bi-hourglass-split';
            $status['badge_class'] = 'bg-warning bg-opacity-25 text-warning border-0';
            $status['pulse'] = true;

            if ($daysUntilEnd === 0) {
                $status['badge_text'] = __('public.ends_today');
                $status['countdown_text'] = __('public.ends_today_lower');
            } elseif ($daysUntilEnd === 1) {
                $status['badge_text'] = __('public.ends_tomorrow');
                $status['countdown_text'] = $detailed
                    ? __('public.one_day_left_until_end')
                    : __('public.one_day_left');
            } else {
                $status['badge_text'] = __('public.ends_in_days', ['days' => $daysUntilEnd]);
                $status['countdown_text'] = $detailed
                    ? __('public.days_left_until_end', ['days' => $daysUntilEnd])
                    : __('public.days_left', ['days' => $daysUntilEnd]);
            }
        } elseif (($endDate && $endDate->lessThan($today)) || in_array($course->status, ['archived', 'completed'], true)) {
            $status['type'] = 'finished';
            $status['icon'] = 'bi bi-check2-circle';
            $status['badge_class'] = 'bg-secondary bg-opacity-25 text-white-50 border-0';
            $status['badge_text'] = __('public.completed');
            $status['countdown_text'] = __('public.course_completed');
            $status['pulse'] = false;
        } elseif (! $detailed && $course->isEnrollmentClosed() && ! $course->isCompleted()) {
            $status['type'] = 'finished';
            $status['icon'] = 'bi bi-lock-fill';
            $status['badge_text'] = __('public.enrollment_closed');
            $status['countdown_text'] = __('public.enrollment_closed');
            $status['pulse'] = false;
        } elseif ($startDate && $startDate->lessThanOrEqualTo($today)) {
            $status['type'] = 'ongoing';
            $status['icon'] = 'bi bi-play-circle-fill';
            $status['badge_text'] = __('public.in_progress');
            $status['countdown_text'] = __('public.class_in_progress');
            $status['pulse'] = true;
        }

        return $status;
    }
}
