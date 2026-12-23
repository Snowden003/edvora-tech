<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class TeacherController extends Controller
{
    public function index()
    {
        $teachers = $this->teacherDirectoryQuery()
            ->get()
            ->map(fn (User $teacher) => $this->decorateTeacher($teacher));

        $teachingSections = $teachers
            ->flatMap(fn (User $teacher) => $teacher->teaching_sections)
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return view('teachers.index', compact('teachers', 'teachingSections'));
    }

    public function show($id)
    {
        $teacher = $this->teacherDirectoryQuery()
            ->whereKey($id)
            ->firstOrFail();

        $teacher = $this->decorateTeacher($teacher);

        return view('teachers.show', compact('teacher'));
    }

    private function teacherDirectoryQuery(): Builder
    {
        return User::query()
            ->where('role', 'teacher')
            ->where('status', 'active')
            ->whereHas('teacher', function (Builder $query) {
                $query->where('is_verified', true);
            })
            ->with([
                'teacher',
                'courses' => function ($query) {
                    $query->whereIn('status', ['published', 'started', 'archived'])
                        ->with('category')
                        ->latest();
                },
            ])
            ->withCount([
                'courses as active_courses_count' => function ($query) {
                    $query->whereIn('status', ['published', 'started']);
                },
                'courses as total_courses_count' => function ($query) {
                    $query->whereIn('status', ['published', 'started', 'archived']);
                },
            ])
            ->withSum([
                'courses as total_students_count' => function ($query) {
                    $query->whereIn('status', ['published', 'started', 'archived']);
                },
            ], 'enrolled_count')
            ->latest();
    }

    private function decorateTeacher(User $teacher): User
    {
        $publishedCourses = $teacher->courses
            ->whereIn('status', ['published', 'started'])
            ->values();

        $teachingSections = $publishedCourses
            ->pluck('category.name')
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->values();

        if ($teachingSections->isEmpty() && filled($teacher->department)) {
            $teachingSections = collect([trim((string) $teacher->department)]);
        }

        $teacher->setAttribute('display_department', \App\Support\PublicLocalization::categoryName($teacher->department, __('public.general')));
        $teacher->setAttribute('display_specialization', $teacher->teacher?->specialization ?: __('public.teacher_role'));
        $teacher->setAttribute(
            'display_bio',
            filled($teacher->bio)
                ? $teacher->bio
                : __('public.default_teacher_bio')
        );
        $teacher->setAttribute('display_experience_years', $this->displayExperienceYears($teacher));
        $teacher->setAttribute('avatar_url', $teacher->publicAvatarUrl());
        $teacher->setAttribute('teaching_sections', $teachingSections);
        $teacher->setAttribute('joined_display', $teacher->created_at ? \App\Support\PublicLocalization::formatDate($teacher->created_at, 'M Y') : null);
        $teacher->setAttribute('public_courses', $publishedCourses);
        $teacher->setAttribute('display_rating', (float) ($teacher->teacher->rating ?? 0));
        $teacher->setAttribute(
            'expertise_list',
            collect(explode(',', (string) ($teacher->teacher->expertise ?? '')))
                ->map(fn ($item) => trim($item))
                ->filter()
                ->unique()
                ->values()
        );
        $teacher->setAttribute(
            'has_contact_links',
            filled($teacher->teacher->linkedin)
                || filled($teacher->teacher->github)
                || filled($teacher->teacher->website)
        );

        return $teacher;
    }

    private function displayExperienceYears(User $teacher): int
    {
        $experience = trim((string) ($teacher->experience_years ?? ''));

        if ($experience === '') {
            return max(0, (int) ($teacher->teacher?->years_of_experience ?? 0));
        }

        if (preg_match('/\d+(?:\.\d+)?/', $experience, $matches)) {
            return (int) floor((float) $matches[0]);
        }

        return max(0, (int) ($teacher->teacher?->years_of_experience ?? 0));
    }
}
