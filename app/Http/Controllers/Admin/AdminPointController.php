<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Point;
use App\Models\ScoringRule;
use App\Models\User;
use App\Services\ScoreService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminPointController extends Controller
{
    /**
     * Display the user points management page.
     */
    public function index(Request $request): Response
    {
        $query = Point::with(['user:id,name,email', 'course:id,title', 'creator:id,name']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('reason', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            });
        }

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        if ($courseId = $request->input('course_id')) {
            $query->where('course_id', $courseId);
        }

        if ($request->input('direction') === 'earned') {
            $query->where('amount', '>', 0);
        } elseif ($request->input('direction') === 'deducted') {
            $query->where('amount', '<', 0);
        }

        $points = $query->latest()->paginate(20)->withQueryString()->through(fn (Point $point) => [
            'id' => $point->id,
            'student_id' => $point->user_id,
            'student_name' => $point->user?->name ?? 'کاربر حذف شده',
            'student_email' => $point->user?->email,
            'course_id' => $point->course_id,
            'course_title' => $point->course?->title,
            'amount' => (int) $point->amount,
            'reason' => $point->reason,
            'type' => $point->type,
            'created_by' => $point->creator?->name,
            'created_at' => $point->created_at?->format('Y-m-d H:i'),
        ]);

        $summary = [
            'total_awarded' => (int) Point::where('amount', '>', 0)->sum('amount'),
            'total_deducted' => (int) abs(Point::where('amount', '<', 0)->sum('amount')),
            'transactions' => Point::count(),
            'students' => Point::distinct('user_id')->count('user_id'),
            'this_month' => (int) Point::where('created_at', '>=', now()->startOfMonth())->sum('amount'),
        ];

        return Inertia::render('Admin/Resources/Points', [
            'points' => $points,
            'students' => User::where('role', 'student')->select('id', 'name', 'email')->orderBy('name')->get(),
            'courses' => Course::select('id', 'title')->orderBy('title')->get(),
            'rules' => ScoringRule::active()->orderBy('label')->get(['action_name', 'label', 'default_score', 'type']),
            'types' => Point::select('type')->distinct()->orderBy('type')->pluck('type'),
            'summary' => $summary,
            'filters' => $request->only(['search', 'type', 'course_id', 'direction']),
        ]);
    }

    /**
     * Manually adjust a student's points.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'course_id' => 'nullable|exists:courses,id',
            'amount' => 'required|integer|not_in:0',
            'type' => 'required|string|max:100',
            'reason' => 'nullable|string|max:500',
        ]);

        $student = User::findOrFail($validated['user_id']);

        ScoreService::adjust(
            user: $student,
            amount: (int) $validated['amount'],
            type: $validated['type'],
            reason: $validated['reason'] ?? null,
            courseId: $validated['course_id'] ?? null,
            createdBy: $request->user(),
        );

        $sign = $validated['amount'] > 0 ? '+' : '';

        return back()->with('success', "{$sign}{$validated['amount']} امتیاز برای «{$student->name}» ثبت شد.");
    }

    /**
     * Delete a point transaction (student XP is recalculated automatically).
     */
    public function destroy(Point $point)
    {
        $studentName = $point->user?->name ?? 'دانشجو';
        $point->delete();

        return back()->with('success', "تراکنش امتیاز «{$studentName}» حذف و امتیاز کل بازمحاسبه شد.");
    }
}
