<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Course;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WishlistApiController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $items = Wishlist::with('course.category')
            ->where('user_id', $request->user()->id)
            ->latest()->paginate(min(max((int) $request->get('per_page', 15), 1), 100));

        return response()->json([
            'success' => true, 'message' => 'OK',
            'data' => $items->getCollection()->map(fn (Wishlist $w) => $w->course ? [
                'id' => $w->course->id, 'title' => $w->course->title, 'slug' => $w->course->slug,
                'thumbnail_url' => $w->course->thumbnail ? (str_starts_with($w->course->thumbnail, 'http') ? $w->course->thumbnail : asset('storage/' . ltrim($w->course->thumbnail, '/'))) : null,
                'level' => $w->course->level, 'status' => $w->course->status,
                'rating' => (float) $w->course->rating, 'enrolled_count' => (int) $w->course->enrolled_count,
            ] : null)->filter()->values(),
            'links' => $items->linkCollection()->toArray(),
            'meta' => ['current_page' => $items->currentPage(), 'last_page' => $items->lastPage(),
                       'per_page' => $items->perPage(), 'total' => $items->total()],
        ]);
    }

    public function toggle(Request $request, int $courseId): JsonResponse
    {
        $course = Course::find($courseId);

        if (! $course || $course->status === 'draft') {
            return $this->fail('Course not found.', 404);
        }

        $existing = Wishlist::where('user_id', $request->user()->id)->where('course_id', $course->id)->first();

        if ($existing) {
            $existing->delete();
            return $this->ok(['course_id' => $course->id, 'wishlisted' => false], 'Course removed from wishlist.');
        }

        Wishlist::create(['user_id' => $request->user()->id, 'course_id' => $course->id]);

        return $this->ok(['course_id' => $course->id, 'wishlisted' => true], 'Course added to wishlist!');
    }
}
