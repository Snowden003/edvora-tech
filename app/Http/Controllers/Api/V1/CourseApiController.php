<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseApiController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Course::with(['category', 'teacher'])->where('status', '!=', 'draft');
        $filter = $request->get('filter', 'all');

        if ($filter === 'vip') {
            $query->where('is_featured', true);
        } elseif ($filter === 'upcoming') {
            $query->where(function ($q) {
                $q->where('start_date', '>=', now()->startOfDay())
                    ->orWhere(fn ($s) => $s->whereNull('started_at')->where('status', 'published')
                        ->where(fn ($d) => $d->whereNull('end_date')->orWhere('end_date', '>=', now()->startOfDay())));
            });
        } elseif ($filter === 'finished') {
            $query->where(fn ($q) => $q->where(fn ($s) => $s->whereNotNull('end_date')->where('end_date', '<', now()->startOfDay()))
                ->orWhereIn('status', ['archived', 'completed']));
        } elseif ($filter === 'popular') {
            $query->orderByDesc('enrolled_count');
        }

        if ($search = $request->get('search')) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%"));
        }
        if ($slug = $request->get('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $slug));
        }
        if ($level = $request->get('level')) {
            $query->where('level', $level);
        }
        if ($filter !== 'popular') {
            match ($request->get('sort', 'newest')) {
                'popular' => $query->orderByDesc('enrolled_count'),
                'rating' => $query->orderByDesc('rating'),
                default => $query->latest(),
            };
        }

        $courses = $query->paginate(min(max((int) $request->get('per_page', 15), 1), 100));
        $userId = $request->user()?->id;
        $enrolledIds = $userId ? Enrollment::where('user_id', $userId)->pluck('course_id')->all() : [];
        $wishlistedIds = $userId ? Wishlist::where('user_id', $userId)->pluck('course_id')->all() : [];

        return response()->json([
            'success' => true, 'message' => 'OK',
            'data' => $courses->getCollection()->map(fn (Course $c) => $this->payload($c, $enrolledIds, $wishlistedIds))->values(),
            'links' => $courses->linkCollection()->toArray(),
            'meta' => ['current_page' => $courses->currentPage(), 'last_page' => $courses->lastPage(),
                       'per_page' => $courses->perPage(), 'total' => $courses->total()],
        ]);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $course = Course::with(['category', 'teacher', 'lessons'])
            ->where('slug', $slug)->where('status', '!=', 'draft')->first();

        if (! $course) {
            return $this->fail('Course not found.', 404);
        }

        $userId = $request->user()?->id;
        $enrolled = $userId && Enrollment::where('user_id', $userId)->where('course_id', $course->id)->exists();
        $wishlisted = $userId && Wishlist::where('user_id', $userId)->where('course_id', $course->id)->exists();

        return $this->ok([
            ...$this->payload($course, $enrolled ? [$course->id] : [], $wishlisted ? [$course->id] : []),
            'is_enrollment_closed' => $course->isEnrollmentClosed(),
            'is_full' => $course->isFull(),
            'lessons' => $course->lessons->map(fn ($l) => [
                'id' => $l->id, 'title' => $l->title, 'description' => $l->description,
                'content' => $l->content, 'video_url' => $l->video_url,
                'duration_minutes' => $l->duration_minutes, 'order' => $l->order, 'is_free' => (bool) $l->is_free,
            ])->values(),
        ]);
    }

    public function categories(): JsonResponse
    {
        $categories = Category::withCount(['courses' => fn ($q) => $q->where('status', '!=', 'draft')])
            ->orderBy('name')->get()->map(fn (Category $c) => [
                'id' => $c->id, 'name' => $c->name, 'slug' => $c->slug,
                'description' => $c->description, 'icon' => $c->icon, 'courses_count' => (int) $c->courses_count,
            ]);

        return $this->ok($categories);
    }

    private function payload(Course $course, array $enrolledIds = [], array $wishlistedIds = []): array
    {
        $thumb = $course->thumbnail ? (str_starts_with($course->thumbnail, 'http') ? $course->thumbnail : asset('storage/' . ltrim($course->thumbnail, '/'))) : null;

        return [
            'id' => $course->id, 'title' => $course->title, 'slug' => $course->slug,
            'description' => $course->description, 'thumbnail_url' => $thumb,
            'level' => $course->level, 'duration_hours' => $course->duration_hours,
            'status' => $course->status, 'is_featured' => (bool) $course->is_featured,
            'enrolled_count' => (int) $course->enrolled_count, 'rating' => (float) $course->rating,
            'total_reviews' => (int) $course->total_reviews,
            'start_date' => $course->start_date?->toDateString(), 'end_date' => $course->end_date?->toDateString(),
            'category' => $course->relationLoaded('category') && $course->category ? [
                'id' => $course->category->id, 'name' => $course->category->name, 'slug' => $course->category->slug] : null,
            'teacher' => $course->relationLoaded('teacher') && $course->teacher ? [
                'id' => $course->teacher->id, 'name' => $course->teacher->name,
                'avatar_url' => method_exists($course->teacher, 'publicAvatarUrl') ? $course->teacher->publicAvatarUrl() : null] : null,
            'is_enrolled' => in_array($course->id, $enrolledIds, true),
            'is_wishlisted' => in_array($course->id, $wishlistedIds, true),
        ];
    }
}
