import React, { useMemo, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import TeacherLayout from '@/Layouts/TeacherLayout';
import {
    ClipboardCheck,
    Plus,
    Search,
    X,
    Clock,
    Zap,
    Users,
    HelpCircle,
    CheckCircle2,
    Pencil,
    BarChart3,
    Trash2,
    BookOpen,
    Sparkles,
    SlidersHorizontal,
    Trophy,
    GraduationCap,
} from 'lucide-react';

function fa(value) {
    if (value === null || value === undefined || isNaN(value)) return '۰';
    return Number(value).toLocaleString('fa-IR');
}

function StatCard({ icon: Icon, label, value, hint, suffix = '', tone = 'blue' }) {
    const tones = {
        blue: 'bg-blue-50 text-[#0A58CA] border-blue-100 dark:bg-cyan-500/10 dark:text-cyan-300 dark:border-cyan-500/25',
        emerald: 'bg-emerald-50 text-emerald-600 border-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:border-emerald-500/25',
        amber: 'bg-amber-50 text-amber-600 border-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:border-amber-500/25',
        violet: 'bg-violet-50 text-violet-600 border-violet-100 dark:bg-violet-500/10 dark:text-violet-300 dark:border-violet-500/25',
    };

    return (
        <div className="flex items-center gap-4 rounded-[22px] border border-[#E5EAF2] bg-white p-5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md dark:border-cyan-500/20 dark:bg-[#071328]/85">
            <div className={`flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border ${tones[tone] || tones.blue}`}>
                <Icon size={22} />
            </div>
            <div className="min-w-0">
                <p className="text-[11px] font-bold text-slate-500 dark:text-slate-400">{label}</p>
                <p className="mt-0.5 text-2xl font-black tracking-tight text-slate-900 dark:text-white">{fa(value)}{suffix}</p>
                {hint && <p className="mt-0.5 truncate text-[10px] font-medium text-slate-400 dark:text-slate-500">{hint}</p>}
            </div>
        </div>
    );
}

export default function Quizzes({ quizzes = [], stats = {} }) {
    const [selectedTab, setSelectedTab] = useState('all');
    const [searchQuery, setSearchQuery] = useState('');

    const total = stats.total ?? quizzes.length;
    const published = stats.published ?? quizzes.filter((quiz) => quiz.is_published).length;
    const draft = stats.draft ?? quizzes.filter((quiz) => !quiz.is_published).length;
    const averageCompletion = stats.average_completion ?? 0;

    const filteredQuizzes = useMemo(() => {
        const query = searchQuery.trim().toLowerCase();

        return quizzes.filter((quiz) => {
            if (selectedTab === 'published' && !quiz.is_published) return false;
            if (selectedTab === 'draft' && quiz.is_published) return false;

            if (query) {
                const title = (quiz.title || '').toLowerCase();
                const description = (quiz.description || '').toLowerCase();
                const course = (quiz.course?.title || '').toLowerCase();

                if (!title.includes(query) && !description.includes(query) && !course.includes(query)) {
                    return false;
                }
            }

            return true;
        });
    }, [quizzes, selectedTab, searchQuery]);

    const clearFilters = () => {
        setSelectedTab('all');
        setSearchQuery('');
    };

    const handleDelete = (quiz) => {
        if (!window.confirm(`آزمون «${quiz.title}» حذف شود؟ این عملیات قابل بازگشت نیست.`)) {
            return;
        }

        router.delete(`/teacher/quizzes/${quiz.id}`, { preserveScroll: true });
    };

    const tabs = [
        { key: 'all', label: 'همه آزمون‌ها', count: total },
        { key: 'published', label: 'منتشرشده', count: published },
        { key: 'draft', label: 'پیش‌نویس', count: draft },
    ];

    return (
        <TeacherLayout title="آزمون‌ها و کوییزها - ادورا تک">
            <Head>
                <title>آزمون‌ها و کوییزها - ادورا تک</title>
                <meta
                    name="description"
                    content="مدیریت آزمون‌ها، کوییزها و نتایج دانشجویان در پنل اساتید ادورا تک."
                />
            </Head>

            <div className="mx-auto max-w-7xl space-y-6 pb-16">
                {/* Compact Page Heading (hero lives only on the dashboard) */}
                <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div className="space-y-1">
                        <div className="inline-flex items-center gap-1.5 rounded-full border border-[#0A58CA]/20 bg-[#0A58CA]/10 px-2.5 py-0.5 text-[10px] font-bold text-[#0A58CA] dark:border-cyan-500/30 dark:bg-cyan-500/10 dark:text-cyan-400">
                            <ClipboardCheck size={11} />
                            ارزیابی و سنجش آموزشی
                        </div>
                        <h1 className="text-2xl font-black leading-tight text-slate-900 dark:text-white sm:text-3xl">
                            آزمون‌ها و کوییزها
                        </h1>
                        <p className="max-w-2xl text-xs font-medium leading-relaxed text-slate-500 dark:text-slate-400 sm:text-sm">
                            آزمون‌های دوره‌های خود را بسازید، سوالات را مدیریت کنید و عملکرد دانشجویان را در یک نگاه ببینید.
                        </p>
                    </div>

                    <Link href="/teacher/quizzes/create"
                        className="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-[#0A58CA] to-blue-600 px-5 py-3 text-xs font-bold text-white shadow-lg shadow-[#0A58CA]/25 transition-all hover:from-[#1683F7] hover:to-blue-500 active:scale-[0.98] dark:from-cyan-500 dark:to-blue-600"
                    >
                        <Plus size={17} />
                        <span>ساخت آزمون جدید</span>
                    </Link>
                </div>

                {/* Stats */}
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <StatCard icon={ClipboardCheck} label="کل آزمون‌ها" value={total} hint="آزمون‌های دوره‌های شما" tone="blue" />
                    <StatCard icon={CheckCircle2} label="منتشرشده" value={published} hint={`${fa(draft)} پیش‌نویس در انتظار انتشار`} tone="emerald" />
                    <StatCard icon={Trophy} label="میانگین تکمیل" value={averageCompletion} suffix="٪" hint="نسبت شرکت‌کنندگان به دانشجویان" tone="amber" />
                </div>

                {/* Filters */}
                <div className="space-y-4 rounded-[24px] border border-[#E5EAF2] bg-white p-4 shadow-sm sm:p-5 dark:border-cyan-500/20 dark:bg-[#071328]/85">
                    <div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                        <div className="flex flex-wrap items-center gap-2 rounded-2xl border border-slate-100 bg-slate-100/80 p-1.5 dark:border-slate-800 dark:bg-slate-900/80">
                            {tabs.map((tab) => (
                                <button
                                    key={tab.key}
                                    type="button"
                                    onClick={() => setSelectedTab(tab.key)}
                                    className={`flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition-all ${
                                        selectedTab === tab.key
                                            ? 'bg-white text-[#0A58CA] shadow-sm dark:bg-cyan-500 dark:text-slate-950'
                                            : 'text-slate-600 hover:bg-white/70 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800'
                                    }`}
                                >
                                    <span>{tab.label}</span>
                                    <span className={`rounded-full px-2 py-0.5 text-[10px] font-mono ${
                                        selectedTab === tab.key
                                            ? 'bg-blue-50 text-[#0A58CA] dark:bg-slate-950/25 dark:text-slate-950'
                                            : 'bg-slate-200 text-slate-600 dark:bg-slate-800 dark:text-slate-300'
                                    }`}>
                                        {fa(tab.count)}
                                    </span>
                                </button>
                            ))}
                        </div>

                        <div className="flex items-center gap-3">
                            <div className="relative min-w-0 flex-1 sm:w-72">
                                <input
                                    type="text"
                                    value={searchQuery}
                                    onChange={(event) => setSearchQuery(event.target.value)}
                                    placeholder="جستجو در عنوان، توضیحات یا دوره…"
                                    className="h-11 w-full rounded-2xl border border-slate-200 bg-slate-50 pr-9 pl-9 text-xs font-medium text-slate-800 placeholder-slate-400 transition-all focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:placeholder-slate-500"
                                />
                                <Search size={15} className="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-slate-400" />
                                {searchQuery && (
                                    <button
                                        type="button"
                                        onClick={() => setSearchQuery('')}
                                        className="absolute top-1/2 left-3 -translate-y-1/2 text-slate-400 transition-colors hover:text-slate-600"
                                        aria-label="پاک کردن جستجو"
                                    >
                                        <X size={14} />
                                    </button>
                                )}
                            </div>

                            {(searchQuery || selectedTab !== 'all') && (
                                <button
                                    type="button"
                                    onClick={clearFilters}
                                    className="inline-flex h-11 items-center justify-center gap-1.5 rounded-2xl border border-slate-200 bg-white px-4 text-xs font-bold text-slate-600 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                                >
                                    <SlidersHorizontal size={14} />
                                    پاک‌سازی
                                </button>
                            )}
                        </div>
                    </div>
                </div>

                {/* Quiz cards */}
                {filteredQuizzes.length > 0 ? (
                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                        {filteredQuizzes.map((quiz) => (
                            <div
                                key={quiz.id}
                                className="group flex flex-col overflow-hidden rounded-[24px] border border-[#E5EAF2] bg-white shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-[#0A58CA]/30 hover:shadow-xl dark:border-cyan-500/20 dark:bg-[#071328]/85 dark:hover:border-cyan-400/40"
                            >
                                <div className="flex-1 p-5">
                                    <div className="mb-4 flex items-center justify-between gap-2">
                                        <span className="inline-flex max-w-[62%] items-center gap-1.5 truncate rounded-xl bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                            <BookOpen size={12} className="shrink-0" />
                                            <span className="truncate">{quiz.course?.title || 'دوره آموزشی'}</span>
                                        </span>
                                        <span className={`inline-flex shrink-0 items-center gap-1 rounded-full border px-2.5 py-0.5 text-[10px] font-bold ${
                                            quiz.is_published
                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300'
                                                : 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300'
                                        }`}>
                                            <span className={`h-1.5 w-1.5 rounded-full ${quiz.is_published ? 'bg-emerald-500' : 'bg-amber-500'}`} />
                                            {quiz.is_published ? 'منتشرشده' : 'پیش‌نویس'}
                                        </span>
                                    </div>

                                    <h3 className="line-clamp-2 text-base font-black leading-snug text-slate-900 transition-colors group-hover:text-[#0A58CA] dark:text-white dark:group-hover:text-cyan-300">
                                        {quiz.title}
                                    </h3>
                                    <p className="mt-2 line-clamp-2 min-h-[2.5rem] text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                        {quiz.description || 'برای این آزمون هنوز توضیحی ثبت نشده است.'}
                                    </p>

                                    <div className="mt-4 grid grid-cols-2 gap-2.5 border-t border-slate-100 pt-4 dark:border-white/10">
                                        <div className="flex items-center gap-2 rounded-2xl border border-slate-100 bg-slate-50 p-2.5 dark:border-slate-800 dark:bg-slate-900/60">
                                            <div className="flex h-7 w-7 shrink-0 items-center justify-center rounded-xl bg-blue-100/70 text-blue-600 dark:bg-cyan-500/15 dark:text-cyan-300">
                                                <Clock size={14} />
                                            </div>
                                            <div>
                                                <span className="block text-[9px] font-semibold text-slate-400">مدت زمان</span>
                                                <span className="text-[11px] font-bold text-slate-800 dark:text-slate-200">{fa(quiz.duration_minutes)} دقیقه</span>
                                            </div>
                                        </div>

                                        <div className="flex items-center gap-2 rounded-2xl border border-slate-100 bg-slate-50 p-2.5 dark:border-slate-800 dark:bg-slate-900/60">
                                            <div className="flex h-7 w-7 shrink-0 items-center justify-center rounded-xl bg-emerald-100/70 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300">
                                                <HelpCircle size={14} />
                                            </div>
                                            <div>
                                                <span className="block text-[9px] font-semibold text-slate-400">سوالات</span>
                                                <span className="text-[11px] font-bold text-slate-800 dark:text-slate-200">{fa(quiz.questions_count)} سوال</span>
                                            </div>
                                        </div>

                                        <div className="flex items-center gap-2 rounded-2xl border border-slate-100 bg-slate-50 p-2.5 dark:border-slate-800 dark:bg-slate-900/60">
                                            <div className="flex h-7 w-7 shrink-0 items-center justify-center rounded-xl bg-amber-100/70 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300">
                                                <Zap size={14} />
                                            </div>
                                            <div>
                                                <span className="block text-[9px] font-semibold text-slate-400">پاداش</span>
                                                <span className="text-[11px] font-bold text-amber-600 dark:text-amber-300">+{fa(quiz.xp_reward)} XP</span>
                                            </div>
                                        </div>

                                        <div className="flex items-center gap-2 rounded-2xl border border-slate-100 bg-slate-50 p-2.5 dark:border-slate-800 dark:bg-slate-900/60">
                                            <div className="flex h-7 w-7 shrink-0 items-center justify-center rounded-xl bg-violet-100/70 text-violet-600 dark:bg-violet-500/15 dark:text-violet-300">
                                                <Users size={14} />
                                            </div>
                                            <div>
                                                <span className="block text-[9px] font-semibold text-slate-400">شرکت‌کنندگان</span>
                                                <span className="text-[11px] font-bold text-slate-800 dark:text-slate-200">{fa(quiz.total_participants)} دانشجو</span>
                                            </div>
                                        </div>
                                    </div>

                                    {quiz.total_participants > 0 && (
                                        <div className="mt-3 space-y-1.5 rounded-2xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-900/60">
                                            <div className="flex items-center justify-between text-[11px] font-bold">
                                                <span className="text-slate-500 dark:text-slate-400">میانگین امتیاز</span>
                                                <span className="font-mono text-amber-600 dark:text-amber-300">{fa(quiz.average_score)}٪</span>
                                            </div>
                                            <div className="h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
                                                <div
                                                    className="h-full rounded-full bg-gradient-to-r from-amber-500 to-orange-400"
                                                    style={{ width: `${Math.min(100, Math.max(0, quiz.average_score || 0))}%` }}
                                                />
                                            </div>
                                            <p className="text-[9px] font-medium text-slate-400">{fa(quiz.attempts_count)} تلاش ثبت‌شده</p>
                                        </div>
                                    )}
                                </div>

                                <div className="flex flex-wrap items-center gap-2 border-t border-slate-100 bg-slate-50/70 p-4 dark:border-white/10 dark:bg-[#040e24]/60">
                                    <Link
                                        href={`/teacher/quizzes/${quiz.id}/edit`}
                                        className="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-[11px] font-bold text-slate-700 transition-colors hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                                    >
                                        <Pencil size={13} />
                                        ویرایش
                                    </Link>

                                    <Link
                                        href={`/teacher/quizzes/${quiz.id}/questions`}
                                        className="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border border-blue-200 bg-blue-50 px-3 py-2.5 text-[11px] font-bold text-[#0A58CA] transition-colors hover:bg-blue-100 dark:border-cyan-500/25 dark:bg-cyan-500/10 dark:text-cyan-300 dark:hover:bg-cyan-500/20"
                                    >
                                        <HelpCircle size={13} />
                                        سوال‌ها
                                    </Link>

                                    <Link
                                        href={`/teacher/quizzes/${quiz.id}`}
                                        className="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-[11px] font-bold text-emerald-700 transition-colors hover:bg-emerald-100 dark:border-emerald-500/25 dark:bg-emerald-500/10 dark:text-emerald-300 dark:hover:bg-emerald-500/20"
                                    >
                                        <BarChart3 size={13} />
                                        نتایج
                                    </Link>

                                    <button
                                        type="button"
                                        onClick={() => handleDelete(quiz)}
                                        className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-rose-200 bg-rose-50 text-rose-600 transition-colors hover:bg-rose-100 dark:border-rose-500/25 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:bg-rose-500/20"
                                        title="حذف آزمون"
                                        aria-label="حذف آزمون"
                                    >
                                        <Trash2 size={15} />
                                    </button>
                                </div>
                            </div>
                        ))}
                    </div>
                ) : (
                    <div className="mx-auto max-w-xl rounded-[26px] border border-[#E5EAF2] bg-white p-10 text-center shadow-sm dark:border-cyan-500/20 dark:bg-[#071328]/85">
                        <div className="mx-auto mb-5 flex h-20 w-20 items-center justify-center rounded-3xl bg-blue-50 text-blue-500 dark:bg-cyan-500/10 dark:text-cyan-300">
                            <ClipboardCheck size={38} />
                        </div>
                        <h3 className="text-lg font-black text-slate-900 dark:text-white">
                            {quizzes.length === 0 ? 'هنوز آزمونی ساخته نشده است' : 'آزمونی با این فیلتر پیدا نشد'}
                        </h3>
                        <p className="mx-auto mt-2 max-w-md text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                            {quizzes.length === 0
                                ? 'اولین آزمون خود را بسازید و ارزیابی دانشجویان را شروع کنید.'
                                : 'فیلترها یا عبارت جستجو را تغییر دهید.'}
                        </p>
                        {quizzes.length === 0 ? (
                            <Link href="/teacher/quizzes/create"
                                className="mt-5 inline-flex items-center gap-2 rounded-2xl bg-gradient-to-r from-[#0A58CA] to-[#1683F7] px-5 py-2.5 text-xs font-bold text-white shadow-md transition-all hover:from-[#0848a6] hover:to-[#0A58CA]"
                            >
                                <Plus size={15} />
                                ساخت آزمون
                            </Link>
                        ) : (
                            <button
                                type="button"
                                onClick={clearFilters}
                                className="mt-5 inline-flex items-center gap-2 rounded-2xl bg-slate-900 px-5 py-2.5 text-xs font-bold text-white transition-colors hover:bg-slate-800 dark:bg-slate-700 dark:hover:bg-slate-600"
                            >
                                <SlidersHorizontal size={15} />
                                پاک‌کردن فیلترها
                            </button>
                        )}
                    </div>
                )}
            </div>
        </TeacherLayout>
    );
}
