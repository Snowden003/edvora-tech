import React, { memo } from 'react';
import { formatPersianNumber } from '@/Utils/format';

const TONES = {
    blue: {
        card: 'dark:from-slate-900/95 dark:to-cyan-950/30 dark:border-cyan-500/25 hover:dark:border-cyan-400/60 hover:dark:shadow-[0_0_25px_-5px_rgba(6,182,212,0.4)]',
        iconBox: 'bg-[#0A58CA]/10 dark:bg-cyan-500/15 text-[#0A58CA] dark:text-cyan-400 dark:border dark:border-cyan-500/30 dark:shadow-[0_0_12px_rgba(6,182,212,0.3)]',
        icon: 'drop-shadow-[0_0_8px_rgba(0,240,255,0.4)]',
        badge: 'bg-[#0A58CA]/10 dark:bg-cyan-500/20 text-[#0A58CA] dark:text-cyan-300 border border-transparent dark:border-cyan-500/30',
        label: 'text-slate-500 dark:text-cyan-300/70',
        value: 'text-[#111827] dark:text-white',
    },
    emerald: {
        card: 'dark:from-slate-900/95 dark:to-emerald-950/30 dark:border-emerald-500/25 hover:dark:border-emerald-400/60 hover:dark:shadow-[0_0_25px_-5px_rgba(16,185,129,0.4)]',
        iconBox: 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 dark:border dark:border-emerald-500/30 dark:shadow-[0_0_12px_rgba(16,185,129,0.3)]',
        icon: 'drop-shadow-[0_0_8px_rgba(16,185,129,0.4)]',
        badge: 'bg-emerald-50 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 border border-emerald-200/60 dark:border-emerald-500/30',
        label: 'text-slate-500 dark:text-emerald-300/70',
        value: 'text-emerald-600 dark:text-emerald-400',
    },
    sky: {
        card: 'dark:from-slate-900/95 dark:to-blue-950/30 dark:border-blue-500/25 hover:dark:border-blue-400/60 hover:dark:shadow-[0_0_25px_-5px_rgba(37,99,235,0.4)]',
        iconBox: 'bg-blue-50 dark:bg-blue-500/15 text-[#0A58CA] dark:text-blue-400 dark:border dark:border-blue-500/30 dark:shadow-[0_0_12px_rgba(37,99,235,0.3)]',
        icon: 'drop-shadow-[0_0_8px_rgba(37,99,235,0.4)]',
        badge: 'bg-blue-50 dark:bg-blue-500/20 text-[#0A58CA] dark:text-blue-300 border border-blue-200/60 dark:border-blue-500/30',
        label: 'text-slate-500 dark:text-blue-300/70',
        value: 'text-[#0A58CA] dark:text-cyan-400',
    },
    amber: {
        card: 'dark:from-slate-900/95 dark:to-amber-950/30 dark:border-amber-500/25 hover:dark:border-amber-400/60 hover:dark:shadow-[0_0_25px_-5px_rgba(245,158,11,0.4)]',
        iconBox: 'bg-amber-50 dark:bg-amber-500/15 text-[#F59E0B] dark:text-amber-400 dark:border dark:border-amber-500/30 dark:shadow-[0_0_12px_rgba(245,158,11,0.3)]',
        icon: 'fill-amber-500 text-amber-500 drop-shadow-[0_0_8px_rgba(245,158,11,0.5)]',
        badge: 'bg-amber-50 dark:bg-amber-500/20 text-amber-700 dark:text-amber-300 border border-amber-200/60 dark:border-amber-500/30',
        label: 'text-slate-500 dark:text-amber-300/70',
        value: 'text-amber-600 dark:text-amber-400',
    },
};

function DashboardStatCard({ icon: Icon, tone = 'blue', badge, label, value, suffix }) {
    const t = TONES[tone] || TONES.blue;

    return (
        <div
            className={`group flex flex-col justify-between rounded-[22px] border border-[#E5EAF2] bg-white p-3.5 shadow-xs transition-[box-shadow,border-color] duration-200 hover:shadow-md sm:p-6 dark:bg-gradient-to-br ${t.card}`}
        >
            <div className="mb-2 flex items-center justify-between sm:mb-4">
                <div className={`flex h-9 w-9 items-center justify-center rounded-xl transition-transform duration-200 group-hover:scale-105 sm:h-12 sm:w-12 sm:rounded-2xl ${t.iconBox}`}>
                    <Icon className={`h-[18px] w-[18px] sm:h-6 sm:w-6 ${t.icon}`} />
                </div>
                <span className={`hidden rounded-full px-2.5 py-1 text-[11px] font-bold sm:inline-block ${t.badge}`}>
                    {badge}
                </span>
            </div>
            <div>
                <p className={`text-[11px] font-bold sm:text-xs ${t.label}`}>{label}</p>
                <h3 className={`rtl-num font-vazir mt-0.5 flex items-baseline gap-1 text-xl font-black tracking-tight sm:mt-1 sm:text-3xl ${t.value}`}>
                    <span>{formatPersianNumber(value)}</span>
                    {suffix && <span className="text-xs font-bold text-amber-500 sm:text-base">{suffix}</span>}
                </h3>
            </div>
        </div>
    );
}

export default memo(DashboardStatCard);
