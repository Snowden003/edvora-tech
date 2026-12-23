<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Point;
use App\Models\ScoringRule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminScoringRuleController extends Controller
{
    private const TYPES = ['attendance', 'assignment', 'participation', 'manual'];

    /**
     * Display the scoring rules management page.
     */
    public function index(): Response
    {
        // How often each rule type has been used in point transactions.
        $usage = Point::selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $rules = ScoringRule::orderBy('default_score', 'desc')->orderBy('label')->get()->map(fn (ScoringRule $rule) => [
            'id' => $rule->id,
            'action_name' => $rule->action_name,
            'label' => $rule->label,
            'default_score' => (int) $rule->default_score,
            'type' => $rule->type,
            'description' => $rule->description,
            'is_active' => (bool) $rule->is_active,
            'usage_count' => (int) ($usage[$rule->action_name] ?? $usage[$rule->type] ?? 0),
            'created_at' => $rule->created_at?->format('Y-m-d'),
        ]);

        return Inertia::render('Admin/Resources/ScoringRules', [
            'rules' => $rules,
            'types' => self::TYPES,
            'summary' => [
                'total' => $rules->count(),
                'active' => $rules->where('is_active', true)->count(),
                'positive' => $rules->where('default_score', '>', 0)->count(),
                'negative' => $rules->where('default_score', '<', 0)->count(),
            ],
        ]);
    }

    /**
     * Store a new scoring rule.
     */
    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());

        $validated['is_active'] = $request->boolean('is_active', true);

        ScoringRule::create($validated);

        return back()->with('success', 'قانون امتیازدهی جدید با موفقیت ایجاد شد.');
    }

    /**
     * Update an existing scoring rule.
     */
    public function update(Request $request, ScoringRule $scoringRule)
    {
        $validated = $request->validate($this->rules($scoringRule));

        $validated['is_active'] = $request->boolean('is_active', $scoringRule->is_active);

        $scoringRule->update($validated);

        return back()->with('success', "قانون «{$scoringRule->label}» به‌روزرسانی شد.");
    }

    /**
     * Toggle a scoring rule on or off.
     */
    public function toggleActive(ScoringRule $scoringRule)
    {
        $scoringRule->update(['is_active' => ! $scoringRule->is_active]);

        return back()->with('success', $scoringRule->is_active
            ? "قانون «{$scoringRule->label}» فعال شد."
            : "قانون «{$scoringRule->label}» غیرفعال شد.");
    }

    /**
     * Delete a scoring rule.
     */
    public function destroy(ScoringRule $scoringRule)
    {
        $label = $scoringRule->label;
        $scoringRule->delete();

        return back()->with('success', "قانون «{$label}» حذف شد.");
    }

    /**
     * Validation rules shared by store/update.
     */
    private function rules(?ScoringRule $rule = null): array
    {
        return [
            'action_name' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z0-9_]+$/',
                Rule::unique('scoring_rules', 'action_name')->ignore($rule?->id),
            ],
            'label' => 'required|string|max:255',
            'default_score' => 'required|integer|between:-1000,1000',
            'type' => 'required|in:'.implode(',', self::TYPES),
            'description' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
        ];
    }
}
