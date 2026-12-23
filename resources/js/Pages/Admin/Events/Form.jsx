import React, { useState } from 'react';
import { Link, router, useForm } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import {
    ArrowRight,
    Save,
    X,
    Plus,
    Trash2,
    AlertCircle,
    CalendarDays,
    MapPin,
    Clock,
    Users,
    UserPlus,
    Award,
    Star,
    Bell,
    Ticket,
    ShieldAlert,
    Image as ImageIcon,
    Upload,
    CheckCircle2,
    Info,
} from 'lucide-react';

const inputClass =
    'w-full px-4 py-2.5 rounded-xl bg-slate-950/60 border border-slate-800 text-sm text-slate-200 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-brand-500/50 focus:border-brand-500 transition-all';
const labelClass = 'block text-xs font-bold text-slate-400 mb-1.5';
const errorClass = 'text-[11px] text-rose-400 mt-1';
const sectionClass = 'rounded-3xl p-6 bg-slate-900/60 border border-slate-800/80 backdrop-blur-xl shadow-xl space-y-5';
const sectionTitleClass = 'flex items-center gap-2 text-sm font-black text-white';

const eventTypes = [
    { value: 'workshop', label: 'کارگاه' },
    { value: 'webinar', label: 'وبینار' },
    { value: 'conference', label: 'کنفرانس' },
    { value: 'meetup', label: 'دیدار' },
    { value: 'seminar', label: 'سمینار' },
];

const eventTopics = [
    'Cyber Security',
    'Web Development',
    'AI & Machine Learning',
    'Data Science',
    'Cloud Computing',
    'DevOps',
    'Mobile Development',
    'Blockchain',
    'Networking',
    'Database Management',
    'UI/UX Design',
    'Software Engineering',
    'Other',
];

const expertiseOptions = [
    'Cyber Security',
    'Web Development',
    'AI & Machine Learning',
    'Data Science',
    'Cloud Computing',
    'DevOps',
    'Mobile Development',
    'Blockchain',
    'Networking',
    'Database Management',
    'UI/UX Design',
    'Software Engineering',
    'System Administration',
    'Project Management',
    'Other',
];

const featureOptions = [
    { value: 'certificate', label: 'گواهی پایان دوره' },
    { value: 'recording', label: 'ضبط جلسات' },
    { value: 'materials', label: 'جزوات و منابع دیجیتال' },
    { value: 'networking', label: 'فرصت شبکه‌سازی' },
    { value: 'live', label: 'پخش زنده' },
    { value: 'qa', label: 'جلسه پرسش و پاسخ' },
];

const emptyPresenter = () => ({
    name: '',
    email: '',
    expertise: '',
    experience: '',
    bio: '',
    photo: null,
    existing_photo: null,
});

