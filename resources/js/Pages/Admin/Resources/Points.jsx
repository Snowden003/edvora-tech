import React, { useMemo, useState } from 'react';
import { router } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import {
    Coins,
    Plus,
    Trash2,
    Search,
    X,
    AlertTriangle,
    TrendingUp,
    TrendingDown,
    Users,
    ArrowLeftRight,
    RotateCcw,
    User as UserIcon,
} from 'lucide-react';

const inputClass =
    'w-full px-4 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 placeholder:text-slate-500 focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all';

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
    user_id: '',
    course_id: '',
    amount: '',
    type: 'manual',
    reason: '',
};

export default function Points({ points, students = [], courses = [], rules = [], types = [], summary = {}, filters = {} }) {
    const [search, setSearch] = useState(filters.search || '');
    const [type, setType] = useState(filters.type || '');
    const [courseId, setCourseId] = useState(filters.course_id || '');
    const [direction, setDirection] = useState(filters.direction || '');

    const [formOpen, setFormOpen] = useState(false);
    const [form, setForm] = useState(emptyForm);
    const [studentQuery, setStudentQuery] = useState('');
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [processing, setProcessing] = useState(false);

    const typeOptions = useMemo(() => {
        const options = rules.map((rule) => ({ value: rule.action_name, label: rule.label, score: rule.default_score }));
        types.forEach((value) => {
            if (!options.some((option) => option.value === value)) {
                options.push({ value, label: typeLabels[value] || value, score: null });
            }
        });
        return options;
    }, [rules, types]);

    const filteredStudents = useMemo(() => {
        const query = studentQuery.trim().toLowerCase();
        if (!query) return students;
        return students.filter(
            (student) =>
                student.name?.toLowerCase().includes(query) ||
                student.email?.toLowerCase().includes(query)
        );
    }, [students, studentQuery]);

    const selectedRule = typeOptions.find((option) => option.value === form.type);

    const applyFilters = (overrides = {}) => {
        const query = { search, type, course_id: courseId, direction, ...overrides };
        Object.keys(query).forEach((key) => {
            if (query[key] === '' || query[key] === null || query[key] === undefined) delete query[key];
        });
        router.get('/admin/points', query, { preserveState: true, preserveScroll: true });
    };

    const resetFilters = () => {
        setSearch('');
        setType('');
        setCourseId('');
        setDirection('');
        router.get('/admin/points', {}, { preserveState: true, preserveScroll: true });
    };

    const openCreate = () => {
        setForm(emptyForm);
        setStudentQuery('');
        setFormOpen(true);
    };

    const handleChange = (field, value) => setForm((prev) => ({ ...prev, [field]: value }));

    const handleSubmit = (event) => {
        event.preventDefault();
        router.post(
            '/admin/points',
            {
                ...form,
                amount: Number(form.amount),
                course_id: form.course_id || null,
                reason: form.reason || null,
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
        router.delete(`/admin/points/${deleteTarget.id}`, {
            preserveScroll: true,
            onFinish: () => setDeleteTarget(null),
        });
    };

    return (
        <AdminLayout title="مدیریت امتیازات کاربران | ادورا">
            <div className="space-y-6">
                {/* Header */}
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-slate-900/60 backdrop-blur-xl p-6 rounded-3xl border border-slate-800/80 shadow-2xl relative overflow-hidden">
                    <div className="absolute -right-10 -top-10 w-40 h-40 bg-amber-500/10 rounded-full blur-3xl pointer-events-none" />
                    <div className="absolute -left-10 -bottom-10 w-40 h-40 bg-yellow-500/10 rounded-full blur-3xl pointer-events-none" />

                    <div className="flex items-center gap-4 relative z-10">
                        <div className="w-14 h-14 rounded-2xl bg-gradient-to-tr from-amber-500 via-yellow-500 to-orange-500 flex items-center justify-center text-white shadow-lg shadow-amber-500/20 shrink-0">
                            <Coins size={28} />
                        </div>
                        <div>
                            <div className="flex items-center gap-2">
                                <h1 className="text-xl sm:text-2xl font-black text-white tracking-tight font-display">
                                    مدیریت امتیازات کاربران
                                </h1>
                                <span className="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                    {summary.transactions || 0} تراکنش
                                </span>
                            </div>
                            <p className="text-xs sm:text-sm text-slate-400 mt-1">
                                تاریخچه کامل امتیازات دانشجویان، تعدیل دستی و نظارت بر XP کاربران
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        onClick={openCreate}
                        className="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-gradient-to-r from-amber-600 to-orange-600 hover:from-amber-500 hover:to-orange-500 text-white text-sm font-bold shadow-lg shadow-amber-600/30 hover:shadow-amber-600/50 transition-all duration-300 hover:scale-[1.02] active:scale-[0.98] relative z-10"
                    >
                        <Plus size={18} />
                        <span>تعدیل دستی امتیاز</span>
                    </button>
                </div>

                {/* Summary */}
                <div className="grid grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-emerald-500/20 bg-emerald-950/10 shadow-lg">
                        <div className="flex items-center justify-between text-emerald-400 mb-2">
                            <span className="text-xs font-semibold">امتیاز مثبت</span>
                            <TrendingUp size={16} />
                        </div>
                        <div className="text-2xl font-black text-emerald-400 font-mono" dir="ltr">
                            +{summary.total_awarded || 0}
                        </div>
                        <span className="text-[10px] text-emerald-500/80 mt-1">مجموع اعطا شده</span>
                    </div>

                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-rose-500/20 bg-rose-950/10 shadow-lg">
                        <div className="flex items-center justify-between text-rose-400 mb-2">
                            <span className="text-xs font-semibold">امتیاز منفی</span>
                            <TrendingDown size={16} />
                        </div>
                        <div className="text-2xl font-black text-rose-400 font-mono" dir="ltr">
                            -{summary.total_deducted || 0}
                        </div>
                        <span className="text-[10px] text-rose-500/80 mt-1">مجموع کسر شده</span>
                    </div>

                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-indigo-500/20 bg-indigo-950/10 shadow-lg">
                        <div className="flex items-center justify-between text-indigo-400 mb-2">
                            <span className="text-xs font-semibold">خالص این ماه</span>
                            <ArrowLeftRight size={16} />
                        </div>
                        <div className="text-2xl font-black text-indigo-400 font-mono" dir="ltr">
                            {(summary.this_month || 0) > 0 ? '+' : ''}
                            {summary.this_month || 0}
                        </div>
                        <span className="text-[10px] text-indigo-500/80 mt-1">از ابتدای ماه جاری</span>
                    </div>

                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-sky-500/20 bg-sky-950/10 shadow-lg">
                        <div className="flex items-center justify-between text-sky-400 mb-2">
                            <span className="text-xs font-semibold">دانشجویان فعال</span>
                            <Users size={16} />
                        </div>
                        <div className="text-2xl font-black text-sky-400 font-mono">{summary.students || 0}</div>
                        <span className="text-[10px] text-sky-500/80 mt-1">دارای تراکنش امتیاز</span>
                    </div>

                    <div className="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-slate-800/80 shadow-lg col-span-2 lg:col-span-1">
                        <div className="flex items-center justify-between text-slate-400 mb-2">
                            <span className="text-xs font-semibold">کل تراکنش‌ها</span>
                            <Coins size={16} className="text-amber-400" />
                        </div>
                        <div className="text-2xl font-black text-white font-mono">{summary.transactions || 0}</div>
                        <span className="text-[10px] text-slate-500 mt-1">ثبت شده در سیستم</span>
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
                                placeholder="جستجوی نام دانشجو، ایمیل یا دلیل امتیاز..."
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                className="w-full pl-4 pr-11 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 placeholder:text-slate-500 focus:outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 transition-all"
                            />
                        </div>

                        <select
                            value={type}
                            onChange={(e) => {
                                setType(e.target.value);
                                applyFilters({ type: e.target.value });
                            }}
                            className="px-4 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 focus:outline-none focus:border-amber-500 lg:max-w-[220px]"
                        >
                            <option value="">همه انواع</option>
                            {typeOptions.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>

                        <select
                            value={direction}
                            onChange={(e) => {
                                setDirection(e.target.value);
                                applyFilters({ direction: e.target.value });
                            }}
                            className="px-4 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 focus:outline-none focus:border-amber-500"
                        >
                            <option value="">همه جهات</option>
                            <option value="earned">کسب امتیاز</option>
                            <option value="deducted">کسر امتیاز</option>
                        </select>

                        <select
                            value={courseId}
                            onChange={(e) => {
                                setCourseId(e.target.value);
                                applyFilters({ course_id: e.target.value });
                            }}
                            className="px-4 py-2.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-sm text-slate-100 focus:outline-none focus:border-amber-500 lg:max-w-[220px]"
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

                {/* Points table */}
                <div className="rounded-3xl bg-slate-900/60 backdrop-blur-xl border border-slate-800/80 shadow-2xl overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="bg-slate-950/60 text-slate-400 text-xs">
                                    <th className="py-4 px-4 text-right font-bold">دانشجو</th>
                                    <th className="py-4 px-4 text-right font-bold">دوره</th>
                                    <th className="py-4 px-4 text-center font-bold">امتیاز</th>
                                    <th className="py-4 px-4 text-center font-bold">نوع</th>
                                    <th className="py-4 px-4 text-right font-bold">دلیل</th>
                                    <th className="py-4 px-4 text-center font-bold">ثبت‌کننده</th>
                                    <th className="py-4 px-4 text-center font-bold">تاریخ</th>
                                    <th className="py-4 px-4 text-center font-bold w-24">عملیات</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-800/60">
                                {points.data.length === 0 ? (
                                    <tr>
                                        <td colSpan="8" className="py-14 text-center">
                                            <Coins size={36} className="mx-auto text-slate-600 mb-3" />
                                            <p className="text-slate-300 font-bold">تراکنش امتیازی ثبت نشده است.</p>
                                            <p className="text-xs text-slate-500 mt-1">
                                                با دکمه «تعدیل دستی امتیاز» اولین تراکنش را ثبت کنید.
                                            </p>
                                        </td>
                                    </tr>
                                ) : (
                                    points.data.map((point) => (
                                        <tr key={point.id} className="hover:bg-slate-800/40 transition-colors">
                                            <td className="py-3 px-4">
                                                <div className="flex items-center gap-2.5">
                                                    <div className="w-8 h-8 rounded-xl bg-slate-800 border border-slate-700 flex items-center justify-center text-slate-300 shrink-0">
                                                        <UserIcon size={14} />
                                                    </div>
                                                    <div className="min-w-0">
                                                        <div className="font-bold text-white truncate">{point.student_name}</div>
                                                        <div className="text-[11px] text-slate-500" dir="ltr">
                                                            {point.student_email}
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>

                                            <td className="py-3 px-4">
                                                {point.course_title ? (
                                                    <span className="text-xs text-slate-300">{point.course_title}</span>
                                                ) : (
                                                    <span className="text-xs text-slate-600">—</span>
                                                )}
                                            </td>

                                            <td className="py-3 px-4 text-center">
                                                <span
                                                    className={`font-black font-mono text-sm ${
                                                        point.amount > 0 ? 'text-emerald-400' : 'text-rose-400'
                                                    }`}
                                                    dir="ltr"
                                                >
                                                    {point.amount > 0 ? '+' : ''}
                                                    {point.amount}
                                                </span>
                                            </td>

                                            <td className="py-3 px-4 text-center">
                                                <span
                                                    className={`inline-flex px-2.5 py-1 rounded-xl text-[11px] font-bold border ${
                                                        typeStyles[point.type] || typeStyles.manual
                                                    }`}
                                                >
                                                    {typeLabels[point.type] || point.type}
                                                </span>
                                            </td>

                                            <td className="py-3 px-4">
                                                <span className="text-xs text-slate-300 max-w-[220px] truncate block" title={point.reason || ''}>
                                                    {point.reason || '—'}
                                                </span>
                                            </td>

                                            <td className="py-3 px-4 text-center text-xs text-slate-400">
                                                {point.created_by || 'سیستم'}
                                            </td>

                                            <td className="py-3 px-4 text-center text-xs text-slate-400 font-mono">
                                                {point.created_at || '—'}
                                            </td>

                                            <td className="py-3 px-4 text-center">
                                                <button
                                                    type="button"
                                                    onClick={() => setDeleteTarget(point)}
                                                    className="p-1.5 rounded-xl bg-rose-500/10 text-rose-400 border border-rose-500/30 hover:bg-rose-500/20 transition-colors"
                                                    title="حذف تراکنش"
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

                    {points.links?.length > 3 && (
                        <div className="flex flex-wrap items-center justify-center gap-1.5 p-4 border-t border-slate-800/60">
                            {points.links.map((link, index) =>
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

                <p className="text-[11px] text-slate-500 leading-6 px-1">
                    نکته: حذف یک تراکنش، جمع امتیاز (XP) دانشجو را به‌صورت خودکار بازمحاسبه می‌کند. امتیاز منفی
                    برای جریمه و امتیاز مثبت برای پاداش استفاده می‌شود.
                </p>
            </div>

            {/* Manual adjustment modal */}
            {formOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
                    <div className="w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-3xl bg-slate-900 border border-slate-700 shadow-2xl">
                        <div className="flex items-center justify-between p-5 border-b border-slate-800">
                            <h2 className="text-lg font-black text-white">تعدیل دستی امتیاز دانشجو</h2>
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

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block text-xs font-bold text-slate-300 mb-1.5">نوع امتیاز</label>
                                    <select
                                        value={form.type}
                                        onChange={(e) => handleChange('type', e.target.value)}
                                        className={inputClass}
                                    >
                                        {typeOptions.map((option) => (
                                            <option key={option.value} value={option.value}>
                                                {option.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <label className="block text-xs font-bold text-slate-300 mb-1.5">مقدار امتیاز</label>
                                    <input
                                        type="number"
                                        value={form.amount}
                                        onChange={(e) => handleChange('amount', e.target.value)}
                                        className={`${inputClass} font-mono`}
                                        placeholder="مثلاً 10 یا -5"
                                        dir="ltr"
                                        required
                                    />
                                    {selectedRule?.score !== null && selectedRule?.score !== undefined && (
                                        <p className="text-[10px] text-slate-500 mt-1">
                                            امتیاز پیش‌فرض این قانون: {selectedRule.score > 0 ? '+' : ''}
                                            {selectedRule.score}
                                        </p>
                                    )}
                                </div>
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-300 mb-1.5">دوره (اختیاری)</label>
                                <select
                                    value={form.course_id}
                                    onChange={(e) => handleChange('course_id', e.target.value)}
                                    className={inputClass}
                                >
                                    <option value="">بدون دوره مرتبط</option>
                                    {courses.map((course) => (
                                        <option key={course.id} value={course.id}>
                                            {course.title}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-300 mb-1.5">دلیل (اختیاری)</label>
                                <textarea
                                    value={form.reason}
                                    onChange={(e) => handleChange('reason', e.target.value)}
                                    className={`${inputClass} min-h-[80px]`}
                                    placeholder="توضیح دلیل اعطا یا کسر امتیاز..."
                                />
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
                                    className="px-5 py-2.5 rounded-2xl bg-gradient-to-r from-amber-600 to-orange-600 hover:from-amber-500 hover:to-orange-500 text-white text-sm font-bold shadow-lg transition-all disabled:opacity-50"
                                >
                                    {processing ? 'در حال ثبت...' : 'ثبت امتیاز'}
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
                                <h3 className="font-black text-white">حذف تراکنش امتیاز</h3>
                                <p className="text-xs text-slate-400 mt-0.5">
                                    تراکنش {deleteTarget.amount > 0 ? '+' : ''}
                                    {deleteTarget.amount} برای «{deleteTarget.student_name}» حذف و XP بازمحاسبه می‌شود.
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
