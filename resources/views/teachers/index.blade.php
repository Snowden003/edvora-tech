@extends('layouts.app')

@section('title', __('public.teachers_title'))
@section('body-class', 'page-teachers-index')

@push('styles')
<link href="{{ asset('assets/css/teachers.css') }}" rel="stylesheet" />
@endpush

@section('content')
@php
    $isRtl = \App\Support\PublicLocalization::isRtl();
    $totalTeachers = $teachers->count();
    $avgRating = $totalTeachers > 0 ? $teachers->avg('display_rating') : 0;
    $totalStudents = $teachers->sum(fn ($teacher) => (int) ($teacher->total_students_count ?? 0));
    $totalActiveCourses = $teachers->sum('active_courses_count');
@endphp

<x-page-hero
    layout="split"
    badgeIcon="bi bi-person-workspace"
    :badgeText="__('public.teachers_hero_badge')"
    :titlePrefix="__('public.teachers_hero_prefix')"
    :highlight="__('public.teachers_hero_highlight')"
    :subtitle="__('public.teachers_hero_subtitle')"
    :stats="[
        ['icon' => 'bi bi-person-check-fill', 'value' => (string) $totalTeachers, 'label' => __('public.teachers_stat_instructors')],
        ['icon' => 'bi bi-people-fill', 'value' => number_format($totalStudents), 'label' => __('public.teachers_stat_students_reached')],
        ['icon' => 'bi bi-book-half', 'value' => (string) $totalActiveCourses, 'label' => __('public.teachers_stat_active_classes')],
        ['icon' => 'bi bi-star-fill text-warning', 'value' => number_format($avgRating, 1), 'label' => __('public.teachers_stat_avg_rating')],
    ]"
    :floatingIcons="['bi bi-mortarboard', 'bi bi-award', 'bi bi-lightbulb', 'bi bi-people', 'bi bi-book']"
>
    <x-slot:mediaSlot>
        <div class="hero-side-card text-start">
            <h3 class="fw-bold mb-3 text-white d-flex align-items-center gap-2" style="font-size: 1.25rem;">
                <i class="bi bi-shield-check text-info"></i> {{ __('public.teachers_verified_title') }}
            </h3>
            <p class="text-white-50 small mb-3">{{ __('public.teachers_verified_desc') }}</p>
            <div class="d-flex flex-column gap-2 text-white-50" style="font-size: 0.88rem;">
                <div class="d-flex align-items-center gap-2"><i class="bi bi-check-circle-fill text-success"></i> {{ __('public.teachers_verified_point1') }}</div>
                <div class="d-flex align-items-center gap-2"><i class="bi bi-check-circle-fill text-success"></i> {{ __('public.teachers_verified_point2') }}</div>
                <div class="d-flex align-items-center gap-2"><i class="bi bi-check-circle-fill text-success"></i> {{ __('public.teachers_verified_point3') }}</div>
            </div>
        </div>
    </x-slot:mediaSlot>
</x-page-hero>

