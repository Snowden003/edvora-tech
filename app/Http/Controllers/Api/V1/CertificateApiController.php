<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Certificate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CertificateApiController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $certificates = Certificate::with('course.category')
            ->where('user_id', $user->id)
            ->latest('issued_at')
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'title' => $c->title,
                'certificate_number' => $c->certificate_number ?? ('EDV-' . str_pad((string) $c->id, 6, '0', STR_PAD_LEFT)),
                'issued_at' => $c->issued_at ? $c->issued_at->format('F d, Y') : $c->created_at->format('F d, Y'),
                'issued_at_iso' => ($c->issued_at ?? $c->created_at)?->toISOString(),
                'course_title' => $c->course?->title ?? 'Certificate of Completion',
                'category' => $c->course?->category?->name ?? 'General',
                'image_url' => $c->image_path ? asset('storage/' . ltrim($c->image_path, '/')) : null,
                'file_url' => $c->file_path ? asset('storage/' . ltrim($c->file_path, '/')) : null,
            ])
            ->values();

        $completedEnrollments = collect();
        if ($certificates->isEmpty()) {
            $completedEnrollments = $user->enrollments()
                ->with(['course.category'])
                ->where(function ($q) {
                    $q->where('status', 'completed')->orWhere('progress_percentage', 100);
                })
                ->latest()
                ->get()
                ->map(fn ($e) => [
                    'id' => $e->id,
                    'course_title' => $e->course?->title,
                    'category' => $e->course?->category?->name ?? 'General',
                    'completed_at' => $e->updated_at ? $e->updated_at->format('F d, Y') : now()->format('F d, Y'),
                ])
                ->values();
        }

        return $this->ok([
            'certificates' => $certificates,
            'completed_enrollments' => $completedEnrollments,
            'stats' => [
                'total' => $certificates->count() + $completedEnrollments->count(),
                'official' => $certificates->count(),
                'completed_courses' => $completedEnrollments->count(),
            ],
        ]);
    }
}
