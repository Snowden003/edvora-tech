import React, { useState, useEffect, useMemo } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import TeacherLayout from '@/Layouts/TeacherLayout';
import { useTheme } from '@/Context/ThemeContext';
import {
    BookOpen, Star, Activity, Search, Clock, BarChart2,
    Eye, X, Sparkles, RotateCcw, ArrowUpRight,
    Zap, MessageSquare, LayoutGrid, List, Flame, Layers, BookMarked,
    Filter, MoreVertical, Settings, Users2, Calendar
} from 'lucide-react';

// Format Persian Number
function fp(val) {
    if (val === null || val === undefined || isNaN(val)) return '۰';
    return Number(val).toLocaleString('fa-IR');
}

function levelFa(l) {
    return { beginner: 'مقدماتی', intermediate: 'متوسط', advanced: 'پیشرفته' }[l] || l || 'عمومی';
}

function sc(status) {
    if (status === 'published' || status === 'active')
        return { label: 'منتشر شده', className: 'bg-emerald-500/10 text-emerald-500 border-emerald-500/20', dot: 'bg-emerald-500' };
    if (status === 'draft')
        return { label: 'پیش‌نویس', className: 'bg-amber-500/10 text-amber-500 border-amber-500/20', dot: 'bg-amber-500' };
    return { label: 'آرشیو', className: 'bg-slate-500/10 text-slate-500 border-slate-500/20', dot: 'bg-slate-500' };
}

function CourseCard({ course }) {
    const st = sc(course.status);
    const thumb = course.thumbnail_url
        || (course.thumbnail ? (course.thumbnail.startsWith('http') ? course.thumbnail : `/storage/${course.thumbnail}`) : null)
        || 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=700&h=400&fit=crop';

    return (
        <div className="group relative flex flex-col bg-white dark:bg-[#0b1528] rounded-3xl border border-slate-200 dark:border-white/5 shadow-sm hover:shadow-xl hover:border-brand-500/30 dark:hover:border-cyan-500/30 transition-all duration-300 overflow-hidden">
            {/* Thumbnail Area */}
            <div className="relative aspect-[16/9] overflow-hidden">
                <img 
                    src={thumb} 
                    alt={course.title} 
                    className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"
                />
                <div className="absolute inset-0 bg-gradient-to-t from-[#0b1528]/80 via-transparent to-transparent opacity-60" />
                
                {/* Status Badge */}
                <div className={`absolute top-4 right-4 flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-bold backdrop-blur-md border ${st.className}`}>
                    <span className={`w-1.5 h-1.5 rounded-full ${st.dot} animate-pulse`} />
                    {st.label}
                </div>

                {/* Quick Stats Overlay */}
                <div className="absolute bottom-4 left-4 right-4 flex items-center justify-between">
                    <div className="flex items-center gap-3">
                        <div className="flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-black/40 backdrop-blur-md border border-white/10 text-white text-[10px] font-bold">
                            <Users2 size={12} className="text-cyan-400" />
                            <span>{fp(course.enrolled_count || 0)}</span>
                        </div>
                        {course.duration_hours && (
                            <div className="flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-black/40 backdrop-blur-md border border-white/10 text-white text-[10px] font-bold">
                                <Clock size={12} className="text-amber-400" />
                                <span>{fp(course.duration_hours)} س</span>
                            </div>
                        )}
                    </div>
                </div>
            </div>

            {/* Content Area */}
            <div className="flex-1 p-5 flex flex-col">
                <div className="mb-3">
                    <span className="text-[10px] font-bold text-brand-500 dark:text-cyan-400 uppercase tracking-widest bg-brand-500/5 dark:bg-cyan-500/5 px-2 py-0.5 rounded">
                        {course.category?.name || 'عمومی'}
                    </span>
                </div>
                
                <h3 className="text-base font-extrabold text-slate-900 dark:text-white leading-snug line-clamp-2 mb-4 group-hover:text-brand-500 dark:group-hover:text-cyan-400 transition-colors">
                    {course.title}
                </h3>

                <div className="grid grid-cols-2 gap-3 mt-auto">
                    <div className="flex items-center gap-2 text-[11px] font-bold text-slate-500 dark:text-slate-400">
                        <BarChart2 size={14} className="text-slate-400" />
                        <span>{levelFa(course.level)}</span>
                    </div>
                    <div className="flex items-center justify-end gap-1 text-[11px] font-bold text-slate-700 dark:text-slate-300">
                        <Star size={14} className="text-amber-400 fill-amber-400" />
                        <span>{fp(Number(course.rating || 0).toFixed(1))}</span>
                    </div>
                </div>
            </div>

            {/* Quick Course Tools */}
            <div className="px-4 pb-3 flex items-center justify-center gap-1 border-t border-slate-100 dark:border-white/5 pt-3">
                {[
                    { tab: 'students', label: 'دانشجویان', Icon: Users2 },
                    { tab: 'attendance', label: 'حضور و غیاب', Icon: Calendar },
                    { tab: 'points', label: 'امتیاز', Icon: Zap },
                    { tab: 'documents', label: 'اسناد', Icon: BookMarked },
                ].map(({ tab, label, Icon }) => (
                    <Link
                        key={tab}
                        href={`/teacher/courses/${course.id}?tab=${tab}`}
                        title={label}
                        className="flex-1 flex flex-col items-center gap-1 py-1.5 rounded-lg text-[9px] font-bold text-slate-500 dark:text-slate-400 hover:text-brand-500 dark:hover:text-cyan-400 hover:bg-slate-50 dark:hover:bg-white/5 transition-colors"
                    >
                        <Icon size={13} />
                        <span>{label}</span>
                    </Link>
                ))}
            </div>

            {/* Action Footer */}
            <div className="p-4 border-t border-slate-100 dark:border-white/5 bg-slate-50/50 dark:bg-white/[0.02] grid grid-cols-2 gap-2">
                <Link 
                    href={`/teacher/courses/${course.id}`}
                    className="flex items-center justify-center gap-2 py-2.5 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold transition-all shadow-lg shadow-brand-500/20"
                >
                    <Settings size={14} />
                    مدیریت دوره
                </Link>
                <Link 
                    href={`/courses/${course.id}/chat`}
                    className="flex items-center justify-center gap-2 py-2.5 rounded-xl bg-white dark:bg-[#152035] border border-slate-200 dark:border-white/5 text-slate-700 dark:text-slate-200 text-xs font-bold hover:bg-slate-100 dark:hover:bg-[#1e2d4d] transition-all"
                >
                    <MessageSquare size={14} />
                    گفتگو
                </Link>
            </div>
        </div>
    );
}

