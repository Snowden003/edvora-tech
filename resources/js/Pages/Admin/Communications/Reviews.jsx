import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import {
    Star,
    Search,
    X,
    Trash2,
    AlertTriangle,
    RotateCcw,
    CheckCircle2,
    Clock,
    MessageSquareQuote,
    ThumbsUp,
    ThumbsDown,
    GraduationCap,
    Eye,
    EyeOff,
} from 'lucide-react';

const approvalLabels = {
    approved: 'تأیید شده',
    pending: 'در انتظار تأیید',
};

export default function Reviews({ reviews, courses = [], summary = {}, filters = {} }) {
    const [search, setSearch] = useState(filters.search || '');
    const [courseId, setCourseId] = useState(filters.course_id || '');
    const [rating, setRating] = useState(filters.rating || '');
    const [approval, setApproval] = useState(filters.approval || '');

    const [deleteTarget, setDeleteTarget] = useState(null);

    const applyFilters = (overrides = {}) => {
        const query = { search, course_id: courseId, rating, approval, ...overrides };
        Object.keys(query).forEach((key) => {
            if (query[key] === '' || query[key] === null || query[key] === undefined) delete query[key];
        });
        router.get('/admin/reviews', query, { preserveState: true, preserveScroll: true });
    };

    const resetFilters = () => {
        setSearch('');
        setCourseId('');
        setRating('');
        setApproval('');
        router.get('/admin/reviews', {}, { preserveState: true, preserveScroll: true });
    };

    const toggleApproval = (review) => {
        router.post(`/admin/reviews/${review.id}/toggle-approval`, {}, { preserveScroll: true });
    };

    const confirmDelete = () => {
        if (!deleteTarget) return;
        router.delete(`/admin/reviews/${deleteTarget.id}`, {
            preserveScroll: true,
            onFinish: () => setDeleteTarget(null),
        });
    };

    const renderStars = (value) =>
        Array.from({ length: 5 }, (_, index) => (
            <Star
                key={index}
                size={15}
                className={index < value ? 'text-amber-400' : 'text-slate-700'}
                fill={index < value ? 'currentColor' : 'none'}
            />
        ));

    return (
        <AdminLayout title="نظرات و بازخوردها | ادورا">
            <div className="space-y-6">
                {/* Header */}
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-slate-900/60 backdrop-blur-xl p-6 rounded-3xl border border-slate-800/80 shadow-2xl relative overflow-hidden">
                    <div className="absolute -right-10 -top-10 w-40 h-40 bg-amber-500/10 rounded-full blur-3xl pointer-events-none" />
                    <div className="absolute -left-10 -bottom-10 w-40 h-40 bg-rose-500/10 rounded-full blur-3xl pointer-events-none" />

                    <div className="flex items-center gap-4 relative z-10">
                        <div className="w-14 h-14 rounded-2xl bg-gradient-to-tr from-amber-500 via-orange-500 to-rose-500 flex items-center justify-center text-white shadow-lg shadow-amber-500/20 shrink-0">
                            <Star size={28} />
                        </div>
                        <div>
                            <div className="flex items-center gap-2">
                                <h1 className="text-xl sm:text-2xl font-black text-white tracking-tight font-display">
                                    نظرات و بازخوردها
                                </h1>
                                <span className="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                    {summary.total || 0} نظر
                                </span>
                                {(summary.pending || 0) > 0 && (
                                    <span className="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30">
                                        {summary.pending} در انتظار
                                    </span>
                                )}
                            </div>
                            <p className="text-xs sm:text-sm text-slate-400 mt-1">
                                بررسی، تأیید یا رد نظرات دانشجویان درباره دوره‌ها و مدیریت بازخوردها
                            </p>
                        </div>
                    </div>
                </div>

                {/* Summary */}
                <div className="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-slate-800/80 shadow-lg">
                        <div className="flex items-center justify-between text-slate-400 mb-2">
                            <span className="text-xs font-semibold">کل نظرات</span>
                            <MessageSquareQuote size={16} className="text-amber-400" />
                        </div>
                        <div className="text-2xl font-black text-white font-mono">{summary.total || 0}</div>
                        <span className="text-[10px] text-slate-500 mt-1">ثبت شده توسط دانشجویان</span>
                    </div>

                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-emerald-500/20 bg-emerald-950/10 shadow-lg">
                        <div className="flex items-center justify-between text-emerald-400 mb-2">
                            <span className="text-xs font-semibold">تأیید شده</span>
                            <CheckCircle2 size={16} />
                        </div>
                        <div className="text-2xl font-black text-emerald-400 font-mono">{summary.approved || 0}</div>
                        <span className="text-[10px] text-emerald-500/80 mt-1">قابل نمایش در صفحه اصلی</span>
                    </div>

                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-rose-500/20 bg-rose-950/10 shadow-lg">
                        <div className="flex items-center justify-between text-rose-400 mb-2">
                            <span className="text-xs font-semibold">در انتظار تأیید</span>
                            <Clock size={16} />
                        </div>
                        <div className="text-2xl font-black text-rose-400 font-mono">{summary.pending || 0}</div>
                        <span className="text-[10px] text-rose-500/80 mt-1">نیازمند بررسی مدیر</span>
                    </div>

                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-amber-500/20 bg-amber-950/10 shadow-lg">
                        <div className="flex items-center justify-between text-amber-400 mb-2">
                            <span className="text-xs font-semibold">میانگین امتیاز</span>
                            <Star size={16} fill="currentColor" />
                        </div>
                        <div className="text-2xl font-black text-amber-400 font-mono" dir="ltr">
                            {summary.average_rating || 0} / 5
                        </div>
                        <span className="text-[10px] text-amber-500/80 mt-1">میانگین کل نظرات</span>
                    </div>
                </div>

                {/* Filters */}
                <div className="p-5 rounded-3xl bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 shadow-xl">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            applyFilters({ search });
                        }}
                        className="flex flex-col lg:flex-row items-stretch lg:items-center gap-3"
                    >
                        <div className="flex-1 relative">
                            <Search size={18} className="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" />
                            <input
                                type="text"
                                placeholder="جستجوی نام دانشجو، ایمیل، متن نظر یا عنوان دوره..."
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                className="w-full pl-4 pr-11 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 placeholder:text-slate-500 focus:outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 transition-all"
                            />
                        </div>

                        <select
                            value={courseId}
                            onChange={(e) => {
                                setCourseId(e.target.value);
                                applyFilters({ course_id: e.target.value });
                            }}
                            className="px-4 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 focus:outline-none focus:border-amber-500 lg:max-w-[240px]"
                        >
                            <option value="">همه دوره‌ها</option>
                            {courses.map((course) => (
                                <option key={course.id} value={course.id}>
                                    {course.title}
                                </option>
                            ))}
                        </select>

                        <select
                            value={rating}
                            onChange={(e) => {
                                setRating(e.target.value);
                                applyFilters({ rating: e.target.value });
                            }}
                            className="px-4 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 focus:outline-none focus:border-amber-500"
                        >
                            <option value="">همه امتیازها</option>
                            {[5, 4, 3, 2, 1].map((value) => (
                                <option key={value} value={value}>
                                    {value} ستاره
                                </option>
                            ))}
                        </select>

                        <select
                            value={approval}
                            onChange={(e) => {
                                setApproval(e.target.value);
                                applyFilters({ approval: e.target.value });
                            }}
                            className="px-4 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 focus:outline-none focus:border-amber-500"
                        >
                            <option value="">همه وضعیت‌ها</option>
                            <option value="approved">تأیید شده</option>
                            <option value="pending">در انتظار تأیید</option>
                        </select>

                        <button
                            type="submit"
                            className="px-5 py-2.5 rounded-2xl bg-amber-600 hover:bg-amber-500 text-white text-sm font-bold transition-colors"
                        >
                            اعمال
                        </button>
                        <button
                            type="button"
                            onClick={resetFilters}
                            className="px-4 py-2.5 rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-sm font-bold transition-colors"
                            title="پاک کردن فیلترها"
                        >
                            <RotateCcw size={15} />
                        </button>
                    </form>
                </div>

                {/* Reviews list */}
                {reviews.data.length === 0 ? (
                    <div className="p-12 rounded-3xl bg-slate-900/60 border border-slate-800/80 text-center space-y-3">
                        <MessageSquareQuote size={40} className="mx-auto text-slate-600" />
                        <p className="text-slate-300 font-bold">نظری یافت نشد.</p>
                        <p className="text-xs text-slate-500">
                            نظرات دانشجویان پس از ثبت در این بخش قابل بررسی و تأیید هستند.
                        </p>
                    </div>
                ) : (
                    <div className="grid grid-cols-1 xl:grid-cols-2 gap-4">
                        {reviews.data.map((review) => (
                            <div
                                key={review.id}
                                className={`p-5 rounded-3xl bg-slate-900/60 backdrop-blur-xl border shadow-lg transition-colors ${
                                    review.is_approved
                                        ? 'border-slate-800/80 hover:border-emerald-500/30'
                                        : 'border-amber-500/25 bg-amber-950/5'
                                }`}
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <div className="flex items-center gap-3 min-w-0">
                                        <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-amber-500 to-rose-500 flex items-center justify-center text-white font-bold text-sm shrink-0">
                                            {review.student_name?.charAt(0) || '؟'}
                                        </div>
                                        <div className="min-w-0">
                                            <div className="font-bold text-white truncate">{review.student_name}</div>
                                            <div className="text-[11px] text-slate-500 truncate" dir="ltr">
                                                {review.student_email}
                                            </div>
                                        </div>
                                    </div>

                                    <span
                                        className={`inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold border shrink-0 ${
                                            review.is_approved
                                                ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30'
                                                : 'bg-amber-500/10 text-amber-400 border-amber-500/30'
                                        }`}
                                    >
                                        {review.is_approved ? <CheckCircle2 size={11} /> : <Clock size={11} />}
                                        {approvalLabels[review.is_approved ? 'approved' : 'pending']}
                                    </span>
                                </div>

                                <div className="flex flex-wrap items-center gap-3 mt-3">
                                    <div className="flex items-center gap-0.5">{renderStars(review.rating)}</div>
                                    <span className="text-[11px] text-slate-500 font-mono" dir="ltr">
                                        {review.rating}.0
                                    </span>
                                    <span className="text-slate-700">•</span>
                                    <span className="inline-flex items-center gap-1 text-[11px] text-indigo-300 truncate max-w-[220px]">
                                        <GraduationCap size={13} />
                                        {review.course_title}
                                    </span>
                                    <span className="text-slate-700">•</span>
                                    <span className="text-[11px] text-slate-500 font-mono">{review.created_at}</span>
                                </div>

                                <div className="mt-3 p-3.5 rounded-2xl bg-slate-950/50 border border-slate-800 text-sm text-slate-300 leading-7 whitespace-pre-wrap">
                                    {review.comment || 'بدون متن'}
                                </div>

                                <div className="flex items-center justify-between gap-3 mt-4">
                                    <div className="flex items-center gap-3 text-[11px] text-slate-400">
                                        <span className="inline-flex items-center gap-1">
                                            <ThumbsUp size={13} className="text-emerald-400" />
                                            <span className="font-mono">{review.likes_count}</span>
                                        </span>
                                        <span className="inline-flex items-center gap-1">
                                            <ThumbsDown size={13} className="text-rose-400" />
                                            <span className="font-mono">{review.dislikes_count}</span>
                                        </span>
                                    </div>

                                    <div className="flex items-center gap-2">
                                        <button
                                            type="button"
                                            onClick={() => toggleApproval(review)}
                                            className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold border transition-colors ${
                                                review.is_approved
                                                    ? 'bg-amber-500/10 text-amber-400 border-amber-500/30 hover:bg-amber-500/20'
                                                    : 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30 hover:bg-emerald-500/20'
                                            }`}
                                            title={review.is_approved ? 'لغو تأیید نظر' : 'تأیید نظر'}
                                        >
                                            {review.is_approved ? <EyeOff size={13} /> : <Eye size={13} />}
                                            {review.is_approved ? 'لغو تأیید' : 'تأیید نظر'}
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => setDeleteTarget(review)}
                                            className="p-1.5 rounded-xl bg-rose-500/10 text-rose-400 border border-rose-500/30 hover:bg-rose-500/20 transition-colors"
                                            title="حذف نظر"
                                        >
                                            <Trash2 size={15} />
                                        </button>
                                    </div>
                                </div>
                            </div>
                        ))}
                    </div>
                )}

                {reviews.links?.length > 3 && (
                    <div className="flex flex-wrap items-center justify-center gap-1.5 p-4 rounded-3xl bg-slate-900/60 border border-slate-800/80">
                        {reviews.links.map((link, index) =>
                            link.url ? (
                                <a
                                    key={index}
                                    href={link.url}
                                    className={`px-3 py-1.5 rounded-xl text-xs font-bold border transition-colors ${
                                        link.active
                                            ? 'bg-amber-600 text-white border-amber-500'
                                            : 'bg-slate-800/60 text-slate-300 border-slate-700 hover:bg-slate-800'
                                    }`}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                />
                            ) : (
                                <span
                                    key={index}
                                    className="px-3 py-1.5 rounded-xl text-xs text-slate-600 border border-slate-800"
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                />
                            )
                        )}
                    </div>
                )}
            </div>

            {/* Delete confirmation */}
            {deleteTarget && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
                    <div className="w-full max-w-md rounded-3xl bg-slate-900 border border-slate-700 shadow-2xl p-6 space-y-4">
                        <div className="flex items-center gap-3">
                            <div className="w-11 h-11 rounded-2xl bg-rose-500/15 text-rose-400 flex items-center justify-center shrink-0">
                                <AlertTriangle size={22} />
                            </div>
                            <div>
                                <h3 className="font-black text-white">حذف نظر</h3>
                                <p className="text-xs text-slate-400 mt-0.5">
                                    نظر «{deleteTarget.student_name}» درباره دوره «{deleteTarget.course_title}» حذف و
                                    میانگین امتیاز دوره بازمحاسبه می‌شود.
                                </p>
                            </div>
                        </div>
                        <div className="flex items-center justify-end gap-3">
                            <button
                                type="button"
                                onClick={() => setDeleteTarget(null)}
                                className="px-4 py-2.5 rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-sm font-bold transition-colors"
                            >
                                انصراف
                            </button>
                            <button
                                type="button"
                                onClick={confirmDelete}
                                className="px-4 py-2.5 rounded-2xl bg-rose-600 hover:bg-rose-500 text-white text-sm font-bold transition-colors"
                            >
                                حذف قطعی
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AdminLayout>
    );
}
