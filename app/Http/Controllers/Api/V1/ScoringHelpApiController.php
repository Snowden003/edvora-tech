<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\ScoringRule;
use App\Services\ScoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScoringHelpApiController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        if (ScoringRule::count() === 0) {
            ScoreService::seedDefaultRules();
        }

        $rules = ScoringRule::active()->orderByDesc('default_score')->get();
        $user = $request->user();

        return $this->ok([
            'rules' => $rules,
            'positive_rules' => $rules->where('default_score', '>', 0)->values(),
            'negative_rules' => $rules->where('default_score', '<', 0)->values(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'avatar' => $user->publicAvatarUrl(),
                'total_score' => $user->totalScore(),
                'earned_points' => $user->earnedPoints(),
                'deducted_points' => $user->deductedPoints(),
                'rank' => $user->leaderboardRank(),
                'level' => $user->level()['level'],
                'level_title' => $user->level()['title'],
                'progress' => $user->level()['progress'],
                'next_threshold' => $user->level()['next_threshold'],
            ],
        ]);
    }
}
