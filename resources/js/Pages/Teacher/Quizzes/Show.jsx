import React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import TeacherLayout from '@/Layouts/TeacherLayout';
import {
    ArrowRight,
    ArrowUpRight,
    Award,
    BarChart3,
    BookOpen,
    CheckCircle2,
    Clock,
    GraduationCap,
    HelpCircle,
    ListChecks,
    Medal,
    Pencil,
    Repeat,
    Send,
    Sparkles,
    Star,
    Trophy,
    Users,
    Zap,
} from 'lucide-react';
import {
    QuizHero,
    QuizStatCard,
    cardClass,
    fa,
    primaryButtonClass,
    questionTypeMeta,
    secondaryButtonClass,
} from '@/Components/Teacher/QuizUI';

const RANK_STYLES = {
    1: 'border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-400/40 dark:bg-amber-400/10 dark:text-amber-300',
    2: 'border-slate-300 bg-slate-100 text-slate-600 dark:border-slate-400/40 dark:bg-slate-400/10 dark:text-slate-200',
    3: 'border-orange-300 bg-orange-50 text-orange-700 dark:border-orange-400/40 dark:bg-orange-400/10 dark:text-orange-300',
};

function RankBadge({ rank }) {
    if (rank === 1) {
        return (
            <span className={`inline-flex h-8 min-w-8 items-center justify-center gap-1 rounded-xl border px-2 text-[10px] font-black ${RANK_STYLES[1]}`}>
                <Trophy size={13} />
                ۱
            </span>
        );
    }
    if (rank === 2) {
        return (
            <span className={`inline-flex h-8 min-w-8 items-center justify-center gap-1 rounded-xl border px-2 text-[10px] font-black ${RANK_STYLES[2]}`}>
                <Medal size={13} />
                ۲
            </span>
        );
    }
    if (rank === 3) {
        return (
            <span className={`inline-flex h-8 min-w-8 items-center justify-center gap-1 rounded-xl border px-2 text-[10px] font-black ${RANK_STYLES[3]}`}>
                <Award size={13} />
                ۳
            </span>
        );
    }
    return (
        <span className="inline-flex h-8 min-w-8 items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-2 font-mono text-[10px] font-black text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
            {fa(rank)}
        </span>
    );
}

