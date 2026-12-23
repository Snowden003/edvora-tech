import React, { memo } from 'react';
import {
    BookOpen,
    Calendar,
    Star,
    User,
    UserX,
    CheckCircle2,
} from 'lucide-react';
import TeacherAvatar from '@/Components/Teacher/TeacherAvatar';
import { formatPersianDate, formatPersianNumber } from '@/Utils/format';

const ACTION_BTN =
    'inline-flex items-center justify-center gap-1 rounded-xl border border-transparent bg-slate-100 px-1 py-2 text-[11px] font-bold text-slate-700 shadow-xs transition-[color,background-color,border-color] duration-150 dark:border-white/10 dark:bg-[#0c1a36]/90 dark:text-slate-200 sm:text-xs';

function StudentCard({
    enrollment: en,
    scoreOverride,
    pointsBusy = false,
    onQuickPoints,
    onOpenPoints,
    onOpenProfile,
    onRequestBan,
}) {
    const studentUser = en.user || {};
    const course = en.course || {};
    const isBanned = en.status === 'banned';
    const progress = en.progress_percentage || 0;
    const safeProgress = Math.min(100, Math.max(0, progress));
    const totalScore = scoreOverride !== undefined ? scoreOverride : (studentUser.total_score || 0);

    const avatarUrl =
        studentUser.avatar_url ||
        (typeof studentUser.avatar === 'string' && studentUser.avatar
            ? studentUser.avatar.startsWith('http')
                ? studentUser.avatar
                : `/storage/${studentUser.avatar}`
            : null);

    const enrolledDatePersian = formatPersianDate(en.created_at);

    return (
        <div
            className={`relative flex flex-col justify-between rounded-[22px] border bg-white p-4 shadow-xs transition-[box-shadow,border-color] duration-200 sm:p-6 dark:bg-gradient-to-br ${
                isBanned
                    ? 'border-rose-200/90 bg-rose-50/20 dark:border-rose-500/35 dark:from-rose-950/20 dark:to-[#071328]'
                    : 'border-[#E5EAF2] hover:border-[#0A58CA]/40 dark:border-cyan-500/20 dark:from-[#071328] dark:to-[#040e24] dark:hover:border-cyan-400/50 dark:hover:shadow-[0_12px_35px_-5px_rgba(0,240,255,0.18)]'
            }`}
        >
            {/* Top Section: Student Identity & Status */}
            <div className="space-y-3.5">
                <div className="flex items-start justify-between gap-2.5">
                    {/* Avatar + Info */}
                    <div className="flex min-w-0 items-center gap-3">
                        <div className="relative h-12 w-12 shrink-0 overflow-hidden rounded-2xl border border-[#E5EAF2] bg-slate-100 shadow-xs dark:border-cyan-500/30 dark:bg-slate-900 dark:shadow-[0_0_15px_rgba(0,240,255,0.15)] sm:h-[52px] sm:w-[52px]">
                            <TeacherAvatar
                                src={avatarUrl}
                                name={studentUser.name}
                                className="h-full w-full object-cover"
                                textSize="text-base sm:text-lg"
                            />
                            {/* Status indicator dot */}
                            <span
                                className={`absolute bottom-0.5 left-0.5 h-3 w-3 rounded-full ring-2 ring-white dark:ring-slate-900 ${
                                    isBanned
                                        ? 'bg-rose-500 shadow-[0_0_8px_#f43f5e]'
                                        : en.status === 'completed'
                                        ? 'bg-[#1683F7] shadow-[0_0_8px_#00f0ff]'
                                        : 'bg-emerald-500 shadow-[0_0_8px_#10b981]'
                                }`}
                            />
                        </div>

                        <div className="min-w-0">
                            <h3 className="truncate text-xs font-extrabold leading-snug text-[#111827] dark:text-white sm:text-base">
                                {studentUser.name || 'دانشجوی ادورا'}
                            </h3>
                            <p className="mt-0.5 truncate text-[11px] text-slate-500 dark:text-slate-400 sm:text-xs" dir="ltr">
                                {studentUser.email || 'ایمیل ثبت نشده'}
                            </p>
                            <div className="mt-1 flex items-center gap-1 text-[10px] font-medium text-slate-500 dark:text-slate-400 sm:text-[11px]">
                                <Calendar size={11} className="shrink-0 text-slate-400 dark:text-cyan-400/70" />
                                <span>عضویت {enrolledDatePersian}</span>
                            </div>
                        </div>
                    </div>

                    {/* Status Badge */}
                    <div className="shrink-0">
                        {isBanned ? (
                            <span className="inline-flex items-center gap-1 rounded-full border border-transparent bg-rose-100 px-2.5 py-0.5 text-[10px] font-extrabold text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/20 dark:text-rose-300">
                                مسدودشده
                            </span>
                        ) : en.status === 'completed' ? (
                            <span className="inline-flex items-center gap-1 rounded-full border border-blue-200/60 bg-blue-50 px-2.5 py-0.5 text-[10px] font-extrabold text-[#0A58CA] dark:border-cyan-500/30 dark:bg-blue-500/20 dark:text-cyan-300 dark:shadow-[0_0_10px_rgba(0,240,255,0.2)]">
                                تکمیل‌شده
                            </span>
                        ) : (
                            <span className="inline-flex items-center gap-1 rounded-full border border-emerald-200/60 bg-emerald-50 px-2.5 py-0.5 text-[10px] font-extrabold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/20 dark:text-emerald-300 dark:shadow-[0_0_10px_rgba(16,185,129,0.2)]">
                                فعال
                            </span>
                        )}
                    </div>
                </div>

                {/* Course Tag */}
                <div className="flex items-center justify-between gap-2 rounded-xl border border-[#E5EAF2] bg-[#F5F8FC] p-2.5 dark:border-white/[0.08] dark:bg-[#030917]/70 sm:p-3">
                    <div className="flex min-w-0 items-center gap-2">
                        <BookOpen size={14} className="shrink-0 text-[#0A58CA] dark:text-cyan-400" />
                        <span className="truncate text-xs font-bold text-[#111827] dark:text-slate-200">
                            دوره: {course.title || 'دوره آموزشی'}
                        </span>
                    </div>
                </div>

                {/* Progress Bar */}
                <div className="space-y-1.5">
                    <div className="flex items-center justify-between text-xs">
                        <span className="text-[11px] font-bold text-slate-500 dark:text-slate-400">پیشرفت دوره</span>
                        <span className="font-vazir text-[11px] font-black text-[#0A58CA] dark:text-cyan-400 sm:text-xs">
                            {formatPersianNumber(progress)}٪
                        </span>
                    </div>
                    <div className="h-1.5 w-full overflow-hidden rounded-full border border-transparent bg-slate-100 dark:border-white/5 dark:bg-[#030917] sm:h-2">
                        <div
                            className={`h-full rounded-full transition-[width] duration-300 ${
                                isBanned
                                    ? 'bg-rose-500'
                                    : progress >= 100
                                    ? 'bg-emerald-500 dark:shadow-[0_0_8px_#10b981]'
                                    : 'bg-[#0A58CA] dark:bg-gradient-to-r dark:from-cyan-400 dark:to-blue-500 dark:shadow-[0_0_10px_rgba(0,240,255,0.4)]'
                            }`}
                            style={{ width: `${safeProgress}%` }}
                        />
                    </div>
                </div>

                {/* Gamification / XP Area */}
                <div className="flex items-center justify-between rounded-2xl border border-amber-200/70 bg-amber-50/70 p-2.5 dark:border-amber-500/25 dark:bg-amber-500/10 sm:p-3">
                    <div className="flex items-center gap-2">
                        <div className="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-amber-500/20 text-amber-700 dark:text-amber-400 sm:h-7 sm:w-7">
                            <Star size={14} className="fill-amber-500 text-amber-500 drop-shadow-[0_0_6px_rgba(245,158,11,0.6)]" />
                        </div>
                        <div>
                            <span className="font-vazir text-xs font-black text-amber-900 dark:text-amber-300">
                                {formatPersianNumber(totalScore)} XP
                            </span>
                        </div>
                    </div>

                    {/* +XP and -XP Quick Controls */}
                    {!isBanned && (
                        <div className="flex items-center gap-1.5">
                            <button
                                type="button"
                                disabled={pointsBusy}
                                onClick={() => onQuickPoints(studentUser, en.course_id, 5)}
                                title="اعطای ۵ امتیاز مثبت"
                                className="rounded-lg bg-emerald-600 px-2.5 py-1 text-[10px] font-black text-white shadow-xs transition-[background-color,transform] duration-150 hover:bg-emerald-700 active:scale-95 disabled:cursor-wait disabled:opacity-60 dark:border dark:border-emerald-500/40 dark:bg-emerald-500/20 dark:text-emerald-300 hover:dark:bg-emerald-500/30"
                            >
                                +۵
                            </button>
                            <button
                                type="button"
                                disabled={pointsBusy}
                                onClick={() => onQuickPoints(studentUser, en.course_id, -5)}
                                title="کسر ۵ امتیاز"
                                className="rounded-lg bg-rose-600 px-2.5 py-1 text-[10px] font-black text-white shadow-xs transition-[background-color,transform] duration-150 hover:bg-rose-700 active:scale-95 disabled:cursor-wait disabled:opacity-60 dark:border dark:border-rose-500/40 dark:bg-rose-500/20 dark:text-rose-300 hover:dark:bg-rose-500/30"
                            >
                                -۵
                            </button>
                            <button
                                type="button"
                                disabled={pointsBusy}
                                onClick={() => onOpenPoints(studentUser, en.course_id)}
                                title="تنظیم سفارشی امتیاز"
                                className="rounded-lg bg-amber-600 px-2.5 py-1 text-[10px] font-bold text-white transition-[background-color] duration-150 hover:bg-amber-700 disabled:cursor-wait disabled:opacity-60 dark:border dark:border-amber-500/40 dark:bg-amber-500/20 dark:text-amber-300 hover:dark:bg-amber-500/30"
                            >
                                سفارشی
                            </button>
                        </div>
                    )}
                </div>
            </div>

            {/* Bottom Section: Primary Actions + Separated Ban Action */}
            <div className="mt-3.5 flex flex-col gap-2 border-t border-[#E5EAF2] pt-3.5 dark:border-white/[0.08]">
                <div className="grid grid-cols-3 gap-1.5 sm:gap-2">
                    {/* Profile Action */}
                    <button
                        type="button"
                        onClick={() => onOpenProfile(en)}
                        className={`${ACTION_BTN} hover:bg-[#0A58CA]/10 hover:text-[#0A58CA] dark:hover:border-cyan-500/30 dark:hover:bg-cyan-500/20 dark:hover:text-cyan-300`}
                    >
                        <User size={13} />
                        <span>پروفایل</span>
                    </button>

                    {/* Points Action */}
                    <button
                        type="button"
                        onClick={() => onOpenPoints(studentUser, en.course_id)}
                        className={`${ACTION_BTN} hover:bg-amber-50 hover:text-amber-700 dark:hover:border-amber-500/30 dark:hover:bg-amber-500/20 dark:hover:text-amber-300`}
                    >
                        <Star size={13} />
                        <span>امتیازات</span>
                    </button>

                    {/* Course Detail Action */}
                    <a
                        href={`/teacher/courses/${en.course_id}`}
                        className={`${ACTION_BTN} hover:bg-[#0A58CA]/10 hover:text-[#0A58CA] dark:hover:border-cyan-500/30 dark:hover:bg-cyan-500/20 dark:hover:text-cyan-300`}
                    >
                        <BookOpen size={13} />
                        <span>صنف دوره</span>
                    </a>
                </div>

                {/* Ban / Reinstate Action */}
                <div className="pt-0.5">
                    {isBanned ? (
                        <button
                            type="button"
                            onClick={() => onRequestBan(studentUser, en.course_id, 'banned')}
                            className="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3 py-1.5 text-xs font-bold text-emerald-700 transition-colors duration-150 hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300 dark:hover:bg-emerald-500/25"
                        >
                            <CheckCircle2 size={13} />
                            <span>رفع مسدودی دسترسی دانشجو</span>
                        </button>
                    ) : (
                        <button
                            type="button"
                            onClick={() => onRequestBan(studentUser, en.course_id, 'active')}
                            className="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-transparent px-3 py-1.5 text-[11px] font-semibold text-slate-500 transition-colors duration-150 hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 dark:text-slate-400 dark:hover:border-rose-500/30 dark:hover:bg-rose-500/15 dark:hover:text-rose-400"
                        >
                            <UserX size={12} />
                            <span>مسدود کردن دسترسی دانشجو</span>
                        </button>
                    )}
                </div>
            </div>
        </div>
    );
}

export default memo(StudentCard);