function CourseListRow({ course }) {
    const st = sc(course.status);
    const thumb = course.thumbnail_url || 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=200&h=200&fit=crop';

    return (
        <div className="group flex flex-col sm:flex-row items-center gap-4 p-4 rounded-3xl bg-white dark:bg-[#0b1528] border border-slate-200 dark:border-white/5 hover:border-brand-500/30 dark:hover:border-cyan-500/30 transition-all duration-300">
            <div className="relative w-full sm:w-24 aspect-video sm:aspect-square shrink-0 rounded-2xl overflow-hidden">
                <img src={thumb} className="w-full h-full object-cover" alt="" />
            </div>
            
            <div className="flex-1 min-w-0 text-center sm:text-right">
                <div className="flex flex-col sm:flex-row sm:items-center gap-2 mb-1">
                    <h3 className="text-sm font-extrabold text-slate-900 dark:text-white truncate">
                        {course.title}
                    </h3>
                    <span className={`inline-flex items-center self-center sm:self-start gap-1 px-2 py-0.5 rounded-full text-[9px] font-bold border ${st.className}`}>
                        {st.label}
                    </span>
                </div>
                
                <div className="flex flex-wrap justify-center sm:justify-start items-center gap-4 text-[11px] font-bold text-slate-500 dark:text-slate-400">
                    <span className="flex items-center gap-1"><Users2 size={13} className="text-brand-500" /> {fp(course.enrolled_count || 0)} دانشجو</span>
                    <span className="flex items-center gap-1"><Star size={13} className="text-amber-400 fill-amber-400" /> {fp(Number(course.rating || 0).toFixed(1))}</span>
                    <span className="flex items-center gap-1"><BookMarked size={13} className="text-indigo-400" /> {course.category?.name || 'عمومی'}</span>
                </div>
            </div>

            <div className="flex items-center gap-2 w-full sm:w-auto">
                <Link 
                    href={`/teacher/courses/${course.id}`}
                    className="flex-1 sm:flex-none px-4 py-2 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-[11px] font-bold transition-all text-center"
                >
                    مدیریت
                </Link>
                <Link 
                    href={`/courses/${course.id}/chat`}
                    className="flex-1 sm:flex-none px-4 py-2 rounded-xl bg-slate-100 dark:bg-white/5 text-slate-700 dark:text-slate-300 text-[11px] font-bold hover:bg-slate-200 dark:hover:bg-white/10 transition-all text-center"
                >
                    چت
                </Link>
            </div>
        </div>
    );
}

