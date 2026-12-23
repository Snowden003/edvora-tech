import React, { useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import TeacherLayout from '@/Layouts/TeacherLayout';
import {
    AlertCircle,
    ArrowRight,
    CheckCircle2,
    Clock,
    GraduationCap,
    HelpCircle,
    ListChecks,
    Loader2,
    Pencil,
    Plus,
    Repeat,
    Send,
    Sparkles,
    Trash2,
    Zap,
} from 'lucide-react';
import {
    FieldError,
    QuizHero,
    QuizStatCard,
    cardClass,
    fa,
    inputClass,
    labelClass,
    primaryButtonClass,
    questionTypeMeta,
    secondaryButtonClass,
    textareaClass,
} from '@/Components/Teacher/QuizUI';

const QUESTION_TYPES = [
    { value: 'multiple_choice', label: 'چند گزینه‌ای' },
    { value: 'true_false', label: 'درست / نادرست' },
    { value: 'short_answer', label: 'پاسخ کوتاه' },
    { value: 'fill_in_blank', label: 'جای خالی' },
];

const OPTION_LABELS = ['A', 'B', 'C', 'D'];

export default function Questions({ quiz = {} }) {
    const questions = quiz.questions || [];
    const [formError, setFormError] = useState('');

    const form = useForm({
        type: 'multiple_choice',
        question: '',
        options: ['', '', '', ''],
        blank_answers: [''],
        correct_answer: '',
    });

    const type = form.data.type;
    const meta = questionTypeMeta(type);

    const setOption = (index, value) => {
        const next = [...form.data.options];
        next[index] = value;
        form.setData('options', next);
    };

    const setBlank = (index, value) => {
        const next = [...form.data.blank_answers];
        next[index] = value;
        form.setData('blank_answers', next);
    };

    const addBlank = () => {
        form.setData('blank_answers', [...form.data.blank_answers, '']);
    };

    const removeBlank = (index) => {
        if (form.data.blank_answers.length <= 1) return;
        form.setData(
            'blank_answers',
            form.data.blank_answers.filter((_, i) => i !== index)
        );
    };

    const resetForm = () => {
        form.setData({
            type: 'multiple_choice',
            question: '',
            options: ['', '', '', ''],
            blank_answers: [''],
            correct_answer: '',
        });
        form.clearErrors();
        setFormError('');
    };

    const submit = (event) => {
        event.preventDefault();
        setFormError('');

        if (!form.data.question.trim()) {
            setFormError('متن سؤال را وارد کنید.');
            return;
        }

        if (type === 'multiple_choice') {
            const filledOptions = form.data.options.map((option) => option.trim()).filter(Boolean);
            if (filledOptions.length < 2) {
                setFormError('حداقل دو گزینه برای سؤال چند گزینه‌ای وارد کنید.');
                return;
            }
            if (!form.data.correct_answer.trim()) {
                setFormError('پاسخ صحیح را وارد کنید.');
                return;
            }
        }

        if (type === 'true_false' && !['True', 'False'].includes(form.data.correct_answer)) {
            setFormError('یکی از گزینه‌های درست یا نادرست را انتخاب کنید.');
            return;
        }

        if (type === 'fill_in_blank' && !form.data.blank_answers.some((answer) => answer.trim())) {
            setFormError('حداقل پاسخ یک جای خالی را وارد کنید.');
            return;
        }

        form.post(`/teacher/quizzes/${quiz.id}/questions`, {
            preserveScroll: true,
            onSuccess: () => resetForm(),
        });
    };

    const handleDelete = (question) => {
        if (!window.confirm('این سؤال حذف شود؟ این عملیات قابل بازگشت نیست.')) return;
        router.delete(`/teacher/quizzes/${quiz.id}/questions/${question.id}`, { preserveScroll: true });
    };

    const handlePublish = () => {
        router.post(`/teacher/quizzes/${quiz.id}/publish`, {}, { preserveScroll: true });
    };

    return (
        <TeacherLayout title={`مدیریت سؤال‌های ${quiz.title || 'آزمون'} - ادورا تک`}>
            <Head>
                <title>{`مدیریت سؤال‌های ${quiz.title || 'آزمون'} - ادورا تک`}</title>
                <meta name="description" content="افزودن و مدیریت سؤال‌های آزمون در پنل اساتید ادورا تک." />
            </Head>

            <div className="mx-auto max-w-7xl space-y-6 pb-16">
                <QuizHero
                    badge={
                        <>
                            <ListChecks size={13} />
                            مدیریت سؤال‌ها
                        </>
                    }
                    title="مدیریت سؤال‌های آزمون"
                    description={`${quiz.title || 'آزمون'} • ${quiz.course?.title || 'دوره آموزشی'}`}
                    icon={GraduationCap}
                >
                    {!quiz.is_published ? (
                        <button
                            type="button"
                            onClick={handlePublish}
                            disabled={questions.length === 0}
                            title={questions.length === 0 ? 'برای انتشار حداقل یک سؤال اضافه کنید' : undefined}
                            className="inline-flex items-center justify-center gap-2 rounded-2xl border border-emerald-400/30 bg-emerald-500/90 px-5 py-3 text-xs font-bold text-white shadow-lg shadow-emerald-500/20 transition-all hover:bg-emerald-500 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50"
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
                    <Link
                        href={`/teacher/quizzes/${quiz.id}`}
                        className={secondaryButtonClass + ' !border-white/15 !bg-white/10 !text-white hover:!bg-white/20'}
                    >
                        <ArrowRight size={16} />
                        بازگشت به آزمون
                    </Link>
                </QuizHero>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <QuizStatCard icon={HelpCircle} label="تعداد سؤال‌ها" value={questions.length} hint="مجموع سؤال‌های ثبت‌شده" tone="blue" />
                    <QuizStatCard icon={Clock} label="مدت زمان" value={quiz.duration_minutes || 0} suffix=" دقیقه" hint="زمان پاسخ‌دهی دانشجو" tone="violet" />
                    <QuizStatCard icon={Zap} label="پاداش XP" value={quiz.xp_reward || 0} suffix=" XP" hint="امتیاز تکمیل آزمون" tone="amber" />
                    <QuizStatCard icon={Repeat} label="حداکثر تلاش" value={quiz.max_attempts || 1} suffix=" بار" hint="تعداد مجاز شرکت" tone="emerald" />
                </div>

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-5">
                    {/* Add question form */}
                    <div className={`lg:col-span-2 ${cardClass} p-5 sm:p-6`}>
                        <h2 className="mb-5 flex items-center gap-2 text-sm font-black text-slate-900 dark:text-white">
                            <span className="flex h-8 w-8 items-center justify-center rounded-xl bg-blue-50 text-[#0A58CA] dark:bg-cyan-500/10 dark:text-cyan-300">
                                <Plus size={17} />
                            </span>
                            افزودن سؤال جدید
                        </h2>

                        <form onSubmit={submit} className="space-y-4">
                            <div>
                                <label htmlFor="type" className={labelClass}>
                                    نوع سؤال
                                </label>
                                <select
                                    id="type"
                                    value={type}
                                    onChange={(event) => {
                                        form.setData('type', event.target.value);
                                        form.setData('correct_answer', '');
                                        setFormError('');
                                    }}
                                    className={inputClass}
                                >
                                    {QUESTION_TYPES.map((item) => (
                                        <option key={item.value} value={item.value}>
                                            {item.label}
                                        </option>
                                    ))}
                                </select>
                                <FieldError message={form.errors.type} />
                            </div>

                            <div>
                                <label htmlFor="question" className={labelClass}>
                                    متن سؤال
                                </label>
                                <textarea
                                    id="question"
                                    value={form.data.question}
                                    onChange={(event) => form.setData('question', event.target.value)}
                                    className={textareaClass}
                                    rows={3}
                                    placeholder="متن سؤال را اینجا بنویسید…"
                                    required
                                />
                                {type === 'fill_in_blank' && (
                                    <p className="mt-1.5 rounded-xl border border-violet-200 bg-violet-50 px-3 py-2 text-[10px] font-medium leading-relaxed text-violet-700 dark:border-violet-500/30 dark:bg-violet-500/10 dark:text-violet-300">
                                        برای مشخص کردن جای خالی از <code className="font-bold">[blank]</code> یا <code className="font-bold">___</code> در متن سؤال استفاده کنید.
                                    </p>
                                )}
                                <FieldError message={form.errors.question} />
                            </div>

                            {type === 'multiple_choice' && (
                                <div className="space-y-3">
                                    <label className={labelClass}>گزینه‌های پاسخ</label>
                                    {form.data.options.map((option, index) => (
                                        <div key={index} className="flex items-center gap-2">
                                            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-50 font-mono text-xs font-black text-[#0A58CA] dark:bg-cyan-500/10 dark:text-cyan-300">
                                                {OPTION_LABELS[index]}
                                            </span>
                                            <input
                                                type="text"
                                                value={option}
                                                onChange={(event) => setOption(index, event.target.value)}
                                                className={inputClass}
                                                placeholder={`گزینه ${OPTION_LABELS[index]}${index < 2 ? '' : ' (اختیاری)'}`}
                                            />
                                        </div>
                                    ))}
                                    <FieldError message={form.errors.options} />
                                </div>
                            )}

                            {type === 'fill_in_blank' && (
                                <div className="space-y-3">
                                    <label className={labelClass}>پاسخ صحیح جای خالی‌ها</label>
                                    {form.data.blank_answers.map((answer, index) => (
                                        <div key={index} className="flex items-center gap-2">
                                            <span className="w-16 shrink-0 text-[11px] font-bold text-slate-500 dark:text-slate-400">
                                                جای خالی {fa(index + 1)}
                                            </span>
                                            <input
                                                type="text"
                                                value={answer}
                                                onChange={(event) => setBlank(index, event.target.value)}
                                                className={inputClass}
                                                placeholder={`پاسخ صحیح جای خالی ${fa(index + 1)}`}
                                            />
                                            {form.data.blank_answers.length > 1 && (
                                                <button
                                                    type="button"
                                                    onClick={() => removeBlank(index)}
                                                    className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-rose-200 bg-rose-50 text-rose-600 transition-colors hover:bg-rose-100 dark:border-rose-500/25 dark:bg-rose-500/10 dark:text-rose-300"
                                                    aria-label="حذف جای خالی"
                                                >
                                                    <Trash2 size={15} />
                                                </button>
                                            )}
                                        </div>
                                    ))}
                                    <button
                                        type="button"
                                        onClick={addBlank}
                                        className="inline-flex items-center gap-1.5 rounded-xl border border-blue-200 bg-blue-50 px-3 py-2 text-[11px] font-bold text-[#0A58CA] transition-colors hover:bg-blue-100 dark:border-cyan-500/25 dark:bg-cyan-500/10 dark:text-cyan-300 dark:hover:bg-cyan-500/20"
                                    >
                                        <Plus size={14} />
                                        افزودن جای خالی دیگر
                                    </button>
                                    <FieldError message={form.errors.blank_answers} />
                                </div>
                            )}

                            {type === 'true_false' && (
                                <div>
                                    <label className={labelClass}>پاسخ صحیح</label>
                                    <div className="grid grid-cols-2 gap-2">
                                        {[
                                            { value: 'True', label: 'درست (True)' },
                                            { value: 'False', label: 'نادرست (False)' },
                                        ].map((item) => {
                                            const active = form.data.correct_answer === item.value;
                                            return (
                                                <button
                                                    key={item.value}
                                                    type="button"
                                                    onClick={() => form.setData('correct_answer', item.value)}
                                                    className={`flex h-11 items-center justify-center gap-1.5 rounded-2xl border text-xs font-bold transition-all ${
                                                        active
                                                            ? 'border-[#0A58CA] bg-blue-50 text-[#0A58CA] dark:border-cyan-400 dark:bg-cyan-500/15 dark:text-cyan-300'
                                                            : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800'
                                                    }`}
                                                >
                                                    {active && <CheckCircle2 size={14} />}
                                                    {item.label}
                                                </button>
                                            );
                                        })}
                                    </div>
                                </div>
                            )}

                            {(type === 'multiple_choice' || type === 'short_answer') && (
                                <div>
                                    <label htmlFor="correct_answer" className={labelClass}>
                                        پاسخ صحیح
                                    </label>
                                    <input
                                        id="correct_answer"
                                        type="text"
                                        value={form.data.correct_answer}
                                        onChange={(event) => form.setData('correct_answer', event.target.value)}
                                        className={inputClass}
                                        placeholder={
                                            type === 'multiple_choice'
                                                ? 'متن دقیق گزینه صحیح را وارد کنید'
                                                : 'پاسخ صحیح (جهت راهنمایی مدرس)'
                                        }
                                    />
                                    <p className="mt-1.5 text-[10px] font-medium text-slate-400 dark:text-slate-500">
                                        {type === 'multiple_choice'
                                            ? 'باید دقیقاً با متن یکی از گزینه‌ها یکسان باشد.'
                                            : 'این پاسخ فقط برای مرجع مدرس ذخیره می‌شود.'}
                                    </p>
                                    <FieldError message={form.errors.correct_answer} />
                                </div>
                            )}

                            {formError && (
                                <div className="flex items-start gap-2 rounded-2xl border border-rose-200 bg-rose-50 px-3.5 py-3 text-[11px] font-bold text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                                    <AlertCircle size={15} className="mt-0.5 shrink-0" />
                                    <span>{formError}</span>
                                </div>
                            )}

                            <button type="submit" disabled={form.processing} className={`${primaryButtonClass} w-full`}>
                                {form.processing ? <Loader2 size={16} className="animate-spin" /> : <Plus size={16} />}
                                افزودن سؤال
                            </button>
                        </form>
                    </div>

                    {/* Questions list */}
                    <div className={`lg:col-span-3 ${cardClass} overflow-hidden`}>
                        <div className="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-white/10 sm:px-6">
                            <div className="flex items-center gap-3">
                                <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 text-[#0A58CA] dark:bg-cyan-500/10 dark:text-cyan-300">
                                    <ListChecks size={18} />
                                </span>
                                <div>
                                    <h2 className="text-sm font-black text-slate-900 dark:text-white">سؤال‌های آزمون</h2>
                                    <p className="text-[10px] font-medium text-slate-400 dark:text-slate-500">
                                        {fa(questions.length)} سؤال ثبت شده است
                                    </p>
                                </div>
                            </div>
                        </div>

                        {questions.length > 0 ? (
                            <div className="divide-y divide-slate-100 dark:divide-white/10">
                                {questions.map((question, index) => {
                                    const qMeta = questionTypeMeta(question.type);
                                    return (
                                        <div key={question.id} className="p-5 transition-colors hover:bg-slate-50/70 dark:hover:bg-white/[0.02] sm:px-6">
                                            <div className="flex items-start gap-3">
                                                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-slate-100 font-mono text-xs font-black text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                                    {fa(question.order || index + 1)}
                                                </span>

                                                <div className="min-w-0 flex-1 space-y-2">
                                                    <p className="whitespace-pre-line text-xs font-bold leading-relaxed text-slate-800 dark:text-slate-100">
                                                        {question.question}
                                                    </p>

                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <span className={`inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[10px] font-bold ${qMeta.badge}`}>
                                                            {qMeta.label}
                                                        </span>
                                                        <span className="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                                            {fa(question.points ?? 1)} امتیاز
                                                        </span>
                                                    </div>

                                                    {question.type === 'multiple_choice' && question.options?.length > 0 && (
                                                        <div className="grid grid-cols-1 gap-1.5 pt-1 sm:grid-cols-2">
                                                            {question.options.map((option, optIndex) => (
                                                                <div
                                                                    key={optIndex}
                                                                    className={`flex items-center gap-2 rounded-xl border px-2.5 py-1.5 text-[11px] font-medium ${
                                                                        option === question.correct_answer
                                                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300'
                                                                            : 'border-slate-100 bg-slate-50 text-slate-600 dark:border-slate-800 dark:bg-slate-900/60 dark:text-slate-400'
                                                                    }`}
                                                                >
                                                                    <span className="font-mono font-black">{OPTION_LABELS[optIndex] || optIndex + 1}.</span>
                                                                    <span className="truncate">{option}</span>
                                                                    {option === question.correct_answer && <CheckCircle2 size={12} className="ms-auto shrink-0" />}
                                                                </div>
                                                            ))}
                                                        </div>
                                                    )}

                                                    {question.type === 'fill_in_blank' && question.blank_answers?.length > 0 && (
                                                        <div className="flex flex-wrap gap-1.5 pt-1">
                                                            {question.blank_answers.map((answer, blankIndex) => (
                                                                <span
                                                                    key={blankIndex}
                                                                    className="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[10px] font-bold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300"
                                                                >
                                                                    جای خالی {fa(blankIndex + 1)}: {answer}
                                                                </span>
                                                            ))}
                                                        </div>
                                                    )}

                                                    {question.type === 'true_false' && question.correct_answer && (
                                                        <p className="text-[11px] font-bold text-emerald-600 dark:text-emerald-400">
                                                            پاسخ صحیح: {question.correct_answer === 'True' ? 'درست' : 'نادرست'}
                                                        </p>
                                                    )}

                                                    {question.type === 'short_answer' && question.correct_answer && (
                                                        <p className="text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                                            پاسخ مرجع: {question.correct_answer}
                                                        </p>
                                                    )}
                                                </div>

                                                <button
                                                    type="button"
                                                    onClick={() => handleDelete(question)}
                                                    className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-rose-200 bg-rose-50 text-rose-600 transition-colors hover:bg-rose-100 dark:border-rose-500/25 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:bg-rose-500/20"
                                                    title="حذف سؤال"
                                                    aria-label="حذف سؤال"
                                                >
                                                    <Trash2 size={15} />
                                                </button>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        ) : (
                            <div className="flex flex-col items-center justify-center px-6 py-14 text-center">
                                <div className="mb-4 flex h-16 w-16 items-center justify-center rounded-3xl bg-blue-50 text-blue-500 dark:bg-cyan-500/10 dark:text-cyan-300">
                                    <HelpCircle size={30} />
                                </div>
                                <h3 className="text-sm font-black text-slate-900 dark:text-white">هنوز سؤالی اضافه نشده است</h3>
                                <p className="mt-1.5 max-w-sm text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                    از فرم سمت راست اولین سؤال آزمون را اضافه کنید.
                                </p>
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </TeacherLayout>
    );
}
