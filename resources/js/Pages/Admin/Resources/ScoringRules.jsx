import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import {
    Sparkles,
    Plus,
    Pencil,
    Trash2,
    Eye,
    EyeOff,
    X,
    AlertTriangle,
    ExternalLink,
    CheckCircle2,
    TrendingUp,
    TrendingDown,
    Calculator,
} from 'lucide-react';

const typeLabels = {
    attendance: 'حضور و غیاب',
    assignment: 'تکالیف',
    participation: 'مشارکت',
    manual: 'دستی',
};

const typeStyles = {
    attendance: 'bg-sky-500/10 text-sky-300 border-sky-500/20',
    assignment: 'bg-indigo-500/10 text-indigo-300 border-indigo-500/20',
    participation: 'bg-emerald-500/10 text-emerald-300 border-emerald-500/20',
    manual: 'bg-slate-700/40 text-slate-300 border-slate-600/40',
};

const emptyForm = {
    id: null,
    action_name: '',
    label: '',
    default_score: 0,
    type: 'manual',
    description: '',
    is_active: true,
};

const inputClass =
    'w-full px-4 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 placeholder:text-slate-500 focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all';

export default function ScoringRules({ rules = [], types = [], summary = {} }) {
    const [formOpen, setFormOpen] = useState(false);
    const [form, setForm] = useState(emptyForm);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [processing, setProcessing] = useState(false);

    const openCreate = () => {
        setForm(emptyForm);
        setFormOpen(true);
    };

    const openEdit = (rule) => {
        setForm({
            id: rule.id,
            action_name: rule.action_name,
            label: rule.label,
            default_score: rule.default_score,
            type: rule.type,
            description: rule.description || '',
            is_active: !!rule.is_active,
        });
        setFormOpen(true);
    };

    const closeForm = () => {
        setFormOpen(false);
        setForm(emptyForm);
    };

    const handleChange = (field, value) => setForm((prev) => ({ ...prev, [field]: value }));

    const handleSubmit = (event) => {
        event.preventDefault();

        const payload = {
            action_name: form.action_name.trim(),
            label: form.label,
            default_score: Number(form.default_score),
            type: form.type,
            description: form.description || null,
            is_active: form.is_active,
        };

        const options = {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onSuccess: () => closeForm(),
        };

        if (form.id) {
            router.post(`/admin/scoring-rules/${form.id}`, payload, options);
        } else {
            router.post('/admin/scoring-rules', payload, options);
        }
    };

    const toggleActive = (rule) => {
        router.post(`/admin/scoring-rules/${rule.id}/toggle`, {}, { preserveScroll: true });
    };

    const confirmDelete = () => {
        if (!deleteTarget) return;
        router.delete(`/admin/scoring-rules/${deleteTarget.id}`, {
            preserveScroll: true,
            onFinish: () => setDeleteTarget(null),
        });
    };

    return (
        <AdminLayout title="قوانین و راهنمای امتیازات | ادورا">
            <div className="space-y-6">
                {/* Header */}
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-slate-900/60 backdrop-blur-xl p-6 rounded-3xl border border-slate-800/80 shadow-2xl relative overflow-hidden">
                    <div className="absolute -right-10 -top-10 w-40 h-40 bg-amber-500/10 rounded-full blur-3xl pointer-events-none" />
                    <div className="absolute -left-10 -bottom-10 w-40 h-40 bg-violet-500/10 rounded-full blur-3xl pointer-events-none" />

                    <div className="flex items-center gap-4 relative z-10">
                        <div className="w-14 h-14 rounded-2xl bg-gradient-to-tr from-amber-500 via-orange-500 to-rose-500 flex items-center justify-center text-white shadow-lg shadow-amber-500/20 shrink-0">
                            <Sparkles size={28} />
                        </div>
                        <div>
                            <div className="flex items-center gap-2">
                                <h1 className="text-xl sm:text-2xl font-black text-white tracking-tight font-display">
                                    قوانین و راهنمای امتیازات
                                </h1>
                                <span className="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                    {summary.total || 0} قانون
                                </span>
                            </div>
                            <p className="text-xs sm:text-sm text-slate-400 mt-1">
                                امتیازهای حضور، تکالیف، مشارکت و تعدیل‌های دستی را مدیریت کنید
                            </p>
                        </div>
                    </div>

                    <div className="flex items-center gap-3 relative z-10">
                        <a
                            href="/scoring-help"
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex items-center gap-2 px-4 py-3 rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-sm font-bold border border-slate-700 transition-all"
                        >
                            <ExternalLink size={16} />
                            <span>راهنمای عمومی</span>
                        </a>
                        <button
                            type="button"
                            onClick={openCreate}
                            className="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-gradient-to-r from-amber-600 to-orange-600 hover:from-amber-500 hover:to-orange-500 text-white text-sm font-bold shadow-lg shadow-amber-600/30 hover:shadow-amber-600/50 transition-all duration-300 hover:scale-[1.02] active:scale-[0.98]"
                        >
                            <Plus size={18} />
                            <span>قانون جدید</span>
                        </button>
                    </div>
                </div>

                {/* Summary */}
                <div className="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-slate-800/80 shadow-lg">
                        <div className="flex items-center justify-between text-slate-400 mb-2">
                            <span className="text-xs font-semibold">کل قوانین</span>
                            <Calculator size={16} className="text-amber-400" />
                        </div>
                        <div className="text-2xl font-black text-white font-mono">{summary.total || 0}</div>
                        <span className="text-[10px] text-slate-500 mt-1">قوانین ثبت شده</span>
                    </div>

                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-emerald-500/20 bg-emerald-950/10 shadow-lg">
                        <div className="flex items-center justify-between text-emerald-400 mb-2">
                            <span className="text-xs font-semibold">قوانین فعال</span>
                            <CheckCircle2 size={16} />
                        </div>
                        <div className="text-2xl font-black text-emerald-400 font-mono">{summary.active || 0}</div>
                        <span className="text-[10px] text-emerald-500/80 mt-1">قابل استفاده توسط اساتید</span>
                    </div>

                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-sky-500/20 bg-sky-950/10 shadow-lg">
                        <div className="flex items-center justify-between text-sky-400 mb-2">
                            <span className="text-xs font-semibold">قوانین امتیاز مثبت</span>
                            <TrendingUp size={16} />
                        </div>
                        <div className="text-2xl font-black text-sky-400 font-mono">{summary.positive || 0}</div>
                        <span className="text-[10px] text-sky-500/80 mt-1">پاداش برای دانشجو</span>
                    </div>

                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-rose-500/20 bg-rose-950/10 shadow-lg">
                        <div className="flex items-center justify-between text-rose-400 mb-2">
                            <span className="text-xs font-semibold">قوانین کسر امتیاز</span>
                            <TrendingDown size={16} />
                        </div>
                        <div className="text-2xl font-black text-rose-400 font-mono">{summary.negative || 0}</div>
                        <span className="text-[10px] text-rose-500/80 mt-1">جریمه برای دانشجو</span>
                    </div>
                </div>

                {/* Rules table */}
                <div className="rounded-3xl bg-slate-900/60 backdrop-blur-xl border border-slate-800/80 shadow-2xl overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="bg-slate-950/60 text-slate-400 text-xs">
                                    <th className="py-4 px-4 text-right font-bold">عنوان قانون</th>
                                    <th className="py-4 px-4 text-right font-bold">شناسه (Action)</th>
                                    <th className="py-4 px-4 text-center font-bold">نوع</th>
                                    <th className="py-4 px-4 text-center font-bold">امتیاز پیش‌فرض</th>
                                    <th className="py-4 px-4 text-center font-bold">تعداد استفاده</th>
                                    <th className="py-4 px-4 text-center font-bold">وضعیت</th>
                                    <th className="py-4 px-4 text-center font-bold w-28">عملیات</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-800/60">
                                {rules.length === 0 ? (
                                    <tr>
                                        <td colSpan="7" className="py-14 text-center">
                                            <Sparkles size={36} className="mx-auto text-slate-600 mb-3" />
                                            <p className="text-slate-300 font-bold">قانونی ثبت نشده است.</p>
                                            <p className="text-xs text-slate-500 mt-1">
                                                برای شروع یک قانون امتیازدهی جدید اضافه کنید.
                                            </p>
                                        </td>
                                    </tr>
                                ) : (
                                    rules.map((rule) => (
                                        <tr key={rule.id} className="hover:bg-slate-800/40 transition-colors">
                                            <td className="py-3 px-4">
                                                <div className="font-bold text-white">{rule.label}</div>
                                                {rule.description && (
                                                    <div className="text-xs text-slate-400 mt-0.5 max-w-sm truncate" title={rule.description}>
                                                        {rule.description}
                                                    </div>
                                                )}
                                            </td>

                                            <td className="py-3 px-4">
                                                <code className="text-[11px] font-mono text-slate-300 bg-slate-950/60 border border-slate-800 px-2 py-1 rounded-lg" dir="ltr">
                                                    {rule.action_name}
                                                </code>
                                            </td>

                                            <td className="py-3 px-4 text-center">
                                                <span className={`inline-flex px-2.5 py-1 rounded-xl text-[11px] font-bold border ${typeStyles[rule.type] || typeStyles.manual}`}>
                                                    {typeLabels[rule.type] || rule.type}
                                                </span>
                                            </td>

                                            <td className="py-3 px-4 text-center">
                                                <span
                                                    className={`font-black font-mono text-sm ${
                                                        rule.default_score > 0
                                                            ? 'text-emerald-400'
                                                            : rule.default_score < 0
                                                            ? 'text-rose-400'
                                                            : 'text-slate-400'
                                                    }`}
                                                    dir="ltr"
                                                >
                                                    {rule.default_score > 0 ? '+' : ''}
                                                    {rule.default_score}
                                                </span>
                                            </td>

                                            <td className="py-3 px-4 text-center">
                                                <span className="font-mono text-xs text-slate-300 bg-slate-800/70 border border-slate-700 px-2 py-1 rounded-lg">
                                                    {rule.usage_count}
                                                </span>
                                            </td>

                                            <td className="py-3 px-4 text-center">
                                                <button
                                                    type="button"
                                                    onClick={() => toggleActive(rule)}
                                                    className={`inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border transition-all ${
                                                        rule.is_active
                                                            ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30 hover:bg-emerald-500/20'
                                                            : 'bg-amber-500/10 text-amber-400 border-amber-500/30 hover:bg-amber-500/20'
                                                    }`}
                                                    title="برای تغییر وضعیت کلیک کنید"
                                                >
                                                    {rule.is_active ? <Eye size={12} /> : <EyeOff size={12} />}
                                                    {rule.is_active ? 'فعال' : 'غیرفعال'}
                                                </button>
                                            </td>

                                            <td className="py-3 px-4 text-center">
                                                <div className="flex items-center justify-center gap-1.5">
                                                    <button
                                                        type="button"
                                                        onClick={() => openEdit(rule)}
                                                        className="p-1.5 rounded-xl bg-brand-500/20 text-brand-300 border border-brand-500/30 hover:bg-brand-500 hover:text-white transition-colors"
                                                        title="ویرایش قانون"
                                                    >
                                                        <Pencil size={15} />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => setDeleteTarget(rule)}
                                                        className="p-1.5 rounded-xl bg-rose-500/10 text-rose-400 border border-rose-500/30 hover:bg-rose-500/20 transition-colors"
                                                        title="حذف قانون"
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
                </div>

                <p className="text-[11px] text-slate-500 leading-6 px-1">
                    نکته: شناسه (Action) باید انگلیسی و فقط شامل حروف کوچک، اعداد و زیرخط باشد و توسط کد سیستم
                    (ScoreService) استفاده می‌شود؛ پس از استفاده در تراکنش‌ها آن را تغییر ندهید.
                </p>
            </div>

            {/* Create / Edit modal */}
            {formOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
                    <div className="w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-3xl bg-slate-900 border border-slate-700 shadow-2xl">
                        <div className="flex items-center justify-between p-5 border-b border-slate-800">
                            <h2 className="text-lg font-black text-white">
                                {form.id ? 'ویرایش قانون امتیازدهی' : 'قانون امتیازدهی جدید'}
                            </h2>
                            <button
                                type="button"
                                onClick={closeForm}
                                className="p-2 rounded-xl bg-slate-800 text-slate-400 hover:text-white transition-colors"
                            >
                                <X size={18} />
                            </button>
                        </div>

                        <form onSubmit={handleSubmit} className="p-5 space-y-4">
                            <div>
                                <label className="block text-xs font-bold text-slate-300 mb-1.5">عنوان قانون</label>
                                <input
                                    type="text"
                                    value={form.label}
                                    onChange={(e) => handleChange('label', e.target.value)}
                                    className={inputClass}
                                    placeholder="مثلاً حضور به‌موقع در کلاس"
                                    required
                                />
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block text-xs font-bold text-slate-300 mb-1.5">
                                        شناسه (Action)
                                    </label>
                                    <input
                                        type="text"
                                        value={form.action_name}
                                        onChange={(e) =>
                                            handleChange('action_name', e.target.value.toLowerCase().replace(/[^a-z0-9_]/g, '_'))
                                        }
                                        className={`${inputClass} font-mono`}
                                        placeholder="attendance_on_time"
                                        dir="ltr"
                                        required
                                    />
                                </div>
                                <div>
                                    <label className="block text-xs font-bold text-slate-300 mb-1.5">نوع قانون</label>
                                    <select
                                        value={form.type}
                                        onChange={(e) => handleChange('type', e.target.value)}
                                        className={inputClass}
                                    >
                                        {types.map((type) => (
                                            <option key={type} value={type}>
                                                {typeLabels[type] || type}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-300 mb-1.5">
                                    امتیاز پیش‌فرض (منفی برای کسر امتیاز)
                                </label>
                                <input
                                    type="number"
                                    value={form.default_score}
                                    onChange={(e) => handleChange('default_score', e.target.value)}
                                    className={`${inputClass} font-mono`}
                                    min="-1000"
                                    max="1000"
                                    dir="ltr"
                                    required
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-300 mb-1.5">توضیحات</label>
                                <textarea
                                    value={form.description}
                                    onChange={(e) => handleChange('description', e.target.value)}
                                    className={`${inputClass} min-h-[90px]`}
                                    placeholder="شرح مختصر از شرایط اعمال این قانون..."
                                />
                            </div>

                            <label className="flex items-center gap-2.5 cursor-pointer select-none">
                                <input
                                    type="checkbox"
                                    checked={form.is_active}
                                    onChange={(e) => handleChange('is_active', e.target.checked)}
                                    className="w-4 h-4 rounded border-slate-700 bg-slate-900 text-amber-500 focus:ring-amber-500"
                                />
                                <span className="text-sm text-slate-300 font-semibold">
                                    این قانون در پنل اساتید فعال باشد
                                </span>
                            </label>

                            <div className="flex items-center justify-end gap-3 pt-2">
                                <button
                                    type="button"
                                    onClick={closeForm}
                                    className="px-5 py-2.5 rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-sm font-bold transition-colors"
                                >
                                    انصراف
                                </button>
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="px-5 py-2.5 rounded-2xl bg-gradient-to-r from-amber-600 to-orange-600 hover:from-amber-500 hover:to-orange-500 text-white text-sm font-bold shadow-lg transition-all disabled:opacity-50"
                                >
                                    {processing ? 'در حال ذخیره...' : form.id ? 'ذخیره تغییرات' : 'ایجاد قانون'}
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
                                <h3 className="font-black text-white">حذف قانون امتیازدهی</h3>
                                <p className="text-xs text-slate-400 mt-0.5">
                                    قانون «{deleteTarget.label}» حذف می‌شود. تراکنش‌های قبلی حفظ خواهند شد.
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
