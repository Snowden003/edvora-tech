<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RoadmapStage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminRoadmapController extends Controller
{
    /**
     * Display the roadmap stages management page.
     */
    public function index(): Response
    {
        $stages = RoadmapStage::orderBy('order')->orderBy('id')->get()->map(fn (RoadmapStage $stage) => [
            'id' => $stage->id,
            'stage_number' => $stage->stage_number,
            'title' => $stage->title,
            'description' => $stage->description,
            'icon' => $stage->icon,
            'image_url' => $stage->image_url,
            'duration' => $stage->duration,
            'skills' => $stage->skills ?? [],
            'order' => (int) $stage->order,
            'is_active' => (bool) $stage->is_active,
            'created_at' => $stage->created_at?->format('Y-m-d'),
        ]);

        return Inertia::render('Admin/Resources/Roadmap', [
            'stages' => $stages,
            'summary' => [
                'total' => $stages->count(),
                'active' => $stages->where('is_active', true)->count(),
                'inactive' => $stages->where('is_active', false)->count(),
            ],
        ]);
    }

    /**
     * Store a new roadmap stage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());

        $validated['skills'] = $this->normalizeSkills($validated['skills'] ?? []);
        $validated['order'] = $validated['order'] ?? ((int) RoadmapStage::max('order') + 1);
        $validated['is_active'] = $request->boolean('is_active', true);

        RoadmapStage::create($validated);

        return back()->with('success', 'مرحله جدید نقشه راه با موفقیت ایجاد شد.');
    }

    /**
     * Update an existing roadmap stage.
     */
    public function update(Request $request, RoadmapStage $stage)
    {
        $validated = $request->validate($this->rules());

        $validated['skills'] = $this->normalizeSkills($validated['skills'] ?? []);
        $validated['order'] = $validated['order'] ?? $stage->order;
        $validated['is_active'] = $request->boolean('is_active', $stage->is_active);

        $stage->update($validated);

        return back()->with('success', "مرحله «{$stage->title}» به‌روزرسانی شد.");
    }

    /**
     * Toggle the stage visibility on the public roadmap.
     */
    public function toggleActive(RoadmapStage $stage)
    {
        $stage->update(['is_active' => ! $stage->is_active]);

        return back()->with('success', $stage->is_active
            ? "مرحله «{$stage->title}» در نقشه راه نمایش داده می‌شود."
            : "مرحله «{$stage->title}» از نقشه راه پنهان شد.");
    }

    /**
     * Delete a roadmap stage.
     */
    public function destroy(RoadmapStage $stage)
    {
        $title = $stage->title;
        $stage->delete();

        return back()->with('success', "مرحله «{$title}» حذف شد.");
    }

    /**
     * Validation rules shared by store/update.
     */
    private function rules(): array
    {
        return [
            'stage_number' => 'required|string|max:50',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'icon' => 'nullable|string|max:100',
            'image_url' => 'nullable|string|max:2048',
            'duration' => 'nullable|string|max:100',
            'skills' => 'nullable|array',
            'skills.*' => 'string|max:100',
            'order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Clean the skills list before saving.
     */
    private function normalizeSkills(array $skills): array
    {
        return array_values(array_filter(array_map(
            fn ($skill) => trim((string) $skill),
            $skills
        )));
    }
}
