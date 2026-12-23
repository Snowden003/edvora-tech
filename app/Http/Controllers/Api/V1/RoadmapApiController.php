<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\RoadmapStage;
use Illuminate\Http\JsonResponse;

class RoadmapApiController extends ApiController
{
    public function index(): JsonResponse
    {
        $stages = RoadmapStage::where('is_active', true)
            ->orderBy('order')
            ->get()
            ->map(fn ($stage) => [
                'id' => $stage->id,
                'stage_number' => $stage->stage_number,
                'title' => $stage->title,
                'description' => $stage->description,
                'icon' => $stage->icon,
                'image_url' => $stage->image_url
                    ? (str_starts_with($stage->image_url, ['http://', 'https://', '//']) ? $stage->image_url : asset('storage/' . ltrim($stage->image_url, '/')))
                    : null,
                'duration' => $stage->duration,
                'skills' => collect($stage->skills ?? [])->map(fn ($value, $key) => $value ?: $key)->values(),
                'order' => $stage->order,
            ]);

        return $this->ok(['stages' => $stages]);
    }
}
