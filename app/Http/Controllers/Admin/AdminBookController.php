<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AdminBookController extends Controller
{
    private const TEMP_UPLOAD_ROOT = 'book-uploads';

    private const MAX_PDF_BYTES = 52_428_800; // 50 MB

    private const MAX_COVER_BYTES = 4_194_304; // 4 MB

    private const CHUNK_MAX_KB = 2048; // 2 MB max per chunk (client sends 1 MB)

    private const ALLOWED_PDF_EXTENSIONS = ['pdf'];

    private const ALLOWED_COVER_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'svg'];

    private const ALLOWED_PDF_MIMES = [
        'application/pdf',
        'application/x-pdf',
    ];

    private const ALLOWED_COVER_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/svg+xml',
        'text/xml',
        'application/xml',
    ];

    /**
     * Display a listing of books and articles.
     */
    public function index(Request $request): Response
    {
        $query = Book::with('category');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($request->has('is_published') && $request->input('is_published') !== '') {
            $query->where('is_published', filter_var($request->input('is_published'), FILTER_VALIDATE_BOOLEAN));
        }

        $sortBy = $request->input('sort_by', 'created_at');
        $sortDir = $request->input('sort_dir', 'desc');
        $allowedSorts = ['title', 'author', 'created_at', 'download_count', 'view_count', 'is_published'];

        if (in_array($sortBy, $allowedSorts, true)) {
            $query->orderBy($sortBy, $sortDir === 'asc' ? 'asc' : 'desc');
        } else {
            $query->latest();
        }

        $books = $query->paginate(12)->withQueryString()->through(fn (Book $book) => [
            'id' => $book->id,
            'title' => $book->title,
            'slug' => $book->slug,
            'author' => $book->author ?? 'نامشخص',
            'description' => $book->description,
            'category_id' => $book->category_id,
            'category_name' => $book->category?->name ?? 'بدون دسته‌بندی',
            'cover_image' => $book->cover_image
                ? (Str::startsWith($book->cover_image, ['http://', 'https://']) ? $book->cover_image : Storage::url($book->cover_image))
                : null,
            'pdf_file' => $book->pdf_file ? Storage::url($book->pdf_file) : null,
            'is_published' => (bool) $book->is_published,
            'download_count' => (int) $book->download_count,
            'view_count' => (int) $book->view_count,
            'created_at' => $book->created_at?->format('Y-m-d H:i'),
            'updated_at' => $book->updated_at?->format('Y-m-d H:i'),
        ]);

        $summary = [
            'total' => Book::count(),
            'published' => Book::where('is_published', true)->count(),
            'draft' => Book::where('is_published', false)->count(),
            'total_downloads' => Book::sum('download_count'),
            'total_views' => Book::sum('view_count'),
            'categories_count' => Category::whereHas('books')->count(),
        ];

        $categories = Category::select('id', 'name', 'slug')->orderBy('name')->get();

        return Inertia::render('Admin/Books/Index', [
            'books' => $books,
            'summary' => $summary,
            'categories' => $categories,
            'filters' => $request->only(['search', 'category_id', 'is_published', 'sort_by', 'sort_dir']),
        ]);
    }

    /**
     * Show the form for creating a new book.
     */
    public function create(): Response
    {
        $categories = Category::select('id', 'name', 'slug')->orderBy('name')->get();

        return Inertia::render('Admin/Books/Form', [
            'book' => null,
            'categories' => $categories,
            'isEdit' => false,
            'uploadConfig' => [
                'chunkSize' => 1024 * 1024, // 1 MB per chunk
                'maxPdfSize' => self::MAX_PDF_BYTES,
                'maxCoverSize' => self::MAX_COVER_BYTES,
            ],
        ]);
    }

    /**
     * Receive a single file chunk, assemble on completion, and stage it for book creation/update.
     */
    public function uploadChunk(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'upload_id' => 'required|uuid',
            'type' => 'required|in:pdf,cover',
            'filename' => 'required|string|max:255',
            'chunk_index' => 'required|integer|min:0',
            'total_chunks' => 'required|integer|min:1|max:500',
            'total_size' => 'required|integer|min:1',
            'chunk' => 'required|file|max:' . self::CHUNK_MAX_KB,
        ]);

        $uploadId = $validated['upload_id'];
        $type = $validated['type'];
        $chunkIndex = (int) $validated['chunk_index'];
        $totalChunks = (int) $validated['total_chunks'];
        $totalSize = (int) $validated['total_size'];
        $originalName = basename($validated['filename']);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        $allowedExtensions = $type === 'pdf' ? self::ALLOWED_PDF_EXTENSIONS : self::ALLOWED_COVER_EXTENSIONS;
        $maxBytes = $type === 'pdf' ? self::MAX_PDF_BYTES : self::MAX_COVER_BYTES;

        if (!in_array($extension, $allowedExtensions, true)) {
            return response()->json([
                'message' => $type === 'pdf'
                    ? 'فرمت فایل نامعتبر است. فقط فایل PDF مجاز است.'
                    : 'فرمت تصویر نامعتبر است. فقط JPG، PNG، WebP یا SVG مجاز است.',
            ], 422);
        }

        if ($totalSize > $maxBytes) {
            $maxMb = (int) round($maxBytes / 1048576);
            return response()->json([
                'message' => "حجم فایل بیشتر از حد مجاز ({$maxMb} مگابایت) است.",
            ], 422);
        }

        if ($chunkIndex >= $totalChunks) {
            return response()->json([
                'message' => 'شماره قطعه آپلود نامعتبر است.',
            ], 422);
        }

        $tempDir = $this->uploadChunkDirectory($uploadId);
        File::ensureDirectoryExists($tempDir);

        $chunkFile = $request->file('chunk');
        $partPath = $tempDir . DIRECTORY_SEPARATOR . "part_{$chunkIndex}";
        $chunkFile->move($tempDir, "part_{$chunkIndex}");

        $metaPath = $tempDir . DIRECTORY_SEPARATOR . 'meta.json';
        File::put($metaPath, json_encode([
            'upload_id' => $uploadId,
            'type' => $type,
            'filename' => $originalName,
            'extension' => $extension,
            'total_chunks' => $totalChunks,
            'total_size' => $totalSize,
            'updated_at' => now()->toIso8601String(),
        ], JSON_UNESCAPED_UNICODE));

        // Verify whether all chunks have arrived.
        for ($i = 0; $i < $totalChunks; $i++) {
            if (!File::exists($tempDir . DIRECTORY_SEPARATOR . "part_{$i}")) {
                return response()->json([
                    'completed' => false,
                    'upload_id' => $uploadId,
                    'type' => $type,
                    'chunk_index' => $chunkIndex,
                    'total_chunks' => $totalChunks,
                ]);
            }
        }

        // All chunks received: assemble into a staged file.
        $readyDir = $this->uploadReadyDirectory();
        File::ensureDirectoryExists($readyDir);

        $stagedFilename = "{$uploadId}.{$extension}";
        $stagedPath = $readyDir . DIRECTORY_SEPARATOR . $stagedFilename;

        $out = fopen($stagedPath, 'wb');
        if ($out === false) {
            $this->cleanupTempUpload($uploadId);
            return response()->json([
                'message' => 'خطا در ایجاد فایل نهایی روی سرور.',
            ], 500);
        }

        try {
            $assembledSize = 0;
            for ($i = 0; $i < $totalChunks; $i++) {
                $currentPart = $tempDir . DIRECTORY_SEPARATOR . "part_{$i}";
                $in = fopen($currentPart, 'rb');
                if ($in === false) {
                    throw new \RuntimeException('Failed to read chunk part.');
                }
                while (!feof($in)) {
                    $buffer = fread($in, 8192);
                    if ($buffer === false) {
                        fclose($in);
                        throw new \RuntimeException('Failed while reading chunk stream.');
                    }
                    fwrite($out, $buffer);
                    $assembledSize += strlen($buffer);
                    if ($assembledSize > $maxBytes) {
                        fclose($in);
                        fclose($out);
                        File::delete($stagedPath);
                        $this->cleanupTempUpload($uploadId);
                        $maxMb = (int) round($maxBytes / 1048576);
                        return response()->json([
                            'message' => "حجم نهایی فایل بیشتر از حد مجاز ({$maxMb} مگابایت) است.",
                        ], 422);
                    }
                }
                fclose($in);
            }
        } catch (\Throwable $e) {
            if (is_resource($out)) {
                fclose($out);
            }
            File::delete($stagedPath);
            $this->cleanupTempUpload($uploadId);
            report($e);
            return response()->json([
                'message' => 'خطا در تجمیع قطعات فایل روی سرور.',
            ], 500);
        }

        fclose($out);

        // Validate real MIME type after assembly.
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($stagedPath) ?: '';
        $allowedMimes = $type === 'pdf' ? self::ALLOWED_PDF_MIMES : self::ALLOWED_COVER_MIMES;

        if (!in_array($detectedMime, $allowedMimes, true)) {
            File::delete($stagedPath);
            $this->cleanupTempUpload($uploadId);
            return response()->json([
                'message' => $type === 'pdf'
                    ? 'محتوای فایل آپلودشده یک سند PDF معتبر نیست.'
                    : 'محتوای فایل آپلودشده یک تصویر معتبر نیست.',
            ], 422);
        }

        // Write final staged metadata and remove raw chunks.
        File::put($readyDir . DIRECTORY_SEPARATOR . "{$uploadId}.json", json_encode([
            'upload_id' => $uploadId,
            'type' => $type,
            'filename' => $originalName,
            'extension' => $extension,
            'mime' => $detectedMime,
            'size' => $assembledSize,
            'staged_file' => $stagedFilename,
            'created_at' => now()->toIso8601String(),
        ], JSON_UNESCAPED_UNICODE));

        File::deleteDirectory($tempDir);

        return response()->json([
            'completed' => true,
            'upload_id' => $uploadId,
            'type' => $type,
            'filename' => $originalName,
            'size' => $assembledSize,
            'mime' => $detectedMime,
        ]);
    }

    /**
     * Cancel / remove a temporary chunked upload.
     */
    public function deleteUpload(string $uploadId): JsonResponse
    {
        if (!Str::isUuid($uploadId)) {
            return response()->json(['message' => 'شناسه آپلود نامعتبر است.'], 422);
        }

        $this->cleanupTempUpload($uploadId);

        return response()->json(['deleted' => true]);
    }

    /**
     * Store a newly created book.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:books,slug',
            'author' => 'nullable|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'description' => 'nullable|string',
            'is_published' => 'boolean',
            'cover_upload_id' => 'nullable|uuid',
            'pdf_upload_id' => 'nullable|uuid',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:4096',
            'pdf_file' => 'nullable|file|mimes:pdf|max:51200',
        ]);

        // Resolve PDF file (chunked upload or direct multipart fallback).
        $pdfPath = null;
        if (!empty($validated['pdf_upload_id'])) {
            $pdfPath = $this->finalizeStagedUpload($validated['pdf_upload_id'], 'pdf', 'books/pdfs');
        } elseif ($request->hasFile('pdf_file')) {
            $pdfPath = $request->file('pdf_file')->store('books/pdfs', 'public');
        }

        if (!$pdfPath) {
            throw ValidationException::withMessages([
                'pdf_file' => 'لطفاً فایل PDF کتاب را آپلود کنید.',
            ]);
        }

        // Resolve cover image (chunked upload or direct multipart fallback).
        $coverPath = null;
        if (!empty($validated['cover_upload_id'])) {
            $coverPath = $this->finalizeStagedUpload($validated['cover_upload_id'], 'cover', 'books/covers');
        } elseif ($request->hasFile('cover_image')) {
            $coverPath = $request->file('cover_image')->store('books/covers', 'public');
        }

        $book = Book::create([
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'author' => $validated['author'] ?? null,
            'category_id' => $validated['category_id'] ?? null,
            'description' => $validated['description'] ?? null,
            'is_published' => $request->boolean('is_published', true),
            'cover_image' => $coverPath,
            'pdf_file' => $pdfPath,
            'download_count' => 0,
            'view_count' => 0,
        ]);

        return redirect()
            ->route('admin.books.index')
            ->with('success', "کتاب «{$book->title}» با موفقیت افزوده شد.");
    }

    /**
     * Show the form for editing the specified book.
     */
    public function edit(Book $book): Response
    {
        $categories = Category::select('id', 'name', 'slug')->orderBy('name')->get();

        $bookData = [
            'id' => $book->id,
            'title' => $book->title,
            'slug' => $book->slug,
            'author' => $book->author,
            'category_id' => $book->category_id,
            'description' => $book->description,
            'is_published' => (bool) $book->is_published,
            'download_count' => (int) $book->download_count,
            'view_count' => (int) $book->view_count,
            'cover_url' => $book->cover_image
                ? (Str::startsWith($book->cover_image, ['http://', 'https://']) ? $book->cover_image : Storage::url($book->cover_image))
                : null,
            'pdf_url' => $book->pdf_file ? Storage::url($book->pdf_file) : null,
            'pdf_name' => $book->pdf_file ? basename($book->pdf_file) : null,
            'created_at' => $book->created_at?->format('Y-m-d H:i'),
            'updated_at' => $book->updated_at?->format('Y-m-d H:i'),
        ];

        return Inertia::render('Admin/Books/Form', [
            'book' => $bookData,
            'categories' => $categories,
            'isEdit' => true,
            'uploadConfig' => [
                'chunkSize' => 1024 * 1024, // 1 MB per chunk
                'maxPdfSize' => self::MAX_PDF_BYTES,
                'maxCoverSize' => self::MAX_COVER_BYTES,
            ],
        ]);
    }

    /**
     * Update the specified book.
     */
    public function update(Request $request, Book $book)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:books,slug,' . $book->id,
            'author' => 'nullable|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'description' => 'nullable|string',
            'is_published' => 'boolean',
            'remove_cover' => 'boolean',
            'cover_upload_id' => 'nullable|uuid',
            'pdf_upload_id' => 'nullable|uuid',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:4096',
            'pdf_file' => 'nullable|file|mimes:pdf|max:51200',
        ]);

        $updateData = [
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'author' => $validated['author'] ?? null,
            'category_id' => $validated['category_id'] ?? null,
            'description' => $validated['description'] ?? null,
            'is_published' => $request->boolean('is_published', $book->is_published),
        ];

        // Handle cover image replacement or removal.
        if (!empty($validated['cover_upload_id'])) {
            $newCover = $this->finalizeStagedUpload($validated['cover_upload_id'], 'cover', 'books/covers');
            if ($newCover) {
                $this->deletePublicFile($book->cover_image);
                $updateData['cover_image'] = $newCover;
            }
        } elseif ($request->hasFile('cover_image')) {
            $this->deletePublicFile($book->cover_image);
            $updateData['cover_image'] = $request->file('cover_image')->store('books/covers', 'public');
        } elseif ($request->boolean('remove_cover')) {
            $this->deletePublicFile($book->cover_image);
            $updateData['cover_image'] = null;
        }

        // Handle PDF replacement.
        if (!empty($validated['pdf_upload_id'])) {
            $newPdf = $this->finalizeStagedUpload($validated['pdf_upload_id'], 'pdf', 'books/pdfs');
            if ($newPdf) {
                $this->deletePublicFile($book->pdf_file);
                $updateData['pdf_file'] = $newPdf;
            }
        } elseif ($request->hasFile('pdf_file')) {
            $this->deletePublicFile($book->pdf_file);
            $updateData['pdf_file'] = $request->file('pdf_file')->store('books/pdfs', 'public');
        }

        $book->update($updateData);

        return redirect()
            ->route('admin.books.index')
            ->with('success', "اطلاعات کتاب «{$book->title}» با موفقیت به‌روزرسانی شد.");
    }

    /**
     * Remove the specified book.
     */
    public function destroy(Book $book)
    {
        $title = $book->title;

        $this->deletePublicFile($book->cover_image);
        $this->deletePublicFile($book->pdf_file);

        $book->delete();

        return redirect()->back()->with('success', "کتاب «{$title}» با موفقیت حذف شد.");
    }

    /**
     * Quick toggle book publish status.
     */
    public function togglePublish(Book $book)
    {
        $book->update([
            'is_published' => !$book->is_published,
        ]);

        $statusLabel = $book->is_published ? 'منتشر شد' : 'به حالت پیش‌نویس درآمد';

        return redirect()->back()->with('success', "وضعیت کتاب «{$book->title}» تغییر کرد: {$statusLabel}.");
    }

    /**
     * Handle bulk actions for books.
     */
    public function bulkAction(Request $request)
    {
        $request->validate([
            'action' => 'required|in:publish,unpublish,delete',
            'ids' => 'required|array',
            'ids.*' => 'exists:books,id',
        ]);

        $action = $request->input('action');
        $ids = $request->input('ids');

        switch ($action) {
            case 'publish':
                Book::whereIn('id', $ids)->update(['is_published' => true]);
                $msg = count($ids) . ' کتاب با موفقیت منتشر شدند.';
                break;

            case 'unpublish':
                Book::whereIn('id', $ids)->update(['is_published' => false]);
                $msg = count($ids) . ' کتاب به حالت پیش‌نویس تغییر یافتند.';
                break;

            case 'delete':
                $books = Book::whereIn('id', $ids)->get();
                foreach ($books as $book) {
                    $this->deletePublicFile($book->cover_image);
                    $this->deletePublicFile($book->pdf_file);
                    $book->delete();
                }
                $msg = count($ids) . ' کتاب با موفقیت حذف شدند.';
                break;
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Create category on-the-fly.
     */
    public function storeCategory(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
        ]);

        $slug = Str::slug($request->input('name'));
        if ($slug === '') {
            $slug = 'cat-' . Str::lower(Str::random(6));
        }
        $count = Category::where('slug', 'like', "{$slug}%")->count();
        if ($count > 0) {
            $slug = "{$slug}-" . ($count + 1);
        }

        $category = Category::create([
            'name' => $request->input('name'),
            'slug' => $slug,
            'description' => $request->input('description'),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'category' => $category,
            ]);
        }

        return redirect()->back()->with('success', "دسته‌بندی «{$category->name}» با موفقیت اضافه شد.");
    }

    private function uploadChunkDirectory(string $uploadId): string
    {
        return storage_path('app/' . self::TEMP_UPLOAD_ROOT . '/chunks/' . $uploadId);
    }

    private function uploadReadyDirectory(): string
    {
        return storage_path('app/' . self::TEMP_UPLOAD_ROOT . '/ready');
    }

    private function cleanupTempUpload(string $uploadId): void
    {
        $chunkDir = $this->uploadChunkDirectory($uploadId);
        if (File::isDirectory($chunkDir)) {
            File::deleteDirectory($chunkDir);
        }

        $readyDir = $this->uploadReadyDirectory();
        $metaPath = $readyDir . DIRECTORY_SEPARATOR . "{$uploadId}.json";
        if (File::exists($metaPath)) {
            $meta = json_decode(File::get($metaPath), true);
            if (!empty($meta['staged_file'])) {
                File::delete($readyDir . DIRECTORY_SEPARATOR . basename($meta['staged_file']));
            }
            File::delete($metaPath);
        }
    }

    private function finalizeStagedUpload(string $uploadId, string $expectedType, string $destinationDir): ?string
    {
        $readyDir = $this->uploadReadyDirectory();
        $metaPath = $readyDir . DIRECTORY_SEPARATOR . "{$uploadId}.json";

        if (!File::exists($metaPath)) {
            throw ValidationException::withMessages([
                $expectedType === 'pdf' ? 'pdf_file' : 'cover_image' =>
                    'فایل آپلودشده یافت نشد یا منقضی شده است. لطفاً دوباره آپلود کنید.',
            ]);
        }

        $meta = json_decode(File::get($metaPath), true);
        if (!is_array($meta) || ($meta['type'] ?? null) !== $expectedType || empty($meta['staged_file'])) {
            $this->cleanupTempUpload($uploadId);
            throw ValidationException::withMessages([
                $expectedType === 'pdf' ? 'pdf_file' : 'cover_image' => 'نوع فایل آپلودشده نامعتبر است.',
            ]);
        }

        $stagedPath = $readyDir . DIRECTORY_SEPARATOR . basename($meta['staged_file']);
        if (!File::exists($stagedPath)) {
            $this->cleanupTempUpload($uploadId);
            throw ValidationException::withMessages([
                $expectedType === 'pdf' ? 'pdf_file' : 'cover_image' =>
                    'فایل موقت روی سرور یافت نشد. لطفاً دوباره آپلود کنید.',
            ]);
        }

        $extension = strtolower($meta['extension'] ?? ($expectedType === 'pdf' ? 'pdf' : 'jpg'));
        $targetRelativePath = trim($destinationDir, '/') . '/' . Str::uuid()->toString() . '.' . $extension;

        $stream = fopen($stagedPath, 'rb');
        if ($stream === false) {
            throw ValidationException::withMessages([
                $expectedType === 'pdf' ? 'pdf_file' : 'cover_image' => 'خطا در خواندن فایل آپلودشده.',
            ]);
        }

        try {
            Storage::disk('public')->put($targetRelativePath, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
            $this->cleanupTempUpload($uploadId);
        }

        return $targetRelativePath;
    }

    private function deletePublicFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
