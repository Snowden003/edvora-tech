import React, {
    Suspense,
    lazy,
    useCallback,
    useEffect,
    useRef,
    useState,
} from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import TeacherLayout from '@/Layouts/TeacherLayout';
import DashboardStatCard from '@/Components/Teacher/DashboardStatCard';
import TeacherHero from '@/Components/Teacher/TeacherHero';
import DashboardFilterBar from '@/Components/Teacher/DashboardFilterBar';
import StudentCard from '@/Components/Teacher/StudentCard';
import TeacherAvatar from '@/Components/Teacher/TeacherAvatar';
import { formatPersianDate, formatPersianNumber } from '@/Utils/format';
import {
    Users,
    UserCheck,
    Trophy,
    Star,
    BookOpen,
    Clock,
    CheckCircle2,
    ShieldAlert,
    AlertCircle,
    RotateCcw,
    X,
} from 'lucide-react';

const ScheduleClassModal = lazy(() => import('@/Components/Teacher/ScheduleClassModal'));

const MODAL_BACKDROP = 'fixed inset-0 z-50 flex items-end justify-center bg-slate-950/80 p-0 sm:items-center sm:p-4';
const MODAL_PANEL =
    'w-full space-y-4 rounded-t-[28px] border border-[#E5EAF2] bg-white p-5 shadow-2xl dark:border-cyan-500/30 dark:bg-[#071328] dark:shadow-[0_25px_60px_-15px_rgba(0,0,0,0.85),0_0_35px_rgba(0,240,255,0.15)] sm:space-y-6 sm:rounded-[24px] sm:p-7';

