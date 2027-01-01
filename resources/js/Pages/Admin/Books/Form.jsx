import React, { useState, useRef, useCallback } from 'react';
import { Link, router } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import {
    Save,
    ArrowRight,
    UploadCloud,
    Plus,
    Trash2,
    Check,
    AlertCircle,
    FileText,
    Sparkles,
    Image,
    X,
    FolderPlus,
    Download,
    Eye,
    ExternalLink,
    Loader2,
    RotateCcw,
} from 'lucide-react';

const DEFAULT_CHUNK_SIZE = 1024 * 1024; // 1 MB
const DEFAULT_MAX_PDF_BYTES = 50 * 1024 * 1024; // 50 MB
const DEFAULT_MAX_COVER_BYTES = 4 * 1024 * 1024; // 4 MB
const MAX_CHUNK_RETRIES = 2;

const ALLOWED_COVER_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'];
const ALLOWED_COVER_EXTS = ['jpg', 'jpeg', 'png', 'webp', 'svg'];

function generateUuid() {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
        const r = (Math.random() * 16) | 0;
        const v = c === 'x' ? r : (r & 0x3) | 0x8;
        return v.toString(16);
    });
}

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function formatBytes(bytes) {
    if (!bytes || bytes <= 0) return '0 B';
    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(0)} KB`;
    }
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

function generateSlug(text) {
    return text
        .toString()
        .toLowerCase()
        .trim()
        .replace(/\s+/g, '-')
        .replace(/[^\w\u0600-\u06FF-]+/g, '')
        .replace(/--+/g, '-');
}

function getFileExtension(filename) {
    const parts = (filename || '').split('.');
    return parts.length > 1 ? parts.pop().toLowerCase() : '';
}

async function deleteTempUpload(uploadId) {
    if (!uploadId) return;
    try {
        await fetch(`/admin/books/uploads/${uploadId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': getCsrfToken(),
                Accept: 'application/json',
            },
        });
    } catch {
        // Best-effort cleanup
    }
}

async function uploadChunkWithRetry(formData, signal, retries = MAX_CHUNK_RETRIES) {
    let lastError = null;
    for (let attempt = 0; attempt <= retries; attempt++) {
        try {
            const response = await fetch('/admin/books/uploads/chunk', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    Accept: 'application/json',
                },
                body: formData,
                signal,
            });

            let payload = {};
            try {
                payload = await response.json();
            } catch {
                // Non-JSON error response
            }

            if (!response.ok) {
                const err = new Error(payload.message || `خطا در آپلود قطعه (کد ${response.status}).`);
                err.status = response.status;
                // Do not retry validation errors (4xx except 408/429)
                if (response.status >= 400 && response.status < 500 && response.status !== 408 && response.status !== 429) {
                    err.noRetry = true;
                }
                throw err;
            }

            return payload;
        } catch (err) {
            if (err.name === 'AbortError' || err.noRetry) {
                throw err;
            }
            lastError = err;
            if (attempt < retries) {
                await new Promise((resolve) => setTimeout(resolve, 600 * (attempt + 1)));
            }
        }
    }
    throw lastError || new Error('آپلود ناموفق بود.');
}

function createInitialUploadState() {
    return {
        status: 'idle', // idle | uploading | assembling | done | error
        progress: 0,
        uploadedBytes: 0,
        totalBytes: 0,
        uploadId: null,
        filename: null,
        error: null,
        file: null,
    };
}

