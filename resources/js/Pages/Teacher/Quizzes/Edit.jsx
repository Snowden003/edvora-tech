import React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import TeacherLayout from '@/Layouts/TeacherLayout';
import {
    ArrowRight,
    BookOpen,
    CheckCircle2,
    Clock,
    GraduationCap,
    HelpCircle,
    Loader2,
    Pencil,
    Repeat,
    Save,
    Sparkles,
    Zap,
} from 'lucide-react';
import {
    FieldError,
    QuizHero,
    cardClass,
    fa,
    inputClass,
    labelClass,
    primaryButtonClass,
    secondaryButtonClass,
    textareaClass,
} from '@/Components/Teacher/QuizUI';

export default function Edit({ quiz = {}, courses = [] }) {
    const form = useForm({
        title: quiz.title || '',
        description: quiz.description || '',
        duration_minutes: quiz.duration_minutes ?? '',
        xp_reward: quiz.xp_reward ?? 50,
        max_attempts: quiz.max_attempts ?? 1,
    });

    const submit = (event) => {
        event.preventDefault();
        form.put(`/teacher/quizzes/${quiz.id}`, { preserveScroll: true });
    };

    return (
        <TeacherLayout title="ویرایش آزمون - ادورا تک">
            <Head>
                <title>ویرایش آزمون - ادورا تک</title>
                <meta name="description" content="ویرایش تنظیمات و اطلاعات آزمون در پنل اساتید ادورا تک." />
            </Head>

            <div className="mx-auto max-w-7xl space-y-6 pb-16">
                <QuizHero
                    badge={
                        <>
                            <Pencil size={13} />
                            ویرایش آزمون
                        </>
                    }
                    title="ویرایش آزمون"
                    description="تنظیمات و اطلاعات آزمون را به‌روزرسانی کنید."
                    icon={Sparkles}
                >
                    <Link href="/teacher/quizzes" className={secondaryButtonClass + ' !border-white/15 !bg-white/10 !text-white hover:!bg-white/20'}>
                        <ArrowRight size={16} />
                        بازگشت به آزمون‌ها
                    </Link>
                </QuizHero>

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <div className={`lg:col-span-2 ${cardClass} p-5 sm:p-6`}>
                        <form onSubmit={submit} className="space-y-5">
                            <div>
                                <label className={labelClass}>دوره آموزشی</label>
                                <div className="flex h-12 items-center gap-2 rounded-2xl border border-slate-200 bg-slate-100 px-4 text-sm font-bold text-slate-600 dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-300">
                                    <BookOpen size={16} className="shrink-0 text-[#0A58CA] dark:text-cyan-300" />
                                    <span className="truncate">{quiz.course?.title || 'دوره آموزشی'}</span>
                                </div>
                                <p className="mt-1.5 text-[10px] font-medium text-slate-400 dark:text-slate-500">
                                    دوره آزمون پس از ساخت قابل تغییر نیست.
                                </p>
                            </div>

                            <div>
                                <label htmlFor="title" className={labelClass}>
                                    عنوان آزمون
                                </label>
                                <input
                                    id="title"
                                    type="text"
                                    value={form.data.title}
                                    onChange={(event) => form.setData('title', event.target.value)}
                                    className={inputClass}
                                    placeholder="مثلاً: آزمون مرور فصل سوم"
                                    required
                                />
                                <FieldError message={form.errors.title} />
                            </div>

                            <div>
                                <label htmlFor="description" className={labelClass}>
                                    توضیحات
                                </label>
                                <textarea
                                    id="description"
                                    value={form.data.description}
                                    onChange={(event) => form.setData('description', event.target.value)}
                                    className={textareaClass}
                                    rows={4}
                                    placeholder="این آزمون شامل چه مباحثی است؟ آیا راهنمایی برای دانشجویان دارید؟"
                                />
                                <FieldError message={form.errors.description} />
                            </div>

                            <div className="border-t border-slate-100 pt-5 dark:border-white/10">
                                <h2 className="mb-4 flex items-center gap-2 text-sm font-black text-[#0A58CA] dark:text-cyan-300">
                                    <Sparkles size={16} />
                                    تنظیمات آزمون
                                </h2>

                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                    <div>
                                        <label htmlFor="duration_minutes" className={labelClass}>
                                            <span className="inline-flex items-center gap-1.5">
                                                <Clock size={14} className="text-blue-500 dark:text-cyan-300" />
                                                مدت زمان (اختیاری)
                                            </span>
                                        </label>
                                        <input
                                            id="duration_minutes"
                                            type="number"
                                            min="1"
                                            value={form.data.duration_minutes}
                                            onChange={(event) => form.setData('duration_minutes', event.target.value)}
                                            className={inputClass}
                                            placeholder="مثلاً 30"
                                        />
                                        <p className="mt-1.5 text-[10px] font-medium text-slate-400 dark:text-slate-500">
                                            خالی بگذارید تا بدون محدودیت زمانی باشد
                                        </p>
                                        <FieldError message={form.errors.duration_minutes} />
                                    </div>

                                    <div>
                                        <label htmlFor="xp_reward" className={labelClass}>
                                            <span className="inline-flex items-center gap-1.5">
                                                <Zap size={14} className="text-amber-500 dark:text-amber-300" />
                                                پاداش XP
                                            </span>
                                        </label>
                                        <input
                                            id="xp_reward"
                                            type="number"
                                            min="0"
                                            max="1000"
                                            value={form.data.xp_reward}
                                            onChange={(event) => form.setData('xp_reward', event.target.value)}
                                            className={inputClass}
                                            required
                                        />
                                        <p className="mt-1.5 text-[10px] font-medium text-slate-400 dark:text-slate-500">
                                            امتیاز تجربه برای تکمیل آزمون (۰ تا ۱۰۰۰)
                                        </p>
                                        <FieldError message={form.errors.xp_reward} />
                                    </div>

                                    <div>
                                        <label htmlFor="max_attempts" className={labelClass}>
                                            <span className="inline-flex items-center gap-1.5">
                                                <Repeat size={14} className="text-amber-500 dark:text-amber-300" />
                                                حداکثر تلاش
                                            </span>
                                        </label>
                                        <input
                                            id="max_attempts"
                                            type="number"
                                            min="1"
                                            value={form.data.max_attempts}
                                            onChange={(event) => form.setData('max_attempts', event.target.value)}
                                            className={inputClass}
                                            required
                                        />
                                        <p className="mt-1.5 text-[10px] font-medium text-slate-400 dark:text-slate-500">
                                            دانشجو چند بار می‌تواند در آزمون شرکت کند
                                        </p>
                                        <FieldError message={form.errors.max_attempts} />
                                    </div>
                                </div>
                            </div>

                            <div className="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-5 dark:border-white/10">
                                <button type="submit" disabled={form.processing} className={primaryButtonClass}>
                                    {form.processing ? <Loader2 size={16} className="animate-spin" /> : <Save size={16} />}
                                    به‌روزرسانی آزمون
                                </button>
                                <Link
                                    href={`/teacher/quizzes/${quiz.id}/questions`}
                                    className="inline-flex items-center justify-center gap-2 rounded-2xl border border-blue-200 bg-blue-50 px-5 py-3 text-xs font-bold text-[#0A58CA] transition-colors hover:bg-blue-100 dark:border-cyan-500/25 dark:bg-cyan-500/10 dark:text-cyan-300 dark:hover:bg-cyan-500/20"
                                >
                                    <HelpCircle size={16} />
                                    مدیریت سؤال‌ها
                                </Link>
                                <Link href="/teacher/quizzes" className={secondaryButtonClass}>
                                    انصراف
                                </Link>
                            </div>
                        </form>
                    </div>

                    <div className="space-y-5">
                        <div className={`${cardClass} p-5 sm:p-6`}>
                            <h2 className="mb-4 flex items-center gap-2 text-sm font-black text-slate-900 dark:text-white">
                                <BookOpen size={17} className="text-[#0A58CA] dark:text-cyan-300" />
                                وضعیت آزمون
                            </h2>

                            <div className="space-y-3">
                                <div>
                                    {quiz.is_published ? (
                                        <span className="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                                            <CheckCircle2 size={14} />
                                            منتشرشده
                                        </span>
                                    ) : (
                                        <span className="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                                            <span className="h-1.5 w-1.5 rounded-full bg-amber-500" />
                                            پیش‌نویس
                                        </span>
                                    )}
                                </div>

                                <div className="flex items-center justify-between rounded-2xl border border-slate-100 bg-slate-50 p-3 text-xs dark:border-slate-800 dark:bg-slate-900/60">
                                    <span className="font-semibold text-slate-500 dark:text-slate-400">تعداد سؤال‌ها</span>
                                    <span className="font-mono font-black text-slate-800 dark:text-slate-100">
                                        {fa(quiz.questions_count ?? 0)}
                                    </span>
                                </div>

                                <div className="flex items-center justify-between rounded-2xl border border-slate-100 bg-slate-50 p-3 text-xs dark:border-slate-800 dark:bg-slate-900/60">
                                    <span className="font-semibold text-slate-500 dark:text-slate-400">دوره‌های قابل انتخاب</span>
                                    <span className="font-mono font-black text-slate-800 dark:text-slate-100">
                                        {fa(courses.length)}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div className={`${cardClass} p-5 sm:p-6`}>
                            <h2 className="mb-3 flex items-center gap-2 text-sm font-black text-slate-900 dark:text-white">
                                <GraduationCap size={17} className="text-[#0A58CA] dark:text-cyan-300" />
                                نکته
                            </h2>
                            <p className="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                پس از ذخیره تغییرات می‌توانید سؤال‌های آزمون را مدیریت کرده و در صورت آماده بودن، آزمون را منتشر کنید.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </TeacherLayout>
    );
}
