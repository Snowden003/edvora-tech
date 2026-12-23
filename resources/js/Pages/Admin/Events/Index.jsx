import React, { useState } from 'react';
import { Link, router } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import {
    CalendarDays,
    CalendarClock,
    History,
    Plus,
    ExternalLink,
    Pencil,
    Trash2,
    FileDown,
    MapPin,
    Users,
    Clock,
    AlertTriangle,
    X,
    Sparkles,
} from 'lucide-react';

const typeStyles = {
    workshop: { label: 'کارگاه', className: 'bg-amber-500/15 text-amber-300 border-amber-500/30' },
    webinar: { label: 'وبینار', className: 'bg-brand-500/15 text-brand-300 border-brand-500/30' },
    conference: { label: 'کنفرانس', className: 'bg-violet-500/15 text-violet-300 border-violet-500/30' },
    meetup: { label: 'دیدار', className: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30' },
    seminar: { label: 'سمینار', className: 'bg-rose-500/15 text-rose-300 border-rose-500/30' },
};

const statusStyles = {
    active: { label: 'فعال', className: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30' },
    closed: { label: 'بسته شده', className: 'bg-amber-500/15 text-amber-300 border-amber-500/30' },
    cancelled: { label: 'لغو شده', className: 'bg-rose-500/15 text-rose-300 border-rose-500/30' },
};

const formatDate = (iso) => {
    if (!iso) return '—';
    try {
        return new Intl.DateTimeFormat('fa-IR', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
        }).format(new Date(iso));
    } catch {
        return '—';
    }
};

const pageLabel = (label) => {
    if (label.includes('Previous')) return 'قبلی';
    if (label.includes('Next')) return 'بعدی';
    return label;
};

export default function Index({ events = { data: [], links: [], total: 0 }, stats = {} }) {
    const [deleteEvent, setDeleteEvent] = useState(null);

    const handleDelete = () => {
        if (!deleteEvent) return;

        router.delete(`/admin/events/${deleteEvent.id}`, {
            preserveScroll: true,
            onSuccess: () => setDeleteEvent(null),
        });
    };

    const statCards = [
        {
            key: 'total',
            label: 'کل رویدادها',
            value: stats.total ?? 0,
            icon: CalendarDays,
            accent: 'text-brand-400 bg-brand-500/10 border-brand-500/20',
        },
        {
            key: 'upcoming',
            label: 'رویدادهای پیش‌رو',
            value: stats.upcoming ?? 0,
            icon: CalendarClock,
            accent: 'text-emerald-400 bg-emerald-500/10 border-emerald-500/20',
        },
        {
            key: 'past',
            label: 'رویدادهای گذشته',
            value: stats.past ?? 0,
            icon: History,
            accent: 'text-slate-300 bg-slate-500/10 border-slate-500/20',
        },
    ];

    return (
        <AdminLayout title="مدیریت رویدادها | ادورا تک">
            {/* Header */}
            <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-gradient-to-r from-slate-900/90 via-slate-900/60 to-slate-900/30 p-6 rounded-3xl border border-slate-800/80 backdrop-blur-xl relative overflow-hidden shadow-2xl">
                <div className="absolute top-0 right-0 w-96 h-96 bg-brand-500/10 rounded-full blur-3xl pointer-events-none -mr-20 -mt-20" />

                <div className="relative z-10 space-y-1.5">
                    <div className="flex items-center gap-2">
                        <span className="w-2.5 h-2.5 rounded-full bg-brand-400 animate-pulse" />
                        <span className="text-xs font-bold text-brand-400 uppercase tracking-wider">
                            جامعه و رویدادها
                        </span>
                    </div>
                    <h1 className="text-2xl sm:text-3xl font-black text-white tracking-tight font-display">
                        مدیریت رویدادها
                    </h1>
                    <p className="text-xs sm:text-sm text-slate-400">
                        ایجاد، ویرایش و مدیریت رویدادها، کارگاه‌ها و جلسات ویژه سامانه آموزشی
                    </p>
                </div>

                <div className="relative z-10 flex flex-wrap items-center gap-3">
                    <Link
                        href="/events"
                        className="flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-slate-800/80 hover:bg-slate-800 text-slate-300 hover:text-white border border-slate-700/60 transition-all text-xs font-bold shadow-md active:scale-95"
                    >
                        <ExternalLink size={15} className="text-brand-400" />
                        <span>مشاهده صفحه رویدادها</span>
                    </Link>

                    <Link
                        href="/admin/events/create"
                        className="flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-brand-500 hover:bg-brand-600 text-white transition-all text-xs font-bold shadow-glow active:scale-95"
                    >
                        <Plus size={16} />
                        <span>رویداد جدید</span>
                    </Link>
                </div>
            </div>

            {/* Stats */}
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                {statCards.map((card) => {
                    const Icon = card.icon;
                    return (
                        <div
                            key={card.key}
                            className="flex items-center justify-between gap-4 rounded-3xl p-5 bg-slate-900/60 border border-slate-800/80 backdrop-blur-xl shadow-xl"
                        >
                            <div className="space-y-1">
                                <p className="text-xs font-bold text-slate-400">{card.label}</p>
                                <p className="text-2xl font-black text-white">{card.value}</p>
                            </div>
                            <div className={`w-12 h-12 rounded-2xl border flex items-center justify-center ${card.accent}`}>
                                <Icon size={22} />
                            </div>
                        </div>
                    );
                })}
            </div>

            {/* Events Table */}
            {events.data.length === 0 ? (
                <div className="rounded-3xl p-12 bg-slate-900/40 border border-slate-800 text-center space-y-3">
                    <CalendarDays size={48} className="mx-auto text-slate-600" />
                    <h3 className="text-lg font-bold text-white">هیچ رویدادی ثبت نشده است</h3>
                    <p className="text-xs text-slate-400 max-w-sm mx-auto">
                        اولین رویداد یا کارگاه خود را ایجاد کنید تا در این بخش و در صفحه عمومی رویدادها نمایش داده شود.
                    </p>
                    <Link
                        href="/admin/events/create"
                        className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs shadow-glow transition-colors mt-2"
                    >
                        <Plus size={15} />
                        <span>ایجاد اولین رویداد</span>
                    </Link>
                </div>
            ) : (
                <div className="rounded-3xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-xl overflow-hidden shadow-2xl">
                    <div className="overflow-x-auto">
                        <table className="w-full text-right text-xs">
                            <thead className="bg-slate-950/60 text-slate-400 border-b border-slate-800 text-[11px] uppercase tracking-wider font-bold">
                                <tr>
                                    <th className="p-4">رویداد</th>
                                    <th className="p-4">نوع</th>
                                    <th className="p-4 hidden md:table-cell">حالت</th>
                                    <th className="p-4 hidden lg:table-cell">ارائه‌دهنده</th>
                                    <th className="p-4">تاریخ</th>
                                    <th className="p-4 hidden xl:table-cell">مدت</th>
                                    <th className="p-4 hidden xl:table-cell">مکان</th>
                                    <th className="p-4 text-center">ثبت‌نام</th>
                                    <th className="p-4 text-center">وضعیت</th>
                                    <th className="p-4 text-center">عملیات</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-800/60 text-slate-200">
                                {events.data.map((event) => {
                                    const type = typeStyles[event.type] || {
                                        label: event.type || '—',
                                        className: 'bg-slate-500/15 text-slate-300 border-slate-500/30',
                                    };
                                    const status = statusStyles[event.status] || statusStyles.active;

                                    return (
                                        <tr key={event.id} className="hover:bg-slate-800/40 transition-colors align-top">
                                            <td className="p-4">
                                                <div className="flex items-start gap-3 min-w-[240px]">
                                                    <div className="w-16 aspect-video rounded-xl bg-slate-800 border border-slate-700/60 overflow-hidden shrink-0 flex items-center justify-center">
                                                        {event.thumbnail_url ? (
                                                            <img
                                                                src={event.thumbnail_url}
                                                                alt={event.title}
                                                                className="w-full h-full object-cover"
                                                            />
                                                        ) : (
                                                            <CalendarDays size={18} className="text-slate-500" />
                                                        )}
                                                    </div>
                                                    <div className="min-w-0">
                                                        <h3 className="font-bold text-white text-sm truncate max-w-[280px]">
                                                            {event.title}
                                                        </h3>
                                                        <p className="text-[11px] text-slate-400 mt-0.5 line-clamp-2 max-w-[320px]">
                                                            {event.description}
                                                        </p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="p-4">
                                                <span className={`inline-flex px-2.5 py-1 rounded-full border text-[11px] font-bold whitespace-nowrap ${type.className}`}>
                                                    {type.label}
                                                </span>
                                            </td>
                                            <td className="p-4 hidden md:table-cell">
                                                <span
                                                    className={`inline-flex px-2.5 py-1 rounded-full border text-[11px] font-bold whitespace-nowrap ${
                                                        event.event_mode === 'in-person'
                                                            ? 'bg-amber-500/15 text-amber-300 border-amber-500/30'
                                                            : 'bg-sky-500/15 text-sky-300 border-sky-500/30'
                                                    }`}
                                                >
                                                    {event.event_mode === 'in-person' ? 'حضوری' : 'آنلاین'}
                                                </span>
                                            </td>
                                            <td className="p-4 hidden lg:table-cell text-slate-400 whitespace-nowrap">
                                                {event.presenter || '—'}
                                            </td>
                                            <td className="p-4 whitespace-nowrap">
                                                <div className="font-medium text-slate-200">{formatDate(event.start_date)}</div>
                                                {event.end_date && (
                                                    <div className="text-[11px] text-slate-500 mt-0.5">
                                                        تا {formatDate(event.end_date)}
                                                    </div>
                                                )}
                                            </td>
                                            <td className="p-4 hidden xl:table-cell text-slate-400 whitespace-nowrap">
                                                {event.duration || '—'}
                                            </td>
                                            <td className="p-4 hidden xl:table-cell text-slate-400">
                                                <span className="inline-flex items-center gap-1.5">
                                                    <MapPin size={13} className="text-slate-500 shrink-0" />
                                                    <span className="truncate max-w-[140px]">
                                                        {event.location || (event.event_mode === 'online' ? 'آنلاین' : '—')}
                                                    </span>
                                                </span>
                                            </td>
                                            <td className="p-4 text-center whitespace-nowrap">
                                                <span className="inline-flex items-center gap-1.5 font-bold text-slate-200">
                                                    <Users size={13} className="text-brand-400" />
                                                    <span>{event.registered_count}</span>
                                                    {event.max_attendees && (
                                                        <span className="text-slate-500 font-normal">/ {event.max_attendees}</span>
                                                    )}
                                                </span>
                                                {event.is_full && (
                                                    <div className="text-[10px] font-bold text-rose-400 mt-1">ظرفیت تکمیل</div>
                                                )}
                                            </td>
                                            <td className="p-4 text-center">
                                                <span className={`inline-flex px-2.5 py-1 rounded-full border text-[11px] font-bold whitespace-nowrap ${status.className}`}>
                                                    {status.label}
                                                </span>
                                            </td>
                                            <td className="p-4">
                                                <div className="flex items-center justify-center gap-1.5">
                                                    <Link
                                                        href={`/admin/events/${event.id}/edit`}
                                                        className="p-2 rounded-xl bg-slate-800/80 hover:bg-brand-500/20 text-slate-300 hover:text-brand-300 border border-slate-700/60 hover:border-brand-500/40 transition-colors"
                                                        title="ویرایش رویداد"
                                                    >
                                                        <Pencil size={14} />
                                                    </Link>
                                                    <a
                                                        href={`/admin/events/${event.id}/registrations/pdf`}
                                                        className="p-2 rounded-xl bg-slate-800/80 hover:bg-emerald-500/20 text-slate-300 hover:text-emerald-300 border border-slate-700/60 hover:border-emerald-500/40 transition-colors"
                                                        title="دانلود لیست ثبت‌نام‌ها (PDF)"
                                                    >
                                                        <FileDown size={14} />
                                                    </a>
                                                    <button
                                                        type="button"
                                                        onClick={() => setDeleteEvent(event)}
                                                        className="p-2 rounded-xl bg-slate-800/80 hover:bg-rose-500/20 text-slate-300 hover:text-rose-300 border border-slate-700/60 hover:border-rose-500/40 transition-colors"
                                                        title="حذف رویداد"
                                                    >
                                                        <Trash2 size={14} />
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                </div>
            )}

            {/* Pagination */}
            {events.links && events.links.length > 3 && (
                <div className="flex flex-wrap items-center justify-center gap-1.5">
                    {events.links.map((link, index) => {
                        const label = pageLabel(link.label);

                        if (!link.url) {
                            return (
                                <span
                                    key={index}
                                    className="px-3 py-1.5 rounded-xl bg-slate-900/40 border border-slate-800 text-slate-600 text-xs"
                                >
                                    {label}
                                </span>
                            );
                        }

                        return (
                            <Link
                                key={index}
                                href={link.url}
                                preserveScroll
                                className={`px-3 py-1.5 rounded-xl border text-xs font-bold transition-colors ${
                                    link.active
                                        ? 'bg-brand-500 text-white border-brand-500 shadow-glow'
                                        : 'bg-slate-900/60 text-slate-300 border-slate-800 hover:bg-slate-800 hover:text-white'
                                }`}
                            >
                                {label}
                            </Link>
                        );
                    })}
                </div>
            )}

            {/* Delete Confirmation Modal */}
            {deleteEvent && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <div
                        className="absolute inset-0 bg-slate-950/70 backdrop-blur-sm"
                        onClick={() => setDeleteEvent(null)}
                    />
                    <div className="relative w-full max-w-md rounded-3xl bg-slate-900 border border-slate-800 shadow-2xl p-6 space-y-4">
                        <div className="flex items-start justify-between gap-3">
                            <div className="w-12 h-12 rounded-2xl bg-rose-500/15 border border-rose-500/30 text-rose-400 flex items-center justify-center shrink-0">
                                <AlertTriangle size={22} />
                            </div>
                            <button
                                type="button"
                                onClick={() => setDeleteEvent(null)}
                                className="text-slate-500 hover:text-white transition-colors"
                            >
                                <X size={18} />
                            </button>
                        </div>

                        <div className="space-y-1.5">
                            <h3 className="text-lg font-black text-white">حذف رویداد</h3>
                            <p className="text-xs text-slate-400 leading-6">
                                آیا از حذف رویداد <strong className="text-slate-200">«{deleteEvent.title}»</strong> اطمینان دارید؟
                                تمام ثبت‌نام‌ها و اطلاعات مرتبط با این رویداد برای همیشه حذف خواهند شد.
                            </p>
                        </div>

                        <div className="flex items-center gap-3 pt-2">
                            <button
                                type="button"
                                onClick={handleDelete}
                                className="flex-1 flex items-center justify-center gap-2 px-4 py-2.5 rounded-2xl bg-rose-500 hover:bg-rose-600 text-white text-xs font-bold transition-colors"
                            >
                                <Trash2 size={15} />
                                <span>بله، حذف شود</span>
                            </button>
                            <button
                                type="button"
                                onClick={() => setDeleteEvent(null)}
                                className="flex-1 px-4 py-2.5 rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold transition-colors"
                            >
                                انصراف
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AdminLayout>
    );
}
