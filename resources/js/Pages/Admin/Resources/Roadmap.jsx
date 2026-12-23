import React, { useMemo, useState } from 'react';
import { router } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import {
    Map,
    Plus,
    Pencil,
    Trash2,
    Eye,
    EyeOff,
    Clock,
    X,
    AlertTriangle,
    ExternalLink,
    Layers,
    CheckCircle2,
    ListOrdered,
} from 'lucide-react';

const emptyForm = {
    id: null,
    stage_number: '',
    title: '',
    description: '',
    icon: '',
    image_url: '',
    duration: '',
    skills: '',
    order: '',
    is_active: true,
};

const inputClass =
    'w-full px-4 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 placeholder:text-slate-500 focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all';

export default function Roadmap({ stages = [], summary = {} }) {
    const [formOpen, setFormOpen] = useState(false);
    const [form, setForm] = useState(emptyForm);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [processing, setProcessing] = useState(false);

    const maxOrder = useMemo(
        () => stages.reduce((max, stage) => Math.max(max, Number(stage.order) || 0), 0),
        [stages]
    );

    const openCreate = () => {
        setForm({ ...emptyForm, order: maxOrder + 1 });
        setFormOpen(true);
    };

    const openEdit = (stage) => {
        setForm({
            id: stage.id,
            stage_number: stage.stage_number || '',
            title: stage.title || '',
            description: stage.description || '',
            icon: stage.icon || '',
            image_url: stage.image_url || '',
            duration: stage.duration || '',
            skills: (stage.skills || []).join('، '),
            order: stage.order ?? '',
            is_active: !!stage.is_active,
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
            stage_number: form.stage_number,
            title: form.title,
            description: form.description,
            icon: form.icon || null,
            image_url: form.image_url || null,
            duration: form.duration || null,
            skills: form.skills
                .split(/[,،]/)
                .map((skill) => skill.trim())
                .filter(Boolean),
            order: form.order === '' ? null : Number(form.order),
            is_active: form.is_active,
        };

        const options = {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onSuccess: () => closeForm(),
        };

        if (form.id) {
            router.post(`/admin/roadmap/${form.id}`, payload, options);
        } else {
            router.post('/admin/roadmap', payload, options);
        }
    };

    const toggleActive = (stage) => {
        router.post(`/admin/roadmap/${stage.id}/toggle`, {}, { preserveScroll: true });
    };

    const confirmDelete = () => {
        if (!deleteTarget) return;
        router.delete(`/admin/roadmap/${deleteTarget.id}`, {
            preserveScroll: true,
            onFinish: () => setDeleteTarget(null),
        });
    };

    return (
        <AdminLayout title="مدیریت نقشه راه یادگیری | ادورا">
            <div className="space-y-6">
                {/* Header */}
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-slate-900/60 backdrop-blur-xl p-6 rounded-3xl border border-slate-800/80 shadow-2xl relative overflow-hidden">
                    <div className="absolute -right-10 -top-10 w-40 h-40 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none" />
                    <div className="absolute -left-10 -bottom-10 w-40 h-40 bg-brand-500/10 rounded-full blur-3xl pointer-events-none" />

                    <div className="flex items-center gap-4 relative z-10">
                        <div className="w-14 h-14 rounded-2xl bg-gradient-to-tr from-indigo-600 via-indigo-500 to-sky-400 flex items-center justify-center text-white shadow-lg shadow-indigo-500/20 shrink-0">
                            <Map size={28} />
                        </div>
                        <div>
                            <div className="flex items-center gap-2">
                                <h1 className="text-xl sm:text-2xl font-black text-white tracking-tight font-display">
                                    مدیریت نقشه راه یادگیری
                                </h1>
                                <span className="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">
                                    {summary.total || 0} مرحله
                                </span>
                            </div>
                            <p className="text-xs sm:text-sm text-slate-400 mt-1">
                                مراحل مسیر یادگیری از فونداسیون تا ورود به بازار کار را ویرایش و مرتب کنید
                            </p>
                        </div>
                    </div>

                    <div className="flex items-center gap-3 relative z-10">
                        <a
                            href="/roadmap"
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex items-center gap-2 px-4 py-3 rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-sm font-bold border border-slate-700 transition-all"
                        >
                            <ExternalLink size={16} />
                            <span>صفحه عمومی</span>
                        </a>
                        <button
                            type="button"
                            onClick={openCreate}
                            className="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-gradient-to-r from-indigo-600 to-sky-600 hover:from-indigo-500 hover:to-sky-500 text-white text-sm font-bold shadow-lg shadow-indigo-600/30 hover:shadow-indigo-600/50 transition-all duration-300 hover:scale-[1.02] active:scale-[0.98]"
                        >
                            <Plus size={18} />
                            <span>افزودن مرحله جدید</span>
                        </button>
                    </div>
                </div>

                {/* Summary */}
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-slate-800/80 shadow-lg flex flex-col justify-between">
                        <div className="flex items-center justify-between text-slate-400 mb-2">
                            <span className="text-xs font-semibold">کل مراحل</span>
                            <Layers size={16} className="text-indigo-400" />
                        </div>
                        <div className="text-2xl font-black text-white font-mono">{summary.total || 0}</div>
                        <span className="text-[10px] text-slate-500 mt-1">ثبت شده در مسیر یادگیری</span>
                    </div>

                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-emerald-500/20 bg-emerald-950/10 shadow-lg flex flex-col justify-between">
                        <div className="flex items-center justify-between text-emerald-400 mb-2">
                            <span className="text-xs font-semibold">مراحل فعال</span>
                            <CheckCircle2 size={16} className="text-emerald-400" />
                        </div>
                        <div className="text-2xl font-black text-emerald-400 font-mono">{summary.active || 0}</div>
                        <span className="text-[10px] text-emerald-500/80 mt-1">قابل مشاهده در سایت</span>
                    </div>

                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-amber-500/20 bg-amber-950/10 shadow-lg flex flex-col justify-between">
                        <div className="flex items-center justify-between text-amber-400 mb-2">
                            <span className="text-xs font-semibold">مراحل پنهان</span>
                            <EyeOff size={16} className="text-amber-400" />
                        </div>
                        <div className="text-2xl font-black text-amber-400 font-mono">{summary.inactive || 0}</div>
                        <span className="text-[10px] text-amber-500/80 mt-1">در حال ویرایش / غیرفعال</span>
                    </div>
                </div>

                {/* Stages list */}
                {stages.length === 0 ? (
                    <div className="p-12 rounded-3xl bg-slate-900/60 border border-slate-800/80 text-center space-y-3">
                        <ListOrdered size={40} className="mx-auto text-slate-600" />
                        <p className="text-slate-300 font-bold">هنوز مرحله‌ای برای نقشه راه ثبت نشده است.</p>
                        <button
                            type="button"
                            onClick={openCreate}
                            className="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-bold transition-colors"
                        >
                            <Plus size={16} />
                            افزودن اولین مرحله
                        </button>
                    </div>
                ) : (
                    <div className="space-y-3">
                        {stages.map((stage) => (
                            <div
                                key={stage.id}
                                className={`p-5 rounded-3xl bg-slate-900/60 backdrop-blur-xl border shadow-lg transition-colors ${
                                    stage.is_active
                                        ? 'border-slate-800/80 hover:border-indigo-500/40'
                                        : 'border-amber-500/20 bg-amber-950/5'
                                }`}
                            >
                                <div className="flex flex-col lg:flex-row lg:items-center gap-4">
                                    <div className="flex items-start gap-4 flex-1 min-w-0">
                                        <div className="w-12 h-12 rounded-2xl bg-gradient-to-tr from-indigo-600 to-sky-500 flex items-center justify-center text-white font-black shadow-lg shrink-0">
                                            {stage.stage_number}
                                        </div>

                                        <div className="min-w-0 flex-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <h3 className="font-bold text-white text-base">{stage.title}</h3>
                                                <span className="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-800 text-slate-400 border border-slate-700">
                                                    ترتیب: {stage.order}
                                                </span>
                                                {stage.duration && (
                                                    <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-500/10 text-sky-300 border border-sky-500/20">
                                                        <Clock size={11} />
                                                        {stage.duration}
                                                    </span>
                                                )}
                                                <span
                                                    className={`inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border ${
                                                        stage.is_active
                                                            ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30'
                                                            : 'bg-amber-500/10 text-amber-400 border-amber-500/30'
                                                    }`}
                                                >
                                                    <span
                                                        className={`w-1.5 h-1.5 rounded-full ${
                                                            stage.is_active ? 'bg-emerald-400' : 'bg-amber-400'
                                                        }`}
                                                    />
                                                    {stage.is_active ? 'فعال' : 'پنهان'}
                                                </span>
                                            </div>

                                            <p className="text-xs text-slate-400 mt-2 line-clamp-2">{stage.description}</p>

                                            {stage.skills?.length > 0 && (
                                                <div className="flex flex-wrap gap-1.5 mt-2.5">
                                                    {stage.skills.map((skill, index) => (
                                                        <span
                                                            key={`${stage.id}-${index}`}
                                                            className="px-2 py-0.5 rounded-lg text-[10px] font-semibold bg-indigo-500/10 text-indigo-300 border border-indigo-500/20"
                                                        >
                                                            {skill}
                                                        </span>
                                                    ))}
                                                </div>
                                            )}
                                        </div>
                                    </div>

                                    <div className="flex items-center gap-2 shrink-0 lg:pl-2">
                                        <button
                                            type="button"
                                            onClick={() => toggleActive(stage)}
                                            className={`p-2 rounded-xl border transition-colors ${
                                                stage.is_active
                                                    ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30 hover:bg-emerald-500/20'
                                                    : 'bg-amber-500/10 text-amber-400 border-amber-500/30 hover:bg-amber-500/20'
                                            }`}
                                            title={stage.is_active ? 'پنهان کردن از سایت' : 'نمایش در سایت'}
                                        >
                                            {stage.is_active ? <Eye size={16} /> : <EyeOff size={16} />}
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => openEdit(stage)}
                                            className="p-2 rounded-xl bg-brand-500/20 text-brand-300 border border-brand-500/30 hover:bg-brand-500 hover:text-white transition-colors"
                                            title="ویرایش مرحله"
                                        >
                                            <Pencil size={16} />
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => setDeleteTarget(stage)}
                                            className="p-2 rounded-xl bg-rose-500/10 text-rose-400 border border-rose-500/30 hover:bg-rose-500/20 transition-colors"
                                            title="حذف مرحله"
                                        >
                                            <Trash2 size={16} />
                                        </button>
                                    </div>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>

            {/* Create / Edit modal */}
            {formOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
                    <div className="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-3xl bg-slate-900 border border-slate-700 shadow-2xl">
                        <div className="flex items-center justify-between p-5 border-b border-slate-800">
                            <h2 className="text-lg font-black text-white">
                                {form.id ? 'ویرایش مرحله نقشه راه' : 'افزودن مرحله جدید'}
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
                            <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label className="block text-xs font-bold text-slate-300 mb-1.5">شماره مرحله</label>
                                    <input
                                        type="text"
                                        value={form.stage_number}
                                        onChange={(e) => handleChange('stage_number', e.target.value)}
                                        className={inputClass}
                                        placeholder="مثلاً ۱"
                                        required
                                    />
                                </div>
                                <div className="sm:col-span-2">
                                    <label className="block text-xs font-bold text-slate-300 mb-1.5">عنوان مرحله</label>
                                    <input
                                        type="text"
                                        value={form.title}
                                        onChange={(e) => handleChange('title', e.target.value)}
                                        className={inputClass}
                                        placeholder="مثلاً فونداسیون برنامه‌نویسی"
                                        required
                                    />
                                </div>
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-300 mb-1.5">توضیحات</label>
                                <textarea
                                    value={form.description}
                                    onChange={(e) => handleChange('description', e.target.value)}
                                    className={`${inputClass} min-h-[110px]`}
                                    placeholder="شرح کامل این مرحله از مسیر یادگیری..."
                                    required
                                />
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block text-xs font-bold text-slate-300 mb-1.5">مدت زمان</label>
                                    <input
                                        type="text"
                                        value={form.duration}
                                        onChange={(e) => handleChange('duration', e.target.value)}
                                        className={inputClass}
                                        placeholder="مثلاً ۴ هفته"
                                    />
                                </div>
                                <div>
                                    <label className="block text-xs font-bold text-slate-300 mb-1.5">ترتیب نمایش</label>
                                    <input
                                        type="number"
                                        min="0"
                                        value={form.order}
                                        onChange={(e) => handleChange('order', e.target.value)}
                                        className={inputClass}
                                        placeholder="مثلاً ۱"
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block text-xs font-bold text-slate-300 mb-1.5">آیکون (کلاس آیکون)</label>
                                    <input
                                        type="text"
                                        value={form.icon}
                                        onChange={(e) => handleChange('icon', e.target.value)}
                                        className={inputClass}
                                        placeholder="مثلاً bi-layout-textcenter"
                                        dir="ltr"
                                    />
                                </div>
                                <div>
                                    <label className="block text-xs font-bold text-slate-300 mb-1.5">آدرس تصویر (اختیاری)</label>
                                    <input
                                        type="text"
                                        value={form.image_url}
                                        onChange={(e) => handleChange('image_url', e.target.value)}
                                        className={inputClass}
                                        placeholder="https://..."
                                        dir="ltr"
                                    />
                                </div>
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-300 mb-1.5">
                                    مهارت‌ها (با ویرگول جدا کنید)
                                </label>
                                <input
                                    type="text"
                                    value={form.skills}
                                    onChange={(e) => handleChange('skills', e.target.value)}
                                    className={inputClass}
                                    placeholder="HTML، CSS، JavaScript"
                                />
                            </div>

                            <label className="flex items-center gap-2.5 cursor-pointer select-none">
                                <input
                                    type="checkbox"
                                    checked={form.is_active}
                                    onChange={(e) => handleChange('is_active', e.target.checked)}
                                    className="w-4 h-4 rounded border-slate-700 bg-slate-900 text-indigo-500 focus:ring-indigo-500"
                                />
                                <span className="text-sm text-slate-300 font-semibold">
                                    نمایش این مرحله در صفحه عمومی نقشه راه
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
                                    className="px-5 py-2.5 rounded-2xl bg-gradient-to-r from-indigo-600 to-sky-600 hover:from-indigo-500 hover:to-sky-500 text-white text-sm font-bold shadow-lg transition-all disabled:opacity-50"
                                >
                                    {processing ? 'در حال ذخیره...' : form.id ? 'ذخیره تغییرات' : 'ایجاد مرحله'}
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
                                <h3 className="font-black text-white">حذف مرحله نقشه راه</h3>
                                <p className="text-xs text-slate-400 mt-0.5">
                                    مرحله «{deleteTarget.title}» برای همیشه حذف می‌شود.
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
