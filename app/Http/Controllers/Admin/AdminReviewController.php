<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Review;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminReviewController extends Controller
{
    /**
     * Display the reviews moderation page.
     */
    public function index(Request $request): Response
    {
        $query = Review::with(['user:id,name,email', 'course:id,title']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('comment', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"))
                    ->orWhereHas('course', fn ($c) => $c->where('title', 'like', "%{$search}%"));
            });
        }

        if ($courseId = $request->input('course_id')) {
            $query->where('course_id', $courseId);
        }

        if ($rating = $request->input('rating')) {
            if (is_numeric($rating) && $rating >= 1 && $rating <= 5) {
                $query->where('rating', (int) $rating);
            }
        }

        if ($request->input('approval') === 'approved') {
            $query->where('is_approved', true);
        } elseif ($request->input('approval') === 'pending') {
            $query->where('is_approved', false);
        }

        $reviews = $query->latest()->paginate(15)->withQueryString()->through(fn (Review $review) => [
            'id' => $review->id,
            'student_name' => $review->user?->name ?? 'کاربر حذف شده',
            'student_email' => $review->user?->email,
            'course_id' => $review->course_id,
            'course_title' => $review->course?->title ?? 'دوره حذف شده',
            'rating' => (int) $review->rating,
            'comment' => $review->comment,
            'is_approved' => (bool) $review->is_approved,
            'likes_count' => (int) $review->likes_count,
            'dislikes_count' => (int) $review->dislikes_count,
            'created_at' => $review->created_at?->format('Y-m-d H:i'),
        ]);

        return Inertia::render('Admin/Communications/Reviews', [
            'reviews' => $reviews,
            'courses' => Course::select('id', 'title')->orderBy('title')->get(),
            'summary' => [
                'total' => Review::count(),
                'approved' => Review::where('is_approved', true)->count(),
                'pending' => Review::where('is_approved', false)->count(),
                'average_rating' => round((float) Review::avg('rating'), 1),
            ],
            'filters' => $request->only(['search', 'course_id', 'rating', 'approval']),
        ]);
    }

    /**
     * Approve or unapprove a review.
     */
    public function toggleApproval(Review $review)
    {
        $review->update(['is_approved' => ! $review->is_approved]);

        return back()->with('success', $review->is_approved
            ? 'نظر تأیید شد و در صفحه اصلی قابل نمایش است.'
            : 'نظر از حالت تأیید خارج شد.');
    }

    /**
     * Delete a review and recalculate the course rating.
     */
    public function destroy(Review $review)
    {
        $course = $review->course;
        $review->delete();

        if ($course) {
            $course->update([
                'rating' => round((float) Review::where('course_id', $course->id)->avg('rating'), 1),
                'total_reviews' => Review::where('course_id', $course->id)->count(),
            ]);
        }

        return back()->with('success', 'نظر حذف و میانگین امتیاز دوره بازمحاسبه شد.');
    }
}
