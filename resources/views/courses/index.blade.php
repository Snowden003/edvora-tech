@extends('layouts.app')

@section('title', __('public.courses_title'))

@push('styles')
    <link href="{{ asset('assets/css/glass-panel.css') }}" rel="stylesheet" />
    <link href="{{ asset('assets/css/courses-pages.css') }}?v={{ file_exists(public_path('assets/css/courses-pages.css')) ? filemtime(public_path('assets/css/courses-pages.css')) : time() }}" rel="stylesheet" />
@endpush

@section('content')
    <!-- Header -->

        <!-- Reusable Master Hero Section -->
        <x-page-hero
            layout="split"
            badgeIcon="bi bi-mortarboard-fill"
            :badgeText="__('public.courses_hero_badge')"
            :titlePrefix="__('public.courses_hero_prefix')"
            :highlight="__('public.courses_hero_highlight')"
            :subtitle="__('public.courses_hero_subtitle')"
            :stats="[
                ['icon' => 'bi bi-people-fill', 'value' => number_format($totalStudents) . '+', 'label' => __('public.stat_students')],
                ['icon' => 'bi bi-book-fill', 'value' => $totalCourses . '+', 'label' => __('public.stat_courses')],
                ['icon' => 'bi bi-award-fill', 'value' => (string) $totalCertificates, 'label' => __('public.stat_certificates')],
            ]"
            :image="asset('assets/images/hero_logo_design.webp')"
            :imageAlt="__('public.courses_hero_alt')"
        />

        <!-- Search and Filter Section -->
        <section class="py-4 gray courses-filter-section">
          <div class="container">

            <!-- Filter Tabs Pills -->
            <div class="courses-filter-tabs-wrapper mb-3">
              <a href="{{ route('courses.index', array_merge(request()->except(['filter', 'page']), ['filter' => 'all'])) }}"
                 class="filter-tab-pill {{ (!request('filter') || request('filter') === 'all') ? 'active' : '' }}">
                <span class="tab-icon"><i class="bi bi-grid-fill"></i></span>
                <span>{{ __('public.courses_filter_all') }}</span>
                <span class="tab-count">{{ $counts['all'] ?? 0 }}</span>
              </a>

              <a href="{{ route('courses.index', array_merge(request()->except(['filter', 'page']), ['filter' => 'vip'])) }}"
                 class="filter-tab-pill vip-tab {{ request('filter') === 'vip' ? 'active' : '' }}">
                <span class="tab-icon text-warning"><i class="bi bi-star-fill"></i></span>
                <span>{{ __('public.courses_filter_vip') }}</span>
                <span class="tab-count">{{ $counts['vip'] ?? 0 }}</span>
              </a>

              <a href="{{ route('courses.index', array_merge(request()->except(['filter', 'page']), ['filter' => 'upcoming'])) }}"
                 class="filter-tab-pill {{ request('filter') === 'upcoming' ? 'active' : '' }}">
                <span class="tab-icon text-success"><i class="bi bi-rocket-takeoff-fill"></i></span>
                <span>{{ __('public.courses_filter_upcoming') }}</span>
                <span class="tab-count">{{ $counts['upcoming'] ?? 0 }}</span>
              </a>

              <a href="{{ route('courses.index', array_merge(request()->except(['filter', 'page']), ['filter' => 'finished'])) }}"
                 class="filter-tab-pill {{ request('filter') === 'finished' ? 'active' : '' }}">
                <span class="tab-icon"><i class="bi bi-check2-circle"></i></span>
                <span>{{ __('public.courses_filter_finished') }}</span>
                <span class="tab-count">{{ $counts['finished'] ?? 0 }}</span>
              </a>

              <a href="{{ route('courses.index', array_merge(request()->except(['filter', 'page']), ['filter' => 'popular'])) }}"
                 class="filter-tab-pill {{ request('filter') === 'popular' ? 'active' : '' }}">
                <span class="tab-icon text-danger"><i class="bi bi-fire"></i></span>
                <span>{{ __('public.courses_filter_popular') }}</span>
                <span class="tab-count">{{ $counts['popular'] ?? 0 }}</span>
              </a>
            </div>

            <!-- Filter Controls Bar -->
            <form method="GET" action="{{ route('courses.index') }}" id="filterForm">
              <input type="hidden" name="filter" id="activeFilterInput" value="{{ request('filter', 'all') }}" />

              <div class="courses-filter-bar">
                <div class="row g-3 align-items-center">
                  <div class="col-lg-5 col-md-12">
                    <div class="input-group">
                      <span class="input-group-text">
                        <i class="bi bi-search"></i>
                      </span>
                      <input
                        type="text"
                        class="form-control"
                        name="search"
                        id="searchCourses"
                        placeholder="{{ __('public.courses_search_placeholder') }}"
                        value="{{ request('search') }}"
                        autocomplete="off"
                      />
                    </div>
                  </div>
                  <div class="col-lg-3 col-md-4 col-sm-6">
                    <select class="form-select" name="category" id="categoryFilter">
                      <option value="">{{ __('public.all_categories') }}</option>
                      @foreach($categories as $cat)
                        <option value="{{ $cat->slug }}" {{ request('category') == $cat->slug ? 'selected' : '' }}>
                          {{ \App\Support\PublicLocalization::categoryName($cat->name) }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                  <div class="col-lg-2 col-md-4 col-sm-6">
                    <select class="form-select" name="level" id="levelFilter">
                      <option value="">{{ __('public.all_levels') }}</option>
                      <option value="beginner"     {{ request('level') == 'beginner' ? 'selected' : '' }}>{{ __('public.level_beginner') }}</option>
                      <option value="intermediate" {{ request('level') == 'intermediate' ? 'selected' : '' }}>{{ __('public.level_intermediate') }}</option>
                      <option value="advanced"     {{ request('level') == 'advanced' ? 'selected' : '' }}>{{ __('public.level_advanced') }}</option>
                    </select>
                  </div>
                  <div class="col-lg-2 col-md-4 col-sm-12">
                    <select class="form-select" name="sort" id="sortBy">
                      <option value="newest"  {{ request('sort', 'newest') == 'newest' ? 'selected' : '' }}>{{ __('public.sort_newest') }}</option>
                      <option value="popular" {{ request('sort') == 'popular' ? 'selected' : '' }}>{{ __('public.sort_popular') }}</option>
                      <option value="rating"  {{ request('sort') == 'rating' ? 'selected' : '' }}>{{ __('public.sort_rating') }}</option>
                    </select>
                  </div>
                </div>
              </div>
            </form>

            <div id="courses-grid-container">
                @include('courses.partials.course-list')
            </div>

          </div>
        </section>

        <!-- Newsletter Section -->
        <section class="py-5 gray">
          <div class="container">
            <div class="glass-panel-">
              <div class="row justify-content-center text-center">
                <div class="col-lg-6">
                  <h3 class="fw-bold mb-3">{{ __('public.courses_newsletter_title') }}</h3>
                  <p class="text-muted mb-4">
                    {{ __('public.courses_newsletter_desc') }}
                  </p>
                  <form class="d-flex gap-2">
                    <input
                      type="email"
                      class="form-control"
                      placeholder="{{ __('public.courses_newsletter_placeholder') }}"
                    />
                    <button
                      class="btn btn-primary"
                      type="submit"
                      style="background-color: #1f8fff; border-color: #1f8fff"
                    >
                      {{ __('public.subscribe') }}
                    </button>
                  </form>
                </div>
              </div>
            </div>
          </div>
        </section>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/typewriter.js') }}"></script>
    <script src="{{ asset('assets/js/courses.js') }}"></script>
@endpush
