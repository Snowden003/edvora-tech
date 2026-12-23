import React from 'react';
import { Link } from '@inertiajs/react';
import TeacherAvatar from '@/Components/Teacher/TeacherAvatar';
import {
    Sparkles,
    Video,
    BookOpen,
    Users,
    Star,
    ArrowUpRight,
    ShieldCheck,
} from 'lucide-react';

function fa(val) {
    if (val === null || val === undefined || isNaN(val)) return '۰';
    return Number(val).toLocaleString('fa-IR');
}

/**
 * TeacherHero – single premium hero for the teacher panel.
 * Mount it on ONE page only (teacher dashboard).
 */
export default function TeacherHero({
    user = {},
    stats = {},
    onPrimaryAction = null,
    primaryLabel = 'برنامه‌ریزی صنف زنده',
}) {
    const name = user?.name || 'گرامی';
    const roleLabel = 'مدرس تایید‌شده';

    const pills = [
        { key: 'courses', label: 'دوره', value: stats.totalCourses, Icon: BookOpen, color: 'text-cyan-300' },
        { key: 'students', label: 'دانشجو', value: stats.totalStudents, Icon: Users, color: 'text-emerald-300' },
        { key: 'rating', label: 'امتیاز', value: stats.avgRating, Icon: Star, color: 'text-amber-300' },
    ].filter((p) => p.value !== undefined && p.value !== null);

    const primaryProps = onPrimaryAction
        ? { type: 'button', onClick: onPrimaryAction }
        : { href: '/teacher/your-courses' };
    const Primary = onPrimaryAction ? 'button' : Link;

    return (
        <section
            dir="rtl"
            className="relative overflow-hidden rounded-[26px] border border-slate-800/80 bg-gradient-to-br from-[#030712] via-[#09152e] to-[#040e24] text-white shadow-xl dark:border-cyan-500/30 dark:from-[#02050f] dark:via-[#071329] dark:to-[#030919] dark:shadow-[0_20px_50px_-15px_rgba(0,240,255,0.2)] sm:rounded-[30px]"
        >
            {/* Decorative background */}
            <div
                className="pointer-events-none absolute inset-0"
                aria-hidden="true"
                style={{
                    background:
                        'radial-gradient(18rem 18rem at 100% 0%, rgba(34,211,238,0.16), transparent 70%), radial-gradient(20rem 20rem at 0% 100%, rgba(37,99,235,0.22), transparent 72%)',
                }}
            >
                <div className="absolute -left-10 -top-10 h-40 w-40 rounded-full border border-cyan-400/20" />
                <div className="absolute -left-16 top-10 h-56 w-56 rounded-full border border-cyan-400/10" />
                <Sparkles size={40} className="absolute left-8 top-6 text-cyan-400/20" />
                <ShieldCheck size={36} className="absolute bottom-6 left-1/3 hidden text-indigo-400/15 sm:block" />
            </div>

            <div className="relative z-10 flex flex-col gap-6 p-6 sm:p-8 lg:flex-row lg:items-center lg:justify-between">
                {/* Identity */}
                <div className="flex min-w-0 flex-1 flex-col items-center gap-4 text-center sm:flex-row sm:items-center sm:gap-5 sm:text-right">
                    <div className="relative shrink-0">
                        <div className="relative h-20 w-20 rounded-3xl bg-gradient-to-tr from-cyan-400 via-[#0A58CA] to-indigo-600 p-[2px] shadow-[0_0_25px_rgba(0,240,255,0.35)] sm:h-24 sm:w-24">
                            <div className="relative h-full w-full overflow-hidden rounded-[22px] bg-slate-950">
                                <TeacherAvatar
                                    src={user?.avatar_url || null}
                                    name={name}
                                    className="h-full w-full object-cover"
                                    textSize="text-2xl"
                                    loading="eager"
                                />
                            </div>
                            <span className="absolute -bottom-1 -right-1 flex h-5 w-5 items-center justify-center rounded-full bg-emerald-500 shadow-[0_0_10px_#10b981] ring-2 ring-slate-950">
                                <span className="h-2 w-2 rounded-full bg-white" />
                            </span>
                        </div>
                    </div>


                    <div className="min-w-0 space-y-2">
                        <div className="inline-flex flex-wrap items-center justify-center gap-1.5 sm:justify-start">
                            <span className="inline-flex items-center gap-1.5 rounded-full border border-cyan-500/30 bg-cyan-500/15 px-2.5 py-0.5 text-[11px] font-bold text-cyan-300">
                                <Sparkles size={12} className="text-cyan-300" />
                                پنل هوشمند تدریس ادورا
                            </span>
                            <span className="inline-flex items-center gap-1 rounded-full border border-emerald-400/30 bg-emerald-400/10 px-2.5 py-0.5 text-[11px] font-bold text-emerald-300">
                                <ShieldCheck size={12} />
                                {roleLabel}
                            </span>
                        </div>
                        <h1 className="text-xl font-black leading-tight tracking-tight text-white drop-shadow-[0_2px_8px_rgba(0,240,255,0.2)] sm:text-2xl lg:text-3xl">
                            سلام، استاد {name}
                        </h1>
                        <p className="mx-auto max-w-xl text-xs leading-relaxed text-slate-300/90 sm:mx-0 sm:text-sm">
                            کلاس‌ها، دانشجویان و دوره‌های خود را از یک نقطه مدیریت کنید.
                        </p>

                        {pills.length > 0 && (
                            <div className="flex flex-wrap items-center justify-center gap-2 pt-1 sm:justify-start">
                                {pills.map(({ key, label, value, Icon, color }) => (
                                    <span
                                        key={key}
                                        className="inline-flex items-center gap-1.5 rounded-xl border border-white/10 bg-white/5 px-3 py-1.5 text-[11px] font-bold text-slate-200 backdrop-blur-md"
                                    >
                                        <Icon size={13} className={color} />
                                        <span className="text-white">{fa(value)}</span>
                                        <span className="text-slate-400">{label}</span>
                                    </span>
                                ))}
                            </div>
                        )}
                    </div>
                </div>

                {/* Actions */}
                <div className="flex w-full shrink-0 flex-col gap-2 sm:flex-row lg:w-auto">
                    <Primary
                        {...primaryProps}
                        className="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-cyan-300/30 bg-gradient-to-r from-cyan-400 via-blue-500 to-indigo-600 px-5 py-3 text-xs font-extrabold text-white shadow-lg shadow-cyan-500/25 transition-transform duration-150 hover:from-cyan-300 hover:to-indigo-500 active:scale-95 sm:w-auto sm:text-sm"
                    >
                        <Video size={16} className="text-white drop-shadow-[0_0_6px_#00f0ff]" />
                        <span>{primaryLabel}</span>
                    </Primary>
                    <Link
                        href="/teacher/your-courses"
                        className="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/5 px-5 py-3 text-xs font-bold text-slate-200 backdrop-blur-md transition-colors hover:bg-white/10 sm:w-auto sm:text-sm"
                    >
                        <BookOpen size={16} className="text-cyan-300" />
                        <span>دوره‌های من</span>
                        <ArrowUpRight size={14} className="text-slate-400" />
                    </Link>
                </div>
            </div>
        </section>
    );
}