export default function Form({
    book = null,
    categories = [],
    isEdit = false,
    uploadConfig = {},
}) {
    const chunkSize = uploadConfig.chunkSize || DEFAULT_CHUNK_SIZE;
    const maxPdfSize = uploadConfig.maxPdfSize || DEFAULT_MAX_PDF_BYTES;
    const maxCoverSize = uploadConfig.maxCoverSize || DEFAULT_MAX_COVER_BYTES;

    const [formData, setFormData] = useState({
        title: book?.title || '',
        slug: book?.slug || '',
        author: book?.author || '',
        category_id: book?.category_id || '',
        description: book?.description || '',
        is_published: book?.is_published ?? true,
        remove_cover: false,
    });

    const [errors, setErrors] = useState({});
    const [submitting, setSubmitting] = useState(false);

    const [localCategories, setLocalCategories] = useState(categories);
    const [categoryModalOpen, setCategoryModalOpen] = useState(false);
    const [newCatName, setNewCatName] = useState('');
    const [newCatDesc, setNewCatDesc] = useState('');
    const [catLoading, setCatLoading] = useState(false);
    const [catError, setCatError] = useState('');

    const [coverPreview, setCoverPreview] = useState(book?.cover_url || null);
    const [existingPdfName] = useState(book?.pdf_name || null);
    const [pdfDragActive, setPdfDragActive] = useState(false);
    const [coverDragActive, setCoverDragActive] = useState(false);

    const [pdfUpload, setPdfUpload] = useState(createInitialUploadState);
    const [coverUpload, setCoverUpload] = useState(createInitialUploadState);

    const pdfInputRef = useRef(null);
    const coverInputRef = useRef(null);
    const pdfAbortRef = useRef(null);
    const coverAbortRef = useRef(null);

    const isUploadingAny =
        pdfUpload.status === 'uploading' ||
        pdfUpload.status === 'assembling' ||
        coverUpload.status === 'uploading' ||
        coverUpload.status === 'assembling';

    const setField = useCallback((key, value) => {
        setFormData((prev) => ({ ...prev, [key]: value }));
        setErrors((prev) => {
            if (!prev[key]) return prev;
            const next = { ...prev };
            delete next[key];
            return next;
        });
    }, []);

    const handleTitleChange = (e) => {
        const val = e.target.value;
        setFormData((prev) => {
            const shouldUpdateSlug = !isEdit && (!prev.slug || prev.slug === generateSlug(prev.title));
            return {
                ...prev,
                title: val,
                slug: shouldUpdateSlug ? generateSlug(val) : prev.slug,
            };
        });
        setErrors((prev) => {
            const next = { ...prev };
            delete next.title;
            return next;
        });
    };

    const startChunkedUpload = useCallback(
        async (file, type) => {
            const isPdf = type === 'pdf';
            const setState = isPdf ? setPdfUpload : setCoverUpload;
            const abortRef = isPdf ? pdfAbortRef : coverAbortRef;
            const maxBytes = isPdf ? maxPdfSize : maxCoverSize;

            // Abort any previous in-flight upload of the same type.
            if (abortRef.current) {
                abortRef.current.abort();
            }

            // Client-side validation before sending chunks.
            const ext = getFileExtension(file.name);
            if (isPdf) {
                const isPdfMime = file.type === 'application/pdf' || ext === 'pdf';
                if (!isPdfMime) {
                    setState({
                        ...createInitialUploadState(),
                        status: 'error',
                        filename: file.name,
                        error: 'فقط فایل با فرمت PDF مجاز است.',
                    });
                    return;
                }
            } else {
                const isValidImage = ALLOWED_COVER_TYPES.includes(file.type) || ALLOWED_COVER_EXTS.includes(ext);
                if (!isValidImage) {
                    setState({
                        ...createInitialUploadState(),
                        status: 'error',
                        filename: file.name,
                        error: 'فرمت تصویر نامعتبر است. فقط JPG، PNG، WebP یا SVG مجاز است.',
                    });
                    return;
                }
            }

            if (file.size <= 0) {
                setState({
                    ...createInitialUploadState(),
                    status: 'error',
                    filename: file.name,
                    error: 'فایل انتخاب‌شده خالی است.',
                });
                return;
            }

            if (file.size > maxBytes) {
                const maxMb = Math.round(maxBytes / (1024 * 1024));
                setState({
                    ...createInitialUploadState(),
                    status: 'error',
                    filename: file.name,
                    error: `حجم فایل نباید بیشتر از ${maxMb} مگابایت باشد.`,
                });
                return;
            }

            const uploadId = generateUuid();
            const totalChunks = Math.max(1, Math.ceil(file.size / chunkSize));
            const controller = new AbortController();
            abortRef.current = controller;

            setState({
                status: 'uploading',
                progress: 0,
                uploadedBytes: 0,
                totalBytes: file.size,
                uploadId,
                filename: file.name,
                error: null,
                file,
            });

            setErrors((prev) => {
                const next = { ...prev };
                delete next[isPdf ? 'pdf_file' : 'cover_image'];
                return next;
            });

            try {
                let completedResponse = null;

                for (let index = 0; index < totalChunks; index++) {
                    const start = index * chunkSize;
                    const end = Math.min(start + chunkSize, file.size);
                    const blob = file.slice(start, end);

                    if (index === totalChunks - 1 && totalChunks > 1) {
                        setState((prev) => ({
                            ...prev,
                            status: 'assembling',
                            progress: 96,
                        }));
                    }

                    const payload = new FormData();
                    payload.append('upload_id', uploadId);
                    payload.append('type', type);
                    payload.append('filename', file.name);
                    payload.append('chunk_index', String(index));
                    payload.append('total_chunks', String(totalChunks));
                    payload.append('total_size', String(file.size));
                    payload.append('chunk', blob, `${file.name}.part${index}`);

                    const res = await uploadChunkWithRetry(payload, controller.signal);

                    const uploadedBytes = end;
                    const progress = res.completed
                        ? 100
                        : Math.min(95, Math.round((uploadedBytes / file.size) * 100));

                    if (res.completed) {
                        completedResponse = res;
                    } else {
                        setState((prev) => ({
                            ...prev,
                            status: 'uploading',
                            uploadedBytes,
                            progress,
                        }));
                    }
                }

                if (!completedResponse?.completed) {
                    throw new Error('سرور تأیید نهایی آپلود را برنگرداند.');
                }

                abortRef.current = null;
                setState({
                    status: 'done',
                    progress: 100,
                    uploadedBytes: file.size,
                    totalBytes: file.size,
                    uploadId: completedResponse.upload_id,
                    filename: completedResponse.filename || file.name,
                    error: null,
                    file,
                });
            } catch (err) {
                abortRef.current = null;
                if (err.name === 'AbortError') {
                    await deleteTempUpload(uploadId);
                    setState(createInitialUploadState());
                    return;
                }
                await deleteTempUpload(uploadId);
                setState({
                    status: 'error',
                    progress: 0,
                    uploadedBytes: 0,
                    totalBytes: file.size,
                    uploadId: null,
                    filename: file.name,
                    error: err.message || 'خطا در آپلود فایل.',
                    file,
                });
            }
        },
        [chunkSize, maxPdfSize, maxCoverSize]
    );

    const handlePdfSelected = (file) => {
        if (!file) return;
        if (pdfUpload.uploadId && pdfUpload.status === 'done') {
            deleteTempUpload(pdfUpload.uploadId);
        }
        startChunkedUpload(file, 'pdf');
    };

    const handleCoverSelected = (file) => {
        if (!file) return;
        if (coverUpload.uploadId && coverUpload.status === 'done') {
            deleteTempUpload(coverUpload.uploadId);
        }
        setFormData((prev) => ({ ...prev, remove_cover: false }));

        const ext = getFileExtension(file.name);
        if (ALLOWED_COVER_TYPES.includes(file.type) || ALLOWED_COVER_EXTS.includes(ext)) {
            const reader = new FileReader();
            reader.onload = () => setCoverPreview(reader.result);
            reader.readAsDataURL(file);
        }

        startChunkedUpload(file, 'cover');
    };

    const handleCancelPdf = () => {
        if (pdfAbortRef.current) {
            pdfAbortRef.current.abort();
            return;
        }
        if (pdfUpload.uploadId) {
            deleteTempUpload(pdfUpload.uploadId);
        }
        setPdfUpload(createInitialUploadState());
        if (pdfInputRef.current) pdfInputRef.current.value = '';
    };

    const handleRemoveCover = () => {
        if (coverAbortRef.current) {
            coverAbortRef.current.abort();
        }
        if (coverUpload.uploadId) {
            deleteTempUpload(coverUpload.uploadId);
        }
        setCoverUpload(createInitialUploadState());
        setCoverPreview(null);
        setFormData((prev) => ({ ...prev, remove_cover: true }));
        if (coverInputRef.current) coverInputRef.current.value = '';
    };

    const handleDropPdf = (e) => {
        e.preventDefault();
        e.stopPropagation();
        setPdfDragActive(false);
        const file = e.dataTransfer?.files?.[0];
        if (file) handlePdfSelected(file);
    };

    const handleDropCover = (e) => {
        e.preventDefault();
        e.stopPropagation();
        setCoverDragActive(false);
        const file = e.dataTransfer?.files?.[0];
        if (file) handleCoverSelected(file);
    };

    const handleCreateCategory = async (e) => {
        e.preventDefault();
        if (!newCatName.trim()) {
            setCatError('لطفاً نام دسته‌بندی را وارد کنید.');
            return;
        }

        setCatLoading(true);
        setCatError('');

        try {
            const response = await fetch('/admin/books/categories', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    Accept: 'application/json',
                },
                body: JSON.stringify({
                    name: newCatName.trim(),
                    description: newCatDesc.trim(),
                }),
            });

            const result = await response.json();
            if (response.ok && result.category) {
                const newCat = result.category;
                setLocalCategories((prev) => [...prev, newCat]);
                setField('category_id', newCat.id);
                setNewCatName('');
                setNewCatDesc('');
                setCategoryModalOpen(false);
            } else {
                setCatError(result.message || 'خطا در ثبت دسته‌بندی.');
            }
        } catch {
            setCatError('خطا در ارتباط با سرور.');
        } finally {
            setCatLoading(false);
        }
    };

    const handleSubmit = (e) => {
        e.preventDefault();

        if (isUploadingAny) {
            return;
        }

        if (!isEdit && pdfUpload.status !== 'done') {
            setErrors((prev) => ({
                ...prev,
                pdf_file: 'لطفاً ابتدا فایل PDF کتاب را آپلود کنید تا تکمیل شود.',
            }));
            return;
        }

        const payload = {
            title: formData.title,
            slug: formData.slug,
            author: formData.author,
            category_id: formData.category_id || null,
            description: formData.description,
            is_published: formData.is_published,
            remove_cover: formData.remove_cover,
            pdf_upload_id: pdfUpload.status === 'done' ? pdfUpload.uploadId : null,
            cover_upload_id: coverUpload.status === 'done' ? coverUpload.uploadId : null,
        };

        setSubmitting(true);
        const url = isEdit ? `/admin/books/${book.id}` : '/admin/books';

        router.post(url, payload, {
            preserveScroll: true,
            onError: (serverErrors) => {
                setErrors(serverErrors || {});
            },
            onFinish: () => {
                setSubmitting(false);
            },
        });
    };

    return (
        <AdminLayout title={isEdit ? `ویرایش کتاب: ${book?.title}` : 'افزودن کتاب یا مقاله جدید | ادورا'}>
            <form onSubmit={handleSubmit} className="space-y-8">
                {/* Header */}
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-slate-900/60 backdrop-blur-xl p-6 rounded-3xl border border-slate-800/80 shadow-2xl relative overflow-hidden">
                    <div className="flex items-center gap-4">
                        <Link
                            href="/admin/books"
                            className="w-12 h-12 rounded-2xl bg-slate-800/80 hover:bg-slate-700 text-slate-300 hover:text-white flex items-center justify-center transition-all border border-slate-700 shrink-0"
                            title="بازگشت به لیست کتاب‌ها"
                        >
                            <ArrowRight size={20} />
                        </Link>
                        <div>
                            <div className="flex items-center gap-2">
                                <h1 className="text-xl sm:text-2xl font-black text-white tracking-tight font-display">
                                    {isEdit ? `ویرایش: ${book?.title}` : 'افزودن کتاب یا مقاله جدید'}
                                </h1>
                                <span
                                    className={`px-2.5 py-0.5 rounded-full text-[11px] font-bold border ${
                                        formData.is_published
                                            ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30'
                                            : 'bg-amber-500/20 text-amber-300 border-amber-500/30'
                                    }`}
                                >
                                    {formData.is_published ? 'منتشر خواهد شد' : 'پیش‌نویس'}
                                </span>
                            </div>
                            <p className="text-xs sm:text-sm text-slate-400 mt-1">
                                آپلود قطعه‌ای (Chunked) برای فایل‌های حجیم تا ۵۰ مگابایت بدون خطای محدودیت سرور
                            </p>
                        </div>
                    </div>

                    <div className="flex items-center gap-3">
                        <Link
                            href="/admin/books"
                            className="px-5 py-2.5 rounded-2xl bg-slate-800/80 hover:bg-slate-800 text-slate-300 hover:text-white text-xs font-bold transition-all border border-slate-700"
                        >
                            انصراف
                        </Link>
                        <button
                            type="submit"
                            disabled={submitting || isUploadingAny}
                            className="inline-flex items-center gap-2 px-6 py-2.5 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white text-xs sm:text-sm font-bold shadow-lg shadow-emerald-600/30 hover:shadow-emerald-600/50 transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            {submitting || isUploadingAny ? (
                                <Loader2 size={16} className="animate-spin" />
                            ) : (
                                <Save size={16} />
                            )}
                            <span>
                                {isUploadingAny
                                    ? 'منتظر تکمیل آپلود...'
                                    : submitting
                                    ? 'در حال ذخیره‌سازی...'
                                    : isEdit
                                    ? 'ذخیره تغییرات'
                                    : 'انتشار و ایجاد کتاب'}
                            </span>
                        </button>
                    </div>
                </div>

                {/* Form Body Grid */}
                <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    {/* Left 2 Columns */}
                    <div className="lg:col-span-2 space-y-6">
                        {/* Basic Information */}
                        <div className="p-6 rounded-3xl bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 shadow-xl space-y-6">
                            <div className="flex items-center gap-3 pb-4 border-b border-slate-800/80">
                                <div className="p-2 rounded-xl bg-brand-500/20 text-brand-400 border border-brand-500/30">
                                    <FileText size={20} />
                                </div>
                                <div>
                                    <h2 className="text-base font-bold text-white">مشخصات و عنوان اثر</h2>
                                    <p className="text-xs text-slate-400">اطلاعات هویتی، نویسنده و نامک کتاب را مشخص کنید</p>
                                </div>
                            </div>

                            <div className="space-y-4">
                                {/* Title */}
                                <div>
                                    <label className="block text-xs font-bold text-slate-300 mb-1.5">
                                        عنوان کتاب / مقاله <span className="text-rose-400">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        value={formData.title}
                                        onChange={handleTitleChange}
                                        placeholder="مثال: آموزش جامع معماری تمیز در نرم‌افزار (Clean Code)"
                                        className={`w-full px-4 py-3 rounded-2xl bg-slate-950/70 border text-sm text-white placeholder:text-slate-500 focus:outline-none focus:ring-2 transition-all ${
                                            errors.title
                                                ? 'border-rose-500 focus:ring-rose-500/20'
                                                : 'border-slate-800 focus:border-brand-500 focus:ring-brand-500/20'
                                        }`}
                                    />
                                    {errors.title && <p className="text-xs text-rose-400 mt-1">{errors.title}</p>}
                                </div>

                                {/* Slug & Author */}
                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <div className="flex items-center justify-between mb-1.5">
                                            <label className="text-xs font-bold text-slate-300">
                                                نامک آدرس (URL Slug) <span className="text-rose-400">*</span>
                                            </label>
                                            <span className="text-[10px] text-slate-500 font-mono">یکتا در وب‌سایت</span>
                                        </div>
                                        <input
                                            type="text"
                                            dir="ltr"
                                            value={formData.slug}
                                            onChange={(e) => setField('slug', e.target.value)}
                                            placeholder="clean-code-architecture"
                                            className={`w-full px-4 py-3 rounded-2xl bg-slate-950/70 border text-sm text-white placeholder:text-slate-500 focus:outline-none focus:ring-2 font-mono transition-all ${
                                                errors.slug
                                                    ? 'border-rose-500 focus:ring-rose-500/20'
                                                    : 'border-slate-800 focus:border-brand-500 focus:ring-brand-500/20'
                                            }`}
                                        />
                                        {errors.slug && <p className="text-xs text-rose-400 mt-1">{errors.slug}</p>}
                                        <p className="text-[11px] text-slate-500 mt-1" dir="rtl">
                                            لینک عمومی:{' '}
                                            <span className="font-mono text-brand-400" dir="ltr">
                                                /books/{formData.slug || 'slug'}
                                            </span>
                                        </p>
                                    </div>

                                    <div>
                                        <label className="block text-xs font-bold text-slate-300 mb-1.5">
                                            نویسنده / مترجم / گردآورنده
                                        </label>
                                        <input
                                            type="text"
                                            value={formData.author}
                                            onChange={(e) => setField('author', e.target.value)}
                                            placeholder="مثال: رابرت سی مارتین (Uncle Bob)"
                                            className="w-full px-4 py-3 rounded-2xl bg-slate-950/70 border border-slate-800 text-sm text-white placeholder:text-slate-500 focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all"
                                        />
                                        {errors.author && <p className="text-xs text-rose-400 mt-1">{errors.author}</p>}
                                    </div>
                                </div>

                                {/* Category */}
                                <div>
                                    <div className="flex items-center justify-between mb-1.5">
                                        <label className="text-xs font-bold text-slate-300">دسته‌بندی موضوعی</label>
                                        <button
                                            type="button"
                                            onClick={() => setCategoryModalOpen(true)}
                                            className="inline-flex items-center gap-1 text-[11px] font-bold text-brand-400 hover:text-brand-300 transition-colors"
                                        >
                                            <Plus size={13} />
                                            <span>دسته‌بندی جدید</span>
                                        </button>
                                    </div>
                                    <select
                                        value={formData.category_id}
                                        onChange={(e) => setField('category_id', e.target.value)}
                                        className="w-full px-4 py-3 rounded-2xl bg-slate-950/70 border border-slate-800 text-sm text-white focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all"
                                    >
                                        <option value="">بدون دسته‌بندی (عمومی)</option>
                                        {localCategories.map((cat) => (
                                            <option key={cat.id} value={cat.id}>
                                                {cat.name}
                                            </option>
                                        ))}
                                    </select>
                                    {errors.category_id && <p className="text-xs text-rose-400 mt-1">{errors.category_id}</p>}
                                </div>
                            </div>
                        </div>

                        {/* PDF Chunked Upload Section */}
                        <div className="p-6 rounded-3xl bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 shadow-xl space-y-5">
                            <div className="flex items-center justify-between pb-4 border-b border-slate-800/80">
                                <div className="flex items-center gap-3">
                                    <div className="p-2 rounded-xl bg-indigo-500/20 text-indigo-400 border border-indigo-500/30">
                                        <UploadCloud size={20} />
                                    </div>
                                    <div>
                                        <h2 className="text-base font-bold text-white">
                                            فایل کتاب / سند PDF {!isEdit && <span className="text-rose-400">*</span>}
                                        </h2>
                                        <p className="text-xs text-slate-400">
                                            آپلود خودکار به‌صورت قطعه‌ای (Chunked 1MB) — حداکثر ۵۰ مگابایت
                                        </p>
                                    </div>
                                </div>
                                <span className="text-xs font-mono px-2.5 py-1 rounded-xl bg-indigo-950/50 text-indigo-300 border border-indigo-500/30">
                                    PDF Max 50MB
                                </span>
                            </div>

                            <input
                                ref={pdfInputRef}
                                type="file"
                                accept=".pdf,application/pdf"
                                onChange={(e) => {
                                    const file = e.target.files?.[0];
                                    if (file) handlePdfSelected(file);
                                }}
                                className="hidden"
                            />

                            <div
                                onClick={() => {
                                    if (pdfUpload.status !== 'uploading' && pdfUpload.status !== 'assembling') {
                                        pdfInputRef.current?.click();
                                    }
                                }}
                                onDragOver={(e) => {
                                    e.preventDefault();
                                    setPdfDragActive(true);
                                }}
                                onDragLeave={(e) => {
                                    e.preventDefault();
                                    setPdfDragActive(false);
                                }}
                                onDrop={handleDropPdf}
                                className={`p-6 rounded-2xl border-2 border-dashed transition-all text-center space-y-4 ${
                                    pdfUpload.status === 'uploading' || pdfUpload.status === 'assembling'
                                        ? 'border-indigo-500/70 bg-indigo-950/20 cursor-default'
                                        : pdfDragActive
                                        ? 'border-brand-400 bg-brand-950/25 scale-[1.01] cursor-copy'
                                        : pdfUpload.status === 'done'
                                        ? 'border-emerald-500/50 bg-emerald-950/10 cursor-pointer'
                                        : pdfUpload.status === 'error' || errors.pdf_file
                                        ? 'border-rose-500/50 bg-rose-950/10 cursor-pointer'
                                        : existingPdfName
                                        ? 'border-indigo-500/40 bg-indigo-950/10 cursor-pointer'
                                        : 'border-slate-800 hover:border-indigo-500/40 bg-slate-950/40 hover:bg-slate-950/70 cursor-pointer'
                                }`}
                            >
                                <div
                                    className={`w-14 h-14 rounded-2xl flex items-center justify-center mx-auto shadow-md border ${
                                        pdfUpload.status === 'done'
                                            ? 'bg-emerald-500/20 text-emerald-400 border-emerald-500/30'
                                            : pdfUpload.status === 'error'
                                            ? 'bg-rose-500/20 text-rose-400 border-rose-500/30'
                                            : 'bg-indigo-500/20 text-indigo-400 border-indigo-500/30'
                                    }`}
                                >
                                    {pdfUpload.status === 'uploading' || pdfUpload.status === 'assembling' ? (
                                        <Loader2 size={28} className="animate-spin" />
                                    ) : pdfUpload.status === 'done' ? (
                                        <Check size={28} />
                                    ) : pdfUpload.status === 'error' ? (
                                        <AlertCircle size={28} />
                                    ) : (
                                        <FileText size={28} />
                                    )}
                                </div>

                                {(pdfUpload.status === 'uploading' || pdfUpload.status === 'assembling') && (
                                    <div className="max-w-md mx-auto space-y-2.5">
                                        <div className="flex items-center justify-between text-xs">
                                            <span className="font-bold text-indigo-300 truncate max-w-[70%]">
                                                {pdfUpload.filename}
                                            </span>
                                            <span className="font-mono text-white font-bold">
                                                {pdfUpload.progress}%
                                            </span>
                                        </div>
                                        <div className="w-full h-2.5 rounded-full bg-slate-800 overflow-hidden">
                                            <div
                                                className="h-full bg-gradient-to-r from-indigo-500 to-cyan-400 transition-all duration-200 rounded-full"
                                                style={{ width: `${pdfUpload.progress}%` }}
                                            />
                                        </div>
                                        <div className="flex items-center justify-between text-[11px] text-slate-400">
                                            <span>
                                                {pdfUpload.status === 'assembling'
                                                    ? 'در حال تجمیع و بررسی فایل روی سرور...'
                                                    : `${formatBytes(pdfUpload.uploadedBytes)} از ${formatBytes(pdfUpload.totalBytes)}`}
                                            </span>
                                            <button
                                                type="button"
                                                onClick={(e) => {
                                                    e.stopPropagation();
                                                    handleCancelPdf();
                                                }}
                                                className="text-rose-400 hover:text-rose-300 font-bold"
                                            >
                                                لغو آپلود
                                            </button>
                                        </div>
                                    </div>
                                )}

                                {pdfUpload.status === 'done' && (
                                    <div className="space-y-1.5">
                                        <p className="text-sm font-bold text-emerald-400 flex items-center justify-center gap-1.5">
                                            <Check size={16} />
                                            <span>آپلود کامل شد: {pdfUpload.filename}</span>
                                        </p>
                                        <p className="text-xs text-slate-400">
                                            حجم: {formatBytes(pdfUpload.totalBytes)} — برای جایگزینی کلیک کنید یا فایل دیگری بکشید
                                        </p>
                                        <button
                                            type="button"
                                            onClick={(e) => {
                                                e.stopPropagation();
                                                handleCancelPdf();
                                            }}
                                            className="mt-1 inline-flex items-center gap-1 px-3 py-1 rounded-xl bg-rose-500/15 hover:bg-rose-500/25 text-rose-300 text-xs font-semibold border border-rose-500/25"
                                        >
                                            <Trash2 size={13} />
                                            <span>حذف فایل آپلودشده</span>
                                        </button>
                                    </div>
                                )}

                                {pdfUpload.status === 'error' && (
                                    <div className="space-y-2">
                                        <p className="text-sm font-bold text-rose-400">{pdfUpload.error}</p>
                                        {pdfUpload.file && (
                                            <button
                                                type="button"
                                                onClick={(e) => {
                                                    e.stopPropagation();
                                                    startChunkedUpload(pdfUpload.file, 'pdf');
                                                }}
                                                className="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold"
                                            >
                                                <RotateCcw size={13} />
                                                <span>تلاش مجدد برای آپلود</span>
                                            </button>
                                        )}
                                    </div>
                                )}

                                {pdfUpload.status === 'idle' && existingPdfName && (
                                    <div className="space-y-1">
                                        <p className="text-sm font-bold text-white">فایل فعلی: {existingPdfName}</p>
                                        <p className="text-xs text-slate-400">
                                            برای جایگزینی با فایل جدید روی این کادر کلیک کنید یا فایل PDF را اینجا رها کنید.
                                        </p>
                                        {book?.pdf_url && (
                                            <div className="pt-2">
                                                <a
                                                    href={book.pdf_url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    onClick={(e) => e.stopPropagation()}
                                                    className="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-indigo-600/30 text-indigo-300 hover:bg-indigo-600/50 text-xs font-semibold"
                                                >
                                                    <Download size={13} />
                                                    <span>دانلود و بررسی فایل موجود</span>
                                                </a>
                                            </div>
                                        )}
                                    </div>
                                )}

                                {pdfUpload.status === 'idle' && !existingPdfName && (
                                    <div className="space-y-1">
                                        <p className="text-sm font-bold text-slate-200">
                                            برای انتخاب فایل PDF اینجا کلیک کنید یا فایل را بکشید و رها کنید
                                        </p>
                                        <p className="text-xs text-slate-500">
                                            فرمت مجاز: PDF | حداکثر اندازه مجاز: ۵۰MB | آپلود قطعه‌ای با قابلیت ادامه و لغو
                                        </p>
                                    </div>
                                )}
                            </div>
                            {errors.pdf_file && <p className="text-xs text-rose-400">{errors.pdf_file}</p>}
                        </div>

                        {/* Description */}
                        <div className="p-6 rounded-3xl bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 shadow-xl space-y-4">
                            <div className="flex items-center justify-between pb-4 border-b border-slate-800/80">
                                <div className="flex items-center gap-3">
                                    <div className="p-2 rounded-xl bg-teal-500/20 text-teal-400 border border-teal-500/30">
                                        <Sparkles size={20} />
                                    </div>
                                    <div>
                                        <h2 className="text-base font-bold text-white">توضیحات و معرفی کتاب</h2>
                                        <p className="text-xs text-slate-400">چکیده، سرفصل‌ها و توضیحات تکمیلی اثر را بنویسید</p>
                                    </div>
                                </div>
                                <span className="text-[11px] text-slate-500 font-mono">
                                    {formData.description ? formData.description.length : 0} کاراکتر
                                </span>
                            </div>

                            <div>
                                <textarea
                                    rows={8}
                                    value={formData.description}
                                    onChange={(e) => setField('description', e.target.value)}
                                    placeholder="توضیحات جامع درباره محتوای کتاب، سرفصل‌ها، مخاطبان هدف و پیش‌نیازهای مطالعه..."
                                    className="w-full p-4 rounded-2xl bg-slate-950/70 border border-slate-800 text-sm text-white placeholder:text-slate-500 focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition-all leading-relaxed"
                                />
                                {errors.description && <p className="text-xs text-rose-400 mt-1">{errors.description}</p>}
                            </div>
                        </div>
                    </div>

                    {/* Right Column */}
                    <div className="space-y-6">
                        {/* Cover Image Upload */}
                        <div className="p-6 rounded-3xl bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 shadow-xl space-y-4">
                            <div className="flex items-center justify-between pb-4 border-b border-slate-800/80">
                                <div className="flex items-center gap-3">
                                    <div className="p-2 rounded-xl bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                                        <Image size={20} />
                                    </div>
                                    <div>
                                        <h2 className="text-base font-bold text-white">تصویر جلد کتاب</h2>
                                        <p className="text-xs text-slate-400">نسبت استاندارد ۲:۳ (پرتره)</p>
                                    </div>
                                </div>
                            </div>

                            <input
                                ref={coverInputRef}
                                type="file"
                                accept="image/jpeg,image/png,image/webp,image/svg+xml"
                                onChange={(e) => {
                                    const file = e.target.files?.[0];
                                    if (file) handleCoverSelected(file);
                                }}
                                className="hidden"
                            />

                            <div className="space-y-3">
                                <div
                                    onClick={() => coverInputRef.current?.click()}
                                    onDragOver={(e) => {
                                        e.preventDefault();
                                        setCoverDragActive(true);
                                    }}
                                    onDragLeave={(e) => {
                                        e.preventDefault();
                                        setCoverDragActive(false);
                                    }}
                                    onDrop={handleDropCover}
                                    className={`relative aspect-[2/3] rounded-2xl overflow-hidden border-2 border-dashed transition-all cursor-pointer flex items-center justify-center group ${
                                        coverDragActive
                                            ? 'border-brand-400 bg-brand-950/30'
                                            : coverPreview
                                            ? 'border-emerald-500/40 bg-slate-950'
                                            : 'border-slate-800 hover:border-emerald-500/40 bg-slate-950/60'
                                    }`}
                                >
                                    {coverPreview ? (
                                        <>
                                            <img
                                                src={coverPreview}
                                                alt="پیش‌نمایش جلد"
                                                className="w-full h-full object-cover transition-transform group-hover:scale-105"
                                            />
                                            <div className="absolute inset-0 bg-slate-950/60 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center text-white gap-2 p-4 text-center">
                                                <Image size={24} />
                                                <span className="text-xs font-bold">برای تغییر تصویر کلیک کنید</span>
                                            </div>
                                        </>
                                    ) : (
                                        <div className="p-6 text-center space-y-2 text-slate-500">
                                            <div className="w-12 h-12 rounded-2xl bg-slate-900 border border-slate-800 flex items-center justify-center mx-auto text-slate-400">
                                                <Image size={24} />
                                            </div>
                                            <p className="text-xs font-bold text-slate-300">
                                                کلیک یا رها کردن تصویر جلد
                                            </p>
                                            <p className="text-[11px] text-slate-500">
                                                نسبت ۲:۳ (مثلاً ۴۰۰×۶۰۰ یا ۶۰۰×۹۰۰)
                                                <br />
                                                JPG, PNG, WebP تا حداکثر ۴MB
                                            </p>
                                        </div>
                                    )}

                                    {(coverUpload.status === 'uploading' || coverUpload.status === 'assembling') && (
                                        <div className="absolute inset-0 bg-slate-950/80 backdrop-blur-sm flex flex-col items-center justify-center gap-3 p-6 text-center">
                                            <Loader2 size={28} className="animate-spin text-emerald-400" />
                                            <span className="text-xs font-bold text-white">
                                                {coverUpload.status === 'assembling'
                                                    ? 'در حال ثبت تصویر...'
                                                    : `آپلود تصویر ${coverUpload.progress}%`}
                                            </span>
                                            <div className="w-full h-2 rounded-full bg-slate-800 overflow-hidden">
                                                <div
                                                    className="h-full bg-emerald-400 transition-all duration-200"
                                                    style={{ width: `${coverUpload.progress}%` }}
                                                />
                                            </div>
                                        </div>
                                    )}
                                </div>

                                {coverUpload.status === 'done' && (
                                    <p className="text-[11px] text-emerald-400 flex items-center gap-1 font-semibold">
                                        <Check size={13} />
                                        <span>تصویر جلد با موفقیت آپلود شد.</span>
                                    </p>
                                )}

                                {coverUpload.status === 'error' && (
                                    <div className="p-2.5 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-300 text-xs flex items-center justify-between gap-2">
                                        <span>{coverUpload.error}</span>
                                        {coverUpload.file && (
                                            <button
                                                type="button"
                                                onClick={() => startChunkedUpload(coverUpload.file, 'cover')}
                                                className="shrink-0 font-bold text-white hover:underline"
                                            >
                                                تلاش مجدد
                                            </button>
                                        )}
                                    </div>
                                )}

                                {coverPreview && (
                                    <button
                                        type="button"
                                        onClick={handleRemoveCover}
                                        className="w-full py-2 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 text-xs font-semibold transition-colors flex items-center justify-center gap-1.5 border border-rose-500/20"
                                    >
                                        <Trash2 size={14} />
                                        <span>حذف تصویر جلد</span>
                                    </button>
                                )}
                            </div>
                            {errors.cover_image && <p className="text-xs text-rose-400">{errors.cover_image}</p>}
                        </div>

                        {/* Publishing Status */}
                        <div className="p-6 rounded-3xl bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 shadow-xl space-y-4">
                            <div className="flex items-center justify-between pb-3 border-b border-slate-800/80">
                                <h3 className="text-sm font-bold text-white">وضعیت انتشار</h3>
                                <span
                                    className={`w-2 h-2 rounded-full ${
                                        formData.is_published ? 'bg-emerald-400 animate-pulse' : 'bg-amber-400'
                                    }`}
                                />
                            </div>

                            <label className="flex items-center justify-between p-3.5 rounded-2xl bg-slate-950/60 border border-slate-800 cursor-pointer hover:border-slate-700 transition-all">
                                <div className="space-y-0.5">
                                    <span className="text-xs font-bold text-white">انتشار عمومی</span>
                                    <p className="text-[11px] text-slate-400">نمایش در بخش کتابخانه و مقالات سایت</p>
                                </div>
                                <input
                                    type="checkbox"
                                    checked={formData.is_published}
                                    onChange={(e) => setField('is_published', e.target.checked)}
                                    className="rounded-lg border-slate-700 bg-slate-900 text-emerald-500 focus:ring-emerald-500 w-5 h-5 cursor-pointer"
                                />
                            </label>
                        </div>

                        {/* Meta Stats (Edit Mode) */}
                        {isEdit && book && (
                            <div className="p-6 rounded-3xl bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 shadow-xl space-y-4">
                                <h3 className="text-sm font-bold text-white pb-3 border-b border-slate-800/80">
                                    آمار و اطلاعات ثبت
                                </h3>

                                <div className="space-y-2.5 text-xs">
                                    <div className="flex items-center justify-between p-2.5 rounded-xl bg-slate-950/50 border border-slate-800">
                                        <span className="text-slate-400 flex items-center gap-1.5">
                                            <Download size={14} className="text-indigo-400" />
                                            مجموع دانلودها
                                        </span>
                                        <span className="font-bold text-indigo-300 font-mono">{book.download_count}</span>
                                    </div>

                                    <div className="flex items-center justify-between p-2.5 rounded-xl bg-slate-950/50 border border-slate-800">
                                        <span className="text-slate-400 flex items-center gap-1.5">
                                            <Eye size={14} className="text-sky-400" />
                                            مجموع بازدیدها
                                        </span>
                                        <span className="font-bold text-sky-300 font-mono">{book.view_count}</span>
                                    </div>

                                    <div className="flex items-center justify-between p-2.5 rounded-xl bg-slate-950/50 border border-slate-800 text-[11px]">
                                        <span className="text-slate-400">تاریخ ایجاد:</span>
                                        <span className="font-mono text-slate-300">{book.created_at || '—'}</span>
                                    </div>

                                    <div className="flex items-center justify-between p-2.5 rounded-xl bg-slate-950/50 border border-slate-800 text-[11px]">
                                        <span className="text-slate-400">آخرین تغییر:</span>
                                        <span className="font-mono text-slate-300">{book.updated_at || '—'}</span>
                                    </div>

                                    {book.is_published && (
                                        <div className="pt-2">
                                            <a
                                                href={`/books/${book.slug}`}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="w-full py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold transition-all flex items-center justify-center gap-2 border border-slate-700"
                                            >
                                                <ExternalLink size={14} />
                                                <span>مشاهده صفحه عمومی اثر</span>
                                            </a>
                                        </div>
                                    )}
                                </div>
                            </div>
                        )}
                    </div>
                </div>
            </form>

            {/* Quick Create Category Modal */}
            {categoryModalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm animate-in fade-in">
                    <div className="w-full max-w-md p-6 rounded-3xl bg-slate-900 border border-slate-800 shadow-2xl space-y-4">
                        <div className="flex items-center justify-between pb-3 border-b border-slate-800">
                            <div className="flex items-center gap-2.5">
                                <div className="p-2 rounded-xl bg-brand-500/20 text-brand-400">
                                    <FolderPlus size={18} />
                                </div>
                                <h3 className="text-base font-bold text-white">افزودن دسته‌بندی جدید</h3>
                            </div>
                            <button
                                type="button"
                                onClick={() => setCategoryModalOpen(false)}
                                className="p-1.5 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800"
                            >
                                <X size={18} />
                            </button>
                        </div>

                        {catError && (
                            <div className="p-3 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-300 text-xs">
                                {catError}
                            </div>
                        )}

                        <div className="space-y-3 text-xs">
                            <div>
                                <label className="block font-bold text-slate-300 mb-1">
                                    نام دسته‌بندی <span className="text-rose-400">*</span>
                                </label>
                                <input
                                    type="text"
                                    value={newCatName}
                                    onChange={(e) => setNewCatName(e.target.value)}
                                    placeholder="مثال: مهندسی نرم‌افزار، هوش مصنوعی..."
                                    className="w-full px-3.5 py-2.5 rounded-xl bg-slate-950/70 border border-slate-800 text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500/20"
                                />
                            </div>

                            <div>
                                <label className="block font-bold text-slate-300 mb-1">توضیحات (اختیاری)</label>
                                <textarea
                                    rows={3}
                                    value={newCatDesc}
                                    onChange={(e) => setNewCatDesc(e.target.value)}
                                    placeholder="توضیح کوتاه درباره این دسته‌بندی..."
                                    className="w-full px-3.5 py-2.5 rounded-xl bg-slate-950/70 border border-slate-800 text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500/20"
                                />
                            </div>
                        </div>

                        <div className="flex items-center gap-3 pt-2">
                            <button
                                type="button"
                                onClick={handleCreateCategory}
                                disabled={catLoading}
                                className="flex-1 py-2.5 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold transition-all disabled:opacity-50"
                            >
                                {catLoading ? 'در حال ثبت...' : 'افزودن دسته‌بندی'}
                            </button>
                            <button
                                type="button"
                                onClick={() => setCategoryModalOpen(false)}
                                className="flex-1 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition-all"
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
