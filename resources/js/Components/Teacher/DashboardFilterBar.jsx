import React, { memo, useEffect, useState } from 'react';
import { Search, Filter, RotateCcw, Loader2 } from 'lucide-react';
import { formatPersianNumber } from '@/Utils/format';

const FIELD_CLASS =
    'w-full rounded-xl border border-[#E5EAF2] bg-[#F5F8FC] text-xs text-[#111827] transition-[border-color,box-shadow] duration-150 placeholder:text-slate-400 focus:border-[#0A58CA] focus:outline-none focus:ring-2 focus:ring-[#0A58CA]/20 dark:border-white/10 dark:bg-[#030917]/90 dark:text-white dark:placeholder:text-slate-500 dark:focus:border-cyan-400 dark:focus:ring-cyan-500/30 sm:text-sm';

function chipClass(active, activeClass, idleClass) {
    return `shrink-0 whitespace-nowrap rounded-xl px-3.5 py-1.5 text-xs font-bold transition-colors duration-150 ${
        active ? activeClass : idleClass
    }`;
}

function DashboardFilterBar({
    filters = {},
    courses = [],
    enrolledTotal = 0,
    activeEnrolled = 0,
    completedCount = 0,
    filtering = false,
    onApply,
    onReset,
}) {
    const [searchTerm, setSearchTerm] = useState(filters?.search || '');
    const [selectedCourse, setSelectedCourse] = useState(filters?.course_id || '');
    const [selectedStatus, setSelectedStatus] = useState(filters?.status || '');

    useEffect(() => {
        setSearchTerm(filters?.search || '');
        setSelectedCourse(filters?.course_id || '');
        setSelectedStatus(filters?.status || '');
    }, [filters?.search, filters?.course_id, filters?.status]);

    const safeCourses = Array.isArray(courses) ? courses : Object.values(courses || {});

    const applyWith = (status) => {
        setSelectedStatus(status);
        onApply({
            search: searchTerm,
            course_id: selectedCourse,
            status,
        });
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        onApply({
            search: searchTerm,
            course_id: selectedCourse,
            status: selectedStatus,
        });
    };

    const handleReset = () => {
        setSearchTerm('');
        setSelectedCourse('');
        setSelectedStatus('');
        onReset();
    };

    const hasFilter = Boolean(searchTerm || selectedCourse || selectedStatus);

    return (
        <div className="space-y-3.5 rounded-[24px] border border-[#E5EAF2] bg-white p-4 shadow-xs dark:border-cyan-500/25 dark:bg-gradient-to-br dark:from-[#071328] dark:to-[#040e24] dark:shadow-[0_15px_40px_-10px_rgba(0,0,0,0.5)] sm:p-6">
            {/* Quick Status Filter Chips */}
            <div className="scrollbar-none flex items-center gap-2 overflow-x-auto pb-1" dir="rtl">
                <button
                    type="button"
                    onClick={() => applyWith('')}
                    className={chipClass(
                        !selectedStatus,
                        'bg-[#0A58CA] text-white shadow-xs dark:bg-gradient-to-r dark:from-cyan-500 dark:to-blue-600 dark:shadow-[0_0_15px_rgba(0,240,255,0.3)]',
                        'border border-[#E5EAF2] bg-[#F5F8FC] text-slate-600 hover:bg-slate-200/70 dark:border-white/10 dark:bg-[#030917]/80 dark:text-slate-300 dark:hover:border-cyan-500/30 dark:hover:bg-[#0c1a36]'
                    )}
                >
                    همه دانشجویان ({formatPersianNumber(enrolledTotal)})
                </button>
                <button
                    type="button"
                    onClick={() => applyWith('active')}
                    className={chipClass(
                        selectedStatus === 'active',
                        'bg-emerald-600 text-white shadow-xs dark:shadow-[0_0_15px_rgba(16,185,129,0.3)]',
                        'border border-emerald-200/70 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-400 dark:hover:bg-emerald-500/20'
                    )}
                >
                    فعال ({formatPersianNumber(activeEnrolled)})
                </button>
                <button
                    type="button"
                    onClick={() => applyWith('completed')}
                    className={chipClass(
                        selectedStatus === 'completed',
                        'bg-[#1683F7] text-white shadow-xs dark:shadow-[0_0_15px_rgba(14,165,233,0.3)]',
                        'border border-blue-200/70 bg-blue-50 text-[#0A58CA] hover:bg-blue-100 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-cyan-400 dark:hover:bg-blue-500/20'
                    )}
                >
                    تکمیل‌شده ({formatPersianNumber(completedCount)})
                </button>
                <button
                    type="button"
                    onClick={() => applyWith('banned')}
                    className={chipClass(
                        selectedStatus === 'banned',
                        'bg-rose-600 text-white shadow-xs dark:shadow-[0_0_15px_rgba(244,63,94,0.3)]',
                        'border border-rose-200/70 bg-rose-50 text-rose-700 hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-400 dark:hover:bg-rose-500/20'
                    )}
                >
                    مسدودشده
                </button>
            </div>

            <form onSubmit={handleSubmit} className="space-y-3">
                <div className="flex flex-col items-stretch gap-2.5 md:flex-row md:items-center">
                    {/* Search Input */}
                    <div className="relative flex-1">
                        <div className="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 dark:text-cyan-400">
                            <Search size={17} />
                        </div>
                        <input
                            type="text"
                            value={searchTerm}
                            onChange={(e) => setSearchTerm(e.target.value)}
                            placeholder="جستجوی نام یا ایمیل دانشجو..."
                            className={`${FIELD_CLASS} py-2.5 pl-3 pr-10`}
                        />
                    </div>

                    {/* Courses Dropdown */}
                    <div className="w-full md:w-56">
                        <select
                            value={selectedCourse}
                            onChange={(e) => setSelectedCourse(e.target.value)}
                            className={`${FIELD_CLASS} cursor-pointer px-3.5 py-2.5`}
                        >
                            <option value="" className="dark:bg-[#071328]">همه دوره‌های من</option>
                            {safeCourses.map((c) => (
                                <option key={c.id} value={c.id} className="dark:bg-[#071328]">
                                    {c.title}
                                </option>
                            ))}
                        </select>
                    </div>

                    {/* Action Buttons: Filter & Reset */}
                    <div className="flex items-center gap-2">
                        <button
                            type="submit"
                            disabled={filtering}
                            className="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#0A58CA] px-5 py-2.5 text-xs font-bold text-white shadow-xs transition-[background-color,transform] duration-150 hover:bg-[#1683F7] active:scale-95 disabled:cursor-wait disabled:opacity-70 dark:bg-gradient-to-r dark:from-cyan-500 dark:to-blue-600 dark:shadow-[0_0_15px_rgba(0,240,255,0.25)] dark:hover:from-cyan-400 dark:hover:to-blue-500 md:flex-initial sm:text-sm"
                        >
                            {filtering ? <Loader2 size={15} className="animate-spin" /> : <Filter size={15} />}
                            <span>{filtering ? 'در حال اعمال...' : 'اعمال فیلتر'}</span>
                        </button>

                        {hasFilter && (
                            <button
                                type="button"
                                onClick={handleReset}
                                title="پاک کردن فیلترها"
                                className="shrink-0 rounded-xl border border-transparent bg-slate-100 p-2.5 text-slate-600 transition-colors duration-150 hover:bg-slate-200 dark:border-white/10 dark:bg-[#0c1a36] dark:text-slate-300 dark:hover:bg-[#12264f]"
                                aria-label="پاک کردن فیلترها"
                            >
                                <RotateCcw size={16} />
                            </button>
                        )}
                    </div>
                </div>
            </form>
        </div>
    );
}

export default memo(DashboardFilterBar);
