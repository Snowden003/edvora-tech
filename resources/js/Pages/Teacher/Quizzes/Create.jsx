import React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import TeacherLayout from '@/Layouts/TeacherLayout';
import {
    ArrowRight,
    BookOpen,
    CheckCircle2,
    Clock,
    FileText,
    GraduationCap,
    HelpCircle,
    Info,
    Lightbulb,
    ListChecks,
    Loader2,
    Plus,
    Repeat,
    Sparkles,
    Zap,
} from 'lucide-react';
import {
    FieldError,
    QuizHero,
    cardClass,
    inputClass,
    labelClass,
    primaryButtonClass,
    secondaryButtonClass,
    textareaClass,
} from '@/Components/Teacher/QuizUI';

const QUESTION_TYPE_HINTS = [
    { icon: ListChecks, color: 'text-blue-500 dark:text-cyan-300', title: 'چند گزینه‌ای', desc: 'بهترین گزینه برای سنجش مفاهیم' },
    { icon: CheckCircle2, color: 'text-emerald-500 dark:text-emerald-300', title: 'درست / نادرست', desc: 'بررسی سریع دانش دانشجو' },
    { icon: FileText, color: 'text-violet-500 dark:text-violet-300', title: 'جای خالی', desc: 'مناسب واژگان و فرمول‌ها' },
    { icon: HelpCircle, color: 'text-slate-500 dark:text-slate-300', title: 'پاسخ کوتاه', desc: 'پاسخ‌های تشریحی کوتاه' },
];

export default function Create({ courses = [] }) {
    const form = useForm({
        course_id: '',
        title: '',
        description: '',
        duration_minutes: '',
        xp_reward: 50,
        max_attempts: 1,
    });

    const submit = (event) => {
        event.preventDefault();
        form.post('/teacher/quizzes', { preserveScroll: true });
    };

    return (
        <TeacherLayout title="ساخت آزمون جدید - ادورا تک">
            <Head>
                <title>ساخت آزمون جدید - ادورا تک</title>
                <meta name="description" content="ساخت آزمون و کوییز جدید برای دوره‌های آموزشی در پنل اساتید ادورا تک." />
            </Head>

            <div className="mx-auto max-w-7xl space-y-6 pb-16">
                <QuizHero
                    badge={
                        <>
                            <GraduationCap size={13} />
                            ارزیابی و سنجش آموزشی
                        </>
                    }
                    title="ساخت آزمون جدید"
                    description="یک آزمون تعاملی برای سنجش دانش دانشجویان خود طراحی کنید."
                    icon={Sparkles}
                >
                    <Link href="/teacher/quizzes" className={secondaryButtonClass + ' !border-white/15 !bg-white/10 !text-white hover:!bg-white/20'}>
                        <ArrowRight size={16} />
                        بازگشت به آزمون‌ها
                    </Link>
                </QuizHero>

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    {/* Form */}
                    <div className={`lg:col-span-2 ${cardClass} p-5 sm:p-6`}>
                        <form onSubmit={submit} className="space-y-5">
                            <div>
                                <label htmlFor="course_id" className={labelClass}>
                                    انتخاب دوره
                                </label>
                                <select
                                    id="course_id"
                                    value={form.data.course_id}
                                    onChange={(event) => form.setData('course_id', event.target.value)}
                                    className={inputClass}
                                    required
                                >
                                    <option value="">یک دوره انتخاب کنید…</option>
                                    {courses.map((course) => (
                                        <option key={course.id} value={course.id}>
                                            {course.title}
                                        </option>
                                    ))}
                                </select>
                                <FieldError message={form.errors.course_id} />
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
                                    {form.processing ? <Loader2 size={16} className="animate-spin" /> : <Plus size={16} />}
                                    ساخت آزمون
                                </button>
                                <Link href="/teacher/quizzes" className={secondaryButtonClass}>
                                    انصراف
                                </Link>
                            </div>
                        </form>
                    </div>

                    {/* Side info */}
                    <div className="space-y-5">
                        <div className={`${cardClass} p-5 sm:p-6`}>
                            <h2 className="mb-4 flex items-center gap-2 text-sm font-black text-slate-900 dark:text-white">
                                <Info size={17} className="text-[#0A58CA] dark:text-cyan-300" />
                                راهنمای آزمون
                            </h2>
                            <ul className="space-y-3 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                                {[
                                    'آزمون‌ها برای مرور فصل‌ها و تمرین‌های کلاسی بسیار مناسب هستند.',
                                    'محدودیت زمانی را برای تمرین‌های آزاد خالی بگذارید.',
                                    'برای ایجاد انگیزه، پاداش XP را بین ۵۰ تا ۲۰۰ تعیین کنید.',
                                    'برای واژگان و مفاهیم کلیدی از سؤال جای خالی استفاده کنید.',
                                    'پس از ساخت آزمون، سؤال‌ها را اضافه کرده و آن را منتشر کنید.',
                                ].map((item) => (
                                    <li key={item} className="flex items-start gap-2">
                                        <CheckCircle2 size={15} className="mt-0.5 shrink-0 text-emerald-500 dark:text-emerald-400" />
                                        <span>{item}</span>
                                    </li>
                                ))}
                            </ul>
                        </div>

                        <div className={`${cardClass} p-5 sm:p-6`}>
                            <h2 className="mb-4 flex items-center gap-2 text-sm font-black text-slate-900 dark:text-white">
                                <Lightbulb size={17} className="text-amber-500 dark:text-amber-300" />
                                انواع سؤال
                            </h2>
                            <div className="divide-y divide-slate-100 dark:divide-white/10">
                                {QUESTION_TYPE_HINTS.map((item) => {
                                    const Icon = item.icon;
                                    return (
                                        <div key={item.title} className="flex items-start gap-3 py-3 first:pt-0 last:pb-0">
                                            <Icon size={16} className={`mt-0.5 shrink-0 ${item.color}`} />
                                            <div className="min-w-0">
                                                <p className="text-xs font-bold text-slate-800 dark:text-slate-100">{item.title}</p>
                                                <p className="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">{item.desc}</p>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        </div>

                        {courses.length === 0 && (
                            <div className="rounded-[22px] border border-amber-200 bg-amber-50 p-4 text-xs font-semibold leading-relaxed text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                                <span className="mb-1 flex items-center gap-1.5 font-black">
                                    <BookOpen size={15} />
                                    هنوز دوره‌ای ندارید
                                </span>
                                برای ساخت آزمون ابتدا باید حداقل یک دوره در پنل استاد ایجاد کنید.
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </TeacherLayout>
    );
}