export default function YourCourses({ courses = { data: [], links: [] }, categories = [], filters = {}, stats = {} }) {
    const { isDark } = useTheme();
    const [searchTerm, setSearchTerm] = useState(filters.search || '');
    const [selectedCategory, setSelectedCategory] = useState(filters.category || '');
    const [viewMode, setViewMode] = useState('grid');
    const [sortBy, setSortBy] = useState('latest');
    
    const coursesData = courses?.data || [];
    const paginationLinks = courses?.links || [];

    // Simple debounce for search
    useEffect(() => {
        const timer = setTimeout(() => {
            if (searchTerm !== (filters.search || '')) {
                handleFilterChange();
            }
        }, 500);
        return () => clearTimeout(timer);
    }, [searchTerm]);

    const handleFilterChange = (overrides = {}) => {
        router.get('/teacher/your-courses', {
            search: searchTerm,
            category: selectedCategory,
            sort: sortBy,
            ...overrides
        }, { 
            preserveState: true, 
            preserveScroll: true, 
            replace: true 
        });
    };

    return (
        <TeacherLayout title="مدیریت دوره‌های آموزشی">
            <Head title="دوره‌های من - پنل اساتید ادورا تک" />

            <div className="max-w-7xl mx-auto space-y-8 pb-12">
                
                {/* Compact Page Heading (hero lives only on the dashboard) */}
                <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                    <div className="space-y-1">
                        <div className="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-brand-500/10 border border-brand-500/20 text-[10px] font-bold text-brand-600 dark:text-cyan-400">
                            <Sparkles size={11} />
                            مدیریت محتوای آموزشی
                        </div>
                        <h1 className="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white leading-tight">
                            دوره‌های <span className="text-brand-500 dark:text-cyan-400">تخصصی من</span>
                        </h1>
                        <p className="text-slate-500 dark:text-slate-400 max-w-xl text-xs sm:text-sm font-medium">
                            همه دوره‌های خود را مدیریت کنید، وضعیت انتشار را تغییر دهید و به ابزارهای هر دوره دسترسی داشته باشید.
                        </p>
                    </div>

                    <div className="flex items-center gap-2 shrink-0">
                        <div className="flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-white dark:bg-[#0b1528] border border-slate-200 dark:border-white/5">
                            <BookOpen size={15} className="text-brand-500 dark:text-cyan-400" />
                            <span className="text-sm font-black text-slate-900 dark:text-white">{fp(stats.totalCourses || 0)}</span>
                            <span className="text-[10px] font-bold text-slate-400">دوره</span>
                        </div>
                        <div className="flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-white dark:bg-[#0b1528] border border-slate-200 dark:border-white/5">
                            <Users2 size={15} className="text-emerald-500" />
                            <span className="text-sm font-black text-slate-900 dark:text-white">{fp(stats.totalStudents || 0)}</span>
                            <span className="text-[10px] font-bold text-slate-400">دانشجو</span>
                        </div>
                    </div>
                </div>

                {/* Search and Filters Bar */}
                <div className="sticky top-4 z-30 flex flex-col lg:flex-row items-stretch lg:items-center gap-4 p-4 rounded-3xl bg-white/80 dark:bg-[#0b1528]/80 backdrop-blur-xl border border-slate-200 dark:border-white/5 shadow-xl shadow-slate-200/20 dark:shadow-none">
                    <div className="relative flex-1">
                        <Search className="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400" size={18} />
                        <input 
                            type="text" 
                            placeholder="جستجو در عنوان دوره‌ها..."
                            value={searchTerm}
                            onChange={e => setSearchTerm(e.target.value)}
                            className="w-full pr-12 pl-4 py-3 rounded-2xl bg-slate-100 dark:bg-white/5 border-none focus:ring-2 focus:ring-brand-500 text-sm font-bold dark:text-white"
                        />
                    </div>

                    <div className="flex flex-wrap items-center gap-3">
                        <select 
                            value={selectedCategory}
                            onChange={e => { setSelectedCategory(e.target.value); handleFilterChange({ category: e.target.value }); }}
                            className="px-4 py-3 rounded-2xl bg-slate-100 dark:bg-white/5 border-none text-sm font-bold cursor-pointer min-w-[160px] dark:text-white"
                        >
                            <option value="">همه موضوعات</option>
                            {categories.map(c => <option key={c.id} value={c.name}>{c.name}</option>)}
                        </select>

                        <select 
                            value={sortBy}
                            onChange={e => { setSortBy(e.target.value); handleFilterChange({ sort: e.target.value }); }}
                            className="px-4 py-3 rounded-2xl bg-slate-100 dark:bg-white/5 border-none text-sm font-bold cursor-pointer min-w-[160px] dark:text-white"
                        >
                            <option value="latest">جدیدترین</option>
                            <option value="students">محبوب‌ترین</option>
                            <option value="rating">بیشترین امتیاز</option>
                        </select>

                        <div className="flex items-center bg-slate-100 dark:bg-white/5 p-1 rounded-2xl">
                            <button 
                                onClick={() => setViewMode('grid')}
                                className={`p-2 rounded-xl transition-all ${viewMode === 'grid' ? 'bg-white dark:bg-brand-500 text-brand-600 dark:text-white shadow-sm' : 'text-slate-400'}`}
                            >
                                <LayoutGrid size={18} />
                            </button>
                            <button 
                                onClick={() => setViewMode('list')}
                                className={`p-2 rounded-xl transition-all ${viewMode === 'list' ? 'bg-white dark:bg-brand-500 text-brand-600 dark:text-white shadow-sm' : 'text-slate-400'}`}
                            >
                                <List size={18} />
                            </button>
                        </div>

                        {(searchTerm || selectedCategory || sortBy !== 'latest') && (
                            <button 
                                onClick={() => { setSearchTerm(''); setSelectedCategory(''); setSortBy('latest'); router.get('/teacher/your-courses'); }}
                                className="p-3 rounded-2xl bg-rose-500/10 text-rose-500 hover:bg-rose-500 hover:text-white transition-all"
                                title="پاک کردن فیلترها"
                            >
                                <RotateCcw size={18} />
                            </button>
                        )}
                    </div>
                </div>

                {/* Content Area */}
                {coursesData.length > 0 ? (
                    <div className={viewMode === 'grid' ? 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6' : 'space-y-4'}>
                        {coursesData.map((course) => (
                            viewMode === 'grid' 
                                ? <CourseCard key={course.id} course={course} />
                                : <CourseListRow key={course.id} course={course} />
                        ))}
                    </div>
                ) : (
                    <div className="py-24 text-center bg-white dark:bg-[#0b1528] rounded-[40px] border border-dashed border-slate-200 dark:border-white/10">
                        <div className="w-20 h-20 bg-slate-100 dark:bg-white/5 rounded-full flex items-center justify-center mx-auto mb-6">
                            <BookOpen size={32} className="text-slate-400" />
                        </div>
                        <h3 className="text-xl font-black text-slate-900 dark:text-white mb-2">نتیجه‌ای یافت نشد</h3>
                        <p className="text-slate-500 text-sm mb-8">هیچ دوره‌ای با مشخصات جستجوی شما مطابقت ندارد.</p>
                        <button 
                            onClick={() => { setSearchTerm(''); setSelectedCategory(''); setSortBy('latest'); router.get('/teacher/your-courses'); }}
                            className="px-6 py-3 rounded-2xl bg-brand-500 text-white text-sm font-bold shadow-xl shadow-brand-500/20"
                        >
                            مشاهده تمامی دوره‌ها
                        </button>
                    </div>
                )}

                {/* Pagination */}
                {paginationLinks.length > 3 && (
                    <div className="flex items-center justify-center gap-2 pt-8">
                        {paginationLinks.map((link, idx) => {
                            if (!link.url) return null;
                            const isPrev = link.label.includes('Previous') || link.label.includes('&laquo;');
                            const isNext = link.label.includes('Next') || link.label.includes('&raquo;');
                            
                            return (
                                <Link 
                                    key={idx} 
                                    href={link.url}
                                    preserveScroll
                                    className={`
                                        h-12 px-5 flex items-center justify-center rounded-2xl text-sm font-bold transition-all
                                        ${link.active 
                                            ? 'bg-brand-500 text-white shadow-lg shadow-brand-500/20' 
                                            : 'bg-white dark:bg-[#0b1528] text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-white/5 hover:border-brand-500'}
                                    `}
                                >
                                    {isPrev ? 'قبلی' : isNext ? 'بعدی' : link.label}
                                </Link>
                            );
                        })}
                    </div>
                )}
            </div>
        </TeacherLayout>
    );
}