<section class="teachers-directory-toolbar">
    <div class="container">
        <div class="teachers-directory-filters">
            <div class="teachers-filter-field teachers-filter-field--search">
                <i class="bi bi-search"></i>
                <input type="text" id="teacherSearch" placeholder="{{ __('public.teachers_search_placeholder') }}">
            </div>
            <div class="teachers-filter-field">
                <select id="sectionFilter">
                    <option value="">{{ __('public.teachers_all_sections') }}</option>
                    @foreach($teachingSections as $section)
                        <option value="{{ Str::slug($section) }}">{{ \App\Support\PublicLocalization::categoryName($section) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="teachers-filter-field">
                <select id="experienceFilter">
                    <option value="">{{ __('public.teachers_all_experience') }}</option>
                    <option value="1-3">{{ __('public.teachers_exp_1_3') }}</option>
                    <option value="4-7">{{ __('public.teachers_exp_4_7') }}</option>
                    <option value="8-100">{{ __('public.teachers_exp_8_plus') }}</option>
                </select>
            </div>
        </div>
    </div>
</section>

<section class="teachers-directory-section">
    <div class="container">
        @if($teachers->isEmpty())
            <div class="teachers-empty-state">
                <i class="bi bi-people"></i>
                <h3>{{ __('public.teachers_empty_title') }}</h3>
                <p>{{ __('public.teachers_empty_desc') }}</p>
            </div>
        @else
            <div class="row g-4" id="teachersGrid">
                @foreach($teachers as $teacher)
                    @php
                        $sections = $teacher->teaching_sections;
                        $expertiseList = $teacher->expertise_list;
                        $teacherRating = (float) $teacher->display_rating;
                        $showRating = $teacherRating > 0;
                        $experienceLabel = $teacher->experience_years
                            ?: ($teacher->display_experience_years ? __('public.years_count', ['years' => $teacher->display_experience_years]) : __('public.not_specified'));
                        $departmentLabel = $teacher->display_department;
                        $specializationLabel = $teacher->display_specialization;
                        $searchIndex = Str::lower(
                            collect([
                                $teacher->name,
                                $teacher->department,
                                $teacher->teacher?->specialization,
                                $teacher->teacher?->expertise,
                                $teacher->phone,
                                $sections->implode(' '),
                            ])->filter()->implode(' ')
                        );
                    @endphp
                    <div
                        class="col-xl-4 col-md-6 teacher-directory-item"
                        data-search="{{ $searchIndex }}"
                        data-sections="{{ $sections->map(fn ($section) => Str::slug($section))->implode('|') }}"
                        data-experience="{{ (int) ($teacher->display_experience_years ?? 0) }}"
                    >
                        <article class="teacher-directory-card h-100">
                            <div class="teacher-directory-card__header">
                                <img
                                    src="{{ $teacher->avatar_url }}"
                                    alt="{{ $teacher->name }}"
                                    class="teacher-directory-card__avatar"
                                    loading="lazy"
                                    decoding="async"
                                >
                                <div class="teacher-directory-card__identity">
                                    <span class="teacher-directory-card__department">{{ $departmentLabel }}</span>
                                    <h2>{{ $teacher->name }}</h2>
                                    <p>{{ $specializationLabel }}</p>
                                </div>
                                @if($showRating)
                                    <div class="teacher-directory-card__rating">
                                        <i class="bi bi-star-fill"></i>
                                        <span>{{ number_format($teacherRating, 1) }}</span>
                                    </div>
                                @else
                                    <div class="teacher-directory-card__verification">
                                        <i class="bi bi-patch-check-fill"></i>
                                        <span>{{ __('public.active_teacher') }}</span>
                                    </div>
                                @endif
                            </div>

                            <p class="teacher-directory-card__bio">
                                {{ Str::limit($teacher->display_bio, 145) }}
                            </p>

                            <div class="teacher-directory-card__meta">
                                <div class="teacher-directory-card__meta-item">
                                    <span class="label">{{ __('public.joined') }}</span>
                                    <strong>{{ $teacher->joined_display }}</strong>
                                </div>
                                <div class="teacher-directory-card__meta-item">
                                    <span class="label">{{ __('public.experience') }}</span>
                                    <strong>{{ $experienceLabel }}</strong>
                                </div>
                                <div class="teacher-directory-card__meta-item">
                                    <span class="label">{{ __('public.expertise') }}</span>
                                    <strong>{{ $expertiseList->take(2)->implode(' • ') ?: __('public.teaching_expertise') }}</strong>
                                </div>
                            </div>

                            <div class="teacher-directory-card__stats">
                                <div class="teacher-stat-box">
                                    <span class="teacher-stat-box__icon"><i class="bi bi-people-fill"></i></span>
                                    <div>
                                        <strong>{{ number_format((int) ($teacher->total_students_count ?? 0)) }}</strong>
                                        <span>{{ __('public.stat_students') }}</span>
                                    </div>
                                </div>
                                <div class="teacher-stat-box">
                                    <span class="teacher-stat-box__icon"><i class="bi bi-play-circle-fill"></i></span>
                                    <div>
                                        <strong>{{ $teacher->active_courses_count }}</strong>
                                        <span>{{ __('public.active_classes') }}</span>
                                    </div>
                                </div>
                                <div class="teacher-stat-box">
                                    <span class="teacher-stat-box__icon"><i class="bi bi-journal-bookmark-fill"></i></span>
                                    <div>
                                        <strong>{{ $teacher->total_courses_count }}</strong>
                                        <span>{{ __('public.total_classes') }}</span>
                                    </div>
                                </div>
                            </div>

                            @if($expertiseList->isNotEmpty())
                                <div class="teacher-directory-card__sections teacher-directory-card__expertise">
                                    <span class="teacher-directory-card__sections-title">{{ __('public.core_expertise') }}</span>
                                    <div class="teacher-directory-card__chips">
                                        @foreach($expertiseList->take(4) as $skill)
                                            <span class="teacher-chip teacher-chip--soft">{{ $skill }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <div class="teacher-directory-card__sections">
                                <span class="teacher-directory-card__sections-title">{{ __('public.teaching_sections') }}</span>
                                <div class="teacher-directory-card__chips">
                                    @foreach($sections as $section)
                                        <span class="teacher-chip">{{ \App\Support\PublicLocalization::categoryName($section) }}</span>
                                    @endforeach
                                </div>
                            </div>

                            <div class="teacher-directory-card__footer">
                                <a href="{{ route('teachers.show', $teacher->id) }}" class="teacher-directory-card__cta">
                                    {{ __('public.view_full_profile') }}
                                    <i class="bi {{ $isRtl ? 'bi-arrow-left' : 'bi-arrow-right' }}"></i>
                                </a>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
            <div id="teachersNoResults" class="teachers-empty-state d-none mt-4">
                <i class="bi bi-search"></i>
                <h3>{{ __('public.teachers_no_match_title') }}</h3>
                <p>{{ __('public.teachers_no_match_desc') }}</p>
            </div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('teacherSearch');
    const sectionFilter = document.getElementById('sectionFilter');
    const experienceFilter = document.getElementById('experienceFilter');
    const cards = Array.from(document.querySelectorAll('.teacher-directory-item'));
    const noResults = document.getElementById('teachersNoResults');

    if (!cards.length) {
        return;
    }

    function matchExperience(value, years) {
        if (!value) {
            return true;
        }

        const [min, max] = value.split('-').map(Number);
        return years >= min && years <= max;
    }

    function applyFilters() {
        const searchValue = (searchInput?.value || '').trim().toLowerCase();
        const sectionValue = sectionFilter?.value || '';
        const experienceValue = experienceFilter?.value || '';

        let visibleCount = 0;

        cards.forEach((card) => {
            const haystack = card.dataset.search || '';
            const sections = card.dataset.sections || '';
            const years = Number(card.dataset.experience || 0);

            const matchesSearch = !searchValue || haystack.includes(searchValue);
            const matchesSection = !sectionValue || sections.split('|').includes(sectionValue);
            const matchesExperience = matchExperience(experienceValue, years);
            const visible = matchesSearch && matchesSection && matchesExperience;

            card.classList.toggle('d-none', !visible);
            if (visible) {
                visibleCount += 1;
            }
        });

        if (noResults) {
            noResults.classList.toggle('d-none', visibleCount !== 0);
        }
    }

    [searchInput, sectionFilter, experienceFilter].forEach((element) => {
        element?.addEventListener('input', applyFilters);
        element?.addEventListener('change', applyFilters);
    });
});
</script>
@endpush
