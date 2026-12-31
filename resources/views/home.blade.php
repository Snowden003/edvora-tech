@extends('layouts.app')

@section('title', __('public.home_title'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/home-hero.css') }}?v={{ file_exists(public_path('assets/css/home-hero.css')) ? filemtime(public_path('assets/css/home-hero.css')) : time() }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/home-value-proposition.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/courses.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/popular-courses.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/teachers.css') }}" />
    <link href="{{ asset('assets/css/events-pages.css') }}" rel="stylesheet" />
    <link href="{{ asset('assets/css/courses-pages.css') }}" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('assets/css/home-roadmap.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/beta-notice.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/statistics.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/continue-learning.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/recent-courses.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/home-course-showcase.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/home-new-sections.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/home-ai-section.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/home-app-download.css') }}?v={{ file_exists(public_path('assets/css/home-app-download.css')) ? filemtime(public_path('assets/css/home-app-download.css')) : time() }}" />
@endpush

@section('content')
    @php
        $isRtl = \App\Support\PublicLocalization::isRtl();
    @endphp
    <section class="hero2" id="heroSection">
        <!-- 1. Interactive 3D Cosmic Background Canvas -->
        <canvas id="hero3DCanvas" class="hero2__3d-canvas"></canvas>

        <!-- 2. Ambient Volumetric Auroras & Grid -->
        <div class="hero2__aurora hero2__aurora--1"></div>
        <div class="hero2__aurora hero2__aurora--2"></div>
        <div class="hero2__aurora hero2__aurora--3"></div>
        <div class="hero2__grid-lines"></div>

        <div class="container">
            <div class="hero2__inner" data-motion-hero>
                <!-- Left: Hero Content -->
                <div class="hero2__content">
                    <div class="hero2__eyebrow" data-motion-hero-item>
                        <span class="hero2__eyebrow-ping"></span>
                        <i class="bi bi-stars"></i>
                        <span>{{ __('public.home_hero_eyebrow') }}</span>
                    </div>

                    <h1 class="hero2__title" data-motion-hero-item>
                        {{ __('public.home_hero_title_line1') }}<br>
                        <span class="hero2__gradient-text">{{ __('public.home_hero_title_highlight') }}</span>
                    </h1>

                    <p class="hero2__desc" data-motion-hero-item>
                        {{ __('public.home_hero_desc') }}
                    </p>

                    <div class="hero2__features" data-motion-hero-item>
                        <div class="hero2__feature"><i class="bi bi-shield-check"></i><span>{{ __('public.home_hero_feat_certs') }}</span></div>
                        <div class="hero2__feature"><i class="bi bi-code-slash"></i><span>{{ __('public.home_hero_feat_labs') }}</span></div>
                        <div class="hero2__feature"><i class="bi bi-people-fill"></i><span>{{ __('public.home_hero_feat_mentors') }}</span></div>
                        <div class="hero2__feature"><i class="bi bi-globe2"></i><span>{{ __('public.home_hero_feat_network') }}</span></div>
                    </div>

                    <div class="hero2__actions" data-motion-hero-item>
                        <a href="{{ route('courses.index') }}" class="btn-hero-primary">
                            <span>{{ __('public.home_hero_cta_explore') }}</span>
                            <i class="bi {{ $isRtl ? 'bi-arrow-left' : 'bi-arrow-right' }}"></i>
                        </a>
                        <a href="{{ auth()->check() ? (auth()->user()->role === 'teacher' ? route('teacher.your-courses') : route('student.courses')) : route('register') }}" class="btn-hero-secondary">
                            <i class="bi bi-rocket-takeoff-fill"></i>
                            <span>{{ auth()->check() ? __('public.home_hero_cta_dashboard') : __('public.home_hero_cta_join') }}</span>
                        </a>
                    </div>

                    <div class="hero2__stats" data-motion-hero-item>
                        <div class="hero2__stat">
                            <span class="hero2__stat-num" data-target="{{ $totalStudents }}">{{ $totalStudents }}</span>
                            <span class="hero2__stat-label">{{ __('public.home_hero_stat_learners') }}</span>
                        </div>
                        <div class="hero2__stat-divider"></div>
                        <div class="hero2__stat">
                            <span class="hero2__stat-num" data-target="{{ $totalCourses }}">{{ $totalCourses }}</span>
                            <span class="hero2__stat-label">{{ __('public.home_hero_stat_courses') }}</span>
                        </div>
                        <div class="hero2__stat-divider"></div>
                        <div class="hero2__stat">
                            <span class="hero2__stat-num" data-target="{{ $completedCourses }}">{{ $completedCourses }}</span>
                            <span class="hero2__stat-label">{{ __('public.home_hero_stat_graduated') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Right: High-End 3D Interactive Cyber Deck -->
                <div class="hero2__visual-wrapper" id="heroVisualStage" data-motion-hero-item>
                    <div class="hero2__visual-3d" id="heroCard3D">
                        <!-- Holographic Energy Orbit Rings -->
                        <div class="hero2__holo-ring hero2__holo-ring--outer"></div>
                        <div class="hero2__holo-ring hero2__holo-ring--inner"></div>

                        <!-- Floating Hologram Widget 1: Live Status Chip (Top Right) -->
                        <div class="hero2__floating-chip--top">
                            <span class="hero2__live-dot"></span>
                            <div class="hero2__chip-text">
                                <strong>{{ __('public.home_hero_live_class') }}</strong>
                                <span>{{ __('public.home_hero_enrolled_women') }}</span>
                            </div>
                        </div>

                        <!-- Central 3D Holo-Card -->
                        <div class="hero2__main-card">
                            <div class="hero2__card-glare"></div>

                            <div class="hero2__card-topbar">
                                <div class="hero2__card-pill">
                                    <i class="bi bi-broadcast"></i>
                                    <span>{{ __('public.home_hero_masterclass') }}</span>
                                </div>
                                <div class="hero2__card-dots">
                                    <span class="dot dot--red"></span>
                                    <span class="dot dot--yellow"></span>
                                    <span class="dot dot--green"></span>
                                </div>
                            </div>

                            <div class="hero2__card-screen">
                                <img src="{{ asset('assets/images/hero_logo_design.webp') }}" alt="{{ __('public.home_hero_showcase_alt') }}" class="hero2__card-img" width="800" height="533" decoding="async" fetchpriority="high">
                                <div class="hero2__play-pulse">
                                    <div class="play-ring play-ring--1"></div>
                                    <div class="play-ring play-ring--2"></div>
                                    <div class="play-icon"><i class="bi bi-play-fill"></i></div>
                                </div>
                                <div class="hero2__card-badge-overlay">
                                    <i class="bi bi-award-fill"></i> {{ __('public.home_hero_verified') }}
                                </div>
                            </div>

                            <div class="hero2__card-footer">
                                <div class="hero2__card-title">{{ __('public.home_hero_card_title') }}</div>
                                <div class="hero2__card-meta">
                                    <span class="meta-tag"><i class="bi bi-star-fill text-warning"></i> {{ __('public.home_hero_card_rating') }}</span>
                                    <span class="meta-tag"><i class="bi bi-patch-check-fill text-cyan"></i> {{ __('public.home_hero_free_cert') }}</span>
                                    <span class="meta-tag"><i class="bi bi-layers-fill text-purple"></i> {{ __('public.home_hero_labs_count') }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Floating Hologram Widget 2: 3D Live Code Terminal (Bottom Left) -->
                        <div class="hero2__code-terminal" dir="ltr">
                            <div class="terminal-bar">
                                <div class="terminal-dots">
                                    <span></span><span></span><span></span>
                                </div>
                                <span class="terminal-title"><i class="bi bi-terminal"></i> edvora-kernel.ts</span>
                                <span class="terminal-status">{{ __('public.home_hero_terminal_live') }}</span>
                            </div>
                            <div class="terminal-body">
                                <pre id="heroCodeTyped"></pre><span class="terminal-cursor"></span>
                            </div>
                        </div>

                        <!-- Floating Hologram Widget 3: Achievement Pill (Bottom Right) -->
                        <div class="hero2__floating-chip--bottom">
                            <div class="achievement-icon"><i class="bi bi-trophy-fill"></i></div>
                            <div>
                                <strong>{{ __('public.home_hero_free_forever') }}</strong>
                                <span>{{ __('public.home_hero_no_card') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tech Marquee Ribbon -->
        <div class="hero2__marquee-wrap" dir="ltr">
            <div class="hero2__marquee-track">
                <div class="hero2__marquee-item"><i class="bi bi-filetype-py"></i> {{ __('public.marquee_python') }}</div>
                <div class="hero2__marquee-item"><i class="bi bi-code-slash"></i> {{ __('public.marquee_web') }}</div>
                <div class="hero2__marquee-item"><i class="bi bi-cpu-fill"></i> {{ __('public.marquee_ai') }}</div>
                <div class="hero2__marquee-item"><i class="bi bi-palette-fill"></i> {{ __('public.marquee_uiux') }}</div>
                <div class="hero2__marquee-item"><i class="bi bi-shield-lock-fill"></i> {{ __('public.marquee_security') }}</div>
                <div class="hero2__marquee-item"><i class="bi bi-diagram-3-fill"></i> {{ __('public.marquee_data_science') }}</div>
                <div class="hero2__marquee-item"><i class="bi bi-filetype-php"></i> {{ __('public.marquee_laravel') }}</div>
                <div class="hero2__marquee-item"><i class="bi bi-braces"></i> {{ __('public.marquee_js_react') }}</div>
                <!-- Duplicate for seamless loop -->
                <div class="hero2__marquee-item"><i class="bi bi-filetype-py"></i> {{ __('public.marquee_python') }}</div>
                <div class="hero2__marquee-item"><i class="bi bi-code-slash"></i> {{ __('public.marquee_web') }}</div>
                <div class="hero2__marquee-item"><i class="bi bi-cpu-fill"></i> {{ __('public.marquee_ai') }}</div>
                <div class="hero2__marquee-item"><i class="bi bi-palette-fill"></i> {{ __('public.marquee_uiux') }}</div>
                <div class="hero2__marquee-item"><i class="bi bi-shield-lock-fill"></i> {{ __('public.marquee_security') }}</div>
                <div class="hero2__marquee-item"><i class="bi bi-diagram-3-fill"></i> {{ __('public.marquee_data_science') }}</div>
                <div class="hero2__marquee-item"><i class="bi bi-filetype-php"></i> {{ __('public.marquee_laravel') }}</div>
                <div class="hero2__marquee-item"><i class="bi bi-braces"></i> {{ __('public.marquee_js_react') }}</div>
            </div>
        </div>
    </section>

    @if($recentCourses->isNotEmpty())
    @php $recentCount = $recentCourses->count(); @endphp
    <section class="home-course-showcase {{ $recentCount <= 2 ? 'home-course-showcase--few' : '' }}">
        <div class="container">
            <div class="home-course-showcase__header" data-reveal>
                <span class="home-course-showcase__eyebrow"><i class="bi bi-clock-history"></i> {{ __('public.home_recent_eyebrow') }}</span>
                <h2>{{ __('public.home_recent_title') }}</h2>
                <p>{{ __('public.home_recent_subtitle') }}</p>
            </div>

            <div class="recent-courses-carousel {{ $recentCount <= 2 ? 'recent-courses-carousel--few' : '' }} recent-courses-carousel--count-{{ min($recentCount, 3) }}" id="recentCoursesCarousel">
                @if($recentCount > 2)
                <button class="recent-courses-carousel__nav recent-courses-carousel__nav--prev" type="button" aria-label="{{ __('public.previous') }}" onclick="recentCoursesScroll(-1)"><i class="bi {{ $isRtl ? 'bi-chevron-right' : 'bi-chevron-left' }}"></i></button>
                <button class="recent-courses-carousel__nav recent-courses-carousel__nav--next" type="button" aria-label="{{ __('public.next') }}" onclick="recentCoursesScroll(1)"><i class="bi {{ $isRtl ? 'bi-chevron-left' : 'bi-chevron-right' }}"></i></button>
                @endif
                <div class="recent-courses-carousel__track" id="recentCoursesTrack" data-reveal-group>
                    @foreach($recentCourses as $course)
                        @php
    $dateStatus = \App\Support\PublicLocalization::courseDateStatus($course);
@endphp
                        <div class="recent-courses-carousel__item" data-reveal>
                            <article class="home-course-card {{ $course->is_featured ? 'is-featured-course' : '' }}">
                                <div class="home-course-card__image" data-image-reveal>
                                    <!-- Floating Live Status Badge -->
                                    <div class="edvora-floating-status-pill status-{{ $dateStatus['type'] }}" style="top: 10px; left: 10px; position: absolute; z-index: 5;">
                                        @if($dateStatus['pulse'])
                                            <span class="status-live-dot"></span>
                                        @endif
                                        <i class="{{ $dateStatus['icon'] }}"></i>
                                        <span>{{ $dateStatus['badge_text'] }}</span>
                                    </div>

                                    @if($course->is_featured)
                                        <!-- VIP Floating Badge -->
                                        <span class="home-course-card__vip-badge">
                                            <i class="bi bi-star-fill"></i> VIP
                                        </span>
                                    @endif

                                    @if($course->thumbnail)
                                        <img src="{{ Str::startsWith($course->thumbnail, ['http://', 'https://']) ? $course->thumbnail : asset('storage/' . $course->thumbnail) }}" alt="{{ $course->title }}" loading="lazy" decoding="async" style="object-fit: cover;">
                                    @else
                                        <i class="bi {{ $course->category?->icon ?? 'bi-code-slash' }}"></i>
                                    @endif
                                    <span class="home-course-card__tag" style="top: auto; bottom: 10px; left: 10px;">{{ \App\Support\PublicLocalization::categoryName($course->category?->name, __('public.general')) }}</span>
                                    <span class="home-course-card__free">{{ __('public.free') }}</span>
                                </div>
                                <div class="home-course-card__body">
                                    <div class="home-course-card__teacher"><i class="bi bi-person-circle"></i>{{ $course->teacher->name ?? __('public.edvora_instructor') }}</div>
                                    <h3 class="home-course-card__title"><a href="{{ route('courses.detail', $course->slug) }}">{{ $course->title }}</a></h3>

                                    <!-- Schedule & Countdown Capsule -->
                                    <div class="edvora-schedule-capsule schedule-{{ $dateStatus['type'] }}" style="margin-bottom: 12px; padding: 9px 12px;">
                                        <div class="capsule-countdown-row">
                                            <i class="{{ $dateStatus['icon'] }}"></i>
                                            <span class="countdown-text">{{ $dateStatus['countdown_text'] }}</span>
                                        </div>
                                        <div class="capsule-date-row">
                                            <i class="bi bi-calendar-event"></i>
                                            <span>{{ \App\Support\PublicLocalization::courseScheduleRange($course) }}</span>
                                        </div>
                                    </div>

                                    <p class="home-course-card__description">{{ Str::limit(strip_tags($course->description), 90) }}</p>
                                    <div class="home-course-card__footer">
                                        <span><i class="bi bi-clock"></i>{{ $course->duration_hours ? __('public.hours_unit', ['hours' => $course->duration_hours]) : __('public.level_self_paced') }}</span>
                                        <a href="{{ route('courses.detail', $course->slug) }}">{{ __('public.view_course') }} <i class="bi {{ $isRtl ? 'bi-arrow-left' : 'bi-arrow-right' }}"></i></a>
                                    </div>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="home-course-showcase__cta"><a href="{{ route('courses.index') }}">{{ __('public.home_explore_all_courses') }} <i class="bi {{ $isRtl ? 'bi-arrow-left' : 'bi-arrow-right' }}"></i></a></div>
        </div>
    </section>
    @endif

    @if($popularCourses->isNotEmpty())
    @php $popularCount = $popularCourses->count(); @endphp
    <section class="home-course-showcase home-course-showcase--popular {{ $popularCount <= 2 ? 'home-course-showcase--few' : '' }}">
        <div class="container">
            <div class="home-course-showcase__header" data-reveal>
                <span class="home-course-showcase__eyebrow"><i class="bi bi-trophy-fill"></i> {{ __('public.home_popular_eyebrow') }}</span>
                <h2>{{ __('public.home_popular_title') }}</h2>
                <p>{{ __('public.home_popular_subtitle') }}</p>
            </div>

            <div class="popular-courses-bordered {{ $popularCount <= 2 ? 'popular-courses-bordered--few' : '' }}">
                <div class="row g-4 {{ $popularCount <= 2 ? 'justify-content-center' : '' }}" data-reveal-group>
                    @foreach($popularCourses as $course)
                        @php
    $dateStatus = \App\Support\PublicLocalization::courseDateStatus($course);
@endphp
                        <div class="col-lg-4 col-md-6">
                            <article class="popular-course-card h-100 {{ $course->is_featured ? 'is-featured-course' : '' }}" data-reveal>
                                <div class="popular-course-card__media{{ $course->thumbnail ? '' : ' popular-course-card__media--' . ($course->category?->slug ?? 'general') }}" data-image-reveal>
                                    <!-- Floating Live Status Badge -->
                                    <div class="edvora-floating-status-pill status-{{ $dateStatus['type'] }}" style="top: 12px; left: 12px; position: absolute; z-index: 5;">
                                        @if($dateStatus['pulse'])
                                            <span class="status-live-dot"></span>
                                        @endif
                                        <i class="{{ $dateStatus['icon'] }}"></i>
                                        <span>{{ $dateStatus['badge_text'] }}</span>
                                    </div>

                                    @if($course->is_featured)
                                        <span class="popular-course-vip-tag">
                                            <i class="bi bi-star-fill"></i> VIP
                                        </span>
                                    @endif

                                    @if($course->thumbnail)
                                        <img src="{{ Str::startsWith($course->thumbnail, ['http://', 'https://']) ? $course->thumbnail : asset('storage/' . $course->thumbnail) }}" alt="{{ $course->title }}" loading="lazy" decoding="async" style="object-fit: cover;">
                                    @endif
                                </div>
                                <div class="popular-course-card__body">
                                    <div class="popular-course-card__badges">
                                        @if($course->is_featured)
                                            <span class="popular-course-card__badge popular-course-card__badge--vip"><i class="bi bi-star-fill"></i> {{ __('public.featured') }}</span>
                                        @endif
                                        <span class="popular-course-card__badge popular-course-card__badge--rank"><i class="bi bi-trophy-fill"></i> {{ __('public.top_rank', ['rank' => $loop->iteration]) }}</span>
                                        <span class="popular-course-card__badge popular-course-card__badge--category"><i class="bi {{ $course->category?->icon ?? 'bi-grid' }}"></i> {{ \App\Support\PublicLocalization::categoryName($course->category?->name, __('public.general')) }}</span>
                                        <span class="popular-course-card__badge popular-course-card__badge--free">{{ __('public.free') }}</span>
                                    </div>
                                    <div class="popular-course-card__teacher">
                                        @if($course->teacher?->avatar ?? false)
                                            <img src="{{ Str::startsWith($course->teacher->avatar, ['http://', 'https://']) ? $course->teacher->avatar : asset('storage/' . $course->teacher->avatar) }}" class="popular-course-card__avatar" alt="{{ $course->teacher->name }}" loading="lazy" decoding="async">
                                        @else
                                            <span class="popular-course-card__avatar popular-course-card__avatar--initials">{{ strtoupper(substr($course->teacher?->name ?? 'E', 0, 1)) }}</span>
                                        @endif
                                        <span>{{ $course->teacher?->name ?? __('public.edvora_instructor') }}</span>
                                    </div>
                                    <h3 class="popular-course-card__title"><a href="{{ route('courses.detail', $course->slug) }}">{{ $course->title }}</a></h3>
                                    <div class="popular-course-card__rating">
                                        @for($i = 1; $i <= 5; $i++)
                                            <i class="bi {{ $i <= round($course->rating ?? 0) ? 'bi-star-fill' : 'bi-star' }}"></i>
                                        @endfor
                                        <span class="popular-course-card__rating-value">{{ number_format($course->rating ?? 0, 1) }}</span>
                                        <span class="popular-course-card__rating-count">({{ $course->total_reviews ?? 0 }})</span>
                                    </div>

                                    <!-- Schedule & Countdown Capsule -->
                                    <div class="edvora-schedule-capsule schedule-{{ $dateStatus['type'] }}" style="margin-bottom: 14px; padding: 10px 13px;">
                                        <div class="capsule-countdown-row">
                                            <i class="{{ $dateStatus['icon'] }}"></i>
                                            <span class="countdown-text">{{ $dateStatus['countdown_text'] }}</span>
                                        </div>
                                        <div class="capsule-date-row">
                                            <i class="bi bi-calendar-event"></i>
                                            <span>{{ \App\Support\PublicLocalization::courseScheduleRange($course) }}</span>
                                        </div>
                                    </div>

                                    <p class="popular-course-card__description">{{ Str::limit(strip_tags($course->description), 90) }}</p>
                                    <div class="popular-course-card__meta">
                                        <span><i class="bi bi-people"></i>{{ __('public.learners_count', ['count' => $course->enrollments_count ?? 0]) }}</span>
                                        <span><i class="bi bi-clock"></i>{{ $course->duration_hours ? __('public.hours_short', ['hours' => $course->duration_hours]) : __('public.level_self_paced') }}</span>
                                        @if($course->level)
                                            <span><i class="bi bi-bar-chart"></i>{{ \App\Support\PublicLocalization::levelLabel($course->level) }}</span>
                                        @endif
                                    </div>
                                    <a href="{{ route('courses.detail', $course->slug) }}" class="popular-course-card__cta">{{ __('public.view_course_title') }} <i class="bi {{ $isRtl ? 'bi-arrow-left' : 'bi-arrow-right' }}"></i></a>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="home-course-showcase__cta"><a href="{{ route('courses.index') }}">{{ __('public.home_view_all_courses') }} <i class="bi {{ $isRtl ? 'bi-arrow-left' : 'bi-arrow-right' }}"></i></a></div>
        </div>
    </section>
    @endif

    <section class="home-value-steps" id="how-edvora-works">
        <div class="container">
            <div class="home-value-steps__intro" data-reveal>
                <span>{{ __('public.home_steps_eyebrow') }}</span>
                <h2>{{ __('public.home_steps_title') }}</h2>
                <p>{{ __('public.home_steps_subtitle') }}</p>
            </div>
            <div class="row g-4" data-reveal-group>
                <div class="col-md-4"><article class="home-value-step-card" data-reveal><span class="home-value-step-card__number">01</span><div class="home-value-step-card__icon"><i class="bi bi-compass"></i></div><h3>{{ __('public.home_step_1_title') }}</h3><p>{{ __('public.home_step_1_desc') }}</p></article></div>
                <div class="col-md-4"><article class="home-value-step-card" data-reveal><span class="home-value-step-card__number">02</span><div class="home-value-step-card__icon"><i class="bi bi-play-circle"></i></div><h3>{{ __('public.home_step_2_title') }}</h3><p>{{ __('public.home_step_2_desc') }}</p></article></div>
                <div class="col-md-4"><article class="home-value-step-card" data-reveal><span class="home-value-step-card__number">03</span><div class="home-value-step-card__icon"><i class="bi bi-rocket-takeoff"></i></div><h3>{{ __('public.home_step_3_title') }}</h3><p>{{ __('public.home_step_3_desc') }}</p></article></div>
            </div>
        </div>
    </section>

    <section class="py-5 statistics-section">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="fw-bold" style="color: #1f8fff" data-text-reveal>{{ __('public.home_stats_title') }}</h2>
                <p class="text-muted">{{ __('public.home_stats_subtitle') }}</p>
            </div>

            <div class="row g-4" data-reveal-group>
                <div class="col-md-3 col-6">
                    <div class="stat-card" data-reveal>
                        <div class="stat-icon">
                            <i class="bi bi-book"></i>
                        </div>
                        <div class="stat-number">{{ $totalCourses }}</div>
                        <div class="stat-label">{{ __('public.home_stats_total_courses') }}</div>
                    </div>
                </div>

                <div class="col-md-3 col-6">
                    <div class="stat-card" data-reveal>
                        <div class="stat-icon">
                            <i class="bi bi-person-check"></i>
                        </div>
                        <div class="stat-number">{{ $completedCourses }}</div>
                        <div class="stat-label">{{ __('public.home_stats_completed_courses') }}</div>
                    </div>
                </div>

                <div class="col-md-3 col-6">
                    <div class="stat-card" data-reveal>
                        <div class="stat-icon">
                            <i class="bi bi-mortarboard"></i>
                        </div>
                        <div class="stat-number">{{ $totalTeachers }}</div>
                        <div class="stat-label">{{ __('public.home_stats_expert_teachers') }}</div>
                    </div>
                </div>

                <div class="col-md-3 col-6">
                    <div class="stat-card" data-reveal>
                        <div class="stat-icon">
                            <i class="bi bi-people"></i>
                        </div>
                        <div class="stat-number">{{ $totalStudents }}</div>
                        <div class="stat-label">{{ __('public.home_stats_active_students') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Edvora AI Chatbot Banner Section --}}
    <section class="home-ai-section">
        <div class="container">
            <div class="home-ai-hero-card" data-reveal>
                <div class="home-ai-hero-card__glow"></div>
                <div class="row g-5 align-items-center position-relative">
                    <div class="col-lg-7">
                        <span class="home-ai-badge">
                            <i class="bi bi-stars"></i> {{ __('public.home_ai_badge') }}
                        </span>
                        <h2 class="home-ai-title">
                            {{ __('public.home_ai_title') }}<br>
                            <span class="home-ai-title-gradient">{{ __('public.home_ai_title_gradient') }}</span>
                        </h2>
                        <p class="home-ai-desc">
                            {!! __('public.home_ai_desc_html') !!}
                        </p>
                        <div class="home-ai-chips">
                            <button type="button" class="home-ai-chip-item" onclick="window.edvoraAiOpenWithTopic && window.edvoraAiOpenWithTopic('courses')">{{ __('public.home_ai_chip_courses') }}</button>
                            <button type="button" class="home-ai-chip-item" onclick="window.edvoraAiOpenWithTopic && window.edvoraAiOpenWithTopic('teachers')">{{ __('public.home_ai_chip_teachers') }}</button>
                            <button type="button" class="home-ai-chip-item" onclick="window.edvoraAiOpenWithTopic && window.edvoraAiOpenWithTopic('classes')">{{ __('public.home_ai_chip_classes') }}</button>
                            <button type="button" class="home-ai-chip-item" onclick="window.edvoraAiOpenWithTopic && window.edvoraAiOpenWithTopic('events')">{{ __('public.home_ai_chip_events') }}</button>
                            <button type="button" class="home-ai-chip-item" onclick="window.edvoraAiOpenWithTopic && window.edvoraAiOpenWithTopic('books')">{{ __('public.home_ai_chip_books') }}</button>
                        </div>
                        <button type="button" id="homeAiOpenBtn" class="home-ai-cta-btn" onclick="document.getElementById('edvoraAiTrigger').click()">
                            <i class="bi bi-robot"></i>
                            {{ __('public.home_ai_cta') }}
                            <i class="bi {{ $isRtl ? 'bi-arrow-left' : 'bi-arrow-right' }}"></i>
                        </button>
                    </div>
                    <div class="col-lg-5 d-none d-lg-block">
                        <div class="home-ai-preview-card" data-parallax="24">
                            <!-- Simulated chat preview -->
                            <div class="home-ai-preview-header">
                                <div class="home-ai-preview-avatar"><i class="bi bi-cpu-fill"></i></div>
                                <div>
                                    <div class="home-ai-preview-name">{{ __('public.home_ai_preview_name') }}</div>
                                    <div class="home-ai-preview-status">
                                        <span class="home-ai-status-dot"></span> {{ __('public.home_ai_preview_status') }}
                                    </div>
                                </div>
                            </div>
                            <div class="home-ai-preview-messages">
                                <div class="home-ai-preview-row home-ai-preview-row--user">
                                    <div class="home-ai-bubble-user">
                                        {{ __('public.home_ai_preview_q') }}
                                    </div>
                                    <div class="home-ai-user-avatar"><i class="bi bi-person-fill"></i></div>
                                </div>
                                <div class="home-ai-preview-row">
                                    <div class="home-ai-bot-avatar"><i class="bi bi-robot"></i></div>
                                    <div class="home-ai-bubble-bot">
                                        {!! __('public.home_ai_preview_a_html', ['count' => $totalCourses]) !!}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Edvora Android App Download Section --}}
    @php
        $apkPath = public_path('downloads/edvora-app.apk');
        $apkSize = file_exists($apkPath)
            ? number_format(filesize($apkPath) / 1048576, 1) . ' MB'
            : '—';
        $appIconPath = public_path('assets/images/edvora-app-icon.png');
    @endphp
    <section class="home-app-section" id="mobile-app">
        <div class="home-app-section__glow home-app-section__glow--one" aria-hidden="true"></div>
        <div class="home-app-section__glow home-app-section__glow--two" aria-hidden="true"></div>
        <div class="container">
            <div class="home-app-card" data-reveal>
                <div class="row g-5 align-items-center">
                    <div class="col-lg-6">
                        <span class="home-app-badge">
                            <i class="bi bi-android2"></i> {{ __('public.home_app_badge') }}
                        </span>
                        <h2 class="home-app-title">
                            {{ __('public.home_app_title') }}<br>
                            <span class="home-app-title-gradient">{{ __('public.home_app_title_gradient') }}</span>
                        </h2>
                        <p class="home-app-desc">
                            {{ __('public.home_app_desc') }}
                        </p>
                        <ul class="home-app-features">
                            <li><i class="bi bi-play-circle-fill"></i> {{ __('public.home_app_feat_courses') }}</li>
                            <li><i class="bi bi-patch-check-fill"></i> {{ __('public.home_app_feat_progress') }}</li>
                            <li><i class="bi bi-bell-fill"></i> {{ __('public.home_app_feat_alerts') }}</li>
                        </ul>
                        <div class="home-app-actions">
                            <a href="{{ asset('downloads/edvora-app.apk') }}"
                               class="home-app-download-btn"
                               download="Edvora-Tech.apk"
                               type="application/vnd.android.package-archive">
                                <span class="home-app-download-btn__icon"><i class="bi bi-download"></i></span>
                                <span class="home-app-download-btn__text">
                                    <strong>{{ __('public.home_app_download') }}</strong>
                                    <small>{{ __('public.home_app_download_meta', ['size' => $apkSize]) }}</small>
                                </span>
                            </a>
                            <span class="home-app-safe">
                                <i class="bi bi-shield-check"></i> {{ __('public.home_app_safe') }}
                            </span>
                        </div>
                        <p class="home-app-hint">{{ __('public.home_app_install_hint') }}</p>
                    </div>
                    <div class="col-lg-6">
                        <div class="home-app-visual">
                            <span class="home-app-float home-app-float--top">
                                <i class="bi bi-patch-check-fill"></i> {{ __('public.home_app_feat_progress') }}
                            </span>
                            <span class="home-app-float home-app-float--bottom">
                                <i class="bi bi-bell-fill"></i> {{ __('public.home_app_feat_alerts') }}
                            </span>
                            <div class="home-app-phone" aria-hidden="true">
                                <div class="home-app-phone__screen">
                                    <span class="home-app-phone__notch"></span>
                                    <div class="home-app-phone__header">
                                        @if(file_exists($appIconPath))
                                            <img src="{{ asset('assets/images/edvora-app-icon.png') }}" alt="" class="home-app-phone__logo" />
                                        @else
                                            <img src="{{ asset('logo.webp') }}" alt="" class="home-app-phone__logo" />
                                        @endif
                                        <div class="home-app-phone__hello">
                                            <span>{{ __('public.home_app_preview_welcome') }}</span>
                                            <strong>{{ __('public.brand_name') }}</strong>
                                        </div>
                                        <span class="home-app-phone__bell"><i class="bi bi-bell"></i></span>
                                    </div>
                                    <div class="home-app-phone__card">
                                        <span class="home-app-phone__card-label">{{ __('public.home_app_preview_continue') }}</span>
                                        <strong>{{ __('public.home_app_preview_course') }}</strong>
                                        <small>{{ __('public.home_app_preview_lesson') }}</small>
                                        <div class="home-app-phone__bar"><span></span></div>
                                    </div>
                                    <div class="home-app-phone__row">
                                        <div class="home-app-phone__mini">
                                            <i class="bi bi-patch-question"></i>
                                            <span>{{ __('public.home_app_preview_quiz') }}</span>
                                            <strong>{{ __('public.home_app_preview_quiz_meta') }}</strong>
                                        </div>
                                        <div class="home-app-phone__mini">
                                            <i class="bi bi-graph-up-arrow"></i>
                                            <span>{{ __('public.home_app_preview_progress') }}</span>
                                            <strong>{{ __('public.home_app_preview_progress_value') }}</strong>
                                        </div>
                                    </div>
                                    <div class="home-app-phone__nav">
                                        <span class="is-active"><i class="bi bi-house-door-fill"></i>{{ __('public.home_app_preview_nav_home') }}</span>
                                        <span><i class="bi bi-collection-play"></i>{{ __('public.home_app_preview_nav_courses') }}</span>
                                        <span><i class="bi bi-person-circle"></i>{{ __('public.home_app_preview_nav_profile') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="about-preview-section">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6" data-reveal>
                    <span class="section-eyebrow"><i class="bi bi-info-circle-fill"></i> {{ __('public.home_about_eyebrow') }}</span>
                    <h2>{{ __('public.home_about_title') }}</h2>
                    <p class="about-lead">
                        {{ __('public.home_about_lead') }}
                    </p>
                    <div class="about-preview-stats">
                        <div class="about-preview-stat">
                            <div class="num">{{ $totalCourses }}</div>
                            <div class="label">{{ __('public.home_hero_stat_courses') }}</div>
                        </div>
                        <div class="about-preview-stat">
                            <div class="num">{{ $totalTeachers }}</div>
                            <div class="label">{{ __('public.home_stats_expert_teachers') }}</div>
                        </div>
                        <div class="about-preview-stat">
                            <div class="num">{{ $totalStudents }}</div>
                            <div class="label">{{ __('public.home_stats_active_students') }}</div>
                        </div>
                    </div>
                    <a href="{{ route('about') }}" class="about-preview-cta">
                        <i class="bi bi-people-fill"></i> {{ __('public.home_about_cta') }} <i class="bi {{ $isRtl ? 'bi-arrow-left' : 'bi-arrow-right' }}"></i>
                    </a>
                </div>
                <div class="col-lg-6">
                    <div class="about-visual-card" data-parallax="36">
                        <div class="about-visual-card__bg-glow"></div>
                        <div class="about-visual-card__badge">
                            <i class="bi bi-stars"></i>
                            <span>{{ __('public.home_about_badge') }}</span>
                        </div>

                        <div class="about-visual-canvas">
                            <div class="about-visual-centerpiece">
                                <div class="about-avatar-circle about-avatar-circle--main">
                                    <i class="bi bi-code-slash"></i>
                                </div>
                                <div class="about-orbit-ring about-orbit-ring--1"></div>
                                <div class="about-orbit-ring about-orbit-ring--2"></div>
                            </div>

                            <div class="about-floating-pill about-floating-pill--top-left">
                                <div class="pill-icon pill-icon--pink"><i class="bi bi-mortarboard-fill"></i></div>
                                <div class="pill-text">
                                    <strong>{{ __('public.home_about_pill1_title') }}</strong>
                                    <small>{{ __('public.home_about_pill1_sub') }}</small>
                                </div>
                            </div>

                            <div class="about-floating-pill about-floating-pill--bottom-left">
                                <div class="pill-icon pill-icon--purple"><i class="bi bi-shield-lock-fill"></i></div>
                                <div class="pill-text">
                                    <strong>{{ __('public.home_about_pill2_title') }}</strong>
                                    <small>{{ __('public.home_about_pill2_sub') }}</small>
                                </div>
                            </div>

                            <div class="about-floating-pill about-floating-pill--top-right">
                                <div class="pill-icon pill-icon--blue"><i class="bi bi-award-fill"></i></div>
                                <div class="pill-text">
                                    <strong>{{ __('public.home_about_pill3_title') }}</strong>
                                    <small>{{ __('public.home_about_pill3_sub') }}</small>
                                </div>
                            </div>

                            <div class="about-code-snippet-box" dir="ltr">
                                <div class="code-snippet-header">
                                    <span class="dot dot--red"></span>
                                    <span class="dot dot--yellow"></span>
                                    <span class="dot dot--green"></span>
                                    <span class="code-title">empower.py</span>
                                </div>
                                <div class="code-snippet-body">
                                    <code><span class="kw">class</span> <span class="cls">AfghanWomenLeader</span>:</code>
                                    <code>&nbsp;&nbsp;<span class="prop">skills</span> = [<span class="str">"Coding"</span>, <span class="str">"Network"</span>]</code>
                                    <code>&nbsp;&nbsp;<span class="prop">future</span> = <span class="str">"Bright & Free"</span> ✨</code>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="why-edvora-section">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-7" data-reveal>
                    <span class="section-eyebrow"><i class="bi bi-lightbulb-fill"></i> {{ __('public.home_why_eyebrow') }}</span>
                    <h2>{!! __('public.home_why_title_html') !!}</h2>
                    <p class="why-lead">
                        {{ __('public.home_why_lead') }}
                    </p>

                    <div class="why-edvora-cards">
                        <div class="why-edvora-card">
                            <div class="why-edvora-card__icon"><i class="bi bi-shield-lock-fill"></i></div>
                            <h3>{{ __('public.home_why_card1_title') }}</h3>
                            <p>{{ __('public.home_why_card1_desc') }}</p>
                        </div>
                        <div class="why-edvora-card">
                            <div class="why-edvora-card__icon"><i class="bi bi-gift-fill"></i></div>
                            <h3>{{ __('public.home_why_card2_title') }}</h3>
                            <p>{{ __('public.home_why_card2_desc') }}</p>
                        </div>
                        <div class="why-edvora-card">
                            <div class="why-edvora-card__icon"><i class="bi bi-people-fill"></i></div>
                            <h3>{{ __('public.home_why_card3_title') }}</h3>
                            <p>{{ __('public.home_why_card3_desc') }}</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="why-visual-showcase" data-parallax="30">
                        <div class="why-visual-bg"></div>
                        <div class="why-visual-card-main">
                            <div class="why-portal-icon">
                                <i class="bi bi-door-open-fill"></i>
                            </div>
                            <h3>{{ __('public.home_why_portal_title') }}</h3>
                            <p>{{ __('public.home_why_portal_desc') }}</p>

                            <div class="why-feature-list">
                                <div class="why-feature-item">
                                    <i class="bi bi-check-circle-fill text-success"></i>
                                    <span>{{ __('public.home_why_feat1') }}</span>
                                </div>
                                <div class="why-feature-item">
                                    <i class="bi bi-check-circle-fill text-success"></i>
                                    <span>{{ __('public.home_why_feat2') }}</span>
                                </div>
                                <div class="why-feature-item">
                                    <i class="bi bi-check-circle-fill text-success"></i>
                                    <span>{{ __('public.home_why_feat3') }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="why-floating-badge why-floating-badge--1">
                            <i class="bi bi-globe2 text-primary"></i>
                            <span>{{ __('public.home_why_badge1') }}</span>
                        </div>
                        <div class="why-floating-badge why-floating-badge--2">
                            <i class="bi bi-rocket-takeoff-fill text-warning"></i>
                            <span>{{ __('public.home_why_badge2') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="impact-women-section">
        <div class="container">
            <div class="text-center mb-2" data-reveal>
                <span class="section-eyebrow"><i class="bi bi-heart-fill"></i> {{ __('public.home_impact_eyebrow') }}</span>
                <h2>{{ __('public.home_impact_title') }}</h2>
                <p class="impact-lead mx-auto">
                    {{ __('public.home_impact_lead') }}
                </p>
            </div>

            <div class="impact-women-grid" data-reveal-group>
                <div class="impact-women-card" data-reveal>
                    <div class="impact-women-card__icon impact-women-card__icon--pink">
                        <i class="bi bi-mortarboard-fill"></i>
                    </div>
                    <h3>{{ __('public.home_impact_card1_title') }}</h3>
                    <p>{{ __('public.home_impact_card1_desc') }}</p>
                </div>
                <div class="impact-women-card" data-reveal>
                    <div class="impact-women-card__icon impact-women-card__icon--blue">
                        <i class="bi bi-briefcase-fill"></i>
                    </div>
                    <h3>{{ __('public.home_impact_card2_title') }}</h3>
                    <p>{{ __('public.home_impact_card2_desc') }}</p>
                </div>
                <div class="impact-women-card" data-reveal>
                    <div class="impact-women-card__icon impact-women-card__icon--purple">
                        <i class="bi bi-chat-heart-fill"></i>
                    </div>
                    <h3>{{ __('public.home_impact_card3_title') }}</h3>
                    <p>{{ __('public.home_impact_card3_desc') }}</p>
                </div>
                <div class="impact-women-card" data-reveal>
                    <div class="impact-women-card__icon impact-women-card__icon--green">
                        <i class="bi bi-globe-asia-australia"></i>
                    </div>
                    <h3>{{ __('public.home_impact_card4_title') }}</h3>
                    <p>{{ __('public.home_impact_card4_desc') }}</p>
                </div>
            </div>
        </div>
    </section>

    @if($upcomingEvents->isNotEmpty())
    <section class="events-section py-5">
        <div class="events-bg-effects" aria-hidden="true">
            <span class="event-particle particle-1"></span>
            <span class="event-particle particle-2"></span>
        </div>

        <div class="container position-relative">
            <div class="text-center mb-5 events-header" data-reveal>
                <h2 class="fw-bold mb-3 events-title">
                    <i class="bi bi-calendar-event me-3 events-icon"></i>
                    {{ __('public.home_events_title') }}
                </h2>

                <p class="text-muted fs-5 events-subtitle">
                    {{ __('public.home_events_subtitle') }}
                </p>

                <div class="events-title-decoration"></div>
            </div>

            <div class="row g-4" data-reveal-group>
                @foreach($upcomingEvents as $event)
                    <div class="col-lg-4 col-md-6" data-reveal>
                        <div class="card h-100 shadow-sm border-0">
                            @if($event->thumbnail)
                                <img src="{{ asset('storage/' . $event->thumbnail) }}" class="card-img-top" alt="{{ $event->title }}" style="height: 200px; object-fit: cover;" loading="lazy" decoding="async">
                            @else
                                <div class="card-img-top d-flex align-items-center justify-content-center bg-light" style="height: 200px;">
                                    <i class="bi bi-calendar-event fs-1 text-muted"></i>
                                </div>
                            @endif
                            <div class="card-body">
                                <h5 class="card-title fw-bold">{{ $event->title }}</h5>
                                <p class="text-muted small mb-2">
                                    <i class="bi bi-calendar3 me-1"></i>{{ \App\Support\PublicLocalization::formatDate($event->start_date, 'M d, Y') }}
                                    <i class="bi bi-clock ms-2 me-1"></i>{{ $event->start_date->format('H:i') }}
                                </p>
                                <p class="card-text text-muted small">{{ \Illuminate\Support\Str::limit($event->description, 100) }}</p>
                                <a href="{{ route('events.detail', $event->slug) }}" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-info-circle me-1"></i>{{ __('public.view_details') }}
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="text-center mt-4">
                <a href="{{ route('events.index') }}" class="btn btn-primary">
                    <i class="bi {{ $isRtl ? 'bi-arrow-left' : 'bi-arrow-right' }} me-2"></i>{{ __('public.view_all_events') }}
                </a>
            </div>
        </div>
    </section>
    @endif

    <section class="py-5 premium-roadmap-section">
        <div class="roadmap-bg-effects">
            <div class="roadmap-float-icon"><i class="bi bi-router"></i></div>
            <div class="roadmap-float-icon"><i class="bi bi-windows"></i></div>
            <div class="roadmap-float-icon"><i class="bi bi-keyboard"></i></div>
            <div class="roadmap-float-icon"><i class="bi bi-code-slash"></i></div>
            <div class="roadmap-float-icon"><i class="bi bi-ubuntu"></i></div>
            <div class="roadmap-float-icon"><i class="bi bi-shield-check"></i></div>

            <div class="roadmap-particle"></div>
            <div class="roadmap-particle"></div>
            <div class="roadmap-particle"></div>
            <div class="roadmap-particle"></div>
        </div>

        <div class="container" style="position: relative; z-index: 10">
            <div class="text-center mb-5 roadmap-header">
                <div class="roadmap-badge">
                    <i class="bi bi-map"></i>
                    <span>{{ __('public.home_roadmap_badge') }}</span>
                </div>
                <h2 class="fw-bold mb-3 roadmap-title">{{ __('public.home_roadmap_title') }}</h2>
                <p class="roadmap-subtitle">
                    {{ __('public.home_roadmap_subtitle', ['count' => $homeRoadmapStages->count()]) }}
                </p>
            </div>

            @if($homeRoadmapStages->isNotEmpty())
            <div class="compact-roadmap">
                <div class="roadmap-steps">
                    @foreach($homeRoadmapStages as $stage)
                        @if(!$loop->first)
                        <div class="step-arrow">{{ $isRtl ? '←' : '→' }}</div>
                        @endif

                        <div class="step-item">
                            <div class="step-image" aria-hidden="true">
                                <i class="bi {{ $stage->icon ?: 'bi-code-slash' }}"></i>
                            </div>
                            <div class="step-content">
                                <h6>{{ $stage->title }}</h6>
                                @if($stage->duration)
                                <small>{{ $stage->duration }}</small>
                                @endif
                                @if($stage->description)
                                <p>{{ \Illuminate\Support\Str::limit($stage->description, 80) }}</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            <div class="text-center roadmap-cta-container">
                <a href="{{ route('roadmap') }}" class="premium-cta-btn">
                    <div class="btn-shine-effect"></div>
                    <i class="bi bi-rocket-takeoff-fill me-3"></i>{{ __('public.home_roadmap_cta') }}
                </a>
            </div>
        </div>
    </section>

    @if($hasTopStudents)
    <section class="top-students-preview">
        <div class="container">
            <div class="text-center mb-2" data-reveal>
                <span class="section-eyebrow"><i class="bi bi-trophy-fill"></i> {{ __('public.home_top_students_eyebrow') }}</span>
                <h2>{{ __('public.home_top_students_title') }}</h2>
                <p class="subtitle">{{ __('public.home_top_students_subtitle') }}</p>
            </div>

            <div class="top-students-podium" data-reveal-group>
                @php
                    $rankClasses = ['gold', 'silver', 'bronze'];
                    $avatarColors = ['#ffd700', '#c0c0c0', '#cd7f32'];
                @endphp
                @foreach($topStudents as $index => $student)
                    <div class="top-student-card top-student-card--{{ $rankClasses[$index] ?? 'bronze' }}" data-reveal>
                        <div class="top-student-rank-badge top-student-rank-badge--{{ $rankClasses[$index] ?? 'bronze' }}">
                            {{ $index + 1 }}
                        </div>
                        <div class="top-student-avatar" style="background: {{ $avatarColors[$index] ?? '#cd7f32' }};">
                            {{ strtoupper(substr($student->name, 0, 1)) }}
                        </div>
                        <div class="top-student-name">{{ $student->name }}</div>
                        <div class="top-student-xp">{{ number_format($student->xp) }} XP</div>
                        <div class="top-student-xp-label">{{ __('public.home_top_students_xp_label') }}</div>
                    </div>
                @endforeach
            </div>

            <div class="text-center mt-4">
                <a href="{{ route('leaderboard') }}" class="about-preview-cta">
                    <i class="bi bi-bar-chart-fill"></i> {{ __('public.home_top_students_cta') }} <i class="bi {{ $isRtl ? 'bi-arrow-left' : 'bi-arrow-right' }}"></i>
                </a>
            </div>
        </div>
    </section>
    @endif

    @auth
        @if(Auth::user()->role === 'student')
            <section class="py-5 continue-learning-section">
                <div class="container">
                    <h2 class="fw-bold mb-4 continue-learning-title">
                        {{ __('public.home_continue_title') }}
                    </h2>

                    @if($continueLearning->count() > 0)
                        <div class="row g-4">
                            @foreach($continueLearning as $enrollment)
                                <div class="col-lg-3 col-md-6">
                                    <div class="course-card-enhanced">
                                        <div class="continue-card-image">
                                            @if($enrollment->course->thumbnail)
                                                <img src="{{ asset('storage/' . $enrollment->course->thumbnail) }}"
                                                    alt="{{ $enrollment->course->title }}" loading="lazy" decoding="async">
                                            @else
                                                <div class="continue-card-placeholder-img">
                                                    <i class="bi {{ $enrollment->course->category->icon ?? 'bi-book' }}"></i>
                                                </div>
                                            @endif
                                            <div class="continue-card-progress-badge">{{ $enrollment->progress_percentage }}%</div>
                                        </div>
                                        <div class="card-body">
                                            <span class="continue-card-category">{{ \App\Support\PublicLocalization::categoryName($enrollment->course->category?->name, __('public.general')) }}</span>
                                            <h5 class="card-title">{{ $enrollment->course->title }}</h5>
                                            <p class="instructor-text">
                                                <i class="bi bi-person-circle me-1"></i>{{ $enrollment->course->teacher->name ?? __('public.instructor') }}
                                            </p>
                                            <div class="progress-container">
                                                <div class="progress-header">
                                                    <span>{{ __('public.progress') }}</span>
                                                    <span>{{ $enrollment->progress_percentage }}%</span>
                                                </div>
                                                <div class="premium-progress">
                                                    <div class="premium-progress-bar"
                                                        data-progress="{{ $enrollment->progress_percentage }}"></div>
                                                </div>
                                            </div>
                                            <a href="{{ route('student.courses.learn', $enrollment->course->slug) }}"
                                                class="btn btn-premium">
                                                <i class="bi bi-play-circle me-2"></i>{{ __('public.continue_learning') }}
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="empty-section-placeholder"
                            style="background: rgba(255, 255, 255, 0.03); border-color: rgba(31, 143, 255, 0.2);">
                            <div class="empty-section-icon">
                                <i class="bi bi-journal-bookmark"></i>
                            </div>
                            <h4 style="color: white;">{{ __('public.home_continue_empty_title') }}</h4>
                            <p style="color: rgba(255,255,255,0.6);">{{ __('public.home_continue_empty_desc') }}</p>
                            <a href="{{ route('courses.index') }}" class="btn btn-premium mt-3"
                                style="width: auto; display: inline-block; padding: 12px 30px;">
                                <i class="bi bi-search me-2"></i>{{ __('public.browse_courses') }}
                            </a>
                        </div>
                    @endif
                </div>
            </section>
        @endif
    @endauth

    @if($approvedReviews->isNotEmpty())
    <section class="py-5 px-5 gray">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="fw-bold" style="color: #1f8fff">{{ __('public.home_reviews_title') }}</h2>
                <p>{{ __('public.home_reviews_subtitle') }}</p>
            </div>

            <div class="row g-4">
                @foreach($approvedReviews as $review)
                    <div class="col-lg-4 col-md-6">
                        <div class="card h-100 shadow-sm border-0">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="me-3">
                                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                            <i class="bi bi-person-fill fs-5"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <h6 class="mb-0 fw-bold">{{ $review->user->name ?? __('public.anonymous') }}</h6>
                                        <small class="text-muted">{{ $review->course->title ?? '' }}</small>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    @for($i = 1; $i <= 5; $i++)
                                        <i class="bi {{ $i <= $review->rating ? 'bi-star-fill' : 'bi-star' }} text-warning"></i>
                                    @endfor
                                </div>
                                <p class="card-text text-muted small">"{{ $review->comment }}"</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <section class="donation-home-section">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-7">
                    <span class="section-eyebrow"><i class="bi bi-heart-fill"></i> {{ __('public.home_donation_eyebrow') }}</span>
                    <h2>{!! __('public.home_donation_title_html') !!}</h2>
                    <p class="donation-lead">
                        {{ __('public.home_donation_lead') }}
                    </p>

                    <div class="donation-stats-row">
                        <div class="donation-stat-box">
                            <div class="num">${{ number_format($totalDonations) }}</div>
                            <div class="label">{{ __('public.home_donation_raised') }}</div>
                        </div>
                        <div class="donation-stat-box">
                            <div class="num">{{ number_format($totalSupporters) }}</div>
                            <div class="label">{{ __('public.home_donation_supporters') }}</div>
                        </div>
                        <div class="donation-stat-box">
                            <div class="num">{{ number_format($totalStudents) }}</div>
                            <div class="label">{{ __('public.home_donation_students_helped') }}</div>
                        </div>
                    </div>

                    <a href="{{ route('foundation') }}" class="donation-cta-btn">
                        <i class="bi bi-heart-fill"></i> {{ __('public.home_donation_cta') }} <i class="bi {{ $isRtl ? 'bi-arrow-left' : 'bi-arrow-right' }}"></i>
                    </a>
                </div>
                <div class="col-lg-5">
                    <div class="donation-visual-card">
                        <div class="donation-visual-card__glow"></div>
                        <div class="donation-card-content">
                            <div class="donation-heart-icon">
                                <i class="bi bi-heart-fill"></i>
                            </div>
                            <h3>{{ __('public.home_donation_card_title') }}</h3>
                            <p>{{ __('public.home_donation_card_subtitle') }}</p>
                            <div class="donation-impact-bars">
                                @php
                                    $impactBars = [
                                        [
                                            'label'       => \App\Support\PublicLocalization::translateSetting($siteSettings->get('foundation_impact_1_label', 'Course & Curriculum'), 'foundation_impact_1_label'),
                                            'value'       => \App\Support\PublicLocalization::translateSetting($siteSettings->get('foundation_impact_1_value', '100% Free'), 'foundation_impact_1_value'),
                                            'percent'     => (int) $siteSettings->get('foundation_impact_1_percent', 100),
                                            'value_color' => $siteSettings->get('foundation_impact_1_value_color', 'info'),
                                            'bar_color'   => $siteSettings->get('foundation_impact_1_bar_color', 'primary'),
                                        ],
                                        [
                                            'label'       => \App\Support\PublicLocalization::translateSetting($siteSettings->get('foundation_impact_2_label', 'Servers & Platform Infra'), 'foundation_impact_2_label'),
                                            'value'       => \App\Support\PublicLocalization::translateSetting($siteSettings->get('foundation_impact_2_value', 'Funded by Donors'), 'foundation_impact_2_value'),
                                            'percent'     => (int) $siteSettings->get('foundation_impact_2_percent', 85),
                                            'value_color' => $siteSettings->get('foundation_impact_2_value_color', 'warning'),
                                            'bar_color'   => $siteSettings->get('foundation_impact_2_bar_color', 'info'),
                                        ],
                                    ];
                                @endphp
                                @foreach($impactBars as $index => $bar)
                                <div class="impact-bar-item {{ $index > 0 ? 'mt-3' : '' }}">
                                    <div class="d-flex justify-content-between small text-muted mb-1">
                                        <span class="text-light">{{ $bar['label'] }}</span>
                                        <strong class="text-{{ $bar['value_color'] }}">{{ $bar['value'] }}</strong>
                                    </div>
                                    <div class="progress" style="height: 6px; background: rgba(255,255,255,0.1);">
                                        <div class="progress-bar bg-{{ $bar['bar_color'] }}" style="width: {{ max(0, min(100, $bar['percent'])) }}%"></div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            <div class="donation-quote mt-4">
                                <i class="bi bi-quote fs-3 text-primary opacity-50"></i>
                                <p class="small mb-0">"{{ \App\Support\PublicLocalization::translateSetting($siteSettings->get('foundation_quote', 'Empowering one woman with education transforms an entire community.'), 'foundation_quote') }}"</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5 light">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-6">
                    <h2 class="fw-bold mb-4" style="color: #1f8fff">{{ __('public.home_contact_title') }}</h2>
                    <form id="contactForm" data-url="{{ parse_url(route('contact.store'), PHP_URL_PATH) }}">
                        @csrf
                        <input type="hidden" name="category" value="general">
                        <div id="contactAlert" class="alert d-none mb-3"></div>
                        <div class="mb-3">
                            <label for="contactName" class="form-label text-muted">{{ __('public.contact_full_name') }}</label>
                            <input type="text" class="form-control" id="contactName" name="name"
                                value="{{ Auth::check() ? Auth::user()->name : '' }}" required />
                        </div>
                        <div class="mb-3">
                            <label for="contactEmail" class="form-label text-muted">{{ __('public.contact_email') }}</label>
                            <input type="email" class="form-control" id="contactEmail" name="email"
                                value="{{ Auth::check() ? Auth::user()->email : '' }}" required />
                        </div>
                        <div class="mb-3">
                            <label for="contactSubject" class="form-label text-muted">{{ __('public.contact_subject') }}</label>
                            <input type="text" class="form-control" id="contactSubject" name="subject" required />
                        </div>
                        <div class="mb-3">
                            <label for="contactMessage" class="form-label text-muted">{{ __('public.contact_message') }}</label>
                            <textarea class="form-control" id="contactMessage" name="message" rows="5" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg btnLink" id="contactSubmitBtn">
                            <span class="btn-text">{{ __('public.contact_send') }}</span>
                            <span class="btn-loading d-none">
                                <span class="spinner-border spinner-border-sm me-2"></span>{{ __('public.contact_sending') }}
                            </span>
                        </button>
                    </form>
                </div>

                <div class="col-lg-6">
                    <h3 class="fw-bold mb-4" style="color: #1f8fff">
                        {{ __('public.contact_need_help') }}
                    </h3>
                    <div class="contact-info">
                        <div class="d-flex align-items-center mb-3">
                            <i class="bi bi-chat-square-text-fill fs-4 me-3" style="color: #1f8fff"></i>
                            <div>
                                <h6 class="mb-1">{{ __('public.contact_send_us_msg') }}</h6>
                                <p class="text-muted mb-0">{{ __('public.contact_help_desc') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- VIP Course Announcement Popup Modal --}}
    @php
        $vipPromoCourse = (isset($featuredCourses) && $featuredCourses->isNotEmpty())
            ? $featuredCourses->first()
            : \App\Models\Course::with(['teacher', 'category'])->where('is_featured', true)->where('status', '!=', 'draft')->latest()->first();

        if ($vipPromoCourse) {
            $today = \Carbon\Carbon::today();
            $startDate = $vipPromoCourse->start_date ? \Carbon\Carbon::parse($vipPromoCourse->start_date)->startOfDay() : null;
            $endDate = $vipPromoCourse->end_date ? \Carbon\Carbon::parse($vipPromoCourse->end_date)->startOfDay() : null;

            // Schedule & Countdown
            $scheduleCountdown = __('public.flexible_schedule');
            $scheduleDateFormatted = null;
            if ($startDate) {
                $scheduleDateFormatted = \App\Support\PublicLocalization::formatDate($startDate, 'M d, Y');
                if ($startDate->greaterThan($today)) {
                    $daysRemaining = (int) $today->diffInDays($startDate, false);
                    if ($daysRemaining === 0) {
                        $scheduleCountdown = __('public.starts_today');
                    } elseif ($daysRemaining === 1) {
                        $scheduleCountdown = __('public.starts_tomorrow_left');
                    } else {
                        $scheduleCountdown = __('public.starts_in_days', ['days' => $daysRemaining]);
                    }
                } elseif ($startDate->equalTo($today)) {
                    $scheduleCountdown = __('public.starts_today');
                } else {
                    $scheduleCountdown = __('public.ongoing_course');
                }
            }

            // Duration (Bootcamp days / Weeks / Months / Hours)
            $durationFormatted = null;
            if ($startDate && $endDate) {
                $diffDays = (int) $startDate->diffInDays($endDate, false) + 1;
                if ($diffDays > 0) {
                    if ($diffDays <= 21) {
                        $durationFormatted = __('public.bootcamp_days', ['days' => $diffDays]);
                    } elseif ($diffDays <= 60) {
                        $weeks = max(1, (int) round($diffDays / 7));
                        $durationFormatted = __('public.weeks_program', ['weeks' => $weeks]);
                    } else {
                        $months = max(1, (int) round($diffDays / 30));
                        $durationFormatted = __('public.months_program', ['months' => $months]);
                    }
                }
            }
            if (!$durationFormatted && $vipPromoCourse->duration_hours) {
                $durationFormatted = __('public.hours_label_title', ['hours' => $vipPromoCourse->duration_hours]);
            }

            $thumbUrl = 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=600&h=380&fit=crop';
            if ($vipPromoCourse->thumbnail) {
                $thumbUrl = Str::startsWith($vipPromoCourse->thumbnail, ['http://', 'https://'])
                    ? $vipPromoCourse->thumbnail
                    : asset('storage/' . $vipPromoCourse->thumbnail);
            }

            $teacherAvatarUrl = null;
            if ($vipPromoCourse->teacher && $vipPromoCourse->teacher->avatar) {
                $teacherAvatarUrl = Str::startsWith($vipPromoCourse->teacher->avatar, ['http://', 'https://'])
                    ? $vipPromoCourse->teacher->avatar
                    : asset('storage/' . $vipPromoCourse->teacher->avatar);
            }
        }
    @endphp

    @if($vipPromoCourse)
        <div id="edvoraVipPopupModal" class="edvora-vip-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="vipModalTitle" style="display: none;">
            <div class="edvora-vip-modal-card">
                <!-- Top Header: VIP Pill & Close Button -->
                <div class="edvora-vip-modal-topbar">
                    <div class="edvora-vip-badge-pill">
                        <i class="bi bi-star-fill"></i>
                        <span>{{ __('public.vip_class') }}</span>
                    </div>
                    <button type="button" class="edvora-vip-modal-close-btn" id="closeVipModalXBtn" aria-label="{{ __('public.close') }}">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <!-- Fitted Poster Box (Fully accommodates vertical or landscape posters without cropping) -->
                <div class="edvora-vip-poster-box">
                    <div class="edvora-vip-poster-ambient" style="background-image: url('{{ $thumbUrl }}');"></div>
                    <img src="{{ $thumbUrl }}"
                         alt="{{ $vipPromoCourse->title }}"
                         class="edvora-vip-poster-img"
                         loading="lazy"
                         onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=600&h=380&fit=crop';">
                </div>

                <!-- Minimal Content -->
                <div class="edvora-vip-modal-content">
                    <h3 class="edvora-vip-modal-title" id="vipModalTitle">
                        {{ $vipPromoCourse->title }}
                    </h3>

                    <div class="edvora-vip-teacher-row">
                        @if($teacherAvatarUrl)
                            <img src="{{ $teacherAvatarUrl }}" alt="{{ $vipPromoCourse->teacher->name ?? __('public.instructor') }}" class="edvora-vip-teacher-avatar">
                        @else
                            <div class="edvora-vip-teacher-avatar-fallback">
                                <i class="bi bi-person-fill"></i>
                            </div>
                        @endif
                        <div class="edvora-vip-teacher-meta">
                            <span class="edvora-vip-teacher-label">{{ __('public.instructor') }}</span>
                            <span class="edvora-vip-teacher-name">{{ $vipPromoCourse->teacher->name ?? __('public.edvora_senior_instructor') }}</span>
                        </div>
                    </div>

                    <div class="edvora-vip-meta-grid">
                        <div class="edvora-vip-meta-item">
                            <div class="edvora-vip-meta-icon">
                                <i class="bi bi-calendar2-week"></i>
                            </div>
                            <div class="edvora-vip-meta-text">
                                <span class="edvora-vip-meta-label">{{ __('public.schedule') }}</span>
                                <span class="edvora-vip-meta-value">{{ $scheduleCountdown }}</span>
                                @if($scheduleDateFormatted)
                                    <span class="edvora-vip-meta-sub">{{ $scheduleDateFormatted }}</span>
                                @endif
                            </div>
                        </div>

                        @if($durationFormatted)
                        <div class="edvora-vip-meta-item">
                            <div class="edvora-vip-meta-icon">
                                <i class="bi bi-hourglass-split"></i>
                            </div>
                            <div class="edvora-vip-meta-text">
                                <span class="edvora-vip-meta-label">{{ __('public.duration') }}</span>
                                <span class="edvora-vip-meta-value">{{ $durationFormatted }}</span>
                            </div>
                        </div>
                        @endif
                    </div>

                    <div class="edvora-vip-actions">
                        <a href="{{ route('courses.detail', $vipPromoCourse->slug) }}" class="btn-vip-modal-enroll" id="vipModalEnrollBtn">
                            <span>{{ __('public.view_course_details') }}</span>
                            <i class="bi {{ $isRtl ? 'bi-arrow-left' : 'bi-arrow-right' }}"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const vipModal = document.getElementById('edvoraVipPopupModal');
            if (!vipModal) return;

            // Check if dismissed in this session
            const isDismissed = sessionStorage.getItem('edvora_vip_modal_dismissed');
            if (isDismissed) return;

            // Show after 1.2s delay for smooth entrance
            setTimeout(() => {
                vipModal.style.display = 'flex';
                // Trigger reflow for smooth transition
                void vipModal.offsetWidth;
                vipModal.classList.add('is-visible');
            }, 1200);

            function closeVipModal() {
                vipModal.classList.remove('is-visible');
                sessionStorage.setItem('edvora_vip_modal_dismissed', 'true');
                setTimeout(() => {
                    vipModal.style.display = 'none';
                }, 350);
            }

            const closeBtn = document.getElementById('closeVipModalXBtn');
            const dismissBtn = document.getElementById('dismissVipModalBtn');
            if (closeBtn) closeBtn.addEventListener('click', closeVipModal);
            if (dismissBtn) dismissBtn.addEventListener('click', closeVipModal);

            vipModal.addEventListener('click', function (e) {
                if (e.target === vipModal) {
                    closeVipModal();
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && vipModal.classList.contains('is-visible')) {
                    closeVipModal();
                }
            });
        });
    </script>
    <script src="{{ asset('assets/js/home-hero.js') }}" defer></script>
    <script src="{{ asset('assets/js/home-roadmap.js') }}" defer></script>
    <script src="{{ asset('assets/js/continue-learning.js') }}" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const defaultVideo = "{{ asset('assets/videos/how_create_account.mp4') }}";
            const modalBackdrop = document.createElement('div');
            modalBackdrop.className = 'hero-video-modal';
            modalBackdrop.style.display = 'none';
            modalBackdrop.innerHTML = `
                <div class="hero-video-modal-backdrop">
                    <div class="hero-video-modal-content">
                        <div class="hero-video-modal-header">
                            <h5 class="hero-video-modal-title">{{ __('public.video') }}</h5>
                            <button type="button" class="hero-video-modal-close">&times;</button>
                        </div>
                        <div class="hero-video-modal-body">
                            <video controls class="hero-video-player">
                                <source src="" type="video/mp4">
                                {{ __('public.video_unsupported') }}
                            </video>
                        </div>
                    </div>
                </div>
            `;
            document.body.appendChild(modalBackdrop);

            const video = modalBackdrop.querySelector('video');
            const source = video.querySelector('source');
            const titleEl = modalBackdrop.querySelector('.hero-video-modal-title');
            const closeBtn = modalBackdrop.querySelector('.hero-video-modal-close');
            const outer = modalBackdrop.querySelector('.hero-video-modal-backdrop');

            function openModal(src, title) {
                source.src = src;
                titleEl.textContent = title || @json(__('public.video'));
                modalBackdrop.style.display = 'block';
                video.load();
                video.play();
            }

            function closeModal() {
                modalBackdrop.style.display = 'none';
                video.pause();
                source.src = '';
                video.load();
            }

            closeBtn.addEventListener('click', closeModal);
            outer.addEventListener('click', function (e) {
                if (e.target === outer) closeModal();
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') closeModal();
            });

            document.querySelectorAll('[data-video-toggle]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    openModal(btn.dataset.video || defaultVideo, btn.dataset.title || @json(__('public.watch_demo')));
                });
            });
        });
    </script>
    <script src="{{ asset('assets/js/home-hero.js') }}?v={{ file_exists(public_path('assets/js/home-hero.js')) ? filemtime(public_path('assets/js/home-hero.js')) : time() }}" defer></script>
    <script src="{{ asset('assets/js/contact-form.js') }}" defer></script>
    <script>
        function recentCoursesScroll(direction) {
            const track = document.getElementById('recentCoursesTrack');
            if (!track) return;
            const item = track.querySelector('.recent-courses-carousel__item');
            const scrollAmount = item ? item.offsetWidth + 22 : track.clientWidth * 0.8;
            const effectiveDir = document.documentElement.dir === 'rtl' ? -direction : direction;
            track.scrollBy({ left: scrollAmount * effectiveDir, behavior: 'smooth' });
        }
    </script>
@endpush
