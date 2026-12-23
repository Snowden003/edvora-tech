import React from 'react';
import { formatPersianNumber } from '@/Utils/format';

export const fa = formatPersianNumber;

export const cardClass =
    'rounded-[24px] border border-[#E5EAF2] bg-white shadow-sm dark:border-cyan-500/20 dark:bg-[#071328]/85';

export const labelClass = 'mb-2 block text-xs font-bold text-slate-700 dark:text-slate-200';

export const inputClass =
    'h-12 w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 text-sm font-medium text-slate-800 placeholder-slate-400 transition-all focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:placeholder-slate-500 dark:focus:bg-slate-900';

export const textareaClass =
    'w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-medium leading-relaxed text-slate-800 placeholder-slate-400 transition-all focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:placeholder-slate-500 dark:focus:bg-slate-900';

export const primaryButtonClass =
    'inline-flex items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-cyan-500 to-blue-600 px-5 py-3 text-xs font-bold text-white shadow-lg shadow-cyan-500/25 transition-all hover:from-cyan-400 hover:to-blue-500 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60';

export const secondaryButtonClass =
    'inline-flex items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3 text-xs font-bold text-slate-600 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800';

const TONES = {
    blue: 'bg-blue-50 text-[#0A58CA] border-blue-100 dark:bg-cyan-500/10 dark:text-cyan-300 dark:border-cyan-500/25',
    emerald: 'bg-emerald-50 text-emerald-600 border-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:border-emerald-500/25',
    amber: 'bg-amber-50 text-amber-600 border-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:border-amber-500/25',
    violet: 'bg-violet-50 text-violet-600 border-violet-100 dark:bg-violet-500/10 dark:text-violet-300 dark:border-violet-500/25',
    rose: 'bg-rose-50 text-rose-600 border-rose-100 dark:bg-rose-500/10 dark:text-rose-300 dark:border-rose-500/25',
};

export function QuizStatCard({ icon: Icon, label, value, hint, suffix = '', tone = 'blue' }) {
    return (
        <div className="flex items-center gap-4 rounded-[22px] border border-[#E5EAF2] bg-white p-5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md dark:border-cyan-500/20 dark:bg-[#071328]/85">
            <div className={`flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border ${TONES[tone] || TONES.blue}`}>
                <Icon size={22} />
            </div>
            <div className="min-w-0">
                <p className="text-[11px] font-bold text-slate-500 dark:text-slate-400">{label}</p>
                <p className="mt-0.5 text-2xl font-black tracking-tight text-slate-900 dark:text-white">
                    {value === null || value === undefined ? '—' : fa(value)}
                    {suffix}
                </p>
                {hint && <p className="mt-0.5 truncate text-[10px] font-medium text-slate-400 dark:text-slate-500">{hint}</p>}
            </div>
        </div>
    );
}

export function FieldError({ message }) {
    if (!message) return null;
    return <p className="mt-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400">{message}</p>;
}

export function QuizHero({ badge, title, description, icon: Icon, children }) {
    return (
        <div className="relative overflow-hidden rounded-[26px] border border-slate-800/80 bg-gradient-to-br from-[#030712] via-[#09152e] to-[#040e24] p-6 text-white shadow-xl sm:p-8 dark:border-cyan-500/30">
            <div className="pointer-events-none absolute inset-0" aria-hidden="true">
                <div className="absolute -top-16 -left-12 h-48 w-48 rounded-full bg-cyan-400/15 blur-3xl" />
                <div className="absolute -bottom-20 right-0 h-56 w-56 rounded-full bg-blue-600/25 blur-3xl" />
                {Icon && <Icon className="absolute top-5 left-6 hidden text-cyan-400/15 sm:block" size={42} />}
            </div>

            <div className="relative z-10 flex flex-col items-start justify-between gap-5 sm:flex-row sm:items-center">
                <div className="min-w-0 space-y-2">
                    {badge && (
                        <span className="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[11px] font-bold text-cyan-300 backdrop-blur-md">
                            {badge}
                        </span>
                    )}
                    <h1 className="text-2xl font-black leading-tight text-white sm:text-3xl">{title}</h1>
                    {description && (
                        <p className="max-w-2xl text-xs leading-relaxed text-blue-100 sm:text-sm">{description}</p>
                    )}
                </div>

                {children && <div className="flex w-full shrink-0 flex-wrap items-center gap-2 sm:w-auto">{children}</div>}
            </div>
        </div>
    );
}

export const QUESTION_TYPE_META = {
    multiple_choice: {
        label: 'چند گزینه‌ای',
        badge: 'border-blue-200 bg-blue-50 text-[#0A58CA] dark:border-cyan-500/25 dark:bg-cyan-500/10 dark:text-cyan-300',
    },
    true_false: {
        label: 'درست / نادرست',
        badge: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/25 dark:bg-emerald-500/10 dark:text-emerald-300',
    },
    fill_in_blank: {
        label: 'جای خالی',
        badge: 'border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-500/25 dark:bg-violet-500/10 dark:text-violet-300',
    },
    short_answer: {
        label: 'پاسخ کوتاه',
        badge: 'border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
    },
};

export function questionTypeMeta(type) {
    return (
        QUESTION_TYPE_META[type] || {
            label: 'سؤال',
            badge: 'border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
        }
    );
}
