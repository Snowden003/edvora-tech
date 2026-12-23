import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import {
    Building2,
    Plus,
    Trash2,
    Search,
    X,
    AlertTriangle,
    ExternalLink,
    HeartHandshake,
    Users,
    Wallet,
    Clock,
    TrendingUp,
    MessageSquare,
    RotateCcw,
} from 'lucide-react';

const statusStyles = {
    completed: 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
    pending: 'bg-amber-500/10 text-amber-400 border-amber-500/30',
    failed: 'bg-rose-500/10 text-rose-400 border-rose-500/30',
};

const statusLabels = {
    completed: 'تکمیل شده',
    pending: 'در انتظار',
    failed: 'ناموفق',
};

const emptyForm = {
    name: '',
    email: '',
    phone: '',
    amount: '',
    message: '',
    show_name: true,
    status: 'completed',
    donated_at: '',
};

const inputClass =
    'w-full px-4 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 placeholder:text-slate-500 focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all';

const money = (value) =>
    `$${Number(value || 0).toLocaleString('en-US', { maximumFractionDigits: 0 })}`;

export default function Foundation({ donations, summary = {}, chart = [], filters = {} }) {
    const [search, setSearch] = useState(filters.search || '');
    const [status, setStatus] = useState(filters.status || '');
    const [from, setFrom] = useState(filters.from || '');
    const [to, setTo] = useState(filters.to || '');

    const [formOpen, setFormOpen] = useState(false);
    const [form, setForm] = useState(emptyForm);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [processing, setProcessing] = useState(false);

    const chartMax = Math.max(...chart.map((item) => item.total), 1);

    const applyFilters = (overrides = {}) => {
        const query = { search, status, from, to, ...overrides };
        Object.keys(query).forEach((key) => {
            if (query[key] === '' || query[key] === null || query[key] === undefined) delete query[key];
        });
        router.get('/admin/foundation', query, { preserveState: true, preserveScroll: true });
    };

    const resetFilters = () => {
        setSearch('');
        setStatus('');
        setFrom('');
        setTo('');
        router.get('/admin/foundation', {}, { preserveState: true, preserveScroll: true });
    };

    const changeStatus = (donation, newStatus) => {
        router.post(
            `/admin/foundation/${donation.id}/status`,
            { status: newStatus },
            { preserveScroll: true }
        );
    };

    const handleChange = (field, value) => setForm((prev) => ({ ...prev, [field]: value }));

    const handleSubmit = (event) => {
        event.preventDefault();
        router.post('/admin/foundation', form, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onSuccess: () => {
                setFormOpen(false);
                setForm(emptyForm);
            },
        });
    };

    const confirmDelete = () => {
        if (!deleteTarget) return;
        router.delete(`/admin/foundation/${deleteTarget.id}`, {
            preserveScroll: true,
            onFinish: () => setDeleteTarget(null),
        });
    };

    return (
        <AdminLayout title="مدیریت فونداسیون و کمک‌های مالی | ادورا">
            <div className="space-y-6">
                {/* Header */}
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-slate-900/60 backdrop-blur-xl p-6 rounded-3xl border border-slate-800/80 shadow-2xl relative overflow-hidden">
                    <div className="absolute -right-10 -top-10 w-40 h-40 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none" />
                    <div className="absolute -left-10 -bottom-10 w-40 h-40 bg-teal-500/10 rounded-full blur-3xl pointer-events-none" />

                    <div className="flex items-center gap-4 relative z-10">
                        <div className="w-14 h-14 rounded-2xl bg-gradient-to-tr from-emerald-600 via-emerald-500 to-teal-400 flex items-center justify-center text-white shadow-lg shadow-emerald-500/20 shrink-0">
                            <Building2 size={28} />
                        </div>
                        <div>
                            <div className="flex items-center gap-2">
                                <h1 className="text-xl sm:text-2xl font-black text-white tracking-tight font-display">
                                    مدیریت فونداسیون
                                </h1>
                                <span className="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                    {summary.total_donations || 0} کمک مالی
                                </span>
                            </div>
                            <p className="text-xs sm:text-sm text-slate-400 mt-1">
                                کمک‌های مالی خیرین، وضعیت پرداخت و گزارش ماهانه صندوق فونداسیون ادورا
                            </p>
                        </div>
                    </div>

                    <div className="flex items-center gap-3 relative z-10">
                        <a
                            href="/foundation"
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex items-center gap-2 px-4 py-3 rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-sm font-bold border border-slate-700 transition-all"
                        >
                            <ExternalLink size={16} />
                            <span>صفحه عمومی</span>
                        </a>
                        <button
                            type="button"
                            onClick={() => setFormOpen(true)}
                            className="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white text-sm font-bold shadow-lg shadow-emerald-600/30 hover:shadow-emerald-600/50 transition-all duration-300 hover:scale-[1.02] active:scale-[0.98]"
                        >
                            <Plus size={18} />
                            <span>ثبت کمک مالی</span>
                        </button>
                    </div>
                </div>

                {/* Summary */}
                <div className="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-emerald-500/20 bg-emerald-950/10 shadow-lg">
                        <div className="flex items-center justify-between text-emerald-400 mb-2">
                            <span className="text-xs font-semibold">مجموع جمع‌آوری</span>
                            <Wallet size={16} />
                        </div>
                        <div className="text-2xl font-black text-emerald-400 font-mono" dir="ltr">
                            {money(summary.total_raised)}
                        </div>
                        <span className="text-[10px] text-emerald-500/80 mt-1">کمک‌های تکمیل شده</span>
                    </div>

                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-sky-500/20 bg-sky-950/10 shadow-lg">
                        <div className="flex items-center justify-between text-sky-400 mb-2">
                            <span className="text-xs font-semibold">حامیان</span>
                            <Users size={16} />
                        </div>
                        <div className="text-2xl font-black text-sky-400 font-mono">{summary.supporters || 0}</div>
                        <span className="text-[10px] text-sky-500/80 mt-1">ایمیل‌های یکتا</span>
                    </div>

                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-indigo-500/20 bg-indigo-950/10 shadow-lg">
                        <div className="flex items-center justify-between text-indigo-400 mb-2">
                            <span className="text-xs font-semibold">دریافتی این ماه</span>
                            <TrendingUp size={16} />
                        </div>
                        <div className="text-2xl font-black text-indigo-400 font-mono" dir="ltr">
                            {money(summary.this_month)}
                        </div>
                        <span className="text-[10px] text-indigo-500/80 mt-1">از ابتدای ماه جاری</span>
                    </div>

                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-amber-500/20 bg-amber-950/10 shadow-lg">
                        <div className="flex items-center justify-between text-amber-400 mb-2">
                            <span className="text-xs font-semibold">در انتظار تأیید</span>
                            <Clock size={16} />
                        </div>
                        <div className="text-2xl font-black text-amber-400 font-mono">{summary.pending || 0}</div>
                        <span className="text-[10px] text-amber-500/80 mt-1">پرداخت‌های معلق</span>
                    </div>
                </div>

                {/* Monthly chart */}
                <div className="p-5 rounded-3xl bg-slate-900/60 backdrop-blur-xl border border-slate-800/80 shadow-xl">
                    <div className="flex items-center justify-between mb-4">
                        <h2 className="text-sm font-black text-white flex items-center gap-2">
                            <TrendingUp size={16} className="text-emerald-400" />
                            روند کمک‌های مالی ۶ ماه اخیر
                        </h2>
                        <span className="text-[11px] text-slate-400">بر اساس کمک‌های تکمیل شده</span>
                    </div>
                    <div className="flex items-end justify-between gap-2 h-40">
                        {chart.map((item, index) => (
                            <div key={index} className="flex-1 flex flex-col items-center gap-2 h-full justify-end">
                                <span className="text-[10px] font-bold text-slate-300 font-mono" dir="ltr">
                                    {item.total > 0 ? money(item.total) : '—'}
                                </span>
                                <div
                                    className="w-full max-w-[52px] rounded-t-xl bg-gradient-to-t from-emerald-600 to-teal-400 transition-all duration-500"
                                    style={{ height: `${Math.max((item.total / chartMax) * 100, 4)}%` }}
                                    title={`${item.label}: ${money(item.total)}`}
                                />
                                <span className="text-[10px] text-slate-400 whitespace-nowrap">{item.label}</span>
                            </div>
                        ))}
                    </div>
                </div>

                {/* Filters */}
                <div className="p-5 rounded-3xl bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 shadow-xl space-y-4">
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
                                placeholder="جستجوی نام، ایمیل، تلفن یا پیام حامی..."
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                className="w-full pl-4 pr-11 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 placeholder:text-slate-500 focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all"
                            />
                        </div>

                        <select
                            value={status}
                            onChange={(e) => {
                                setStatus(e.target.value);
                                applyFilters({ status: e.target.value });
                            }}
                            className="px-4 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 focus:outline-none focus:border-emerald-500"
                        >
                            <option value="">همه وضعیت‌ها</option>
                            <option value="completed">تکمیل شده</option>
                            <option value="pending">در انتظار</option>
                            <option value="failed">ناموفق</option>
                        </select>

                        <input
                            type="date"
                            value={from}
                            onChange={(e) => setFrom(e.target.value)}
                            className="px-4 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 focus:outline-none focus:border-emerald-500"
                            title="از تاریخ"
                        />
                        <input
                            type="date"
                            value={to}
                            onChange={(e) => setTo(e.target.value)}
                            className="px-4 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 focus:outline-none focus:border-emerald-500"
                            title="تا تاریخ"
                        />

                        <button
                            type="submit"
                            className="px-5 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-bold transition-colors"
                        >
                            اعمال
                        </button>
                        <button
                            type="button"
                            onClick={resetFilters}
                            className="px-4 py-2.5 rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-sm font-bold transition-colors inline-flex items-center justify-center gap-1.5"
                            title="پاک کردن فیلترها"
                        >
                            <RotateCcw size={15} />
                        </button>
                    </form>
                </div>

                {/* Donations table */}
                <div className="rounded-3xl bg-slate-900/60 backdrop-blur-xl border border-slate-800/80 shadow-2xl overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="bg-slate-950/60 text-slate-400 text-xs">
                                    <th className="py-4 px-4 text-right font-bold">حامی</th>
                                    <th className="py-4 px-4 text-right font-bold">مبلغ</th>
                                    <th className="py-4 px-4 text-right font-bold">پیام</th>
                                    <th className="py-4 px-4 text-center font-bold">وضعیت</th>
                                    <th className="py-4 px-4 text-center font-bold">تاریخ</th>
                                    <th className="py-4 px-4 text-center font-bold w-24">عملیات</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-800/60">
                                {donations.data.length === 0 ? (
                                    <tr>
                                        <td colSpan="6" className="py-14 text-center">
                                            <HeartHandshake size={36} className="mx-auto text-slate-600 mb-3" />
                                            <p className="text-slate-300 font-bold">کمک مالی ثبت نشده است.</p>
                                            <p className="text-xs text-slate-500 mt-1">
                                                با دکمه «ثبت کمک مالی» اولین مشارکت را ثبت کنید.
                                            </p>
                                        </td>
                                    </tr>
                                ) : (
                                    donations.data.map((donation) => (
                                        <tr key={donation.id} className="hover:bg-slate-800/40 transition-colors">
                                            <td className="py-3 px-4">
                                                <div className="flex items-center gap-3">
                                                    <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center text-white font-bold text-sm shrink-0">
                                                        {donation.name?.charAt(0) || '؟'}
                                                    </div>
                                                    <div className="min-w-0">
                                                        <div className="font-bold text-white truncate flex items-center gap-2">
                                                            {donation.name}
                                                            {!donation.show_name && (
                                                                <span className="text-[9px] px-1.5 py-0.5 rounded bg-slate-800 text-slate-400 border border-slate-700">
                                                                    ناشناس در سایت
                                                                </span>
                                                            )}
                                                        </div>
                                                        <div className="text-xs text-slate-400 truncate" dir="ltr">
                                                            {donation.email}
                                                            {donation.phone ? ` · ${donation.phone}` : ''}
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>

                                            <td className="py-3 px-4">
                                                <span className="font-black text-emerald-400 font-mono" dir="ltr">
                                                    {money(donation.amount)}
                                                </span>
                                            </td>

                                            <td className="py-3 px-4">
                                                {donation.message ? (
                                                    <span
                                                        className="inline-flex items-center gap-1.5 text-xs text-slate-300 max-w-[260px] truncate"
                                                        title={donation.message}
                                                    >
                                                        <MessageSquare size={13} className="text-slate-500 shrink-0" />
                                                        {donation.message}
                                                    </span>
                                                ) : (
                                                    <span className="text-xs text-slate-600">—</span>
                                                )}
                                            </td>

                                            <td className="py-3 px-4 text-center">
                                                <select
                                                    value={donation.status}
                                                    onChange={(e) => changeStatus(donation, e.target.value)}
                                                    className={`px-2.5 py-1 rounded-full text-[11px] font-bold border cursor-pointer focus:outline-none ${statusStyles[donation.status]}`}
                                                >
                                                    <option value="completed">تکمیل شده</option>
                                                    <option value="pending">در انتظار</option>
                                                    <option value="failed">ناموفق</option>
                                                </select>
                                            </td>

                                            <td className="py-3 px-4 text-center text-xs text-slate-400 font-mono">
                                                {donation.donated_at || '—'}
                                            </td>

                                            <td className="py-3 px-4 text-center">
                                                <button
                                                    type="button"
                                                    onClick={() => setDeleteTarget(donation)}
                                                    className="p-1.5 rounded-xl bg-rose-500/10 text-rose-400 border border-rose-500/30 hover:bg-rose-500/20 transition-colors"
                                                    title="حذف رکورد"
                                                >
                                                    <Trash2 size={15} />
                                                </button>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    {donations.links?.length > 3 && (
                        <div className="flex flex-wrap items-center justify-center gap-1.5 p-4 border-t border-slate-800/60">
                            {donations.links.map((link, index) =>
                                link.url ? (
                                    <a
                                        key={index}
                                        href={link.url}
                                        className={`px-3 py-1.5 rounded-xl text-xs font-bold border transition-colors ${
                                            link.active
                                                ? 'bg-emerald-600 text-white border-emerald-500'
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

            {/* Add donation modal */}
            {formOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
                    <div className="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-3xl bg-slate-900 border border-slate-700 shadow-2xl">
                        <div className="flex items-center justify-between p-5 border-b border-slate-800">
                            <h2 className="text-lg font-black text-white">ثبت کمک مالی جدید</h2>
                            <button
                                type="button"
                                onClick={() => setFormOpen(false)}
                                className="p-2 rounded-xl bg-slate-800 text-slate-400 hover:text-white transition-colors"
                            >
                                <X size={18} />
                            </button>
                        </div>

                        <form onSubmit={handleSubmit} className="p-5 space-y-4">
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block text-xs font-bold text-slate-300 mb-1.5">نام حامی</label>
                                    <input
                                        type="text"
                                        value={form.name}
                                        onChange={(e) => handleChange('name', e.target.value)}
                                        className={inputClass}
                                        required
                                    />
                                </div>
                                <div>
                                    <label className="block text-xs font-bold text-slate-300 mb-1.5">ایمیل</label>
                                    <input
                                        type="email"
                                        value={form.email}
                                        onChange={(e) => handleChange('email', e.target.value)}
                                        className={inputClass}
                                        dir="ltr"
                                        required
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block text-xs font-bold text-slate-300 mb-1.5">تلفن (اختیاری)</label>
                                    <input
                                        type="text"
                                        value={form.phone}
                                        onChange={(e) => handleChange('phone', e.target.value)}
                                        className={inputClass}
                                        dir="ltr"
                                    />
                                </div>
                                <div>
                                    <label className="block text-xs font-bold text-slate-300 mb-1.5">مبلغ (دلار)</label>
                                    <input
                                        type="number"
                                        min="1"
                                        step="0.01"
                                        value={form.amount}
                                        onChange={(e) => handleChange('amount', e.target.value)}
                                        className={inputClass}
                                        dir="ltr"
                                        required
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block text-xs font-bold text-slate-300 mb-1.5">وضعیت پرداخت</label>
                                    <select
                                        value={form.status}
                                        onChange={(e) => handleChange('status', e.target.value)}
                                        className={inputClass}
                                    >
                                        <option value="completed">تکمیل شده</option>
                                        <option value="pending">در انتظار</option>
                                        <option value="failed">ناموفق</option>
                                    </select>
                                </div>
                                <div>
                                    <label className="block text-xs font-bold text-slate-300 mb-1.5">تاریخ کمک</label>
                                    <input
                                        type="datetime-local"
                                        value={form.donated_at}
                                        onChange={(e) => handleChange('donated_at', e.target.value)}
                                        className={inputClass}
                                    />
                                </div>
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-300 mb-1.5">پیام حامی (اختیاری)</label>
                                <textarea
                                    value={form.message}
                                    onChange={(e) => handleChange('message', e.target.value)}
                                    className={`${inputClass} min-h-[90px]`}
                                />
                            </div>

                            <label className="flex items-center gap-2.5 cursor-pointer select-none">
                                <input
                                    type="checkbox"
                                    checked={form.show_name}
                                    onChange={(e) => handleChange('show_name', e.target.checked)}
                                    className="w-4 h-4 rounded border-slate-700 bg-slate-900 text-emerald-500 focus:ring-emerald-500"
                                />
                                <span className="text-sm text-slate-300 font-semibold">
                                    نمایش نام حامی در صفحه عمومی فونداسیون
                                </span>
                            </label>

                            <div className="flex items-center justify-end gap-3 pt-2">
                                <button
                                    type="button"
                                    onClick={() => setFormOpen(false)}
                                    className="px-5 py-2.5 rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-sm font-bold transition-colors"
                                >
                                    انصراف
                                </button>
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="px-5 py-2.5 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white text-sm font-bold shadow-lg transition-all disabled:opacity-50"
                                >
                                    {processing ? 'در حال ثبت...' : 'ثبت کمک مالی'}
                                </button>
                            </div>
                        </form>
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
                                <h3 className="font-black text-white">حذف کمک مالی</h3>
                                <p className="text-xs text-slate-400 mt-0.5">
                                    رکورد «{deleteTarget.name}» با مبلغ {money(deleteTarget.amount)} حذف می‌شود.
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
