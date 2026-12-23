import React, { useMemo, useState } from 'react';
import { router } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import {
    Award,
    Plus,
    Trash2,
    Search,
    X,
    AlertTriangle,
    Users,
    GraduationCap,
    CalendarCheck,
    BadgeCheck,
    RotateCcw,
} from 'lucide-react';

const inputClass =
    'w-full px-4 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 placeholder:text-slate-500 focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all';

export default function Certificates({ certificates, students = [], courses = [], summary = {}, filters = {} }) {
    const [search, setSearch] = useState(filters.search || '');
    const [courseId, setCourseId] = useState(filters.course_id || '');

    const [formOpen, setFormOpen] = useState(false);
    const [form, setForm] = useState({ user_id: '', course_id: '', title: '', description: '', issued_at: '' });
    const [studentQuery, setStudentQuery] = useState('');
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [processing, setProcessing] = useState(false);

    const filteredStudents = useMemo(() => {
        const query = studentQuery.trim().toLowerCase();
        if (!query) return students;
        return students.filter(
            (student) =>
                student.name?.toLowerCase().includes(query) ||
                student.email?.toLowerCase().includes(query)
        );
    }, [students, studentQuery]);

    const applyFilters = (overrides = {}) => {
        const query = { search, course_id: courseId, ...overrides };
        Object.keys(query).forEach((key) => {
            if (query[key] === '' || query[key] === null || query[key] === undefined) delete query[key];
        });
        router.get('/admin/certificates', query, { preserveState: true, preserveScroll: true });
    };

    const resetFilters = () => {
        setSearch('');
        setCourseId('');
        router.get('/admin/certificates', {}, { preserveState: true, preserveScroll: true });
    };

    const openCreate = () => {
        setForm({ user_id: '', course_id: '', title: '', description: '', issued_at: '' });
        setStudentQuery('');
        setFormOpen(true);
    };

    const handleChange = (field, value) => setForm((prev) => ({ ...prev, [field]: value }));

    const handleSubmit = (event) => {
        event.preventDefault();
        router.post(
            '/admin/certificates',
            {
                ...form,
                title: form.title || null,
                description: form.description || null,
                issued_at: form.issued_at || null,
            },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onSuccess: () => setFormOpen(false),
            }
        );
    };

    const confirmDelete = () => {
        if (!deleteTarget) return;
        router.delete(`/admin/certificates/${deleteTarget.id}`, {
            preserveScroll: true,
            onFinish: () => setDeleteTarget(null),
        });
    };

    return (
        <AdminLayout title="مدیریت گواهینامه‌ها | ادورا">
            <div className="space-y-6">
                {/* Header */}
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-slate-900/60 backdrop-blur-xl p-6 rounded-3xl border border-slate-800/80 shadow-2xl relative overflow-hidden">
                    <div className="absolute -right-10 -top-10 w-40 h-40 bg-cyan-500/10 rounded-full blur-3xl pointer-events-none" />
                    <div className="absolute -left-10 -bottom-10 w-40 h-40 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none" />

                    <div className="flex items-center gap-4 relative z-10">
                        <div className="w-14 h-14 rounded-2xl bg-gradient-to-tr from-cyan-600 via-sky-500 to-indigo-500 flex items-center justify-center text-white shadow-lg shadow-cyan-500/20 shrink-0">
                            <Award size={28} />
                        </div>
                        <div>
                            <div className="flex items-center gap-2">
                                <h1 className="text-xl sm:text-2xl font-black text-white tracking-tight font-display">
                                    مدیریت گواهینامه‌ها
                                </h1>
                                <span className="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-cyan-500/20 text-cyan-300 border border-cyan-500/30">
                                    {summary.total || 0} گواهینامه
                                </span>
                            </div>
                            <p className="text-xs sm:text-sm text-slate-400 mt-1">
                                صدور، پیگیری و مدیریت گواهینامه‌های تکمیل دوره دانشجویان
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        onClick={openCreate}
                        className="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-gradient-to-r from-cyan-600 to-indigo-600 hover:from-cyan-500 hover:to-indigo-500 text-white text-sm font-bold shadow-lg shadow-cyan-600/30 hover:shadow-cyan-600/50 transition-all duration-300 hover:scale-[1.02] active:scale-[0.98] relative z-10"
                    >
                        <Plus size={18} />
                        <span>صدور گواهینامه</span>
                    </button>
                </div>

                {/* Summary */}
                <div className="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-slate-800/80 shadow-lg">
                        <div className="flex items-center justify-between text-slate-400 mb-2">
                            <span className="text-xs font-semibold">کل گواهینامه‌ها</span>
                            <Award size={16} className="text-cyan-400" />
                        </div>
                        <div className="text-2xl font-black text-white font-mono">{summary.total || 0}</div>
                        <span className="text-[10px] text-slate-500 mt-1">صادر شده در سیستم</span>
                    </div>

                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-emerald-500/20 bg-emerald-950/10 shadow-lg">
                        <div className="flex items-center justify-between text-emerald-400 mb-2">
                            <span className="text-xs font-semibold">صادر شده این ماه</span>
                            <CalendarCheck size={16} />
                        </div>
                        <div className="text-2xl font-black text-emerald-400 font-mono">{summary.this_month || 0}</div>
                        <span className="text-[10px] text-emerald-500/80 mt-1">از ابتدای ماه جاری</span>
                    </div>

                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-sky-500/20 bg-sky-950/10 shadow-lg">
                        <div className="flex items-center justify-between text-sky-400 mb-2">
                            <span className="text-xs font-semibold">دانشجویان دارای گواهینامه</span>
                            <Users size={16} />
                        </div>
                        <div className="text-2xl font-black text-sky-400 font-mono">{summary.students || 0}</div>
                        <span className="text-[10px] text-sky-500/80 mt-1">دانشجوی یکتا</span>
                    </div>

                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-indigo-500/20 bg-indigo-950/10 shadow-lg">
                        <div className="flex items-center justify-between text-indigo-400 mb-2">
                            <span className="text-xs font-semibold">دوره‌های دارای گواهینامه</span>
                            <GraduationCap size={16} />
                        </div>
                        <div className="text-2xl font-black text-indigo-400 font-mono">{summary.courses || 0}</div>
                        <span className="text-[10px] text-indigo-500/80 mt-1">دوره یکتا</span>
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
                                placeholder="جستجوی شماره گواهینامه، عنوان، نام یا ایمیل دانشجو..."
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                className="w-full pl-4 pr-11 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 placeholder:text-slate-500 focus:outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20 transition-all"
                            />
                        </div>

                        <select
                            value={courseId}
                            onChange={(e) => {
                                setCourseId(e.target.value);
                                applyFilters({ course_id: e.target.value });
                            }}
                            className="px-4 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 focus:outline-none focus:border-cyan-500 lg:max-w-xs"
                        >
                            <option value="">همه دوره‌ها</option>
                            {courses.map((course) => (
                                <option key={course.id} value={course.id}>
                                    {course.title}
                                </option>
                            ))}
                        </select>

                        <button
                            type="submit"
                            className="px-5 py-2.5 rounded-2xl bg-cyan-600 hover:bg-cyan-500 text-white text-sm font-bold transition-colors"
                        >
                            جستجو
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

                {/* Certificates table */}
                <div className="rounded-3xl bg-slate-900/60 backdrop-blur-xl border border-slate-800/80 shadow-2xl overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="bg-slate-950/60 text-slate-400 text-xs">
                                    <th className="py-4 px-4 text-right font-bold">شماره گواهینامه</th>
                                    <th className="py-4 px-4 text-right font-bold">عنوان</th>
                                    <th className="py-4 px-4 text-right font-bold">دانشجو</th>
                                    <th className="py-4 px-4 text-right font-bold">دوره</th>
                                    <th className="py-4 px-4 text-center font-bold">تاریخ صدور</th>
                                    <th className="py-4 px-4 text-center font-bold w-24">عملیات</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-800/60">
                                {certificates.data.length === 0 ? (
                                    <tr>
                                        <td colSpan="6" className="py-14 text-center">
                                            <BadgeCheck size={36} className="mx-auto text-slate-600 mb-3" />
                                            <p className="text-slate-300 font-bold">گواهینامه‌ای صادر نشده است.</p>
                                            <p className="text-xs text-slate-500 mt-1">
                                                از دکمه «صدور گواهینامه» برای ثبت اولین گواهی استفاده کنید.
                                            </p>
                                        </td>
                                    </tr>
                                ) : (
                                    certificates.data.map((certificate) => (
                                        <tr key={certificate.id} className="hover:bg-slate-800/40 transition-colors">
                                            <td className="py-3 px-4">
                                                <span className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[11px] font-bold font-mono bg-cyan-500/10 text-cyan-300 border border-cyan-500/20" dir="ltr">
                                                    <BadgeCheck size={12} />
                                                    {certificate.certificate_number}
                                                </span>
                                            </td>

                                            <td className="py-3 px-4">
                                                <div className="font-bold text-white max-w-xs truncate" title={certificate.title}>
                                                    {certificate.title}
                                                </div>
                                            </td>

                                            <td className="py-3 px-4">
                                                <div className="font-semibold text-slate-200">{certificate.student_name}</div>
                                                <div className="text-[11px] text-slate-500" dir="ltr">
                                                    {certificate.student_email}
                                                </div>
                                            </td>

                                            <td className="py-3 px-4">
                                                <span className="text-xs text-slate-300">{certificate.course_title}</span>
                                            </td>

                                            <td className="py-3 px-4 text-center text-xs text-slate-400 font-mono">
                                                {certificate.issued_at || '—'}
                                            </td>

                                            <td className="py-3 px-4 text-center">
                                                <button
                                                    type="button"
                                                    onClick={() => setDeleteTarget(certificate)}
                                                    className="p-1.5 rounded-xl bg-rose-500/10 text-rose-400 border border-rose-500/30 hover:bg-rose-500/20 transition-colors"
                                                    title="حذف گواهینامه"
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

                    {certificates.links?.length > 3 && (
                        <div className="flex flex-wrap items-center justify-center gap-1.5 p-4 border-t border-slate-800/60">
                            {certificates.links.map((link, index) =>
                                link.url ? (
                                    <a
                                        key={index}
                                        href={link.url}
                                        className={`px-3 py-1.5 rounded-xl text-xs font-bold border transition-colors ${
                                            link.active
                                                ? 'bg-cyan-600 text-white border-cyan-500'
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

            {/* Issue modal */}
            {formOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
                    <div className="w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-3xl bg-slate-900 border border-slate-700 shadow-2xl">
                        <div className="flex items-center justify-between p-5 border-b border-slate-800">
                            <h2 className="text-lg font-black text-white">صدور گواهینامه جدید</h2>
                            <button
                                type="button"
                                onClick={() => setFormOpen(false)}
                                className="p-2 rounded-xl bg-slate-800 text-slate-400 hover:text-white transition-colors"
                            >
                                <X size={18} />
                            </button>
                        </div>

                        <form onSubmit={handleSubmit} className="p-5 space-y-4">
                            <div>
                                <label className="block text-xs font-bold text-slate-300 mb-1.5">دانشجو</label>
                                <input
                                    type="text"
                                    value={studentQuery}
                                    onChange={(e) => setStudentQuery(e.target.value)}
                                    className={`${inputClass} mb-2`}
                                    placeholder="جستجوی نام یا ایمیل دانشجو..."
                                />
                                <select
                                    value={form.user_id}
                                    onChange={(e) => handleChange('user_id', e.target.value)}
                                    className={inputClass}
                                    required
                                >
                                    <option value="">یک دانشجو انتخاب کنید ({filteredStudents.length} نفر)</option>
                                    {filteredStudents.map((student) => (
                                        <option key={student.id} value={student.id}>
                                            {student.name} — {student.email}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-300 mb-1.5">دوره</label>
                                <select
                                    value={form.course_id}
                                    onChange={(e) => handleChange('course_id', e.target.value)}
                                    className={inputClass}
                                    required
                                >
                                    <option value="">یک دوره انتخاب کنید</option>
                                    {courses.map((course) => (
                                        <option key={course.id} value={course.id}>
                                            {course.title}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-300 mb-1.5">
                                    عنوان گواهینامه (اختیاری)
                                </label>
                                <input
                                    type="text"
                                    value={form.title}
                                    onChange={(e) => handleChange('title', e.target.value)}
                                    className={inputClass}
                                    placeholder="در صورت خالی بودن، عنوان دوره استفاده می‌شود"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-300 mb-1.5">
                                    توضیحات (اختیاری)
                                </label>
                                <textarea
                                    value={form.description}
                                    onChange={(e) => handleChange('description', e.target.value)}
                                    className={`${inputClass} min-h-[80px]`}
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-300 mb-1.5">تاریخ صدور</label>
                                <input
                                    type="date"
                                    value={form.issued_at}
                                    onChange={(e) => handleChange('issued_at', e.target.value)}
                                    className={inputClass}
                                />
                                <p className="text-[10px] text-slate-500 mt-1">اگر خالی بماند، تاریخ امروز ثبت می‌شود.</p>
                            </div>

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
                                    className="px-5 py-2.5 rounded-2xl bg-gradient-to-r from-cyan-600 to-indigo-600 hover:from-cyan-500 hover:to-indigo-500 text-white text-sm font-bold shadow-lg transition-all disabled:opacity-50"
                                >
                                    {processing ? 'در حال صدور...' : 'صدور گواهینامه'}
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
                                <h3 className="font-black text-white">حذف گواهینامه</h3>
                                <p className="text-xs text-slate-400 mt-0.5">
                                    گواهینامه {deleteTarget.certificate_number} برای «{deleteTarget.student_name}» حذف می‌شود.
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
