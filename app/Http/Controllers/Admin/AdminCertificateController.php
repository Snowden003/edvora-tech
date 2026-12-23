<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AdminCertificateController extends Controller
{
    /**
     * Display the certificates management page.
     */
    public function index(Request $request): Response
    {
        $query = Certificate::with(['user:id,name,email', 'course:id,title']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('certificate_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            });
        }

        if ($courseId = $request->input('course_id')) {
            $query->where('course_id', $courseId);
        }

        $certificates = $query->latest('issued_at')->paginate(15)->withQueryString()->through(fn (Certificate $certificate) => [
            'id' => $certificate->id,
            'certificate_number' => $certificate->certificate_number,
            'title' => $certificate->title,
            'student_name' => $certificate->user?->name ?? 'کاربر حذف شده',
            'student_email' => $certificate->user?->email,
            'course_id' => $certificate->course_id,
            'course_title' => $certificate->course?->title ?? 'دوره حذف شده',
            'issued_at' => $certificate->issued_at?->format('Y-m-d') ?? $certificate->created_at?->format('Y-m-d'),
            'created_at' => $certificate->created_at?->format('Y-m-d H:i'),
        ]);

        $summary = [
            'total' => Certificate::count(),
            'this_month' => Certificate::where('issued_at', '>=', now()->startOfMonth())->count(),
            'students' => Certificate::distinct('user_id')->count('user_id'),
            'courses' => Certificate::distinct('course_id')->count('course_id'),
        ];

        return Inertia::render('Admin/Resources/Certificates', [
            'certificates' => $certificates,
            'students' => User::where('role', 'student')->select('id', 'name', 'email')->orderBy('name')->get(),
            'courses' => Course::select('id', 'title')->orderBy('title')->get(),
            'summary' => $summary,
            'filters' => $request->only(['search', 'course_id']),
        ]);
    }

    /**
     * Issue a certificate manually for a student.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'course_id' => 'required|exists:courses,id',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:2000',
            'issued_at' => 'nullable|date',
        ]);

        $duplicate = Certificate::where('user_id', $validated['user_id'])
            ->where('course_id', $validated['course_id'])
            ->exists();

        if ($duplicate) {
            return back()->with('error', 'برای این دانشجو قبلاً گواهینامه‌ی این دوره صادر شده است.');
        }

        $course = Course::findOrFail($validated['course_id']);
        $student = User::findOrFail($validated['user_id']);

        $certificate = Certificate::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'certificate_number' => $this->generateCertificateNumber(),
            'title' => ($validated['title'] ?? null) ?: "گواهینامه تکمیل دوره «{$course->title}»",
            'description' => $validated['description'] ?? null,
            'issued_at' => $validated['issued_at'] ?? now(),
        ]);

        return back()->with('success', "گواهینامه {$certificate->certificate_number} برای «{$student->name}» صادر شد.");
    }

    /**
     * Delete a certificate.
     */
    public function destroy(Certificate $certificate)
    {
        $number = $certificate->certificate_number;
        $certificate->delete();

        return back()->with('success', "گواهینامه {$number} حذف شد.");
    }

    /**
     * Generate a unique certificate number.
     */
    private function generateCertificateNumber(): string
    {
        do {
            $number = 'EDV-'.now()->format('Y').'-'.strtoupper(Str::random(6));
        } while (Certificate::where('certificate_number', $number)->exists());

        return $number;
    }
}
