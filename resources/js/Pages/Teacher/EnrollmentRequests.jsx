import React, { useEffect, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import TeacherLayout from '@/Layouts/TeacherLayout';
import TeacherAvatar from '@/Components/Teacher/TeacherAvatar';
import { formatPersianNumber as fa } from '@/Utils/format';
import {
    Users,
    UserCheck,
    CheckCircle2,
    Star,
    Search,
    SlidersHorizontal,
    RotateCcw,
    BookOpen,
    Calendar,
    ShieldAlert,
    ShieldCheck,
    Eye,
    Plus,
    Minus,
    X,
    Phone,
    GraduationCap,
    Award,
    ExternalLink,
    Loader2,
    User,
} from 'lucide-react';

function StatCard({ icon: Icon, label, value, tone = 'blue' }) {
    const tones = {
        blue: 'bg-blue-50 text-[#0A58CA] border-blue-100 dark:bg-cyan-500/10 dark:text-cyan-300 dark:border-cyan-500/25',
        emerald: 'bg-emerald-50 text-emerald-600 border-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:border-emerald-500/25',
        amber: 'bg-amber-50 text-amber-600 border-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:border-amber-500/25',
        violet: 'bg-violet-50 text-violet-600 border-violet-100 dark:bg-violet-500/10 dark:text-violet-300 dark:border-violet-500/25',
    };

    return (
        <div className="flex items-center gap-4 rounded-[22px] border border-[#E5EAF2] bg-white p-5 shadow-sm transition-[box-shadow,border-color] hover:shadow-md dark:border-cyan-500/20 dark:bg-[#071328]/85">
            <div className={`flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border ${tones[tone] || tones.blue}`}>
                <Icon size={22} />
            </div>
            <div className="min-w-0">
                <p className="text-[11px] font-bold text-slate-500 dark:text-slate-400">{label}</p>
                <p className="mt-0.5 text-2xl font-black tracking-tight text-slate-900 dark:text-white">{fa(value)}</p>
            </div>
        </div>
    );
}

function statusMeta(status) {
    if (status === 'banned') {
        return {
            label: 'مسدود',
            className: 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300',
            dot: 'bg-rose-500',
        };
    }

    if (status === 'completed') {
        return {
            label: 'تکمیل‌شده',
            className: 'border-blue-200 bg-blue-50 text-[#0A58CA] dark:border-cyan-500/30 dark:bg-cyan-500/10 dark:text-cyan-300',
            dot: 'bg-[#1683F7]',
        };
    }

    return {
        label: 'فعال',
        className: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300',
        dot: 'bg-emerald-500',
    };
}

export default function EnrollmentRequests({
    enrollments = { data: [], links: [] },
    courses = [],
    filters = {},
    stats = {},
}) {
    const [searchTerm, setSearchTerm] = useState(filters.search || '');
    const [selectedCourse, setSelectedCourse] = useState(filters.course_id || '');
    const [selectedStatus, setSelectedStatus] = useState(filters.status || '');
    const [rows, setRows] = useState(enrollments?.data || []);

    const [profileOpen, setProfileOpen] = useState(false);
    const [profileUserId, setProfileUserId] = useState(null);
    const [profileLoading, setProfileLoading] = useState(false);
    const [profileError, setProfileError] = useState('');
    const [profileData, setProfileData] = useState(null);

    useEffect(() => {
        setSearchTerm(filters.search || '');
        setSelectedCourse(filters.course_id || '');
        setSelectedStatus(filters.status || '');
    }, [filters.search, filters.course_id, filters.status]);

    useEffect(() => {
        setRows(enrollments?.data || []);
    }, [enrollments]);

    const applyFilters = (overrides = {}) => {
        router.get(
            '/teacher/enrollment-requests',
            {
                tab: 'enrolled',
                search: searchTerm,
                course_id: selectedCourse,
                status: selectedStatus,
                ...overrides,
            },
            {
                only: ['enrollments', 'filters'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            }
        );
    };

    const resetFilters = () => {
        setSearchTerm('');
        setSelectedCourse('');
        setSelectedStatus('');
        router.get('/teacher/enrollment-requests', {}, { preserveScroll: true });
    };

    const adjustPoints = async (row, amount) => {
        if (!row.user) return;

        const action = amount > 0 ? `افزودن ${amount} امتیاز به` : `کسر ${Math.abs(amount)} امتیاز از`;
        const reason = window.prompt(
            `${action} ${row.user.name}؟\nدلیل (اختیاری):`,
            amount > 0 ? 'مشارکت و عملکرد مطلوب در کلاس' : 'تأخیر در انجام تمرین‌ها'
        );

        if (reason === null) return;

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        try {
            const response = await fetch(`/teacher/students/${row.user_id}/points/adjust`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    amount,
                    reason: reason.trim() || (amount > 0 ? 'امتیاز تشویقی مدرس' : 'کسر امتیاز توسط مدرس'),
                    course_id: row.course_id,
                }),
            });

            const data = await response.json();

            if (!response.ok || data.status !== 'success') {
                window.alert(data.message || 'ثبت تغییر امتیاز انجام نشد.');
                return;
            }

            setRows((current) =>
                current.map((item) =>
                    item.id === row.id
                        ? {
                              ...item,
                              user: item.user
                                  ? { ...item.user, total_score: data.new_score }
                                  : item.user,
                          }
                        : item
                )
            );
        } catch (error) {
            window.alert('خطا در ارتباط با سرور. دوباره تلاش کنید.');
        }
    };

    const toggleBan = (row) => {
        if (!row.user) return;

        const isBanned = row.status === 'banned';
        const message = isBanned
            ? `دسترسی ${row.user.name} به این دوره دوباره فعال شود؟`
            : `${row.user.name} از این دوره مسدود شود؟`;

        if (!window.confirm(message)) return;

        router.post(
            `/teacher/courses/${row.course_id}/students/${row.user_id}/${isBanned ? 'unban' : 'ban'}`,
            {},
            { preserveScroll: true }
        );
    };

    const openProfile = async (userId) => {
        setProfileOpen(true);
        setProfileUserId(userId);
        setProfileLoading(true);
        setProfileError('');
        setProfileData(null);

        try {
            const response = await fetch(`/teacher/students/${userId}/profile`, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                throw new Error('failed');
            }

            setProfileData(await response.json());
        } catch (error) {
            setProfileError('دریافت پرونده دانشجو انجام نشد.');
        } finally {
            setProfileLoading(false);
        }
    };

    const profileSkills = (() => {
        if (!profileData?.skills) return [];
        if (Array.isArray(profileData.skills)) return profileData.skills;
        return String(profileData.skills)
            .split(',')
            .map((skill) => skill.trim())
            .filter(Boolean);
    })();

    const links = Array.isArray(enrollments?.links) ? enrollments.links : [];
    const visibleLinks = links.filter((link) => link.url || link.active);

    return (
        <TeacherLayout title="درخواست‌های ثبت‌نام و دانشجویان - ادورا تک">
            <Head>
                <title>درخواست‌های ثبت‌نام و دانشجویان - ادورا تک</title>
                <meta
                    name="description"
                    content="مدیریت دانشجویان ثبت‌نام‌شده، پیشرفت آموزشی و امتیازات آن‌ها در پنل اساتید ادورا تک."
                />
            </Head>

            <div className="mx-auto max-w-7xl space-y-6 pb-16">
                {/* Compact Page Heading (hero lives only on the dashboard) */}
                <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div className="space-y-1">
                        <div className="inline-flex items-center gap-1.5 rounded-full border border-[#0A58CA]/20 bg-[#0A58CA]/10 px-2.5 py-0.5 text-[10px] font-bold text-[#0A58CA] dark:border-cyan-500/30 dark:bg-cyan-500/10 dark:text-cyan-400">
                            <UserCheck size={11} />
                            مدیریت دانشجویان
                        </div>
                        <h1 className="text-2xl font-black leading-tight text-slate-900 dark:text-white sm:text-3xl">
                            درخواست‌های ثبت‌نام و دانشجویان
                        </h1>
                        <p className="max-w-2xl text-xs font-medium leading-relaxed text-slate-500 dark:text-slate-400 sm:text-sm">
                            دانشجویان دوره‌های خود را ببینید، پیشرفت آن‌ها را دنبال کنید و امتیازات آموزشی را مدیریت کنید.
                        </p>
                    </div>

                    <div className="flex shrink-0 items-center gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 dark:border-cyan-500/20 dark:bg-[#071328] dark:text-cyan-300">
                        <Users size={16} className="text-[#0A58CA] dark:text-cyan-400" />
                        <span>{fa(stats.enrolledTotalCount || 0)} دانشجو</span>
                    </div>
                </div>

                {/* Stats */}
                <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    <StatCard icon={Users} label="ثبت‌نام‌شده" value={stats.enrolledTotalCount || 0} tone="blue" />
                    <StatCard icon={UserCheck} label="فعال" value={stats.activeEnrolledCount || 0} tone="emerald" />
                    <StatCard icon={CheckCircle2} label="تکمیل‌شده" value={stats.completedCount || 0} tone="violet" />
                    <StatCard icon={Star} label="مجموع امتیازها" value={stats.totalPointsAwarded || 0} tone="amber" />
                </div>

                {/* Filters */}
                <div className="rounded-[24px] border border-[#E5EAF2] bg-white p-4 shadow-sm sm:p-5 dark:border-cyan-500/20 dark:bg-[#071328]/85">
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            applyFilters();
                        }}
                        className="flex flex-col gap-3 lg:flex-row lg:items-center"
                    >
                        <div className="relative min-w-0 flex-1">
                            <input
                                type="text"
                                value={searchTerm}
                                onChange={(event) => setSearchTerm(event.target.value)}
                                placeholder="جستجو بر اساس نام یا ایمیل دانشجو…"
                                className="h-11 w-full rounded-2xl border border-slate-200 bg-slate-50 pr-9 pl-3 text-xs font-medium text-slate-800 placeholder-slate-400 transition-colors focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:placeholder-slate-500"
                            />
                            <Search size={15} className="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-slate-400" />
                        </div>

                        <select
                            value={selectedCourse}
                            onChange={(event) => setSelectedCourse(event.target.value)}
                            className="h-11 rounded-2xl border border-slate-200 bg-slate-50 px-4 text-xs font-bold text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                        >
                            <option value="">همه دوره‌ها</option>
                            {courses.map((course) => (
                                <option key={course.id} value={course.id}>
                                    {course.title}
                                </option>
                            ))}
                        </select>

                        <select
                            value={selectedStatus}
                            onChange={(event) => setSelectedStatus(event.target.value)}
                            className="h-11 rounded-2xl border border-slate-200 bg-slate-50 px-4 text-xs font-bold text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                        >
                            <option value="">همه وضعیت‌ها</option>
                            <option value="active">فعال</option>
                            <option value="completed">تکمیل‌شده</option>
                            <option value="banned">مسدود</option>
                        </select>

                        <div className="flex items-center gap-2">
                            <button
                                type="submit"
                                className="inline-flex h-11 flex-1 items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-[#0A58CA] to-[#1683F7] px-5 text-xs font-bold text-white shadow-md shadow-[#0A58CA]/20 transition-colors hover:from-[#0848a6] hover:to-[#0A58CA] lg:flex-none dark:from-cyan-500 dark:to-blue-600"
                            >
                                <SlidersHorizontal size={15} />
                                فیلتر
                            </button>

                            <button
                                type="button"
                                onClick={resetFilters}
                                className="inline-flex h-11 w-11 items-center justify-center rounded-2xl border border-slate-200 bg-white text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                                title="پاک‌کردن فیلترها"
                                aria-label="پاک‌کردن فیلترها"
                            >
                                <RotateCcw size={15} />
                            </button>
                        </div>
                    </form>
                </div>

                {/* Students */}
                {rows.length > 0 ? (
                    <div className="grid grid-cols-1 gap-4 xl:grid-cols-2">
                        {rows.map((row) => {
                            const status = statusMeta(row.status);
                            const progress = Math.min(100, Math.max(0, Number(row.progress_percentage) || 0));
                            const progressColor =
                                row.status === 'banned'
                                    ? 'bg-rose-500'
                                    : progress >= 80
                                    ? 'bg-emerald-500'
                                    : progress >= 40
                                    ? 'bg-amber-500'
                                    : 'bg-[#0A58CA] dark:bg-cyan-400';
                            return (
                                <div
                                    key={row.id}
                                    className={`flex flex-col rounded-[24px] border bg-white p-5 shadow-sm transition-[box-shadow,border-color] hover:shadow-md dark:bg-[#071328]/85 ${
                                        row.status === 'banned'
                                            ? 'border-rose-200/90 dark:border-rose-500/30'
                                            : 'border-[#E5EAF2] dark:border-cyan-500/20'
                                    }`}
                                >
                                    {/* Identity */}
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="flex min-w-0 items-center gap-3">
                                            <div className="relative h-12 w-12 shrink-0 overflow-hidden rounded-2xl border border-slate-200 bg-slate-100 dark:border-cyan-500/25 dark:bg-slate-900">
                                                <TeacherAvatar
                                                    src={row.user?.avatar_url || null}
                                                    name={row.user?.name || 'دانشجو'}
                                                    className="h-full w-full object-cover"
                                                    textSize="text-sm"
                                                />
                                                <span className={`absolute bottom-0.5 left-0.5 h-3 w-3 rounded-full ring-2 ring-white dark:ring-slate-900 ${status.dot}`} />
                                            </div>

                                            <div className="min-w-0">
                                                <h3 className="truncate text-sm font-extrabold text-slate-900 dark:text-white">
                                                    {row.user?.name || 'دانشجوی ادورا'}
                                                </h3>
                                                <p className="mt-0.5 truncate text-[11px] text-slate-500 dark:text-slate-400" dir="ltr">
                                                    {row.user?.email || 'ایمیل ثبت نشده'}
                                                </p>
                                                <div className="mt-1 flex items-center gap-1 text-[10px] font-medium text-slate-400">
                                                    <Calendar size={11} />
                                                    <span>عضویت: {row.enrolled_date_formatted || 'نامشخص'}</span>
                                                </div>
                                            </div>
                                        </div>

                                        <span className={`inline-flex shrink-0 items-center gap-1 rounded-full border px-2.5 py-0.5 text-[10px] font-bold ${status.className}`}>
                                            <span className={`h-1.5 w-1.5 rounded-full ${status.dot}`} />
                                            {status.label}
                                        </span>
                                    </div>

                                    {/* Course */}
                                    <div className="mt-4 flex items-center justify-between gap-2 rounded-xl border border-[#E5EAF2] bg-[#F5F8FC] p-3 dark:border-white/10 dark:bg-[#030917]/70">
                                        <div className="flex min-w-0 items-center gap-2">
                                            <BookOpen size={14} className="shrink-0 text-[#0A58CA] dark:text-cyan-400" />
                                            <span className="truncate text-xs font-bold text-slate-800 dark:text-slate-200">
                                                {row.course?.title || 'دوره آموزشی'}
                                            </span>
                                        </div>
                                        {row.course?.id && (
                                            <a
                                                href={`/teacher/courses/${row.course.id}`}
                                                className="inline-flex shrink-0 items-center gap-1 rounded-lg px-2 py-1 text-[10px] font-bold text-[#0A58CA] transition-colors hover:bg-blue-50 dark:text-cyan-300 dark:hover:bg-cyan-500/10"
                                            >
                                                <ExternalLink size={11} />
                                                جزئیات
                                            </a>
                                        )}
                                    </div>

                                    {/* Progress */}
                                    <div className="mt-4 space-y-1.5">
                                        <div className="flex items-center justify-between text-[11px] font-bold">
                                            <span className="text-slate-500 dark:text-slate-400">پیشرفت دوره</span>
                                            <span className="font-mono text-[#0A58CA] dark:text-cyan-300">{fa(progress)}٪</span>
                                        </div>
                                        <div className="h-2 w-full overflow-hidden rounded-full border border-transparent bg-slate-100 dark:border-white/5 dark:bg-[#030917]">
                                            <div className={`h-full rounded-full transition-[width] duration-300 ${progressColor}`} style={{ width: `${progress}%` }} />
                                        </div>
                                    </div>

                                    {/* Score & Actions */}
                                    <div className="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4 dark:border-white/10">
                                        <div className="flex items-center gap-1.5 rounded-xl bg-amber-50 px-3 py-1.5 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                                            <Star size={14} className="fill-amber-500 text-amber-500 dark:fill-amber-400 dark:text-amber-400" />
                                            <span className="text-xs font-black font-mono">{fa(row.user?.total_score || 0)}</span>
                                            <span className="text-[10px] font-bold text-amber-600/80 dark:text-amber-300/80">امتیاز</span>
                                        </div>

                                        <div className="flex flex-wrap items-center gap-1.5">
                                            <button
                                                type="button"
                                                onClick={() => openProfile(row.user_id)}
                                                className="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-[10px] font-bold text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                                                title="مشاهده پرونده دانشجو"
                                            >
                                                <Eye size={13} />
                                                پرونده
                                            </button>

                                            <button
                                                type="button"
                                                onClick={() => adjustPoints(row, 5)}
                                                className="inline-flex items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 p-2 text-emerald-700 transition-colors hover:bg-emerald-100 dark:border-emerald-500/25 dark:bg-emerald-500/10 dark:text-emerald-300 dark:hover:bg-emerald-500/20"
                                                title="افزودن ۵ امتیاز"
                                                aria-label="افزودن ۵ امتیاز"
                                            >
                                                <Plus size={13} />
                                            </button>

                                            <button
                                                type="button"
                                                onClick={() => adjustPoints(row, -5)}
                                                className="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-rose-50 p-2 text-rose-600 transition-colors hover:bg-rose-100 dark:border-rose-500/25 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:bg-rose-500/20"
                                                title="کسر ۵ امتیاز"
                                                aria-label="کسر ۵ امتیاز"
                                            >
                                                <Minus size={13} />
                                            </button>

                                            <button
                                                type="button"
                                                onClick={() => toggleBan(row)}
                                                className={`inline-flex items-center gap-1 rounded-xl border px-2.5 py-2 text-[10px] font-bold transition-colors ${
                                                    row.status === 'banned'
                                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:border-emerald-500/25 dark:bg-emerald-500/10 dark:text-emerald-300 dark:hover:bg-emerald-500/20'
                                                        : 'border-rose-200 bg-rose-50 text-rose-600 hover:bg-rose-100 dark:border-rose-500/25 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:bg-rose-500/20'
                                                }`}
                                            >
                                                {row.status === 'banned' ? <ShieldCheck size={13} /> : <ShieldAlert size={13} />}
                                                {row.status === 'banned' ? 'فعال‌سازی' : 'مسدودسازی'}
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                ) : (
                    <div className="mx-auto max-w-xl rounded-[26px] border border-[#E5EAF2] bg-white p-10 text-center shadow-sm dark:border-cyan-500/20 dark:bg-[#071328]/85">
                        <div className="mx-auto mb-5 flex h-20 w-20 items-center justify-center rounded-3xl bg-blue-50 text-blue-500 dark:bg-cyan-500/10 dark:text-cyan-300">
                            <Users size={38} />
                        </div>
                        <h3 className="text-lg font-black text-slate-900 dark:text-white">دانشجویی در این فهرست نیست</h3>
                        <p className="mx-auto mt-2 max-w-md text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                            موردی با فیلترهای فعلی پیدا نشد. فیلترها را پاک کنید یا بعداً دوباره بررسی کنید.
                        </p>
                        <button
                            type="button"
                            onClick={resetFilters}
                            className="mt-5 inline-flex items-center gap-2 rounded-2xl bg-slate-900 px-5 py-2.5 text-xs font-bold text-white transition-colors hover:bg-slate-800 dark:bg-slate-700 dark:hover:bg-slate-600"
                        >
                            <RotateCcw size={15} />
                            پاک‌کردن فیلترها
                        </button>
                    </div>
                )}

                {/* Pagination */}
                {visibleLinks.length > 1 && (
                    <div className="flex flex-wrap items-center justify-center gap-2">
                        {visibleLinks.map((link, index) => {
                            if (!link.url) {
                                return (
                                    <span
                                        key={index}
                                        className="inline-flex h-9 min-w-9 items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 text-[11px] font-bold text-slate-400 dark:border-slate-800 dark:bg-slate-900/60 dark:text-slate-600"
                                    >
                                        {link.label.replace(/&laquo;|&raquo;/g, '').trim()}
                                    </span>
                                );
                            }

                            return (
                                <Link
                                    key={index}
                                    href={link.url}
                                    preserveScroll
                                    className={`inline-flex h-9 min-w-9 items-center justify-center rounded-xl border px-3 text-[11px] font-bold transition-colors ${
                                        link.active
                                            ? 'border-[#0A58CA] bg-[#0A58CA] text-white dark:border-cyan-500 dark:bg-cyan-500 dark:text-slate-950'
                                            : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800'
                                    }`}
                                >
                                    {link.label.replace(/&laquo;|&raquo;/g, '').trim()}
                                </Link>
                            );
                        })}
                    </div>
                )}
            </div>

            {/* Student profile modal */}
            {profileOpen && (
                <div
                    className="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/75 p-4"
                    onClick={() => setProfileOpen(false)}
                    role="presentation"
                >
                    <div
                        className="max-h-[88vh] w-full max-w-2xl overflow-hidden rounded-[26px] border border-slate-200 bg-white shadow-2xl dark:border-cyan-500/20 dark:bg-[#071328]"
                        onClick={(event) => event.stopPropagation()}
                        role="dialog"
                        aria-modal="true"
                        aria-label="پرونده دانشجو"
                    >
                        <div className="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-white/10">
                            <div className="flex items-center gap-2">
                                <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 text-[#0A58CA] dark:bg-cyan-500/10 dark:text-cyan-300">
                                    <User size={18} />
                                </div>
                                <div>
                                    <h3 className="text-sm font-black text-slate-900 dark:text-white">پرونده دانشجو</h3>
                                    <p className="text-[10px] font-medium text-slate-400">اطلاعات آموزشی و حساب کاربری</p>
                                </div>
                            </div>
                            <button
                                type="button"
                                onClick={() => setProfileOpen(false)}
                                className="flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-slate-500 transition-colors hover:bg-slate-200 hover:text-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700"
                                aria-label="بستن"
                            >
                                <X size={16} />
                            </button>
                        </div>

                        <div className="max-h-[calc(88vh-73px)] overflow-y-auto p-5">
                            {profileLoading && (
                                <div className="flex flex-col items-center justify-center py-16 text-center">
                                    <Loader2 size={30} className="animate-spin text-[#0A58CA] dark:text-cyan-400" />
                                    <p className="mt-3 text-xs font-bold text-slate-600 dark:text-slate-300">در حال دریافت اطلاعات…</p>
                                </div>
                            )}

                            {!profileLoading && profileError && (
                                <div className="py-10 text-center">
                                    <ShieldAlert size={34} className="mx-auto text-rose-500" />
                                    <p className="mt-3 text-xs font-bold text-slate-700 dark:text-slate-300">{profileError}</p>
                                    <button
                                        type="button"
                                        onClick={() => openProfile(profileUserId)}
                                        className="mt-4 inline-flex items-center gap-2 rounded-xl bg-[#0A58CA] px-4 py-2 text-xs font-bold text-white"
                                    >
                                        <RotateCcw size={14} />
                                        تلاش دوباره
                                    </button>
                                </div>
                            )}

                            {!profileLoading && !profileError && profileData && (
                                <div className="space-y-5">
                                    <div className="flex flex-col items-center gap-3 rounded-2xl border border-[#E5EAF2] bg-[#F5F8FC] p-4 text-center sm:flex-row sm:text-right dark:border-white/10 dark:bg-[#030917]/70">
                                        <div className="h-20 w-20 shrink-0 overflow-hidden rounded-2xl border border-white bg-slate-100 shadow-md dark:border-cyan-500/25 dark:bg-slate-900">
                                            <TeacherAvatar
                                                src={profileData.avatar || null}
                                                name={profileData.name}
                                                className="h-full w-full object-cover"
                                                textSize="text-2xl"
                                                loading="eager"
                                            />
                                        </div>
                                        <div className="min-w-0 flex-1">
                                            <h4 className="text-base font-black text-slate-900 dark:text-white">{profileData.name}</h4>
                                            <p className="mt-1 truncate text-[11px] text-slate-500 dark:text-slate-400" dir="ltr">{profileData.email}</p>
                                            <div className="mt-2 flex flex-wrap items-center justify-center gap-2 sm:justify-start">
                                                <span className="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-bold text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                                                    <Star size={11} className="fill-amber-500 text-amber-500" />
                                                    {fa(profileData.total_score)} امتیاز
                                                </span>
                                                <span className="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2.5 py-1 text-[10px] font-bold text-[#0A58CA] dark:bg-cyan-500/10 dark:text-cyan-300">
                                                    <BookOpen size={11} />
                                                    {fa(profileData.enrolled_courses_count)} دوره
                                                </span>
                                                <span className={`inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-bold ${
                                                    profileData.profile_complete
                                                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300'
                                                        : 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300'
                                                }`}>
                                                    <ShieldCheck size={11} />
                                                    {profileData.profile_complete ? 'پروفایل کامل' : 'پروفایل ناقص'}
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div className="flex items-center gap-2 rounded-xl border border-slate-100 bg-white p-3 text-xs dark:border-white/10 dark:bg-slate-900/60">
                                            <Phone size={14} className="shrink-0 text-[#0A58CA] dark:text-cyan-400" />
                                            <span className="text-slate-400">تلفن:</span>
                                            <span className="truncate font-bold text-slate-700 dark:text-slate-200" dir="ltr">{profileData.phone || 'ثبت نشده'}</span>
                                        </div>
                                        <div className="flex items-center gap-2 rounded-xl border border-slate-100 bg-white p-3 text-xs dark:border-white/10 dark:bg-slate-900/60">
                                            <Calendar size={14} className="shrink-0 text-[#0A58CA] dark:text-cyan-400" />
                                            <span className="text-slate-400">عضویت:</span>
                                            <span className="truncate font-bold text-slate-700 dark:text-slate-200">{profileData.joined_at || 'نامشخص'}</span>
                                        </div>
                                        <div className="flex items-center gap-2 rounded-xl border border-slate-100 bg-white p-3 text-xs dark:border-white/10 dark:bg-slate-900/60">
                                            <GraduationCap size={14} className="shrink-0 text-[#0A58CA] dark:text-cyan-400" />
                                            <span className="text-slate-400">تحصیلات:</span>
                                            <span className="truncate font-bold text-slate-700 dark:text-slate-200">{profileData.education_level || 'ثبت نشده'}</span>
                                        </div>
                                        <div className="flex items-center gap-2 rounded-xl border border-slate-100 bg-white p-3 text-xs dark:border-white/10 dark:bg-slate-900/60">
                                            <Award size={14} className="shrink-0 text-[#0A58CA] dark:text-cyan-400" />
                                            <span className="text-slate-400">بخش:</span>
                                            <span className="truncate font-bold text-slate-700 dark:text-slate-200">{profileData.department || 'ثبت نشده'}</span>
                                        </div>
                                    </div>

                                    {profileData.bio && (
                                        <div className="rounded-2xl border border-slate-100 bg-slate-50 p-4 dark:border-white/10 dark:bg-slate-900/60">
                                            <h5 className="mb-2 text-xs font-black text-slate-800 dark:text-slate-200">درباره دانشجو</h5>
                                            <p className="text-xs leading-relaxed text-slate-600 dark:text-slate-400">{profileData.bio}</p>
                                        </div>
                                    )}

                                    {profileSkills.length > 0 && (
                                        <div className="rounded-2xl border border-slate-100 bg-slate-50 p-4 dark:border-white/10 dark:bg-slate-900/60">
                                            <h5 className="mb-2 text-xs font-black text-slate-800 dark:text-slate-200">مهارت‌ها</h5>
                                            <div className="flex flex-wrap gap-1.5">
                                                {profileSkills.map((skill, index) => (
                                                    <span key={index} className="rounded-full border border-blue-100 bg-blue-50 px-2.5 py-1 text-[10px] font-bold text-[#0A58CA] dark:border-cyan-500/20 dark:bg-cyan-500/10 dark:text-cyan-300">
                                                        {skill}
                                                    </span>
                                                ))}
                                            </div>
                                        </div>
                                    )}

                                    {Array.isArray(profileData.enrollments) && profileData.enrollments.length > 0 && (
                                        <div className="rounded-2xl border border-slate-100 bg-white p-4 dark:border-white/10 dark:bg-slate-900/60">
                                            <h5 className="mb-3 text-xs font-black text-slate-800 dark:text-slate-200">دوره‌های ثبت‌نام‌شده</h5>
                                            <div className="space-y-2">
                                                {profileData.enrollments.slice(0, 6).map((item, index) => (
                                                    <div key={`${item.course_id}-${index}`} className="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-800/60">
                                                        <span className="truncate text-[11px] font-bold text-slate-700 dark:text-slate-200">{item.course_title}</span>
                                                        <span className={`shrink-0 rounded-full px-2 py-0.5 text-[9px] font-bold ${
                                                            item.status === 'banned'
                                                                ? 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300'
                                                                : item.status === 'completed'
                                                                ? 'bg-blue-100 text-[#0A58CA] dark:bg-cyan-500/15 dark:text-cyan-300'
                                                                : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
                                                        }`}>
                                                            {fa(item.progress)}٪
                                                        </span>
                                                    </div>
                                                ))}
                                            </div>
                                        </div>
                                    )}
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            )}
        </TeacherLayout>
    );
}