export default function Form({ event = null, teachers = [], isEdit = false }) {
    const initialCustomPresenters = (event?.presenters || [])
        .filter((presenter) => presenter.type === 'custom')
        .map((presenter) => ({
            name: presenter.name || '',
            email: presenter.email || '',
            expertise: presenter.expertise || '',
            experience: presenter.experience || '',
            bio: presenter.bio || '',
            photo: null,
            existing_photo: presenter.photo_url || null,
        }));

    const { data, setData, post, put, processing, errors } = useForm({
        title: event?.title || '',
        type: event?.type || '',
        event_mode: event?.event_mode || 'online',
        description: event?.description || '',
        event_topic: event?.event_topic || '',
        start_date: event?.start_date_input || '',
        end_date: event?.end_date_input || '',
        event_start_time: event?.event_time?.start_time || '',
        event_end_time: event?.event_time?.end_time || '',
        duration: event?.duration || '',
        presenter: event?.presenter || '',
        location: event?.location || '',
        max_attendees: event?.max_attendees ?? '',
        registered_count: event?.registered_count ?? 0,
        google_maps_url: event?.google_maps_url || '',
        thumbnail: null,
        invitation_card_type: event?.invitation_card_type || '',
        invitation_card_content: event?.invitation_card_content || '',
        invitation_card_file: null,
        status: event?.status || 'active',
        presenters: {
            existing: (event?.presenters || [])
                .filter((presenter) => presenter.type === 'existing')
                .map((presenter) => String(presenter.id)),
            custom: initialCustomPresenters,
        },
        workshop_start_time: event?.workshop_time?.start_time || '',
        workshop_end_time: event?.workshop_time?.end_time || '',
        workshop_schedules: (event?.schedules || []).map((schedule) => ({
            day: schedule.day || '',
            topics: schedule.topics || '',
            description: schedule.description || '',
        })),
        what_you_will_learn:
            event?.what_you_will_learn?.length > 0 ? event.what_you_will_learn : [''],
        workshop_completion_outcome: event?.completion_outcome || '',
        event_features: event?.event_features || [],
        notify_instructor: true,
    });

    const [thumbnailPreview, setThumbnailPreview] = useState(event?.thumbnail_url || null);
    const [photoPreviews, setPhotoPreviews] = useState(
        initialCustomPresenters.map((presenter) => presenter.existing_photo)
    );
    const [deleteModalOpen, setDeleteModalOpen] = useState(false);

    const handleThumbnailChange = (e) => {
        const file = e.target.files?.[0] || null;

        if (file) {
            if (!file.type.startsWith('image/')) {
                alert('فایل انتخاب‌شده باید تصویر باشد.');
                e.target.value = '';
                return;
            }
            if (file.size > 2048 * 1024) {
                alert('حجم تصویر نباید بیشتر از ۲ مگابایت باشد.');
                e.target.value = '';
                return;
            }
        }

        setData('thumbnail', file);

        if (file) {
            const reader = new FileReader();
            reader.onload = () => setThumbnailPreview(reader.result);
            reader.readAsDataURL(file);
        } else {
            setThumbnailPreview(event?.thumbnail_url || null);
        }
    };

    const toggleExistingPresenter = (teacherId) => {
        const id = String(teacherId);
        const current = data.presenters.existing;

        setData(
            'presenters.existing',
            current.includes(id) ? current.filter((item) => item !== id) : [...current, id]
        );
    };

    const addCustomPresenter = () => {
        setData('presenters.custom', [...data.presenters.custom, emptyPresenter()]);
        setPhotoPreviews((prev) => [...prev, null]);
    };

    const removeCustomPresenter = (index) => {
        setData(
            'presenters.custom',
            data.presenters.custom.filter((_, itemIndex) => itemIndex !== index)
        );
        setPhotoPreviews((prev) => prev.filter((_, itemIndex) => itemIndex !== index));
    };

    const updateCustomPresenter = (index, key, value) => {
        setData(`presenters.custom.${index}.${key}`, value);
    };

    const handlePresenterPhoto = (index, e) => {
        const file = e.target.files?.[0] || null;
        updateCustomPresenter(index, 'photo', file);

        if (file) {
            const reader = new FileReader();
            reader.onload = () =>
                setPhotoPreviews((prev) => {
                    const next = [...prev];
                    next[index] = reader.result;
                    return next;
                });
            reader.readAsDataURL(file);
        }
    };

    const addLearningItem = () => {
        setData('what_you_will_learn', [...data.what_you_will_learn, '']);
    };

    const removeLearningItem = (index) => {
        setData(
            'what_you_will_learn',
            data.what_you_will_learn.filter((_, itemIndex) => itemIndex !== index)
        );
    };

    const addSchedule = () => {
        setData('workshop_schedules', [
            ...data.workshop_schedules,
            { day: '', topics: '', description: '' },
        ]);
    };

    const removeSchedule = (index) => {
        setData(
            'workshop_schedules',
            data.workshop_schedules.filter((_, itemIndex) => itemIndex !== index)
        );
    };

    const toggleFeature = (value) => {
        const current = data.event_features;
        setData(
            'event_features',
            current.includes(value)
                ? current.filter((item) => item !== value)
                : [...current, value]
        );
    };

    const handleSubmit = (e) => {
        e.preventDefault();

        const options = { preserveScroll: true, forceFormData: true };

        if (isEdit) {
            put(`/admin/events/${event.id}`, options);
        } else {
            post('/admin/events', options);
        }
    };

    const handleDelete = () => {
        router.delete(`/admin/events/${event.id}`, {
            onSuccess: () => setDeleteModalOpen(false),
        });
    };

    const errorList = Object.values(errors).filter(Boolean);
    const showSpeakers = !isEdit;
    const showFeatures = !isEdit;
    const showNotify = !isEdit;

    return (
        <AdminLayout title={isEdit ? `ویرایش رویداد: ${event?.title}` : 'ایجاد رویداد جدید | ادورا تک'}>
            <form onSubmit={handleSubmit} className="space-y-6">
                {/* Header */}
                <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-gradient-to-r from-slate-900/90 via-slate-900/60 to-slate-900/30 p-6 rounded-3xl border border-slate-800/80 backdrop-blur-xl relative overflow-hidden shadow-2xl">
                    <div className="absolute top-0 right-0 w-96 h-96 bg-brand-500/10 rounded-full blur-3xl pointer-events-none -mr-20 -mt-20" />

                    <div className="relative z-10 flex items-start gap-4">
                        <Link
                            href="/admin/events"
                            className="w-11 h-11 rounded-2xl bg-slate-800/80 hover:bg-slate-700 text-slate-300 hover:text-white flex items-center justify-center transition-all border border-slate-700 shrink-0"
                            title="بازگشت به لیست رویدادها"
                        >
                            <ArrowRight size={18} />
                        </Link>
                        <div className="space-y-1">
                            <h1 className="text-xl sm:text-2xl font-black text-white tracking-tight font-display">
                                {isEdit ? `ویرایش رویداد: ${event?.title}` : 'ایجاد رویداد جدید'}
                            </h1>
                            <p className="text-xs sm:text-sm text-slate-400">
                                {isEdit
                                    ? 'مشخصات، زمان‌بندی و تنظیمات این رویداد را به‌روزرسانی کنید'
                                    : 'اطلاعات رویداد، سخنرانان و جزئیات ثبت‌نام را وارد نمایید'}
                            </p>
                        </div>
                    </div>

                    <div className="relative z-10 flex items-center gap-3">
                        <Link
                            href="/admin/events"
                            className="px-4 py-2.5 rounded-2xl bg-slate-800/80 hover:bg-slate-800 text-slate-300 hover:text-white border border-slate-700/60 transition-all text-xs font-bold"
                        >
                            انصراف
                        </Link>
                        <button
                            type="submit"
                            disabled={processing}
                            className="flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-brand-500 hover:bg-brand-600 disabled:opacity-60 disabled:cursor-not-allowed text-white transition-all text-xs font-bold shadow-glow active:scale-95"
                        >
                            <Save size={16} />
                            <span>{processing ? 'در حال ذخیره...' : isEdit ? 'ذخیره تغییرات' : 'ایجاد رویداد'}</span>
                        </button>
                    </div>
                </div>

                {/* Validation Errors */}
                {errorList.length > 0 && (
                    <div className="rounded-2xl p-4 bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs space-y-2">
                        <div className="flex items-center gap-2 font-bold">
                            <AlertCircle size={16} />
                            <span>لطفاً خطاهای زیر را برطرف کنید:</span>
                        </div>
                        <ul className="list-disc pr-5 space-y-1">
                            {errorList.map((error, index) => (
                                <li key={index}>{error}</li>
                            ))}
                        </ul>
                    </div>
                )}

                {/* Basic Info */}
                <div className={sectionClass}>
                    <h2 className={sectionTitleClass}>
                        <Info size={17} className="text-brand-400" />
                        اطلاعات پایه
                    </h2>

                    <div className="grid grid-cols-1 md:grid-cols-12 gap-4">
                        <div className="md:col-span-8">
                            <label className={labelClass}>عنوان رویداد *</label>
                            <input
                                type="text"
                                value={data.title}
                                onChange={(e) => setData('title', e.target.value)}
                                className={inputClass}
                                placeholder="مثلاً کارگاه امنیت سایبری"
                                required
                            />
                            {errors.title && <p className={errorClass}>{errors.title}</p>}
                        </div>

                        <div className="md:col-span-4">
                            <label className={labelClass}>نوع رویداد *</label>
                            <select
                                value={data.type}
                                onChange={(e) => setData('type', e.target.value)}
                                className={inputClass}
                                required
                            >
                                <option value="">انتخاب نوع</option>
                                {eventTypes.map((type) => (
                                    <option key={type.value} value={type.value}>
                                        {type.label}
                                    </option>
                                ))}
                            </select>
                            {errors.type && <p className={errorClass}>{errors.type}</p>}
                        </div>

                        <div className="md:col-span-4">
                            <label className={labelClass}>حالت برگزاری *</label>
                            <select
                                value={data.event_mode}
                                onChange={(e) => {
                                    const mode = e.target.value;
                                    setData((current) => ({
                                        ...current,
                                        event_mode: mode,
                                        google_maps_url: mode === 'in-person' ? current.google_maps_url : '',
                                    }));
                                }}
                                className={inputClass}
                                required
                            >
                                <option value="online">آنلاین</option>
                                <option value="in-person">حضوری</option>
                            </select>
                            {errors.event_mode && <p className={errorClass}>{errors.event_mode}</p>}
                        </div>

                        <div className="md:col-span-8">
                            <label className={labelClass}>موضوع رویداد</label>
                            <select
                                value={data.event_topic}
                                onChange={(e) => setData('event_topic', e.target.value)}
                                className={inputClass}
                            >
                                <option value="">انتخاب موضوع</option>
                                {eventTopics.map((topic) => (
                                    <option key={topic} value={topic}>
                                        {topic}
                                    </option>
                                ))}
                            </select>
                            {errors.event_topic && <p className={errorClass}>{errors.event_topic}</p>}
                        </div>

                        <div className="md:col-span-12">
                            <label className={labelClass}>توضیحات *</label>
                            <textarea
                                value={data.description}
                                onChange={(e) => setData('description', e.target.value)}
                                rows={5}
                                className={inputClass}
                                placeholder="شرح دهید شرکت‌کنندگان چه چیزی یاد می‌گیرند و چه تجربه‌ای خواهند داشت..."
                                required
                            />
                            {errors.description && <p className={errorClass}>{errors.description}</p>}
                        </div>
                    </div>
                </div>

                {/* Date & Location */}
                <div className={sectionClass}>
                    <h2 className={sectionTitleClass}>
                        <CalendarDays size={17} className="text-brand-400" />
                        تاریخ و مکان
                    </h2>

                    <div className="grid grid-cols-1 md:grid-cols-12 gap-4">
                        <div className="md:col-span-6">
                            <label className={labelClass}>تاریخ و ساعت شروع *</label>
                            <input
                                type="datetime-local"
                                value={data.start_date}
                                onChange={(e) => setData('start_date', e.target.value)}
                                className={inputClass}
                                required
                            />
                            {errors.start_date && <p className={errorClass}>{errors.start_date}</p>}
                        </div>

                        <div className="md:col-span-6">
                            <label className={labelClass}>تاریخ و ساعت پایان</label>
                            <input
                                type="datetime-local"
                                value={data.end_date}
                                onChange={(e) => setData('end_date', e.target.value)}
                                className={inputClass}
                            />
                            {errors.end_date && <p className={errorClass}>{errors.end_date}</p>}
                        </div>

                        <div className="md:col-span-6">
                            <label className={labelClass}>ساعت شروع رویداد</label>
                            <input
                                type="time"
                                value={data.event_start_time}
                                onChange={(e) => setData('event_start_time', e.target.value)}
                                className={inputClass}
                            />
                            <p className="text-[11px] text-slate-500 mt-1">مثلاً 14:00</p>
                        </div>

                        <div className="md:col-span-6">
                            <label className={labelClass}>ساعت پایان رویداد</label>
                            <input
                                type="time"
                                value={data.event_end_time}
                                onChange={(e) => setData('event_end_time', e.target.value)}
                                className={inputClass}
                            />
                            <p className="text-[11px] text-slate-500 mt-1">مثلاً 16:00</p>
                        </div>

                        <div className="md:col-span-4">
                            <label className={labelClass}>مدت زمان</label>
                            <input
                                type="text"
                                value={data.duration}
                                onChange={(e) => setData('duration', e.target.value)}
                                className={inputClass}
                                placeholder="مثلاً ۲ ساعت، ۳ روز"
                            />
                            {errors.duration && <p className={errorClass}>{errors.duration}</p>}
                        </div>

                        <div className="md:col-span-4">
                            <label className={labelClass}>ارائه‌دهنده / سخنران</label>
                            <input
                                type="text"
                                value={data.presenter}
                                onChange={(e) => setData('presenter', e.target.value)}
                                className={inputClass}
                                placeholder="مثلاً دکتر احمد رضایی"
                            />
                            {errors.presenter && <p className={errorClass}>{errors.presenter}</p>}
                        </div>

                        <div className="md:col-span-4">
                            <label className={labelClass}>حداکثر ظرفیت</label>
                            <input
                                type="number"
                                value={data.max_attendees}
                                onChange={(e) => setData('max_attendees', e.target.value)}
                                className={inputClass}
                                min="1"
                                placeholder="خالی برای بدون محدودیت"
                            />
                            {errors.max_attendees && <p className={errorClass}>{errors.max_attendees}</p>}
                        </div>

                        <div className="md:col-span-8">
                            <label className={labelClass}>مکان برگزاری</label>
                            <div className="relative">
                                <MapPin size={15} className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-500" />
                                <input
                                    type="text"
                                    value={data.location}
                                    onChange={(e) => setData('location', e.target.value)}
                                    className={`${inputClass} pr-9`}
                                    placeholder="مثلاً کابل، افغانستان یا آنلاین"
                                />
                            </div>
                            {errors.location && <p className={errorClass}>{errors.location}</p>}
                        </div>

                        {isEdit && (
                            <div className="md:col-span-4">
                                <label className={labelClass}>تعداد ثبت‌نام‌شده</label>
                                <input
                                    type="number"
                                    value={data.registered_count}
                                    className={`${inputClass} opacity-70`}
                                    readOnly
                                />
                                <p className="text-[11px] text-slate-500 mt-1">به‌صورت خودکار از جدول ثبت‌نام‌ها محاسبه می‌شود</p>
                            </div>
                        )}

                        {data.event_mode === 'in-person' && (
                            <div className="md:col-span-12">
                                <label className={labelClass}>لینک Google Maps *</label>
                                <input
                                    type="text"
                                    value={data.google_maps_url}
                                    onChange={(e) => setData('google_maps_url', e.target.value)}
                                    className={inputClass}
                                    placeholder="https://www.google.com/maps/embed?pb=..."
                                />
                                {errors.google_maps_url && <p className={errorClass}>{errors.google_maps_url}</p>}
                                <p className="text-[11px] text-slate-500 mt-1">
                                    برای رویدادهای حضوری الزامی است. لینک embed نقشه را قرار دهید.
                                </p>
                            </div>
                        )}
                    </div>
                </div>

                {/* Thumbnail */}
                <div className={sectionClass}>
                    <h2 className={sectionTitleClass}>
                        <ImageIcon size={17} className="text-brand-400" />
                        تصویر شاخص رویداد
                    </h2>

                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label className={labelClass}>{isEdit ? 'تغییر تصویر' : 'آپلود تصویر'}</label>
                            <label className="flex items-center justify-center gap-2 w-full px-4 py-6 rounded-2xl border-2 border-dashed border-slate-700 bg-slate-950/40 hover:border-brand-500/50 hover:bg-brand-500/5 cursor-pointer transition-colors">
                                <Upload size={18} className="text-slate-400" />
                                <span className="text-xs text-slate-400">انتخاب تصویر (حداکثر ۲ مگابایت)</span>
                                <input type="file" accept="image/*" onChange={handleThumbnailChange} className="hidden" />
                            </label>
                            {errors.thumbnail && <p className={errorClass}>{errors.thumbnail}</p>}
                            {isEdit && (
                                <p className="text-[11px] text-slate-500 mt-1">در صورت انتخاب نکردن، تصویر فعلی حفظ می‌شود.</p>
                            )}
                        </div>

                        <div className="rounded-2xl bg-slate-950/40 border border-slate-800 overflow-hidden flex items-center justify-center aspect-video">
                            {thumbnailPreview ? (
                                <img src={thumbnailPreview} alt="پیش‌نمایش تصویر" className="w-full h-full object-cover" />
                            ) : (
                                <div className="flex flex-col items-center gap-2 text-slate-600">
                                    <ImageIcon size={24} />
                                    <span className="text-[11px]">پیش‌نمایش تصویر (۱۶:۹)</span>
                                </div>
                            )}
                        </div>
                    </div>
                </div>

                {/* Invitation Card */}
                <div className={sectionClass}>
                    <h2 className={sectionTitleClass}>
                        <Ticket size={17} className="text-brand-400" />
                        کارت دعوت
                    </h2>
                    <p className="text-[11px] text-slate-500">
                        نحوه دریافت کارت دعوت توسط شرکت‌کنندگان پس از ثبت‌نام را انتخاب کنید. ایمیل تأیید به‌صورت خودکار ارسال می‌شود.
                    </p>

                    <div className="grid grid-cols-1 md:grid-cols-12 gap-4">
                        <div className="md:col-span-4">
                            <label className={labelClass}>نوع کارت</label>
                            <select
                                value={data.invitation_card_type}
                                onChange={(e) => setData('invitation_card_type', e.target.value)}
                                className={inputClass}
                            >
                                <option value="">بدون کارت (فقط فرم ثبت‌نام)</option>
                                <option value="text">متن ایمیل سفارشی</option>
                                <option value="image">تصویر سفارشی</option>
                                <option value="pdf">کارت PDF خودکار</option>
                            </select>
                            {errors.invitation_card_type && <p className={errorClass}>{errors.invitation_card_type}</p>}
                        </div>

                        {data.invitation_card_type === 'text' && (
                            <div className="md:col-span-12">
                                <label className={labelClass}>متن کارت دعوت</label>
                                <textarea
                                    value={data.invitation_card_content}
                                    onChange={(e) => setData('invitation_card_content', e.target.value)}
                                    rows={4}
                                    className={inputClass}
                                    placeholder="از {name}، {event}، {date} و {location} می‌توانید به‌عنوان متغیر استفاده کنید."
                                />
                                {errors.invitation_card_content && <p className={errorClass}>{errors.invitation_card_content}</p>}
                                <p className="text-[11px] text-slate-500 mt-1">
                                    متغیرهای قابل استفاده: {'{name}'} (شرکت‌کننده)، {'{event}'} (عنوان رویداد)، {'{date}'} (تاریخ) و {'{location}'} (مکان)
                                </p>
                            </div>
                        )}

                        {data.invitation_card_type === 'image' && (
                            <div className="md:col-span-6">
                                <label className={labelClass}>آپلود تصویر کارت</label>
                                <input
                                    type="file"
                                    accept="image/*"
                                    onChange={(e) => setData('invitation_card_file', e.target.files?.[0] || null)}
                                    className={inputClass}
                                />
                                {errors.invitation_card_file && <p className={errorClass}>{errors.invitation_card_file}</p>}
                                {isEdit && event?.invitation_card_file_url && (
                                    <a
                                        href={event.invitation_card_file_url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex items-center gap-1.5 text-[11px] text-brand-400 hover:text-brand-300 mt-2"
                                    >
                                        مشاهده کارت فعلی
                                    </a>
                                )}
                            </div>
                        )}

                        {data.invitation_card_type === 'pdf' && (
                            <div className="md:col-span-8">
                                <div className="rounded-2xl p-4 bg-brand-500/10 border border-brand-500/25 text-[11px] text-brand-300 flex items-start gap-2">
                                    <Info size={15} className="shrink-0 mt-0.5" />
                                    <span>کارت دعوت PDF به‌صورت خودکار توسط سیستم برای هر شرکت‌کننده تولید و ارسال می‌شود.</span>
                                </div>
                            </div>
                        )}
                    </div>
                </div>

                {/* Speakers (create only) */}
                {showSpeakers && (
                    <div className={sectionClass}>
                        <h2 className={sectionTitleClass}>
                            <Users size={17} className="text-brand-400" />
                            سخنرانان و ارائه‌دهندگان
                            <span className="text-[11px] font-normal text-slate-500">(امکان افزودن چند سخنران)</span>
                        </h2>

                        <div>
                            <label className={labelClass}>انتخاب از اساتید موجود</label>
                            {teachers.length === 0 ? (
                                <p className="text-[11px] text-slate-500">استادی در سیستم ثبت نشده است.</p>
                            ) : (
                                <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                                    {teachers.map((teacher) => {
                                        const selected = data.presenters.existing.includes(String(teacher.id));
                                        return (
                                            <button
                                                type="button"
                                                key={teacher.id}
                                                onClick={() => toggleExistingPresenter(teacher.id)}
                                                className={`flex items-center gap-3 p-3 rounded-2xl border text-right transition-colors ${
                                                    selected
                                                        ? 'bg-brand-500/10 border-brand-500/40'
                                                        : 'bg-slate-950/40 border-slate-800 hover:border-slate-700'
                                                }`}
                                            >
                                                <span
                                                    className={`w-9 h-9 rounded-full flex items-center justify-center shrink-0 border ${
                                                        selected
                                                            ? 'bg-brand-500 text-white border-brand-400'
                                                            : 'bg-slate-800 text-slate-400 border-slate-700'
                                                    }`}
                                                >
                                                    <Users size={15} />
                                                </span>
                                                <span className="min-w-0">
                                                    <span className="block text-xs font-bold text-slate-200 truncate">
                                                        {teacher.name}
                                                    </span>
                                                    <span className="block text-[11px] text-slate-500 truncate">
                                                        {teacher.specialization || 'عمومی'}
                                                    </span>
                                                </span>
                                                {selected && <CheckCircle2 size={16} className="text-brand-400 mr-auto shrink-0" />}
                                            </button>
                                        );
                                    })}
                                </div>
                            )}
                        </div>

                        <div className="pt-2">
                            <div className="flex items-center justify-between gap-3 mb-3">
                                <label className={`${labelClass} mb-0`}>سخنرانان مهمان</label>
                                <button
                                    type="button"
                                    onClick={addCustomPresenter}
                                    className="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700 text-[11px] font-bold transition-colors"
                                >
                                    <UserPlus size={13} />
                                    <span>افزودن سخنران</span>
                                </button>
                            </div>

                            {data.presenters.custom.length === 0 ? (
                                <p className="text-[11px] text-slate-500">سخنران مهمانی اضافه نشده است.</p>
                            ) : (
                                <div className="space-y-4">
                                    {data.presenters.custom.map((presenter, index) => (
                                        <div
                                            key={index}
                                            className="rounded-2xl border border-slate-800 bg-slate-950/40 p-4 space-y-4"
                                        >
                                            <div className="flex items-center justify-between gap-3">
                                                <span className="text-xs font-bold text-slate-300">
                                                    سخنران مهمان #{index + 1}
                                                </span>
                                                <button
                                                    type="button"
                                                    onClick={() => removeCustomPresenter(index)}
                                                    className="flex items-center gap-1 text-[11px] text-rose-400 hover:text-rose-300 transition-colors"
                                                >
                                                    <Trash2 size={13} />
                                                    <span>حذف</span>
                                                </button>
                                            </div>

                                            <div className="grid grid-cols-1 md:grid-cols-12 gap-4">
                                                <div className="md:col-span-6">
                                                    <label className={labelClass}>نام کامل *</label>
                                                    <input
                                                        type="text"
                                                        value={presenter.name}
                                                        onChange={(e) => updateCustomPresenter(index, 'name', e.target.value)}
                                                        className={inputClass}
                                                        placeholder="مثلاً دکتر جان اسمیت"
                                                    />
                                                </div>
                                                <div className="md:col-span-6">
                                                    <label className={labelClass}>ایمیل *</label>
                                                    <input
                                                        type="email"
                                                        value={presenter.email}
                                                        onChange={(e) => updateCustomPresenter(index, 'email', e.target.value)}
                                                        className={inputClass}
                                                        placeholder="speaker@example.com"
                                                    />
                                                </div>
                                                <div className="md:col-span-4">
                                                    <label className={labelClass}>حوزه تخصص</label>
                                                    <select
                                                        value={presenter.expertise}
                                                        onChange={(e) => updateCustomPresenter(index, 'expertise', e.target.value)}
                                                        className={inputClass}
                                                    >
                                                        <option value="">انتخاب تخصص</option>
                                                        {expertiseOptions.map((option) => (
                                                            <option key={option} value={option}>
                                                                {option}
                                                            </option>
                                                        ))}
                                                    </select>
                                                </div>
                                                <div className="md:col-span-4">
                                                    <label className={labelClass}>سابقه (سال)</label>
                                                    <input
                                                        type="number"
                                                        value={presenter.experience}
                                                        onChange={(e) => updateCustomPresenter(index, 'experience', e.target.value)}
                                                        className={inputClass}
                                                        placeholder="مثلاً ۱۰"
                                                    />
                                                </div>
                                                <div className="md:col-span-4">
                                                    <label className={labelClass}>تصویر پروفایل</label>
                                                    <input
                                                        type="file"
                                                        accept="image/*"
                                                        onChange={(e) => handlePresenterPhoto(index, e)}
                                                        className={inputClass}
                                                    />
                                                </div>
                                                {photoPreviews[index] && (
                                                    <div className="md:col-span-12">
                                                        <img
                                                            src={photoPreviews[index]}
                                                            alt="پیش‌نمایش"
                                                            className="h-24 rounded-xl border border-slate-700 object-cover"
                                                        />
                                                    </div>
                                                )}
                                                <div className="md:col-span-12">
                                                    <label className={labelClass}>بیوگرافی</label>
                                                    <textarea
                                                        value={presenter.bio}
                                                        onChange={(e) => updateCustomPresenter(index, 'bio', e.target.value)}
                                                        rows={2}
                                                        className={inputClass}
                                                        placeholder="سابقه، تحصیلات و دستاوردها..."
                                                    />
                                                </div>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                )}

                {/* Workshop details (create only, workshop type) */}
                {!isEdit && data.type === 'workshop' && (
                    <div className={sectionClass}>
                        <h2 className={sectionTitleClass}>
                            <Clock size={17} className="text-brand-400" />
                            جزئیات کارگاه
                        </h2>

                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label className={labelClass}>ساعت شروع روزانه کارگاه</label>
                                <input
                                    type="time"
                                    value={data.workshop_start_time}
                                    onChange={(e) => setData('workshop_start_time', e.target.value)}
                                    className={inputClass}
                                />
                            </div>
                            <div>
                                <label className={labelClass}>ساعت پایان روزانه کارگاه</label>
                                <input
                                    type="time"
                                    value={data.workshop_end_time}
                                    onChange={(e) => setData('workshop_end_time', e.target.value)}
                                    className={inputClass}
                                />
                            </div>
                        </div>

                        <div>
                            <div className="flex items-center justify-between gap-3 mb-3">
                                <label className={`${labelClass} mb-0`}>روزها و موضوعات کارگاه</label>
                                <button
                                    type="button"
                                    onClick={addSchedule}
                                    className="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700 text-[11px] font-bold transition-colors"
                                >
                                    <Plus size={13} />
                                    <span>افزودن روز</span>
                                </button>
                            </div>

                            {data.workshop_schedules.length === 0 ? (
                                <p className="text-[11px] text-slate-500">روز یا جلسه‌ای برای کارگاه اضافه نشده است.</p>
                            ) : (
                                <div className="space-y-3">
                                    {data.workshop_schedules.map((schedule, index) => (
                                        <div
                                            key={index}
                                            className="grid grid-cols-1 md:grid-cols-12 gap-3 items-end rounded-2xl border border-slate-800 bg-slate-950/40 p-4"
                                        >
                                            <div className="md:col-span-3">
                                                <label className={labelClass}>روز</label>
                                                <input
                                                    type="text"
                                                    value={schedule.day}
                                                    onChange={(e) =>
                                                        setData(`workshop_schedules.${index}.day`, e.target.value)
                                                    }
                                                    className={inputClass}
                                                    placeholder="مثلاً روز اول"
                                                />
                                            </div>
                                            <div className="md:col-span-4">
                                                <label className={labelClass}>موضوعات</label>
                                                <input
                                                    type="text"
                                                    value={schedule.topics}
                                                    onChange={(e) =>
                                                        setData(`workshop_schedules.${index}.topics`, e.target.value)
                                                    }
                                                    className={inputClass}
                                                    placeholder="موضوعات پوشش داده شده"
                                                />
                                            </div>
                                            <div className="md:col-span-3">
                                                <label className={labelClass}>توضیحات</label>
                                                <input
                                                    type="text"
                                                    value={schedule.description}
                                                    onChange={(e) =>
                                                        setData(`workshop_schedules.${index}.description`, e.target.value)
                                                    }
                                                    className={inputClass}
                                                    placeholder="جزئیات این روز"
                                                />
                                            </div>
                                            <div className="md:col-span-2">
                                                <button
                                                    type="button"
                                                    onClick={() => removeSchedule(index)}
                                                    className="w-full flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/30 text-[11px] font-bold transition-colors"
                                                >
                                                    <Trash2 size={13} />
                                                    <span>حذف</span>
                                                </button>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                )}

                {/* Outcomes */}
                <div className={sectionClass}>
                    <h2 className={sectionTitleClass}>
                        <Award size={17} className="text-brand-400" />
                        نتایج و دستاوردهای رویداد
                    </h2>

                    <div>
                        <div className="flex items-center justify-between gap-3 mb-3">
                            <label className={`${labelClass} mb-0`}>چه چیزهایی یاد می‌گیرید؟</label>
                            <button
                                type="button"
                                onClick={addLearningItem}
                                className="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700 text-[11px] font-bold transition-colors"
                            >
                                <Plus size={13} />
                                <span>افزودن مورد</span>
                            </button>
                        </div>

                        <div className="space-y-2">
                            {data.what_you_will_learn.map((item, index) => (
                                <div key={index} className="flex items-center gap-2">
                                    <span className="w-9 h-9 rounded-xl bg-brand-500/10 border border-brand-500/25 text-brand-400 flex items-center justify-center shrink-0">
                                        <CheckCircle2 size={15} />
                                    </span>
                                    <input
                                        type="text"
                                        value={item}
                                        onChange={(e) => setData(`what_you_will_learn.${index}`, e.target.value)}
                                        className={inputClass}
                                        placeholder="مثلاً اصول اولیه امنیت شبکه"
                                    />
                                    <button
                                        type="button"
                                        onClick={() => removeLearningItem(index)}
                                        disabled={data.what_you_will_learn.length <= 1}
                                        className="w-9 h-9 rounded-xl bg-slate-800 hover:bg-rose-500/15 text-slate-400 hover:text-rose-400 border border-slate-700 disabled:opacity-40 disabled:cursor-not-allowed flex items-center justify-center shrink-0 transition-colors"
                                        title="حذف مورد"
                                    >
                                        <Trash2 size={14} />
                                    </button>
                                </div>
                            ))}
                        </div>
                        <p className="text-[11px] text-slate-500 mt-2">موضوعات و مهارت‌هایی که شرکت‌کنندگان یاد می‌گیرند را اضافه کنید.</p>
                    </div>

                    <div>
                        <label className={labelClass}>پس از تکمیل چه چیزی به دست می‌آورید؟</label>
                        <textarea
                            value={data.workshop_completion_outcome}
                            onChange={(e) => setData('workshop_completion_outcome', e.target.value)}
                            rows={3}
                            className={inputClass}
                            placeholder="گواهی پایان دوره، مهارت‌های عملی، پروژه نمونه، آمادگی شغلی و..."
                        />
                        {errors.workshop_completion_outcome && (
                            <p className={errorClass}>{errors.workshop_completion_outcome}</p>
                        )}
                    </div>
                </div>

                {/* Features (create only) */}
                {showFeatures && (
                    <div className={sectionClass}>
                        <h2 className={sectionTitleClass}>
                            <Star size={17} className="text-brand-400" />
                            امکانات رویداد
                        </h2>
                        <p className="text-[11px] text-slate-500">امکاناتی که برای این رویداد در نظر گرفته شده است را انتخاب کنید.</p>

                        <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
                            {featureOptions.map((feature) => {
                                const checked = data.event_features.includes(feature.value);
                                return (
                                    <button
                                        type="button"
                                        key={feature.value}
                                        onClick={() => toggleFeature(feature.value)}
                                        className={`flex items-center justify-between gap-3 p-3 rounded-2xl border text-right transition-colors ${
                                            checked
                                                ? 'bg-brand-500/10 border-brand-500/40 text-brand-200'
                                                : 'bg-slate-950/40 border-slate-800 text-slate-300 hover:border-slate-700'
                                        }`}
                                    >
                                        <span className="text-xs font-bold">{feature.label}</span>
                                        <span
                                            className={`w-5 h-5 rounded-md border flex items-center justify-center shrink-0 ${
                                                checked
                                                    ? 'bg-brand-500 border-brand-400 text-white'
                                                    : 'border-slate-700 text-transparent'
                                            }`}
                                        >
                                            <CheckCircle2 size={13} />
                                        </span>
                                    </button>
                                );
                            })}
                        </div>
                    </div>
                )}

                {/* Notify instructor (create only) */}
                {showNotify && (
                    <div className={sectionClass}>
                        <h2 className={sectionTitleClass}>
                            <Bell size={17} className="text-brand-400" />
                            اطلاع‌رسانی به سخنرانان
                        </h2>
                        <button
                            type="button"
                            onClick={() => setData('notify_instructor', !data.notify_instructor)}
                            className={`flex items-center justify-between gap-4 w-full p-4 rounded-2xl border text-right transition-colors ${
                                data.notify_instructor
                                    ? 'bg-brand-500/10 border-brand-500/35'
                                    : 'bg-slate-950/40 border-slate-800'
                            }`}
                        >
                            <span className="space-y-1">
                                <span className="block text-xs font-bold text-slate-200">
                                    ارسال ایمیل اطلاع‌رسانی به سخنرانان
                                </span>
                                <span className="block text-[11px] text-slate-500">
                                    جزئیات رویداد برای سخنرانان انتخاب‌شده ارسال می‌شود.
                                </span>
                            </span>
                            <span
                                className={`relative w-11 h-6 rounded-full transition-colors shrink-0 ${
                                    data.notify_instructor ? 'bg-brand-500' : 'bg-slate-700'
                                }`}
                            >
                                <span
                                    className={`absolute top-0.5 w-5 h-5 rounded-full bg-white shadow transition-all ${
                                        data.notify_instructor ? 'right-0.5' : 'right-[22px]'
                                    }`}
                                />
                            </span>
                        </button>
                    </div>
                )}

                {/* Event management (edit only) */}
                {isEdit && (
                    <div className={sectionClass}>
                        <h2 className="flex items-center gap-2 text-sm font-black text-rose-300">
                            <ShieldAlert size={17} />
                            مدیریت رویداد
                        </h2>

                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label className={labelClass}>وضعیت رویداد *</label>
                                <select
                                    value={data.status}
                                    onChange={(e) => setData('status', e.target.value)}
                                    className={inputClass}
                                    required
                                >
                                    <option value="active">فعال - ثبت‌نام باز است</option>
                                    <option value="closed">بسته شده - ثبت‌نام غیرفعال</option>
                                    <option value="cancelled">لغو شده</option>
                                </select>
                                {errors.status && <p className={errorClass}>{errors.status}</p>}
                            </div>

                            <div className="flex items-end">
                                <button
                                    type="button"
                                    onClick={() => setDeleteModalOpen(true)}
                                    className="flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/30 text-xs font-bold transition-colors"
                                >
                                    <Trash2 size={15} />
                                    <span>حذف رویداد</span>
                                </button>
                            </div>
                        </div>
                    </div>
                )}

                {/* Footer actions */}
                <div className="flex flex-wrap items-center gap-3">
                    <button
                        type="submit"
                        disabled={processing}
                        className="flex items-center gap-2 px-6 py-3 rounded-2xl bg-brand-500 hover:bg-brand-600 disabled:opacity-60 disabled:cursor-not-allowed text-white text-sm font-bold shadow-glow transition-colors"
                    >
                        <Save size={17} />
                        <span>{processing ? 'در حال ذخیره...' : isEdit ? 'ذخیره تغییرات' : 'ایجاد رویداد'}</span>
                    </button>
                    <Link
                        href="/admin/events"
                        className="px-6 py-3 rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-sm font-bold transition-colors"
                    >
                        انصراف
                    </Link>
                </div>
            </form>

            {/* Delete Modal */}
            {isEdit && deleteModalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <div
                        className="absolute inset-0 bg-slate-950/70 backdrop-blur-sm"
                        onClick={() => setDeleteModalOpen(false)}
                    />
                    <div className="relative w-full max-w-md rounded-3xl bg-slate-900 border border-slate-800 shadow-2xl p-6 space-y-4">
                        <div className="flex items-start justify-between gap-3">
                            <div className="w-12 h-12 rounded-2xl bg-rose-500/15 border border-rose-500/30 text-rose-400 flex items-center justify-center shrink-0">
                                <AlertCircle size={22} />
                            </div>
                            <button
                                type="button"
                                onClick={() => setDeleteModalOpen(false)}
                                className="text-slate-500 hover:text-white transition-colors"
                            >
                                <X size={18} />
                            </button>
                        </div>

                        <div className="space-y-1.5">
                            <h3 className="text-lg font-black text-white">حذف رویداد</h3>
                            <p className="text-xs text-slate-400 leading-6">
                                آیا از حذف رویداد <strong className="text-slate-200">«{event?.title}»</strong> اطمینان دارید؟
                                این عملیات قابل بازگشت نیست و تمام ثبت‌نام‌ها حذف خواهند شد.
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
                                onClick={() => setDeleteModalOpen(false)}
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
