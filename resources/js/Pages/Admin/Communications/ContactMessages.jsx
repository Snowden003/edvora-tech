import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import {
    MessageSquare,
    Search,
    X,
    Trash2,
    AlertTriangle,
    Mail,
    Phone,
    Building,
    Send,
    RotateCcw,
    Inbox,
    CheckCircle2,
    Clock,
    Flame,
    Eye,
} from 'lucide-react';

const statusLabels = {
    new: 'جدید',
    read: 'خوانده شده',
    replied: 'پاسخ داده شده',
};

const statusStyles = {
    new: 'bg-rose-500/10 text-rose-400 border-rose-500/30',
    read: 'bg-sky-500/10 text-sky-300 border-sky-500/30',
    replied: 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
};

const priorityLabels = {
    high: 'بالا',
    normal: 'عادی',
};

const priorityStyles = {
    high: 'bg-rose-500/15 text-rose-300 border-rose-500/30',
    normal: 'bg-slate-800 text-slate-400 border-slate-700',
};

export default function ContactMessages({ messages, categories = [], summary = {}, filters = {} }) {
    const [search, setSearch] = useState(filters.search || '');
    const [status, setStatus] = useState(filters.status || '');
    const [category, setCategory] = useState(filters.category || '');
    const [priority, setPriority] = useState(filters.priority || '');

    const [activeMessage, setActiveMessage] = useState(null);
    const [replyText, setReplyText] = useState('');
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [processing, setProcessing] = useState(false);

    const applyFilters = (overrides = {}) => {
        const query = { search, status, category, priority, ...overrides };
        Object.keys(query).forEach((key) => {
            if (query[key] === '' || query[key] === null || query[key] === undefined) delete query[key];
        });
        router.get('/admin/contact-messages', query, { preserveState: true, preserveScroll: true });
    };

    const resetFilters = () => {
        setSearch('');
        setStatus('');
        setCategory('');
        setPriority('');
        router.get('/admin/contact-messages', {}, { preserveState: true, preserveScroll: true });
    };

    const openMessage = (message) => {
        setActiveMessage(message.status === 'new' ? { ...message, status: 'read' } : message);
        setReplyText(message.admin_reply || '');

        if (message.status === 'new') {
            router.post(`/admin/contact-messages/${message.id}/read`, {}, { preserveScroll: true, preserveState: true });
        }
    };

    const closeMessage = () => {
        setActiveMessage(null);
        setReplyText('');
    };

    const handleReply = (event) => {
        event.preventDefault();
        if (!activeMessage) return;

        router.post(
            `/admin/contact-messages/${activeMessage.id}/reply`,
            { admin_reply: replyText },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onSuccess: () => closeMessage(),
            }
        );
    };

    const confirmDelete = () => {
        if (!deleteTarget) return;
        router.delete(`/admin/contact-messages/${deleteTarget.id}`, {
            preserveScroll: true,
            onFinish: () => setDeleteTarget(null),
        });
    };

    return (
        <AdminLayout title="پیام‌های تماس | ادورا">
            <div className="space-y-6">
                {/* Header */}
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-slate-900/60 backdrop-blur-xl p-6 rounded-3xl border border-slate-800/80 shadow-2xl relative overflow-hidden">
                    <div className="absolute -right-10 -top-10 w-40 h-40 bg-rose-500/10 rounded-full blur-3xl pointer-events-none" />
                    <div className="absolute -left-10 -bottom-10 w-40 h-40 bg-sky-500/10 rounded-full blur-3xl pointer-events-none" />

                    <div className="flex items-center gap-4 relative z-10">
                        <div className="w-14 h-14 rounded-2xl bg-gradient-to-tr from-rose-600 via-pink-500 to-sky-500 flex items-center justify-center text-white shadow-lg shadow-rose-500/20 shrink-0">
                            <MessageSquare size={28} />
                        </div>
                        <div>
                            <div className="flex items-center gap-2">
                                <h1 className="text-xl sm:text-2xl font-black text-white tracking-tight font-display">
                                    پیام‌های تماس
                                </h1>
                                <span className="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30">
                                    {summary.total || 0} پیام
                                </span>
                                {(summary.new || 0) > 0 && (
                                    <span className="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30 animate-pulse">
                                        {summary.new} خوانده‌نشده
                                    </span>
                                )}
                            </div>
                            <p className="text-xs sm:text-sm text-slate-400 mt-1">
                                صندوق ورودی پیام‌های فرم تماس؛ مشاهده، پاسخ ایمیلی و مدیریت درخواست‌ها
                            </p>
                        </div>
                    </div>
                </div>

                {/* Summary */}
                <div className="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-slate-800/80 shadow-lg">
                        <div className="flex items-center justify-between text-slate-400 mb-2">
                            <span className="text-xs font-semibold">کل پیام‌ها</span>
                            <Inbox size={16} className="text-sky-400" />
                        </div>
                        <div className="text-2xl font-black text-white font-mono">{summary.total || 0}</div>
                        <span className="text-[10px] text-slate-500 mt-1">دریافت شده از فرم تماس</span>
                    </div>

                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-rose-500/20 bg-rose-950/10 shadow-lg">
                        <div className="flex items-center justify-between text-rose-400 mb-2">
                            <span className="text-xs font-semibold">خوانده‌نشده</span>
                            <Clock size={16} />
                        </div>
                        <div className="text-2xl font-black text-rose-400 font-mono">{summary.new || 0}</div>
                        <span className="text-[10px] text-rose-500/80 mt-1">در انتظار بررسی</span>
                    </div>

                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-emerald-500/20 bg-emerald-950/10 shadow-lg">
                        <div className="flex items-center justify-between text-emerald-400 mb-2">
                            <span className="text-xs font-semibold">پاسخ داده شده</span>
                            <CheckCircle2 size={16} />
                        </div>
                        <div className="text-2xl font-black text-emerald-400 font-mono">{summary.replied || 0}</div>
                        <span className="text-[10px] text-emerald-500/80 mt-1">پاسخ ایمیلی ارسال شده</span>
                    </div>

                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-amber-500/20 bg-amber-950/10 shadow-lg">
                        <div className="flex items-center justify-between text-amber-400 mb-2">
                            <span className="text-xs font-semibold">اولویت بالا</span>
                            <Flame size={16} />
                        </div>
                        <div className="text-2xl font-black text-amber-400 font-mono">{summary.high_priority || 0}</div>
                        <span className="text-[10px] text-amber-500/80 mt-1">همکاری و مالی</span>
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
                                placeholder="جستجوی نام، ایمیل، موضوع یا متن پیام..."
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                className="w-full pl-4 pr-11 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 placeholder:text-slate-500 focus:outline-none focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20 transition-all"
                            />
                        </div>

                        <select
                            value={status}
                            onChange={(e) => {
                                setStatus(e.target.value);
                                applyFilters({ status: e.target.value });
                            }}
                            className="px-4 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 focus:outline-none focus:border-rose-500"
                        >
                            <option value="">همه وضعیت‌ها</option>
                            <option value="new">جدید</option>
                            <option value="read">خوانده شده</option>
                            <option value="replied">پاسخ داده شده</option>
                        </select>

                        <select
                            value={category}
                            onChange={(e) => {
                                setCategory(e.target.value);
                                applyFilters({ category: e.target.value });
                            }}
                            className="px-4 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 focus:outline-none focus:border-rose-500"
                        >
                            <option value="">همه دسته‌ها</option>
                            {categories.map((item) => (
                                <option key={item.value} value={item.value}>
                                    {item.label}
                                </option>
                            ))}
                        </select>

                        <select
                            value={priority}
                            onChange={(e) => {
                                setPriority(e.target.value);
                                applyFilters({ priority: e.target.value });
                            }}
                            className="px-4 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 focus:outline-none focus:border-rose-500"
                        >
                            <option value="">همه اولویت‌ها</option>
                            <option value="high">بالا</option>
                            <option value="normal">عادی</option>
                        </select>

                        <button
                            type="submit"
                            className="px-5 py-2.5 rounded-2xl bg-rose-600 hover:bg-rose-500 text-white text-sm font-bold transition-colors"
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

                {/* Messages table */}
                <div className="rounded-3xl bg-slate-900/60 backdrop-blur-xl border border-slate-800/80 shadow-2xl overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="bg-slate-950/60 text-slate-400 text-xs">
                                    <th className="py-4 px-4 text-right font-bold">فرستنده</th>
                                    <th className="py-4 px-4 text-right font-bold">موضوع</th>
                                    <th className="py-4 px-4 text-center font-bold">دسته</th>
                                    <th className="py-4 px-4 text-center font-bold">اولویت</th>
                                    <th className="py-4 px-4 text-center font-bold">وضعیت</th>
                                    <th className="py-4 px-4 text-center font-bold">تاریخ</th>
                                    <th className="py-4 px-4 text-center font-bold w-28">عملیات</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-800/60">
                                {messages.data.length === 0 ? (
                                    <tr>
                                        <td colSpan="7" className="py-14 text-center">
                                            <Inbox size={36} className="mx-auto text-slate-600 mb-3" />
                                            <p className="text-slate-300 font-bold">پیامی یافت نشد.</p>
                                            <p className="text-xs text-slate-500 mt-1">
                                                با تغییر فیلترها دوباره جستجو کنید.
                                            </p>
                                        </td>
                                    </tr>
                                ) : (
                                    messages.data.map((message) => (
                                        <tr
                                            key={message.id}
                                            className={`hover:bg-slate-800/40 transition-colors ${
                                                message.status === 'new' ? 'bg-rose-500/[0.03]' : ''
                                            }`}
                                        >
                                            <td className="py-3 px-4">
                                                <div className="flex items-center gap-3">
                                                    <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-sky-500 to-indigo-600 flex items-center justify-center text-white font-bold text-sm shrink-0">
                                                        {message.name?.charAt(0) || '؟'}
                                                    </div>
                                                    <div className="min-w-0">
                                                        <div className="font-bold text-white truncate flex items-center gap-2">
                                                            {message.name}
                                                            {message.company_name && (
                                                                <span className="text-[9px] px-1.5 py-0.5 rounded bg-slate-800 text-slate-400 border border-slate-700">
                                                                    {message.company_name}
                                                                </span>
                                                            )}
                                                        </div>
                                                        <div className="text-xs text-slate-400 truncate" dir="ltr">
                                                            {message.email}
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>

                                            <td className="py-3 px-4">
                                                <div className="font-semibold text-slate-200 max-w-xs truncate" title={message.subject}>
                                                    {message.subject}
                                                </div>
                                                <div className="text-[11px] text-slate-500 max-w-xs truncate mt-0.5">
                                                    {message.message}
                                                </div>
                                            </td>

                                            <td className="py-3 px-4 text-center">
                                                <span className="inline-flex px-2.5 py-1 rounded-xl text-[11px] font-semibold bg-indigo-500/10 text-indigo-300 border border-indigo-500/20">
                                                    {message.category_label}
                                                </span>
                                            </td>

                                            <td className="py-3 px-4 text-center">
                                                <span
                                                    className={`inline-flex px-2.5 py-1 rounded-xl text-[11px] font-bold border ${
                                                        priorityStyles[message.priority] || priorityStyles.normal
                                                    }`}
                                                >
                                                    {priorityLabels[message.priority] || message.priority}
                                                </span>
                                            </td>

                                            <td className="py-3 px-4 text-center">
                                                <span
                                                    className={`inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border ${
                                                        statusStyles[message.status] || statusStyles.new
                                                    }`}
                                                >
                                                    <span className="w-1.5 h-1.5 rounded-full bg-current" />
                                                    {statusLabels[message.status] || message.status}
                                                </span>
                                            </td>

                                            <td className="py-3 px-4 text-center text-xs text-slate-400 font-mono">
                                                {message.created_at || '—'}
                                            </td>

                                            <td className="py-3 px-4 text-center">
                                                <div className="flex items-center justify-center gap-1.5">
                                                    <button
                                                        type="button"
                                                        onClick={() => openMessage(message)}
                                                        className="p-1.5 rounded-xl bg-brand-500/20 text-brand-300 border border-brand-500/30 hover:bg-brand-500 hover:text-white transition-colors"
                                                        title="مشاهده و پاسخ"
                                                    >
                                                        <Eye size={15} />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => setDeleteTarget(message)}
                                                        className="p-1.5 rounded-xl bg-rose-500/10 text-rose-400 border border-rose-500/30 hover:bg-rose-500/20 transition-colors"
                                                        title="حذف پیام"
                                                    >
                                                        <Trash2 size={15} />
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    {messages.links?.length > 3 && (
                        <div className="flex flex-wrap items-center justify-center gap-1.5 p-4 border-t border-slate-800/60">
                            {messages.links.map((link, index) =>
                                link.url ? (
                                    <a
                                        key={index}
                                        href={link.url}
                                        className={`px-3 py-1.5 rounded-xl text-xs font-bold border transition-colors ${
                                            link.active
                                                ? 'bg-rose-600 text-white border-rose-500'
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
            </div>

            {/* Message detail / reply modal */}
            {activeMessage && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
                    <div className="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-3xl bg-slate-900 border border-slate-700 shadow-2xl">
                        <div className="flex items-center justify-between p-5 border-b border-slate-800">
                            <div className="flex items-center gap-2">
                                <h2 className="text-lg font-black text-white">جزئیات پیام</h2>
                                <span
                                    className={`inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold border ${
                                        statusStyles[activeMessage.status] || statusStyles.new
                                    }`}
                                >
                                    {statusLabels[activeMessage.status] || activeMessage.status}
                                </span>
                            </div>
                            <button
                                type="button"
                                onClick={closeMessage}
                                className="p-2 rounded-xl bg-slate-800 text-slate-400 hover:text-white transition-colors"
                            >
                                <X size={18} />
                            </button>
                        </div>

                        <div className="p-5 space-y-5">
                            {/* Sender details */}
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div className="p-3 rounded-2xl bg-slate-950/50 border border-slate-800">
                                    <div className="text-[10px] text-slate-500 mb-1">فرستنده</div>
                                    <div className="font-bold text-white">{activeMessage.name}</div>
                                    {activeMessage.company_name && (
                                        <div className="text-xs text-slate-400 mt-0.5">{activeMessage.company_name}</div>
                                    )}
                                </div>
                                <div className="p-3 rounded-2xl bg-slate-950/50 border border-slate-800 space-y-1">
                                    <a
                                        href={`mailto:${activeMessage.email}`}
                                        className="flex items-center gap-1.5 text-xs text-sky-300 hover:text-sky-200"
                                        dir="ltr"
                                    >
                                        <Mail size={12} />
                                        {activeMessage.email}
                                    </a>
                                    {activeMessage.phone && (
                                        <div className="flex items-center gap-1.5 text-xs text-slate-300" dir="ltr">
                                            <Phone size={12} />
                                            {activeMessage.phone}
                                        </div>
                                    )}
                                    {activeMessage.company_name && (
                                        <div className="flex items-center gap-1.5 text-xs text-slate-300">
                                            <Building size={12} />
                                            {activeMessage.company_name}
                                        </div>
                                    )}
                                </div>
                            </div>

                            <div className="flex flex-wrap items-center gap-2">
                                <span className="inline-flex px-2.5 py-1 rounded-xl text-[11px] font-semibold bg-indigo-500/10 text-indigo-300 border border-indigo-500/20">
                                    {activeMessage.category_label}
                                </span>
                                <span
                                    className={`inline-flex px-2.5 py-1 rounded-xl text-[11px] font-bold border ${
                                        priorityStyles[activeMessage.priority] || priorityStyles.normal
                                    }`}
                                >
                                    اولویت {priorityLabels[activeMessage.priority] || activeMessage.priority}
                                </span>
                                <span className="text-[11px] text-slate-500 font-mono">{activeMessage.created_at}</span>
                            </div>

                            <div>
                                <div className="text-[10px] text-slate-500 mb-1">موضوع</div>
                                <div className="font-bold text-white">{activeMessage.subject}</div>
                                <div className="mt-3 p-4 rounded-2xl bg-slate-950/50 border border-slate-800 text-sm text-slate-300 leading-7 whitespace-pre-wrap">
                                    {activeMessage.message}
                                </div>
                            </div>

                            {activeMessage.replied_at && (
                                <div className="text-[11px] text-emerald-400 flex items-center gap-1.5">
                                    <CheckCircle2 size={13} />
                                    آخرین پاسخ در {activeMessage.replied_at} ارسال شده است.
                                </div>
                            )}

                            <form onSubmit={handleReply} className="space-y-3">
                                <label className="block text-xs font-bold text-slate-300">
                                    پاسخ ایمیلی به {activeMessage.name}
                                </label>
                                <textarea
                                    value={replyText}
                                    onChange={(e) => setReplyText(e.target.value)}
                                    className="w-full min-h-[130px] px-4 py-3 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 placeholder:text-slate-500 focus:outline-none focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20 transition-all"
                                    placeholder="متن پاسخ شما برای ارسال به ایمیل کاربر..."
                                    required
                                />
                                <div className="flex items-center justify-end gap-3">
                                    <button
                                        type="button"
                                        onClick={closeMessage}
                                        className="px-5 py-2.5 rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-sm font-bold transition-colors"
                                    >
                                        بستن
                                    </button>
                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-gradient-to-r from-rose-600 to-pink-600 hover:from-rose-500 hover:to-pink-500 text-white text-sm font-bold shadow-lg transition-all disabled:opacity-50"
                                    >
                                        <Send size={15} />
                                        {processing ? 'در حال ارسال...' : 'ارسال پاسخ ایمیل'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            )}

            {/* Delete confirmation */}
            {deleteTarget && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
                    <div className="w-full max-w-md rounded-3xl bg-slate-900 border border-slate-700 shadow-2xl p-6 space-y-4">
                        <div className="flex items-center gap-3">
                            <div className="w-11 h-11 rounded-2xl bg-rose-500/15 text-rose-400 flex items-center justify-center shrink-0">
                                <AlertTriangle size={22} />
                            </div>
                            <div>
                                <h3 className="font-black text-white">حذف پیام تماس</h3>
                                <p className="text-xs text-slate-400 mt-0.5">
                                    پیام «{deleteTarget.subject}» از {deleteTarget.name} حذف می‌شود.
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