export default function Dashboard({
    stats = {},
    enrolledStudents = { data: [], links: [] },
    filters = {},
    courses = [],
    isPending = false,
}) {
    const page = usePage();
    const props = page?.props || {};
    const auth = props.auth || {};
    const user = auth?.user || {};

    const safeCourses = Array.isArray(courses) ? courses : Object.values(courses || {});
    const rawStudents = enrolledStudents?.data || [];
    const initialStudents = Array.isArray(rawStudents) ? rawStudents : Object.values(rawStudents || {});

    // Modals & Drawers state
    const [scheduleModalOpen, setScheduleModalOpen] = useState(false);
    const [selectedStudentForProfile, setSelectedStudentForProfile] = useState(null);
    const [profileModalOpen, setProfileModalOpen] = useState(false);

    // XP Adjustment Modal state
    const [pointsModalOpen, setPointsModalOpen] = useState(false);
    const [pointsStudent, setPointsStudent] = useState(null);
    const [pointsAmount, setPointsAmount] = useState(5);
    const [pointsReason, setPointsReason] = useState('فعالیت کلاسی و مشارکت آموزشی');
    const [pointsSubmitting, setPointsSubmitting] = useState(false);
    const [pointsError, setPointsError] = useState('');

    // Ban / Unban Confirmation Modal state
    const [banModalOpen, setBanModalOpen] = useState(false);
    const [banTarget, setBanTarget] = useState(null);
    const [banSubmitting, setBanSubmitting] = useState(false);
    const [banError, setBanError] = useState('');

    // Filter loading & quick action feedback
    const [filtering, setFiltering] = useState(false);
    const [actionError, setActionError] = useState('');
    const [pendingPointKeys, setPendingPointKeys] = useState(() => new Set());
    const pendingPointRef = useRef(new Set());

    // Per-student XP overrides so quick adjustments update cards immediately without copying props into state
    const [scoreOverrides, setScoreOverrides] = useState({});

    useEffect(() => {
        if (!actionError) return undefined;
        const timer = setTimeout(() => setActionError(''), 6000);
        return () => clearTimeout(timer);
    }, [actionError]);

    // Close whichever modal is open with Escape
    useEffect(() => {
        const anyOpen = pointsModalOpen || profileModalOpen || banModalOpen || scheduleModalOpen;
        if (!anyOpen) return undefined;

        const onKeyDown = (event) => {
            if (event.key !== 'Escape') return;
            if (scheduleModalOpen) setScheduleModalOpen(false);
            else if (pointsModalOpen && !pointsSubmitting) setPointsModalOpen(false);
            else if (profileModalOpen) setProfileModalOpen(false);
            else if (banModalOpen && !banSubmitting) setBanModalOpen(false);
        };

        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [pointsModalOpen, profileModalOpen, banModalOpen, scheduleModalOpen, pointsSubmitting, banSubmitting]);

    // Server-side filtering via a partial Inertia reload (students + filters only)
    const runFilterVisit = useCallback((params) => {
        setFiltering(true);
        router.get('/teacher/dashboard', params, {
            only: ['enrolledStudents', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onFinish: () => setFiltering(false),
        });
    }, []);

    const handleApplyFilters = useCallback(
        (next = {}) => {
            const params = {};
            const search = (next.search || '').trim();
            if (search) params.search = search;
            if (next.course_id) params.course_id = next.course_id;
            if (next.status) params.status = next.status;
            runFilterVisit(params);
        },
        [runFilterVisit]
    );

    const handleResetFilters = useCallback(() => {
        runFilterVisit({});
    }, [runFilterVisit]);

    // Quick points adjustment (+5 or -5 XP)
    const handleQuickPoints = useCallback(async (studentUser, courseId, delta) => {
        if (!studentUser || !studentUser.id) return;

        const key = `${studentUser.id}:${courseId}`;
        if (pendingPointRef.current.has(key)) return;
        pendingPointRef.current.add(key);
        setPendingPointKeys(new Set(pendingPointRef.current));

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const reason = delta > 0 ? 'ارزیابی مثبت مدرس' : 'کسر امتیاز به تشخیص مدرس';

        try {
            const res = await fetch(`/teacher/students/${studentUser.id}/points/adjust`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    amount: delta,
                    reason,
                    course_id: courseId,
                }),
            });

            const data = await res.json().catch(() => ({}));
            if (!res.ok || data.status === 'error') {
                throw new Error(data.message || 'ثبت تغییر امتیاز انجام نشد.');
            }

            const newTotal = data.new_score ?? data.new_total ?? ((studentUser.total_score || 0) + delta);
            setScoreOverrides((prev) => ({ ...prev, [studentUser.id]: newTotal }));
            setActionError('');
        } catch (err) {
            setActionError(err?.message || 'خطا در ارتباط با سرور. دوباره تلاش کنید.');
        } finally {
            pendingPointRef.current.delete(key);
            setPendingPointKeys(new Set(pendingPointRef.current));
        }
    }, []);

    const handleOpenPoints = useCallback((studentUser, courseId) => {
        setPointsStudent({
            user_id: studentUser.id,
            user_name: studentUser.name,
            course_id: courseId,
            current_score: studentUser.total_score || 0,
        });
        setPointsAmount(10);
        setPointsError('');
        setPointsModalOpen(true);
    }, []);

    const handleOpenProfile = useCallback((enrollment) => {
        setSelectedStudentForProfile(enrollment);
        setProfileModalOpen(true);
    }, []);

    const handleRequestBan = useCallback((studentUser, courseId, status) => {
        setBanTarget({
            user_id: studentUser.id,
            user_name: studentUser.name,
            course_id: courseId,
            status,
        });
        setBanError('');
        setBanModalOpen(true);
    }, []);

    // Custom Points Modal Submit
    const handlePointsModalSubmit = async (e) => {
        e.preventDefault();
        if (!pointsStudent) return;

        const amount = parseInt(pointsAmount, 10);
        if (!amount) {
            setPointsError('مقدار امتیاز نمی‌تواند صفر باشد.');
            return;
        }

        setPointsSubmitting(true);
        setPointsError('');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        try {
            const res = await fetch(`/teacher/students/${pointsStudent.user_id}/points/adjust`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    amount,
                    reason: pointsReason || 'تنظیم امتیاز توسط مدرس',
                    course_id: pointsStudent.course_id,
                }),
            });

            const data = await res.json().catch(() => ({}));
            if (!res.ok || data.status === 'error') {
                throw new Error(data.message || 'ثبت امتیاز انجام نشد.');
            }

            const newTotal =
                data.new_score ?? data.new_total ?? ((pointsStudent.current_score || 0) + amount);
            setScoreOverrides((prev) => ({ ...prev, [pointsStudent.user_id]: newTotal }));
            setPointsModalOpen(false);
        } catch (err) {
            setPointsError(err?.message || 'خطا در ارتباط با سرور. دوباره تلاش کنید.');
        } finally {
            setPointsSubmitting(false);
        }
    };

    // Confirm Ban / Unban
    const handleConfirmBanToggle = () => {
        if (!banTarget || banSubmitting) return;
        setBanSubmitting(true);
        setBanError('');

        const isCurrentlyBanned = banTarget.status === 'banned';
        const url = isCurrentlyBanned
            ? `/teacher/courses/${banTarget.course_id}/students/${banTarget.user_id}/unban`
            : `/teacher/courses/${banTarget.course_id}/students/${banTarget.user_id}/ban`;

        router.post(
            url,
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    setBanModalOpen(false);
                    setBanTarget(null);
                    setBanSubmitting(false);
                },
                onError: () => {
                    setBanSubmitting(false);
                    setBanError('اعمال تغییر وضعیت انجام نشد. دوباره تلاش کنید.');
                },
            }
        );
    };

    // Statistics counts from server
    const enrolledTotal = stats?.enrolledTotalCount ?? stats?.totalStudents ?? 0;
    const activeEnrolled = stats?.activeEnrolledCount ?? 0;
    const completedCoursesCount = stats?.completedCount ?? 0;
    const totalXP = stats?.totalPointsAwarded ?? 0;

    const paginationLinks = Array.isArray(enrolledStudents?.links) ? enrolledStudents.links : [];
    const hasActiveFilters = Boolean(filters?.search || filters?.course_id || filters?.status);

    return (
        <TeacherLayout title="داشبورد اساتید و مدرسین - ادورا تک">
            <Head>
                <title>داشبورد اساتید و مدرسین - ادورا تک</title>
                <meta
                    name="description"
                    content="سامانه مدیریت دانشجویان، پیشرفت تحصیلی و امتیازات آموزشی ادورا تک ویژه اساتید و مدرسین."
                />
            </Head>

            {/* Application Pending Review Notice (if applicable) */}
            {isPending && (
                <div className="flex flex-col items-start justify-between gap-3 rounded-[22px] border border-amber-200/90 bg-amber-50/90 p-4 text-amber-900 shadow-xs dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-200 sm:flex-row sm:items-center sm:p-5">
                    <div className="flex items-center gap-3">
                        <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-amber-500/20 text-amber-700 dark:text-amber-400">
                            <Clock size={20} />
                        </div>
                        <div>
                            <h4 className="text-xs font-extrabold text-amber-900 dark:text-amber-200 sm:text-sm">پروفایل شما در حال بررسی اداری است</h4>
                            <p className="mt-0.5 text-[11px] leading-relaxed text-amber-700 dark:text-amber-300/80 sm:text-xs">
                                درخواست تدریس شما ارسال شده و به زودی توسط مدیریت ادورا تک تایید خواهد شد.
                            </p>
                        </div>
                    </div>
                    <span className="shrink-0 rounded-full bg-amber-200/80 px-3 py-1 text-[11px] font-bold text-amber-900 dark:bg-amber-500/30 dark:text-amber-200">
                        در انتظار تأیید
                    </span>
                </div>
            )}

            {/* Action error toast */}
            {actionError && (
                <div
                    role="alert"
                    className="flex items-center justify-between gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-700 shadow-xs dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300"
                >
                    <div className="flex items-center gap-2">
                        <AlertCircle size={16} className="shrink-0" />
                        <span>{actionError}</span>
                    </div>
                    <button
                        type="button"
                        onClick={() => setActionError('')}
                        className="rounded-lg p-1 transition-colors hover:bg-rose-100 dark:hover:bg-rose-500/20"
                        aria-label="بستن پیام خطا"
                    >
                        <X size={15} />
                    </button>
                </div>
            )}

            {/* 1. WELCOME HERO BANNER (single hero for the teacher panel) */}
            <TeacherHero
                user={user}
                stats={{
                    totalCourses: stats?.totalCourses ?? stats?.coursesCount,
                    totalStudents: enrolledTotal,
                    avgRating: stats?.avgRating,
                }}
                onPrimaryAction={() => setScheduleModalOpen(true)}
            />

            {/* 2. SUMMARY STATISTICS */}
            <div className="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
                <DashboardStatCard icon={Users} tone="blue" badge="کل دوره‌ها" label="کل دانشجویان" value={enrolledTotal} />
                <DashboardStatCard icon={UserCheck} tone="emerald" badge="فعال در یادگیری" label="دانشجویان فعال" value={activeEnrolled} />
                <DashboardStatCard icon={Trophy} tone="sky" badge="تکمیل‌شده" label="تکمیل دوره‌ها" value={completedCoursesCount} />
                <DashboardStatCard icon={Star} tone="amber" badge="سیستم نمرات" label="مجموع نمرات XP" value={totalXP} suffix="XP" />
            </div>

            {/* 3. SEARCH & SMART FILTER SECTION */}
            <DashboardFilterBar
                filters={filters}
                courses={safeCourses}
                enrolledTotal={enrolledTotal}
                activeEnrolled={activeEnrolled}
                completedCount={completedCoursesCount}
                filtering={filtering}
                onApply={handleApplyFilters}
                onReset={handleResetFilters}
            />

            {/* 4. STUDENT CARDS LIST */}
            <div className="space-y-4">
                <div className="flex items-center justify-between px-1">
                    <h2 className="flex items-center gap-2 text-sm font-black text-[#111827] dark:text-white sm:text-lg">
                        <span>لیست دانشجویان</span>
                        <span className="font-vazir rounded-full border border-transparent bg-[#0A58CA]/10 px-2.5 py-0.5 text-[11px] font-extrabold text-[#0A58CA] dark:border-cyan-500/30 dark:bg-cyan-500/15 dark:text-cyan-400">
                            {formatPersianNumber(initialStudents.length)}
                        </span>
                    </h2>
                </div>

                {initialStudents.length > 0 ? (
                    <div className="grid grid-cols-1 gap-3.5 sm:gap-6 md:grid-cols-2 xl:grid-cols-3">
                        {initialStudents.map((en) => (
                            <StudentCard
                                key={en.id}
                                enrollment={en}
                                scoreOverride={en.user_id !== undefined ? scoreOverrides[en.user_id] : undefined}
                                pointsBusy={pendingPointKeys.has(`${en.user_id}:${en.course_id}`)}
                                onQuickPoints={handleQuickPoints}
                                onOpenPoints={handleOpenPoints}
                                onOpenProfile={handleOpenProfile}
                                onRequestBan={handleRequestBan}
                            />
                        ))}
                    </div>
                ) : (
                    /* Empty State */
                    <div className="space-y-3 rounded-[22px] border border-[#E5EAF2] bg-white px-4 py-12 text-center shadow-xs dark:border-cyan-500/20 dark:bg-gradient-to-br dark:from-[#071328] dark:to-[#040e24] sm:py-16">
                        <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-full border border-transparent bg-[#0A58CA]/10 text-[#0A58CA] dark:border-cyan-500/30 dark:bg-cyan-500/20 dark:text-cyan-400">
                            <Users size={28} />
                        </div>
                        <h3 className="text-sm font-extrabold text-[#111827] dark:text-white sm:text-base">
                            هیچ دانشجویی با این مشخصات یافت نشد
                        </h3>
                        <p className="mx-auto max-w-sm text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                            دانشجویی مطابق با فیلترهای جستجو یافت نشد یا هنوز دانشجویی در این دوره ثبت‌نام نکرده است.
                        </p>
                        {hasActiveFilters && (
                            <button
                                onClick={handleResetFilters}
                                type="button"
                                className="inline-flex items-center gap-2 rounded-xl bg-[#0A58CA] px-4 py-2 text-xs font-bold text-white shadow-xs transition-[background-color,transform] duration-150 hover:bg-[#1683F7] dark:bg-gradient-to-r dark:from-cyan-500 dark:to-blue-600 dark:shadow-[0_0_15px_rgba(0,240,255,0.25)]"
                            >
                                <RotateCcw size={14} />
                                <span>پاک کردن فیلترها</span>
                            </button>
                        )}
                    </div>
                )}

                {/* 5. Pagination */}
                {paginationLinks.length > 3 && (
                    <div className="flex flex-wrap items-center justify-center gap-1.5 pt-3" dir="rtl">
                        {paginationLinks.map((link, idx) => {
                            if (!link.url && link.label === '...') {
                                return (
                                    <span key={idx} className="px-2.5 py-1 text-xs text-slate-400 dark:text-slate-500">
                                        ...
                                    </span>
                                );
                            }

                            const isPrevious = link.label.includes('Previous') || link.label.includes('&laquo;');
                            const isNext = link.label.includes('Next') || link.label.includes('&raquo;');

                            return (
                                <Link
                                    key={idx}
                                    href={link.url || '#'}
                                    preserveScroll
                                    preserveState
                                    className={`rounded-xl px-3 py-1.5 text-xs font-bold transition-colors duration-150 ${
                                        link.active
                                            ? 'bg-[#0A58CA] text-white shadow-xs dark:bg-gradient-to-r dark:from-cyan-500 dark:to-blue-600 dark:shadow-[0_0_15px_rgba(0,240,255,0.3)]'
                                            : !link.url
                                            ? 'pointer-events-none text-slate-300 dark:text-slate-600'
                                            : 'border border-[#E5EAF2] bg-white text-slate-700 hover:border-[#0A58CA]/40 hover:text-[#0A58CA] dark:border-cyan-500/25 dark:bg-[#071328] dark:text-slate-300 dark:hover:border-cyan-400/50 dark:hover:text-cyan-400'
                                    }`}
                                >
                                    {isPrevious ? 'قبلی' : isNext ? 'بعدی' : link.label}
                                </Link>
                            );
                        })}
                    </div>
                )}
            </div>

            {/* MODAL 1: Points Adjustment Modal */}
            {pointsModalOpen && pointsStudent && (
                <div
                    className={MODAL_BACKDROP}
                    dir="rtl"
                    onClick={() => !pointsSubmitting && setPointsModalOpen(false)}
                    role="presentation"
                >
                    <div
                        className={`${MODAL_PANEL} max-h-[92vh] max-w-md overflow-y-auto`}
                        onClick={(event) => event.stopPropagation()}
                        role="dialog"
                        aria-modal="true"
                        aria-label="تنظیم امتیازات XP دانشجو"
                    >
                        <div className="flex items-center justify-between border-b border-[#E5EAF2] pb-3.5 dark:border-white/10">
                            <div className="flex min-w-0 items-center gap-2.5">
                                <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-500/15 text-amber-600 dark:border dark:border-amber-500/30 dark:text-amber-400 dark:shadow-[0_0_12px_rgba(245,158,11,0.3)]">
                                    <Star size={20} className="fill-amber-500 text-amber-500" />
                                </div>
                                <div className="min-w-0">
                                    <h3 className="truncate text-sm font-black text-[#111827] dark:text-white sm:text-base">
                                        تنظیم امتیازات XP دانشجو
                                    </h3>
                                    <p className="truncate text-xs text-slate-500 dark:text-cyan-300/80">
                                        {pointsStudent.user_name}
                                    </p>
                                </div>
                            </div>
                            <button
                                type="button"
                                onClick={() => setPointsModalOpen(false)}
                                className="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-[#0c1a36] dark:hover:text-white"
                                aria-label="بستن"
                            >
                                <X size={18} />
                            </button>
                        </div>

                        <form onSubmit={handlePointsModalSubmit} className="space-y-4">
                            {/* Current Score Display */}
                            <div className="flex items-center justify-between rounded-xl border border-amber-200/70 bg-amber-50/70 p-3 dark:border-amber-500/25 dark:bg-amber-500/10">
                                <span className="text-xs font-bold text-amber-900 dark:text-amber-300">امتیاز فعلی دانشجو:</span>
                                <span className="font-vazir text-sm font-black text-amber-800 dark:text-amber-400">
                                    {formatPersianNumber(pointsStudent.current_score)} XP
                                </span>
                            </div>

                            {pointsError && (
                                <div role="alert" className="flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300">
                                    <AlertCircle size={14} className="shrink-0" />
                                    <span>{pointsError}</span>
                                </div>
                            )}

                            {/* Quick Amount Chips */}
                            <div>
                                <label className="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    انتخاب سریع مقدار امتیاز:
                                </label>
                                <div className="grid grid-cols-5 gap-1.5">
                                    {[5, 10, 25, -5, -10].map((amt) => (
                                        <button
                                            key={amt}
                                            type="button"
                                            onClick={() => setPointsAmount(amt)}
                                            className={`rounded-xl border py-2 text-xs font-black transition-colors duration-150 ${
                                                Number(pointsAmount) === amt
                                                    ? 'border-[#0A58CA] bg-[#0A58CA] text-white dark:border-cyan-400 dark:bg-gradient-to-r dark:from-cyan-500 dark:to-blue-600 dark:shadow-[0_0_12px_rgba(0,240,255,0.3)]'
                                                    : amt > 0
                                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300 dark:hover:bg-emerald-500/25'
                                                    : 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300 dark:hover:bg-rose-500/25'
                                            }`}
                                        >
                                            {amt > 0 ? `+${amt}` : amt}
                                        </button>
                                    ))}
                                </div>
                            </div>

                            {/* Custom Amount Input */}
                            <div>
                                <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    مقدار امتیاز دلخواه (مثبت یا منفی):
                                </label>
                                <input
                                    type="number"
                                    value={pointsAmount}
                                    onChange={(e) => setPointsAmount(e.target.value)}
                                    required
                                    className="w-full rounded-xl border border-[#E5EAF2] bg-[#F5F8FC] px-3.5 py-2.5 text-sm font-bold text-[#111827] focus:border-[#0A58CA] focus:outline-none focus:ring-2 focus:ring-[#0A58CA]/20 dark:border-white/10 dark:bg-[#030917]/90 dark:text-white dark:focus:border-cyan-400 dark:focus:ring-cyan-500/30"
                                />
                            </div>

                            {/* Reason Input */}
                            <div>
                                <label className="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    علت ثبت امتیاز:
                                </label>
                                <input
                                    type="text"
                                    value={pointsReason}
                                    onChange={(e) => setPointsReason(e.target.value)}
                                    placeholder="مثال: مشارکت فعال در صنف، انجام به موقع تکالیف..."
                                    required
                                    className="w-full rounded-xl border border-[#E5EAF2] bg-[#F5F8FC] px-3.5 py-2.5 text-xs text-[#111827] focus:border-[#0A58CA] focus:outline-none focus:ring-2 focus:ring-[#0A58CA]/20 dark:border-white/10 dark:bg-[#030917]/90 dark:text-white dark:focus:border-cyan-400 dark:focus:ring-cyan-500/30"
                                />
                            </div>

                            {/* Buttons */}
                            <div className="flex items-center justify-end gap-2.5 pt-2">
                                <button
                                    type="button"
                                    onClick={() => setPointsModalOpen(false)}
                                    disabled={pointsSubmitting}
                                    className="rounded-xl border border-transparent px-4 py-2.5 text-xs font-bold text-slate-600 transition-colors hover:bg-slate-100 disabled:opacity-50 dark:border-white/10 dark:text-slate-300 dark:hover:bg-[#0c1a36]"
                                >
                                    انصراف
                                </button>
                                <button
                                    type="submit"
                                    disabled={pointsSubmitting}
                                    className="inline-flex items-center gap-2 rounded-xl bg-[#0A58CA] px-5 py-2.5 text-xs font-bold text-white shadow-xs transition-[background-color,transform] duration-150 hover:bg-[#1683F7] disabled:opacity-50 dark:bg-gradient-to-r dark:from-cyan-500 dark:to-blue-600 dark:shadow-[0_0_15px_rgba(0,240,255,0.3)] dark:hover:from-cyan-400 dark:hover:to-blue-500"
                                >
                                    <Star size={14} className="fill-white" />
                                    <span>{pointsSubmitting ? 'در حال ثبت...' : 'ثبت و اعمال امتیاز'}</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* MODAL 2: Student Full Profile Drawer */}
            {profileModalOpen && selectedStudentForProfile && (() => {
                const u = selectedStudentForProfile.user || {};
                const prof = u.student_profile || {};
                const course = selectedStudentForProfile.course || {};

                return (
                    <div
                        className={MODAL_BACKDROP}
                        dir="rtl"
                        onClick={() => setProfileModalOpen(false)}
                        role="presentation"
                    >
                        <div
                            className={`${MODAL_PANEL} max-h-[92vh] max-w-lg overflow-y-auto`}
                            onClick={(event) => event.stopPropagation()}
                            role="dialog"
                            aria-modal="true"
                            aria-label="مشخصات و سوابق دانشجو"
                        >
                            <div className="flex items-center justify-between border-b border-[#E5EAF2] pb-3.5 dark:border-white/10">
                                <h3 className="text-sm font-black text-[#111827] dark:text-white sm:text-base">
                                    مشخصات و سوابق دانشجو
                                </h3>
                                <button
                                    type="button"
                                    onClick={() => setProfileModalOpen(false)}
                                    className="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-[#0c1a36] dark:hover:text-white"
                                    aria-label="بستن"
                                >
                                    <X size={18} />
                                </button>
                            </div>

                            <div className="space-y-4">
                                {/* Header Info */}
                                <div className="flex items-center gap-3.5">
                                    <div className="h-14 w-14 shrink-0 overflow-hidden rounded-2xl border border-[#E5EAF2] bg-slate-100 shadow-xs dark:border-cyan-500/30 dark:bg-slate-900 dark:shadow-[0_0_15px_rgba(0,240,255,0.2)]">
                                        <TeacherAvatar
                                            src={u.avatar_url || null}
                                            name={u.name || 'دانشجو'}
                                            className="h-full w-full object-cover"
                                            textSize="text-lg"
                                            loading="eager"
                                        />
                                    </div>
                                    <div className="min-w-0">
                                        <h4 className="truncate text-base font-black text-[#111827] dark:text-white">
                                            {u.name || 'دانشجو'}
                                        </h4>
                                        <p className="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400" dir="ltr">
                                            {u.email || 'ایمیل ثبت نشده'}
                                        </p>
                                        <div className="mt-1 inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[10px] font-black text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">
                                            <Star size={11} className="fill-amber-500 text-amber-500" />
                                            <span>{formatPersianNumber(scoreOverrides[u.id] ?? (u.total_score || 0))} XP نمرات</span>
                                        </div>
                                    </div>
                                </div>

                                {/* Detail Fields Grid */}
                                <div className="grid grid-cols-1 gap-2.5 text-xs sm:grid-cols-2">
                                    <div className="rounded-xl border border-[#E5EAF2] bg-[#F5F8FC] p-2.5 dark:border-white/10 dark:bg-[#030917]/70 sm:p-3">
                                        <span className="mb-0.5 block text-[11px] text-slate-400 dark:text-cyan-300/70">دوره آموزشی:</span>
                                        <span className="font-extrabold text-[#111827] dark:text-white">{course.title || 'دوره اختصاصی'}</span>
                                    </div>
                                    <div className="rounded-xl border border-[#E5EAF2] bg-[#F5F8FC] p-2.5 dark:border-white/10 dark:bg-[#030917]/70 sm:p-3">
                                        <span className="mb-0.5 block text-[11px] text-slate-400 dark:text-cyan-300/70">تاریخ ثبت‌نام:</span>
                                        <span className="font-extrabold text-[#111827] dark:text-white">{formatPersianDate(selectedStudentForProfile.created_at)}</span>
                                    </div>
                                    <div className="rounded-xl border border-[#E5EAF2] bg-[#F5F8FC] p-2.5 dark:border-white/10 dark:bg-[#030917]/70 sm:p-3">
                                        <span className="mb-0.5 block text-[11px] text-slate-400 dark:text-cyan-300/70">مقطع تحصیلی:</span>
                                        <span className="font-extrabold text-[#111827] dark:text-white">{prof.education_level || 'ثبت نشده'}</span>
                                    </div>
                                    <div className="rounded-xl border border-[#E5EAF2] bg-[#F5F8FC] p-2.5 dark:border-white/10 dark:bg-[#030917]/70 sm:p-3">
                                        <span className="mb-0.5 block text-[11px] text-slate-400 dark:text-cyan-300/70">موقعیت سکونت:</span>
                                        <span className="font-extrabold text-[#111827] dark:text-white">
                                            {prof.province ? `${prof.province} - ${prof.district || ''}` : 'ثبت نشده'}
                                        </span>
                                    </div>
                                    {prof.phone && (
                                        <div className="rounded-xl border border-[#E5EAF2] bg-[#F5F8FC] p-2.5 dark:border-white/10 dark:bg-[#030917]/70 sm:col-span-2 sm:p-3">
                                            <span className="mb-0.5 block text-[11px] text-slate-400 dark:text-cyan-300/70">شماره تماس / واتساپ:</span>
                                            <span className="font-extrabold text-[#111827] dark:text-white" dir="ltr">{prof.phone}</span>
                                        </div>
                                    )}
                                    {prof.skills && (
                                        <div className="rounded-xl border border-[#E5EAF2] bg-[#F5F8FC] p-2.5 dark:border-white/10 dark:bg-[#030917]/70 sm:col-span-2 sm:p-3">
                                            <span className="mb-0.5 block text-[11px] text-slate-400 dark:text-cyan-300/70">مهارت‌ها و علاقه‌مندی‌ها:</span>
                                            <span className="font-medium leading-relaxed text-slate-700 dark:text-slate-200">{prof.skills}</span>
                                        </div>
                                    )}
                                    {prof.bio && (
                                        <div className="rounded-xl border border-[#E5EAF2] bg-[#F5F8FC] p-2.5 dark:border-white/10 dark:bg-[#030917]/70 sm:col-span-2 sm:p-3">
                                            <span className="mb-0.5 block text-[11px] text-slate-400 dark:text-cyan-300/70">درباره دانشجو:</span>
                                            <p className="font-normal leading-relaxed text-slate-600 dark:text-slate-300">{prof.bio}</p>
                                        </div>
                                    )}
                                </div>

                                {/* Action Links */}
                                <div className="flex items-center justify-end gap-2.5 border-t border-[#E5EAF2] pt-2 dark:border-white/10">
                                    <a
                                        href={`/teacher/courses/${selectedStudentForProfile.course_id}`}
                                        className="inline-flex items-center gap-1.5 rounded-xl bg-[#0A58CA] px-4 py-2 text-xs font-bold text-white shadow-xs transition-colors duration-150 hover:bg-[#1683F7] dark:bg-gradient-to-r dark:from-cyan-500 dark:to-blue-600 dark:shadow-[0_0_15px_rgba(0,240,255,0.25)] dark:hover:from-cyan-400 dark:hover:to-blue-500"
                                    >
                                        <BookOpen size={14} />
                                        <span>مشاهده صنف دوره</span>
                                    </a>
                                    <button
                                        type="button"
                                        onClick={() => setProfileModalOpen(false)}
                                        className="rounded-xl border border-transparent bg-slate-100 px-4 py-2 text-xs font-bold text-slate-700 transition-colors hover:bg-slate-200 dark:border-white/10 dark:bg-[#0c1a36] dark:text-slate-300 dark:hover:bg-[#12264f]"
                                    >
                                        بستن
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                );
            })()}

            {/* MODAL 3: Ban / Unban Confirmation Modal */}
            {banModalOpen && banTarget && (
                <div
                    className={MODAL_BACKDROP}
                    dir="rtl"
                    onClick={() => !banSubmitting && setBanModalOpen(false)}
                    role="presentation"
                >
                    <div
                        className={`${MODAL_PANEL} max-w-md text-center`}
                        onClick={(event) => event.stopPropagation()}
                        role="dialog"
                        aria-modal="true"
                        aria-label="تأیید تغییر دسترسی دانشجو"
                    >
                        <div
                            className={`mx-auto flex h-12 w-12 items-center justify-center rounded-full sm:h-14 sm:w-14 ${
                                banTarget.status === 'banned'
                                    ? 'bg-emerald-100 text-emerald-600 dark:border dark:border-emerald-500/30 dark:bg-emerald-500/20 dark:text-emerald-400 dark:shadow-[0_0_15px_rgba(16,185,129,0.3)]'
                                    : 'bg-rose-100 text-rose-600 dark:border dark:border-rose-500/30 dark:bg-rose-500/20 dark:text-rose-400 dark:shadow-[0_0_15px_rgba(244,63,94,0.3)]'
                            }`}
                        >
                            {banTarget.status === 'banned' ? <CheckCircle2 size={26} /> : <ShieldAlert size={26} />}
                        </div>

                        <div className="space-y-1.5">
                            <h3 className="text-sm font-black text-[#111827] dark:text-white sm:text-lg">
                                {banTarget.status === 'banned' ? 'رفع مسدودی دسترسی دانشجو' : 'مسدودسازی دسترسی دانشجو'}
                            </h3>
                            <p className="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                {banTarget.status === 'banned' ? (
                                    <>
                                        آیا مایل به رفع مسدودی و بازگردانی دسترسی <strong className="text-[#111827] dark:text-cyan-300">{banTarget.user_name}</strong> به این دوره هستید؟
                                    </>
                                ) : (
                                    <>
                                        آیا مطمئن هستید که می‌خواهید دسترسی <strong className="text-[#111827] dark:text-rose-300">{banTarget.user_name}</strong> به این دوره را مسدود کنید؟
                                    </>
                                )}
                            </p>
                        </div>

                        {banError && (
                            <p role="alert" className="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300">
                                {banError}
                            </p>
                        )}

                        <div className="flex items-center justify-center gap-2.5 pt-2">
                            <button
                                type="button"
                                onClick={() => setBanModalOpen(false)}
                                disabled={banSubmitting}
                                className="flex-1 rounded-xl border border-transparent px-5 py-2.5 text-xs font-bold text-slate-600 transition-colors hover:bg-slate-100 disabled:opacity-50 dark:border-white/10 dark:text-slate-300 dark:hover:bg-[#0c1a36] sm:flex-initial"
                            >
                                انصراف
                            </button>
                            <button
                                type="button"
                                disabled={banSubmitting}
                                onClick={handleConfirmBanToggle}
                                className={`inline-flex flex-1 items-center justify-center gap-2 rounded-xl px-5 py-2.5 text-xs font-bold text-white shadow-xs transition-[background-color,transform] duration-150 disabled:opacity-50 sm:flex-initial ${
                                    banTarget.status === 'banned'
                                        ? 'bg-emerald-600 hover:bg-emerald-700 dark:shadow-[0_0_15px_rgba(16,185,129,0.3)]'
                                        : 'bg-[#EF4444] hover:bg-rose-700 dark:shadow-[0_0_15px_rgba(244,63,94,0.3)]'
                                }`}
                            >
                                <span>{banSubmitting ? 'در حال اعمال...' : banTarget.status === 'banned' ? 'تأیید و رفع مسدودی' : 'تأیید و مسدود کردن'}</span>
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* Schedule Class Modal — loaded on demand */}
            {scheduleModalOpen && (
                <Suspense fallback={null}>
                    <ScheduleClassModal
                        courses={safeCourses}
                        isOpen={scheduleModalOpen}
                        onClose={() => setScheduleModalOpen(false)}
                        onScheduled={() => setScheduleModalOpen(false)}
                    />
                </Suspense>
            )}
        </TeacherLayout>
    );
}
