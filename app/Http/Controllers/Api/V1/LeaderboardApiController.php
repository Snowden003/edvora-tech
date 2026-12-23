<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Course;
use App\Models\Point;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaderboardApiController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $now = now();
        $courseId = $request->input('course_id');
        $range = $request->input('range', 'monthly');

        $from = null;
        $to = null;
        $rangeLabel = 'All Time';

        if ($range === 'weekly') {
            $from = $now->copy()->startOfWeek();
            $to = $now->copy()->endOfWeek();
            $rangeLabel = 'This Week';
        } elseif ($range === 'monthly') {
            $from = $now->copy()->startOfMonth();
            $to = $now->copy()->endOfMonth();
            $rangeLabel = $now->format('F');
        }

        $courses = Course::orderBy('title')->get(['id', 'title']);

        $buildQuery = function () use ($courseId, $from, $to) {
            $query = Point::query()
                ->selectRaw('user_id, SUM(amount) as xp')
                ->with('user')
                ->groupBy('user_id');

            if ($courseId) {
                $query->where('course_id', $courseId);
            }
            if ($from && $to) {
                $query->whereBetween('created_at', [$from, $to]);
            }

            return $query->orderByDesc('xp');
        };

        $entries = $buildQuery()->take(20)->get()->values()->map(function ($entry, $index) use ($user) {
            return [
                'rank' => $index + 1,
                'user_id' => $entry->user_id,
                'name' => $entry->user?->name ?? 'Student',
                'avatar' => $entry->user && method_exists($entry->user, 'publicAvatarUrl') ? $entry->user->publicAvatarUrl() : null,
                'department' => $entry->user?->department,
                'xp' => (int) $entry->xp,
                'is_me' => $entry->user_id === $user->id,
            ];
        });

        $top3 = $entries->take(3)->values();
        $rest = $entries->slice(3)->values();

        if ($top3->isEmpty()) {
            $allTimeTop = Point::query()
                ->selectRaw('user_id, SUM(amount) as xp')
                ->with('user')
                ->groupBy('user_id')
                ->orderByDesc('xp')
                ->take(3)
                ->get()
                ->values()
                ->map(function ($entry, $index) use ($user) {
                    return [
                        'rank' => $index + 1,
                        'user_id' => $entry->user_id,
                        'name' => $entry->user?->name ?? 'Student',
                        'avatar' => $entry->user && method_exists($entry->user, 'publicAvatarUrl') ? $entry->user->publicAvatarUrl() : null,
                        'department' => $entry->user?->department,
                        'xp' => (int) $entry->xp,
                        'is_me' => $entry->user_id === $user->id,
                    ];
                });

            if ($allTimeTop->isNotEmpty()) {
                $top3 = $allTimeTop;
                $rest = collect();
                $entries = $allTimeTop;
            }
        }

        $myScore = (int) Point::where('user_id', $user->id)
            ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
            ->when($from && $to, fn ($q) => $q->whereBetween('created_at', [$from, $to]))
            ->sum('amount');

        $myRank = null;
        if ($myScore > 0) {
            $higherUsers = \Illuminate\Support\Facades\DB::table('points')
                ->selectRaw('user_id, SUM(amount) as total')
                ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
                ->when($from && $to, fn ($q) => $q->whereBetween('created_at', [$from, $to]))
                ->groupBy('user_id')
                ->having('total', '>', $myScore)
                ->get()
                ->count();
            $myRank = $higherUsers + 1;
        }

        return $this->ok([
            'entries' => $entries,
            'top3' => $top3,
            'rest' => $rest,
            'courses' => $courses,
            'filters' => [
                'range' => $range,
                'range_label' => $rangeLabel,
                'course_id' => $courseId,
                'year' => $now->year,
            ],
            'me' => [
                'rank' => $myRank,
                'xp' => $myScore,
            ],
        ]);
    }
}