export default function Show({ quiz = {} }) {
    const questions = quiz.questions || [];
    const leaderboard = quiz.leaderboard || [];
    const statistics = quiz.statistics || {};
    const course = quiz.course;

    const handlePublish = () => {
        router.post(`/teacher/quizzes/${quiz.id}/publish`, {}, { preserveScroll: true });
    };

    return (
        <TeacherLayout title={`${quiz.title || 'جزئیات آزمون'} - ادورا تک`}>
            <Head>
                <title>{`${quiz.title || 'جزئیات آزمون'} - ادورا تک`}</title>
                <meta name="description" content="مشاهده نتایج، آمار و جزئیات آزمون در پنل اساتید ادورا تک." />
            </Head>

            <div className="mx-auto max-w-7xl space-y-6 pb-16">
                <QuizHero
                    badge={
                        <>
                            <ClipboardBadge />
                            جزئیات آزمون
                        </>
                    }
                    title={quiz.title || 'آزمون'}
                    description={course ? `${course.title}${course.category ? ` • ${course.category}` : ''}` : 'جزئیات آزمون'}
                    icon={GraduationCap}
                >
                    <Link
                        href={`/teacher/quizzes/${quiz.id}/questions`}
                        className="inline-flex items-center justify-center gap-2 rounded-2xl border border-violet-400/30 bg-violet-500/80 px-4 py-3 text-xs font-bold text-white shadow-lg shadow-violet-500/20 transition-all hover:bg-violet-500 active:scale-[0.98]"
                    >
                        <ListChecks size={15} />
                        مدیریت سؤال‌ها
                    </Link>
                    <Link
                        href={`/teacher/quizzes/${quiz.id}/edit`}
                        className={secondaryButtonClass + ' !border-white/15 !bg-white/10 !text-white hover:!bg-white/20'}
                    >
                        <Pencil size={15} />
                        ویرایش
                    </Link>
                    {!quiz.is_published ? (
                        <button
                            type="button"
                            onClick={handlePublish}
                            disabled={questions.length === 0}
                            title={questions.length === 0 ? 'برای انتشار حداقل یک سؤال اضافه کنید' : undefined}
                            className="inline-flex items-center justify-center gap-2 rounded-2xl border border-emerald-400/30 bg-emerald-500/90 px-4 py-3 text-xs font-bold text-white shadow-lg shadow-emerald-500/20 transition-all hover:bg-emerald-500 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <Send size={15} />
                            انتشار آزمون
                        </button>
                    ) : (
                        <span className="inline-flex items-center gap-1.5 rounded-2xl border border-emerald-400/30 bg-emerald-500/15 px-4 py-3 text-xs font-bold text-emerald-200">
                            <CheckCircle2 size={15} />
                            منتشرشده
                        </span>
                    )}
                    <Link href="/teacher/quizzes" className={secondaryButtonClass + ' !border-white/15 !bg-white/10 !text-white hover:!bg-white/20'}>
                        <ArrowRight size={16} />
                        بازگشت به آزمون‌ها
                    </Link>
                </QuizHero>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <QuizStatCard icon={HelpCircle} label="تعداد سؤال‌ها" value={questions.length} hint="مجموع سؤال‌های آزمون" tone="blue" />
                    <QuizStatCard icon={Clock} label="مدت زمان" value={quiz.duration_minutes || 0} suffix=" دقیقه" hint="زمان پاسخ‌دهی" tone="violet" />
                    <QuizStatCard icon={Zap} label="پاداش XP" value={quiz.xp_reward || 0} suffix=" XP" hint="امتیاز تکمیل آزمون" tone="amber" />
                    <QuizStatCard icon={Repeat} label="حداکثر تلاش" value={quiz.max_attempts || 1} suffix=" بار" hint="تعداد مجاز شرکت" tone="emerald" />
                </div>

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    {/* Main column */}
                    <div className="space-y-6 lg:col-span-2">
                        {/* Exam details */}
                        <div className={`${cardClass} p-5 sm:p-6`}>
                            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                                <h2 className="flex items-center gap-2 text-sm font-black text-slate-900 dark:text-white">
                                    <BookOpen size={17} className="text-[#0A58CA] dark:text-cyan-300" />
                                    مشخصات آزمون
                                </h2>
                                {quiz.is_published ? (
                                    <span className="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11px] font-bold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                                        <CheckCircle2 size={13} />
                                        منتشرشده
                                    </span>
                                ) : (
                                    <span className="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-[11px] font-bold text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                                        <span className="h-1.5 w-1.5 rounded-full bg-amber-500" />
                                        پیش‌نویس
                                    </span>
                                )}
                            </div>

                            {quiz.description ? (
                                <p className="whitespace-pre-line text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                                    {quiz.description}
                                </p>
                            ) : (
                                <p className="text-xs italic text-slate-400 dark:text-slate-500">برای این آزمون توضیحی ثبت نشده است.</p>
                            )}

                            <div className="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                                <div className="rounded-2xl border border-blue-100 bg-blue-50/70 p-3 text-center dark:border-cyan-500/20 dark:bg-cyan-500/10">
                                    <p className="text-lg font-black text-[#0A58CA] dark:text-cyan-300">{fa(questions.length)}</p>
                                    <p className="mt-0.5 text-[10px] font-bold text-slate-500 dark:text-slate-400">سؤال</p>
                                </div>
                                <div className="rounded-2xl border border-violet-100 bg-violet-50/70 p-3 text-center dark:border-violet-500/20 dark:bg-violet-500/10">
                                    <p className="text-lg font-black text-violet-600 dark:text-violet-300">{fa(quiz.duration_minutes || 0)}</p>
                                    <p className="mt-0.5 text-[10px] font-bold text-slate-500 dark:text-slate-400">دقیقه</p>
                                </div>
                                <div className="rounded-2xl border border-amber-100 bg-amber-50/70 p-3 text-center dark:border-amber-500/20 dark:bg-amber-500/10">
                                    <p className="text-lg font-black text-amber-600 dark:text-amber-300">+{fa(quiz.xp_reward || 0)}</p>
                                    <p className="mt-0.5 text-[10px] font-bold text-slate-500 dark:text-slate-400">پاداش XP</p>
                                </div>
                                <div className="rounded-2xl border border-emerald-100 bg-emerald-50/70 p-3 text-center dark:border-emerald-500/20 dark:bg-emerald-500/10">
                                    <p className="text-lg font-black text-emerald-600 dark:text-emerald-300">{fa(quiz.max_attempts || 1)}×</p>
                                    <p className="mt-0.5 text-[10px] font-bold text-slate-500 dark:text-slate-400">حداکثر تلاش</p>
                                </div>
                            </div>
                        </div>

                        {/* Leaderboard */}
                        <div className={`${cardClass} overflow-hidden`}>
                            <div className="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-white/10 sm:px-6">
                                <div className="flex items-center gap-3">
                                    <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300">
                                        <Trophy size={18} />
                                    </span>
                                    <div>
                                        <h2 className="text-sm font-black text-slate-900 dark:text-white">جدول رتبه‌بندی</h2>
                                        <p className="text-[10px] font-medium text-slate-400 dark:text-slate-500">دانشجویان برتر این آزمون</p>
                                    </div>
                                </div>
                            </div>

                            {leaderboard.length > 0 ? (
                                <div className="divide-y divide-slate-100 dark:divide-white/10">
                                    {leaderboard.map((entry) => (
                                        <div key={entry.id} className="flex items-center gap-3 px-5 py-3.5 transition-colors hover:bg-slate-50/70 dark:hover:bg-white/[0.02] sm:px-6">
                                            <RankBadge rank={entry.rank} />

                                            <div className="flex min-w-0 flex-1 items-center gap-3">
                                                {entry.user?.avatar_url ? (
                                                    <img
                                                        src={entry.user.avatar_url}
                                                        alt={entry.user.name}
                                                        className="h-9 w-9 shrink-0 rounded-xl object-cover ring-2 ring-slate-100 dark:ring-slate-800"
                                                    />
                                                ) : (
                                                    <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 text-xs font-black text-white">
                                                        {(entry.user?.name || 'د').charAt(0)}
                                                    </span>
                                                )}
                                                <div className="min-w-0">
                                                    <p className="truncate text-xs font-bold text-slate-800 dark:text-slate-100">{entry.user?.name || 'دانشجو'}</p>
                                                    <p className="text-[10px] font-medium text-slate-400 dark:text-slate-500">رتبه {fa(entry.rank)}</p>
                                                </div>
                                            </div>

                                            <div className="flex shrink-0 items-center gap-2">
                                                <span className="font-mono text-xs font-black text-slate-800 dark:text-slate-100">
                                                    {fa(entry.best_score)}
                                                    <span className="text-slate-400 dark:text-slate-500">/{fa(entry.total_points)}</span>
                                                </span>
                                                {entry.earned_xp > 0 && (
                                                    <span className="rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-black text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                                                        +{fa(entry.earned_xp)} XP
                                                    </span>
                                                )}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            ) : (
                                <div className="flex flex-col items-center justify-center px-6 py-12 text-center">
                                    <div className="mb-4 flex h-14 w-14 items-center justify-center rounded-3xl bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500">
                                        <Trophy size={26} />
                                    </div>
                                    <h3 className="text-xs font-black text-slate-800 dark:text-slate-100">هنوز کسی در این آزمون شرکت نکرده است</h3>
                                    <p className="mt-1.5 max-w-sm text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                                        پس از شرکت دانشجویان، رتبه‌بندی آن‌ها در این بخش نمایش داده می‌شود.
                                    </p>
                                </div>
                            )}
                        </div>

                        {/* Questions */}
                        <div className={`${cardClass} overflow-hidden`}>
                            <div className="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-white/10 sm:px-6">
                                <div className="flex items-center gap-3">
                                    <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 text-[#0A58CA] dark:bg-cyan-500/10 dark:text-cyan-300">
                                        <ListChecks size={18} />
                                    </span>
                                    <div>
                                        <h2 className="text-sm font-black text-slate-900 dark:text-white">سؤال‌ها ({fa(questions.length)})</h2>
                                        <p className="text-[10px] font-medium text-slate-400 dark:text-slate-500">فهرست سؤال‌های ثبت‌شده در آزمون</p>
                                    </div>
                                </div>
                                <Link
                                    href={`/teacher/quizzes/${quiz.id}/questions`}
                                    className="inline-flex items-center gap-1.5 rounded-xl border border-blue-200 bg-blue-50 px-3 py-2 text-[11px] font-bold text-[#0A58CA] transition-colors hover:bg-blue-100 dark:border-cyan-500/25 dark:bg-cyan-500/10 dark:text-cyan-300 dark:hover:bg-cyan-500/20"
                                >
                                    <Pencil size={13} />
                                    مدیریت
                                </Link>
                            </div>

                            {questions.length > 0 ? (
                                <div className="divide-y divide-slate-100 dark:divide-white/10">
                                    {questions.map((question, index) => {
                                        const qMeta = questionTypeMeta(question.type);
                                        return (
                                            <div key={question.id} className="flex items-start gap-3 px-5 py-4 sm:px-6">
                                                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-slate-100 font-mono text-xs font-black text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                                    {fa(question.order || index + 1)}
                                                </span>
                                                <div className="min-w-0 flex-1">
                                                    <p className="whitespace-pre-line text-xs font-bold leading-relaxed text-slate-800 dark:text-slate-100">
                                                        {question.question}
                                                    </p>
                                                    <div className="mt-2 flex flex-wrap items-center gap-2">
                                                        <span className={`inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[10px] font-bold ${qMeta.badge}`}>
                                                            {qMeta.label}
                                                        </span>
                                                        <span className="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                                            {fa(question.points ?? 1)} امتیاز
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>
                            ) : (
                                <div className="flex flex-col items-center justify-center px-6 py-12 text-center">
                                    <div className="mb-4 flex h-14 w-14 items-center justify-center rounded-3xl bg-blue-50 text-blue-500 dark:bg-cyan-500/10 dark:text-cyan-300">
                                        <HelpCircle size={26} />
                                    </div>
                                    <h3 className="text-xs font-black text-slate-800 dark:text-slate-100">هنوز سؤالی اضافه نشده است</h3>
                                    <Link
                                        href={`/teacher/quizzes/${quiz.id}/questions`}
                                        className={`${primaryButtonClass} mt-4 !px-4 !py-2.5`}
                                    >
                                        <ListChecks size={15} />
                                        افزودن سؤال
                                    </Link>
                                </div>
                            )}
                        </div>
                    </div>

                    {/* Side column */}
                    <div className="space-y-6">
                        {/* Statistics */}
                        <div className={`${cardClass} p-5 sm:p-6`}>
                            <h2 className="mb-4 flex items-center gap-2 text-sm font-black text-slate-900 dark:text-white">
                                <BarChart3 size={17} className="text-[#0A58CA] dark:text-cyan-300" />
                                آمار و نتایج
                            </h2>

                            <div className="space-y-2.5">
                                <div className="flex items-center justify-between rounded-2xl border border-slate-100 bg-slate-50 p-3 text-xs dark:border-slate-800 dark:bg-slate-900/60">
                                    <span className="flex items-center gap-2 font-semibold text-slate-500 dark:text-slate-400">
                                        <Users size={14} />
                                        تعداد تلاش‌ها
                                    </span>
                                    <span className="font-mono font-black text-slate-800 dark:text-slate-100">
                                        {fa(statistics.attempts_count ?? 0)}
                                    </span>
                                </div>
                                <div className="flex items-center justify-between rounded-2xl border border-slate-100 bg-slate-50 p-3 text-xs dark:border-slate-800 dark:bg-slate-900/60">
                                    <span className="flex items-center gap-2 font-semibold text-slate-500 dark:text-slate-400">
                                        <Star size={14} />
                                        شرکت‌کنندگان
                                    </span>
                                    <span className="font-mono font-black text-slate-800 dark:text-slate-100">
                                        {fa(statistics.participants ?? 0)}
                                    </span>
                                </div>
                                <div className="flex items-center justify-between rounded-2xl border border-slate-100 bg-slate-50 p-3 text-xs dark:border-slate-800 dark:bg-slate-900/60">
                                    <span className="flex items-center gap-2 font-semibold text-slate-500 dark:text-slate-400">
                                        <Award size={14} />
                                        میانگین امتیاز
                                    </span>
                                    <span className="font-mono font-black text-slate-800 dark:text-slate-100">
                                        {fa(statistics.average_score ?? 0)}
                                        {(statistics.total_points ?? 0) > 0 && (
                                            <span className="text-slate-400 dark:text-slate-500"> / {fa(statistics.total_points)}</span>
                                        )}
                                    </span>
                                </div>
                                <div className="flex items-center justify-between rounded-2xl border border-slate-100 bg-slate-50 p-3 text-xs dark:border-slate-800 dark:bg-slate-900/60">
                                    <span className="flex items-center gap-2 font-semibold text-slate-500 dark:text-slate-400">
                                        <Zap size={14} />
                                        مجموع امتیاز سؤال‌ها
                                    </span>
                                    <span className="font-mono font-black text-slate-800 dark:text-slate-100">
                                        {fa(statistics.total_points ?? 0)}
                                    </span>
                                </div>
                            </div>
                        </div>

                        {/* Course */}
                        <div className={`${cardClass} p-5 sm:p-6`}>
                            <h2 className="mb-4 flex items-center gap-2 text-sm font-black text-slate-900 dark:text-white">
                                <BookOpen size={17} className="text-[#0A58CA] dark:text-cyan-300" />
                                دوره آموزشی
                            </h2>
                            <div className="rounded-2xl border border-slate-100 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-900/60">
                                <p className="text-xs font-black text-slate-800 dark:text-slate-100">{course?.title || '—'}</p>
                                <p className="mt-1 text-[11px] font-medium text-slate-500 dark:text-slate-400">{course?.category || 'بدون دسته‌بندی'}</p>
                            </div>
                            {course?.id && (
                                <Link href={`/teacher/courses/${course.id}`} className={`${secondaryButtonClass} mt-4 w-full`}>
                                    <ArrowUpRight size={15} />
                                    مشاهده دوره
                                </Link>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </TeacherLayout>
    );
}

function ClipboardBadge() {
    return <Sparkles size={13} />;
}
