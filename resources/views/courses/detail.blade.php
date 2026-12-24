@extends('layouts.app')

@php
    $isRtl = \App\Support\PublicLocalization::isRtl();
    $courseUrl = route('courses.detail', $course->slug);
    $courseImage = $course->thumbnail ? (Str::startsWith($course->thumbnail, 'http') ? $course->thumbnail : asset('storage/' . $course->thumbnail)) : 'https://images.unsplash.com/photo-1501504905252-473c47e087f8?auto=format&fit=crop&w=1200&q=80';
    if ($course->thumbnail && !Str::startsWith($course->thumbnail, 'http')) {
        $localThumb = public_path('storage/' . ltrim($course->thumbnail, '/'));
        if (is_file($localThumb)) {
            $courseImage .= '?v=' . filemtime($localThumb);
        }
    }
    $courseDescription = (string) \Illuminate\Support\Str::of(strip_tags($course->description ?? ''))
        ->squish()
        ->limit(155, '');
    $lessons = $course->lessons ?? collect();
    $courseSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Course',
                'name' => $course->title,
                'description' => $courseDescription,
                'url' => $courseUrl,
                'image' => $courseImage,
                'provider' => [
                    '@type' => 'Organization',
                    'name' => 'Edvora Tech',
                    'url' => url('/'),
                ],
                'educationalLevel' => ucfirst($course->level),
                'timeRequired' => 'PT' . max(1, (int) $course->duration_hours) . 'H',
                'courseMode' => 'online',
                'isAccessibleForFree' => true,
                'offers' => [
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'USD',
                    'availability' => 'https://schema.org/InStock',
                ],
            ],
            [
                '@type' => 'FAQPage',
                'mainEntity' => [
                    [
                        '@type' => 'Question',
                        'name' => 'Is ' . $course->title . ' free?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Yes. This Edvora course is free for learners.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'What level is this course?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'This course is designed for ' . $course->level . ' learners.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'How long does this course take?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'The course includes approximately ' . $course->duration_hours . ' hours of learning content.',
                        ],
                    ],
                ],
            ],
        ],
    ];

    if ($course->teacher) {
        $courseSchema['@graph'][0]['hasCourseInstance'] = [
            '@type' => 'CourseInstance',
            'courseMode' => 'online',
            'instructor' => [
                '@type' => 'Person',
                'name' => $course->teacher->name,
            ],
        ];
    }

    $detailDateStatus = \App\Support\PublicLocalization::courseDateStatus($course, true);
    $courseLevelText = \App\Support\PublicLocalization::levelLabel($course->level);
    $courseCategoryText = \App\Support\PublicLocalization::categoryName($course->category?->name, __('public.general'));
@endphp

@section('title', __('public.course_detail_title', ['title' => $course->title]))
@section('meta_description', __('public.course_detail_meta', ['title' => $course->title, 'desc' => $courseDescription]))
@section('canonical', $courseUrl)
@section('meta_image', $courseImage)
@section('meta_type', 'website')

@push('structured_data')
<script type="application/ld+json">{!! json_encode($courseSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@push('styles')
<link rel="preload" as="image" href="{{ $courseImage }}" fetchpriority="high">
<link href="{{ asset('assets/css/course-detail-redesign.css') }}?v={{ file_exists(public_path('assets/css/course-detail-redesign.css')) ? filemtime(public_path('assets/css/course-detail-redesign.css')) : time() }}" rel="stylesheet" />
@endpush

@section('content')

    <!-- 1. Hero Section -->
    <section class="course-detail-hero">
        <div class="hero-aurora" aria-hidden="true"></div>
        <div class="container hero-content-wrapper">
            <div class="row align-items-center">

                <!-- Hero Content -->
                <div class="col-lg-7">
                    <!-- Badges -->
                    <div class="hero-badges mb-4 d-flex gap-2 flex-wrap">
                        @if($course->is_featured)
                            <span class="badge badge-featured-vip">
                                <i class="bi bi-star-fill text-warning me-1"></i> {{ __('public.vip_featured_course') }}
                            </span>
                        @endif
                        <span class="badge badge-category">
                            <i class="bi bi-tag-fill me-1"></i> {{ $courseCategoryText }}
                        </span>
                        <span class="badge">
                            <i class="bi bi-bar-chart-fill me-1"></i> {{ $courseLevelText }}
                        </span>
                        <span class="badge bg-success bg-opacity-25 text-success border-0">
                            <i class="bi bi-unlock-fill me-1"></i> {{ __('public.free_access') }}
                        </span>
                        <span class="badge {{ $detailDateStatus['badge_class'] }}">
                            <i class="{{ $detailDateStatus['icon'] }} me-1"></i> {{ $detailDateStatus['badge_text'] }}
                        </span>
                    </div>

                    <!-- Title -->
                    <h1 class="hero-title">{{ $course->title }}</h1>

                    <!-- Description -->
                    <div class="hero-desc">
                        {{ Str::limit(strip_tags($course->description ?? ''), 200) }}
                    </div>

                    <!-- Stats Pills -->
                    <div class="hero-stats-grid">
                        <div class="stat-pill">
                            <i class="bi bi-people-fill"></i>
                            <div class="stat-pill-content">
                                <span class="stat-pill-val">{{ number_format($course->enrolled_count) }}</span>
                                <span class="stat-pill-label">{{ __('public.stat_students') }}</span>
                            </div>
                        </div>
                        <div class="stat-pill">
                            <i class="bi bi-star-fill text-warning"></i>
                            <div class="stat-pill-content">
                                <span class="stat-pill-val">{{ number_format($course->rating, 1) }}</span>
                                <span class="stat-pill-label">{{ __('public.rating') }}</span>
                            </div>
                        </div>
                        <div class="stat-pill">
                            <i class="bi bi-clock-fill"></i>
                            <div class="stat-pill-content">
                                <span class="stat-pill-val">{{ __('public.hours_short', ['hours' => $course->duration_hours]) }}</span>
                                <span class="stat-pill-label">{{ __('public.duration') }}</span>
                            </div>
                        </div>
                        @if($course->has_certificate)
                        <div class="stat-pill">
                            <i class="bi bi-award-fill text-success"></i>
                            <div class="stat-pill-content">
                                <span class="stat-pill-val">{{ __('public.yes') }}</span>
                                <span class="stat-pill-label">{{ __('public.certificate') }}</span>
                            </div>
                        </div>
                        @endif
                    </div>

                    @php
                        $refWelcome = session('referral_welcome');
                        $refCode = request('ref') ?? session('teacher_referral_code') ?? request()->cookie('edvora_ref');
                        if (!$refWelcome && $refCode) {
                            $foundRef = \App\Models\TeacherReferral::with('teacher')->where('code', $refCode)->where('course_id', $course->id)->first();
                            if ($foundRef) {
                                $refWelcome = ['teacher_name' => $foundRef->teacher->name, 'code' => $foundRef->code];
                            }
                        }
                    @endphp

                    @if($refWelcome)
                        <div class="alert alert-info d-flex align-items-center gap-3 mb-4 rounded-4 border-0 text-white shadow-sm"
                             style="background: linear-gradient(135deg, rgba(31,143,255,0.18), rgba(99,102,241,0.18)); border: 1px solid rgba(125,211,252,0.24); border-inline-start: 4px solid #1F8FFF !important;">
                            <div class="d-flex align-items-center justify-content-center rounded-circle bg-primary bg-opacity-25" style="width: 40px; height: 40px; flex-shrink: 0;">
                                <i class="bi bi-person-check-fill fs-5 text-warning"></i>
                            </div>
                            <div>
                                <div class="fw-bold" style="font-size: 0.95rem;">{{ __('public.invited_by_teacher', ['name' => $refWelcome['teacher_name']]) }}</div>
                                <div class="small opacity-90">{{ __('public.invited_by_desc', ['teacher' => $course->teacher->name ?? __('public.the_instructor')]) }}</div>
                            </div>
                        </div>
                    @endif

                    <!-- Call to Action -->
                    @if($course->isEnrollmentClosed())
                        <div class="alert alert-secondary d-flex align-items-center gap-2 mb-4 rounded-3 border-0 bg-secondary bg-opacity-25 text-white" role="alert">
                            <i class="bi bi-info-circle-fill fs-5 text-warning"></i>
                            <div>
                                <strong class="text-warning">{{ __('public.enrollment_closed_prefix') }}</strong>
                                @if($course->is_enrollment_closed)
                                    {{ __('public.enrollment_closed_by_instructor') }}
                                @elseif($course->isCompleted())
                                    {{ __('public.enrollment_closed_concluded', ['date' => $course->end_date ? \App\Support\PublicLocalization::formatDate($course->end_date, 'M d, Y') : __('public.the_scheduled_date')]) }}
                                @elseif($course->isFull())
                                    {{ __('public.enrollment_closed_full') }}
                                @else
                                    {{ __('public.enrollment_closed_after_days') }}
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="hero-actions d-flex gap-3 flex-wrap">
                        @auth
                            @if($isEnrolled)
                                <a href="{{ route('student.courses.learn', $course->slug) }}" class="btn btn-enroll-primary">
                                    <i class="bi bi-play-circle-fill"></i> {{ __('public.go_to_course_enrolled') }}
                                </a>
                            @elseif($course->isEnrollmentClosed())
                                <button class="btn btn-secondary opacity-75" disabled style="cursor: not-allowed;" title="{{ __('public.enrollment_closed_tooltip') }}">
                                    <i class="bi bi-calendar-x-fill me-1"></i> {{ __('public.enrollment_closed') }}
                                </button>
                            @else
                                <button class="btn btn-enroll-primary enroll-btn"
                                        id="enrollBtn"
                                        data-url="{{ parse_url(route('courses.enroll', $course->id), PHP_URL_PATH) }}">
                                    <i class="bi bi-lightning-charge-fill text-warning"></i> {{ __('public.enroll_now') }}
                                </button>
                            @endif

                            <button class="btn btn-wishlist-glass {{ $isWishlisted ? 'is-wishlisted' : '' }}"
                                    id="wishlistBtn"
                                    data-url="{{ parse_url(route('courses.wishlist.toggle', $course->id), PHP_URL_PATH) }}"
                                    data-wishlisted="{{ $isWishlisted ? '1' : '0' }}">
                                <i class="bi {{ $isWishlisted ? 'bi-heart-fill' : 'bi-heart' }}"></i>
                                <span class="wishlist-text">{{ $isWishlisted ? __('public.in_wishlist') : __('public.add_to_wishlist') }}</span>
                            </button>
                        @else
                            @if($course->isEnrollmentClosed())
                                <button class="btn btn-secondary opacity-75" disabled style="cursor: not-allowed;" title="{{ __('public.enrollment_closed_tooltip') }}">
                                    <i class="bi bi-calendar-x-fill me-1"></i> {{ __('public.enrollment_closed') }}
                                </button>
                            @else
                                <a href="{{ route('login') }}" class="btn btn-enroll-primary">
                                    <i class="bi bi-box-arrow-in-right"></i> {{ __('public.login_to_enroll') }}
                                </a>
                            @endif
                            <a href="{{ route('login') }}" class="btn btn-wishlist-glass">
                                <i class="bi bi-heart"></i> {{ __('public.login_to_wishlist') }}
                            </a>
                        @endauth
                    </div>
                </div>

                <!-- Hero Cover Showcase -->
                <div class="col-lg-5">
                    <figure class="course-cover-showcase">
                        <div class="cover-frame">
                            <img src="{{ $courseImage }}"
                                 alt="{{ $course->title }}"
                                 width="960"
                                 height="540"
                                 fetchpriority="high"
                                 decoding="async">

                            <div class="cover-scrim" aria-hidden="true"></div>

                            <div class="cover-topline">
                                <span class="cover-chip">
                                    <i class="bi bi-tag-fill" aria-hidden="true"></i>
                                    <span class="cover-chip-text">{{ $courseCategoryText }}</span>
                                </span>
                                @if($course->rating > 0)
                                    <span class="cover-chip cover-chip--rating">
                                        <i class="bi bi-star-fill" aria-hidden="true"></i>
                                        <span>{{ number_format($course->rating, 1) }}</span>
                                    </span>
                                @endif
                            </div>

                            <figcaption class="cover-caption">
                                <div class="cover-caption-text">
                                    <span class="cover-caption-label">{{ __('public.your_instructor') }}</span>
                                    <span class="cover-caption-value">{{ $course->teacher?->name ?: __('public.edvora_instructor') }}</span>
                                </div>
                                <a href="#curriculum"
                                   class="cover-play"
                                   aria-label="{{ __('public.course_curriculum') }}"
                                   title="{{ __('public.course_curriculum') }}">
                                    <i class="bi bi-play-fill" aria-hidden="true"></i>
                                </a>
                            </figcaption>
                        </div>

                        <div class="cover-meta" role="group" aria-label="{{ __('public.course_overview') }}">
                            <div class="cover-meta-item">
                                <span class="cover-meta-value">{{ number_format($course->enrolled_count) }}</span>
                                <span class="cover-meta-label">{{ __('public.stat_students') }}</span>
                            </div>
                            <div class="cover-meta-item">
                                <span class="cover-meta-value">{{ $lessons->count() }}</span>
                                <span class="cover-meta-label">{{ __('public.lessons') }}</span>
                            </div>
                            <div class="cover-meta-item">
                                <span class="cover-meta-value">{{ __('public.hours_short', ['hours' => $course->duration_hours]) }}</span>
                                <span class="cover-meta-label">{{ __('public.duration') }}</span>
                            </div>
                        </div>
                    </figure>
                </div>

            </div>
        </div>
    </section>

    <!-- 2. Main Content (Clean & Readable) -->
    <div class="detail-main-bg py-5">
        <div class="container">
            <div class="row g-5">

                <!-- Left Column (Content) -->
                <div class="col-lg-8">

                    <!-- Course Overview -->
                    <section class="mb-5">
                        <h2 class="section-title"><i class="bi bi-info-circle-fill"></i> {{ __('public.course_overview') }}</h2>
                        <div class="content-card">
                            <div class="overview-text mb-4">
                                {!! $course->description !!}
                            </div>

                            <div class="course-features-grid">
                                <div class="feature-item">
                                    <div class="feature-icon"><i class="bi bi-bar-chart-steps"></i></div>
                                    <div class="feature-text">
                                        <span class="feature-text-label">{{ __('public.level') }}</span>
                                        <span class="feature-text-val">{{ $courseLevelText }}</span>
                                    </div>
                                </div>
                                <div class="feature-item">
                                    <div class="feature-icon"><i class="bi bi-clock-history"></i></div>
                                    <div class="feature-text">
                                        <span class="feature-text-label">{{ __('public.duration') }}</span>
                                        <span class="feature-text-val">{{ __('public.hours_label_title', ['hours' => $course->duration_hours]) }}</span>
                                    </div>
                                </div>
                                <div class="feature-item">
                                    <div class="feature-icon"><i class="bi bi-tags-fill"></i></div>
                                    <div class="feature-text">
                                        <span class="feature-text-label">{{ __('public.category') }}</span>
                                        <span class="feature-text-val">{{ $courseCategoryText }}</span>
                                    </div>
                                </div>
                                <div class="feature-item">
                                    <div class="feature-icon"><i class="bi bi-globe"></i></div>
                                    <div class="feature-text">
                                        <span class="feature-text-label">{{ __('public.language') }}</span>
                                        <span class="feature-text-val">{{ __('public.course_lang_english') }}</span>
                                    </div>
                                </div>
                                @if($course->start_date || $course->end_date)
                                <div class="feature-item">
                                    <div class="feature-icon"><i class="bi bi-calendar3"></i></div>
                                    <div class="feature-text">
                                        <span class="feature-text-label">{{ __('public.course_schedule') }}</span>
                                        <span class="feature-text-val">
                                            {{ \App\Support\PublicLocalization::courseScheduleRange($course) }}
                                        </span>
                                    </div>
                                </div>
                                <div class="feature-item">
                                    <div class="feature-icon"><i class="{{ $detailDateStatus['icon'] }}"></i></div>
                                    <div class="feature-text">
                                        <span class="feature-text-label">{{ __('public.status') }}</span>
                                        <span class="feature-text-val fw-bold {{ $detailDateStatus['type'] === 'upcoming' ? 'text-info' : ($detailDateStatus['type'] === 'ongoing' ? 'text-warning' : 'text-success') }}">
                                            {{ $detailDateStatus['countdown_text'] }}
                                        </span>
                                    </div>
                                </div>
                                @endif
                            </div>
                        </div>
                    </section>

                    <!-- What You'll Learn -->
                    <section class="mb-5">
                        <h2 class="section-title"><i class="bi bi-check2-square"></i> {{ __('public.what_you_will_learn') }}</h2>
                        <div class="content-card bg-transparent border-0 shadow-none p-0">
                            <div class="learning-list">
                                @forelse($lessons->take(6) as $lesson)
                                    <div class="learning-item">
                                        <i class="bi bi-check-circle-fill"></i>
                                        <span>{{ __('public.learn_lesson_item', ['lesson' => $lesson->title]) }}</span>
                                    </div>
                                @empty
                                    <div class="learning-item">
                                        <i class="bi bi-check-circle-fill"></i>
                                        <span>{{ __('public.learn_fallback_1', ['level' => $courseLevelText]) }}</span>
                                    </div>
                                    <div class="learning-item">
                                        <i class="bi bi-check-circle-fill"></i>
                                        <span>{{ __('public.learn_fallback_2') }}</span>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </section>

                    <!-- Curriculum -->
                    <section class="mb-5" id="curriculum">
                        <h2 class="section-title"><i class="bi bi-journal-code"></i> {{ __('public.course_curriculum') }}</h2>
                        @php
                            $totalDuration = $lessons->sum('duration_minutes');
                        @endphp

                        @if($lessons->isEmpty())
                            <div class="content-card text-center py-5 bg-white">
                                <i class="bi bi-folder2-open display-1 text-black-50 mb-3"></i>
                                <h4 class="fw-bold">{{ __('public.curriculum_coming_soon') }}</h4>
                                <p class="text-muted mb-0">{{ __('public.curriculum_preparing') }}</p>
                            </div>
                        @else
                            <div class="d-flex align-items-center mb-4 text-muted fw-bold">
                                <i class="bi bi-collection-play-fill text-primary me-2 fs-5"></i>
                                <span>{{ __('public.lessons_count', ['count' => $lessons->count()]) }}</span>
                                <span class="mx-3 opacity-25">|</span>
                                <i class="bi bi-stopwatch-fill text-primary me-2 fs-5"></i>
                                <span>{{ __('public.total_length_hm', ['hours' => floor($totalDuration / 60), 'minutes' => $totalDuration % 60]) }}</span>
                            </div>

                            <div class="accordion curriculum-accordion" id="curriculumAccordion">
                                @foreach($lessons as $index => $lesson)
                                <div class="accordion-item curriculum-item">
                                    <h2 class="accordion-header" id="heading-{{ $lesson->id }}">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-{{ $lesson->id }}" aria-expanded="false" aria-controls="collapse-{{ $lesson->id }}">
                                            <div class="curriculum-icon me-3">
                                                {{ $lesson->order }}
                                            </div>
                                            <span class="lesson-title">{{ $lesson->title }}</span>

                                            <div class="lesson-meta">
                                                @if($lesson->duration_minutes)
                                                    <span><i class="bi bi-clock-history me-1"></i>{{ __('public.minutes_short', ['minutes' => $lesson->duration_minutes]) }}</span>
                                                @endif
                                            </div>
                                        </button>
                                    </h2>
                                    <div id="collapse-{{ $lesson->id }}" class="accordion-collapse collapse" aria-labelledby="heading-{{ $lesson->id }}" data-bs-parent="#curriculumAccordion">
                                        <div class="accordion-body">
                                            @if($lesson->description)
                                                <p class="mb-0">{{ $lesson->description }}</p>
                                            @else
                                                <p class="mb-0 text-muted fst-italic">{{ __('public.no_additional_description') }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        @endif
                    </section>

                    <!-- FAQs -->
                    <section class="mb-5">
                        <h2 class="section-title"><i class="bi bi-chat-quote-fill"></i> {{ __('public.faq_heading') }}</h2>
                        <div class="accordion faq-accordion" id="courseFaqAccordion">
                            <div class="accordion-item">
                                <h3 class="accordion-header" id="courseFaqFreeHeading">
                                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#courseFaqFree">
                                        {{ __('public.faq_free_q', ['title' => $course->title]) }}
                                    </button>
                                </h3>
                                <div id="courseFaqFree" class="accordion-collapse collapse show" data-bs-parent="#courseFaqAccordion">
                                    <div class="accordion-body">{{ __('public.faq_free_a') }}</div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h3 class="accordion-header" id="courseFaqLevelHeading">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#courseFaqLevel">
                                        {{ __('public.faq_level_q') }}
                                    </button>
                                </h3>
                                <div id="courseFaqLevel" class="accordion-collapse collapse" data-bs-parent="#courseFaqAccordion">
                                    <div class="accordion-body">{!! __('public.faq_level_a_html', ['level' => e($courseLevelText)]) !!}</div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h3 class="accordion-header" id="courseFaqEnrollmentHeading">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#courseFaqEnrollment">
                                        {{ __('public.faq_register_q') }}
                                    </button>
                                </h3>
                                <div id="courseFaqEnrollment" class="accordion-collapse collapse" data-bs-parent="#courseFaqAccordion">
                                    <div class="accordion-body">
                                        @if($course->isCompleted())
                                            {{ __('public.faq_register_a_completed') }}
                                        @else
                                            {{ __('public.faq_register_a_open') }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                </div>

                <!-- Right Column (Sidebar) -->
                <div class="col-lg-4">
                    <div class="sidebar-sticky">

                        <!-- Instructor Profile -->
                        <div class="instructor-card mb-4">
                            <h4 class="fw-bold mb-4" style="color: #0f172a;">{{ __('public.your_instructor') }}</h4>
                            <div class="instructor-avatar-wrap">
                                <img src="{{ $course->teacher && $course->teacher->avatar ? (str_starts_with($course->teacher->avatar, 'http') ? $course->teacher->avatar : asset('storage/' . $course->teacher->avatar)) : 'https://ui-avatars.com/api/?name=' . urlencode(($course->teacher && $course->teacher->name) ? $course->teacher->name : 'Instructor') . '&size=200&background=random' }}"
                                    alt="{{ ($course->teacher && $course->teacher->name) ? $course->teacher->name : __('public.instructor') }}"
                                    width="104" height="104" decoding="async" referrerpolicy="no-referrer">
                            </div>
                            <h3 class="instructor-name">{{ ($course->teacher && $course->teacher->name) ? $course->teacher->name : __('public.edvora_instructor') }}</h3>
                            <div class="instructor-title">{{ ($course->teacher && $course->teacher->department) ? \App\Support\PublicLocalization::categoryName($course->teacher->department) : ($course->category ? $courseCategoryText : __('public.subject_expert')) }}</div>

                            @php
                                $bio = ($course->teacher && $course->teacher->bio) ? $course->teacher->bio : '';
                                $bio = preg_replace('/^(\S{3,20})\1{3,}$/', '', $bio);
                                $bio = \Illuminate\Support\Str::limit($bio, 120);
                            @endphp
                            <p class="instructor-bio">
                                {{ $bio ?: __('public.instructor_default_bio') }}
                            </p>

                            @php $teacherProfile = ($course->teacher && $course->teacher->teacher) ? $course->teacher->teacher : null; @endphp
                            <div class="instructor-stats">
                                <div class="istat-item">
                                    <span class="istat-val">{{ $teacherProfile ? number_format($teacherProfile->total_students) : '5k+' }}</span>
                                    <span class="istat-label">{{ __('public.stat_students') }}</span>
                                </div>
                                <div class="istat-item">
                                    <span class="istat-val">{{ $teacherProfile ? $teacherProfile->total_courses : '12' }}</span>
                                    <span class="istat-label">{{ __('public.stat_courses') }}</span>
                                </div>
                                <div class="istat-item">
                                    <span class="istat-val"><i class="bi bi-star-fill text-warning me-1"></i>{{ $teacherProfile ? $teacherProfile->rating : '4.8' }}</span>
                                    <span class="istat-label">{{ __('public.rating') }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Course Benefits -->
                        <div class="content-card mb-4 p-4">
                            <h5 class="fw-bold mb-4" style="color: #0f172a;">{{ __('public.course_benefits') }}</h5>
                            <ul class="list-unstyled mb-0 d-flex flex-column gap-3">
                                <li class="d-flex align-items-center gap-3">
                                    <i class="bi bi-unlock-fill text-primary fs-5"></i>
                                    <span class="fw-bold text-secondary">{{ __('public.benefit_free') }}</span>
                                </li>
                                @if($course->has_lifetime_access !== false)
                                <li class="d-flex align-items-center gap-3">
                                    <i class="bi bi-infinity text-success fs-5"></i>
                                    <span class="fw-bold text-secondary">{{ __('public.benefit_lifetime') }}</span>
                                </li>
                                @endif
                                @if($course->has_mobile_access !== false)
                                <li class="d-flex align-items-center gap-3">
                                    <i class="bi bi-phone-fill text-info fs-5"></i>
                                    <span class="fw-bold text-secondary">{{ __('public.benefit_mobile_desktop') }}</span>
                                </li>
                                @endif
                                @if($course->has_certificate)
                                <li class="d-flex align-items-center gap-3">
                                    <i class="bi bi-patch-check-fill text-warning fs-5"></i>
                                    <span class="fw-bold text-secondary">{{ __('public.benefit_certificate') }}</span>
                                </li>
                                @endif
                            </ul>
                        </div>

                        <!-- Related Courses -->
                        @if($related->isNotEmpty())
                        <div class="content-card p-4">
                            <h5 class="fw-bold mb-4" style="color: #0f172a;">{{ __('public.related_courses') }}</h5>
                            <div class="d-flex flex-column gap-3">
                                @foreach($related as $rel)
                                <a href="{{ route('courses.detail', $rel->slug) }}" class="related-course-item">
                                    <img src="{{ $rel->thumbnail ? asset('storage/' . $rel->thumbnail) : 'https://images.unsplash.com/photo-1501504905252-473c47e087f8?w=152&h=116&fit=crop' }}"
                                         alt="{{ $rel->title }}" class="related-thumb"
                                         width="76" height="58" loading="lazy" decoding="async">
                                    <div class="related-info">
                                        <h6 class="related-title">{{ $rel->title }}</h6>
                                        <span class="related-meta"><i class="bi bi-people-fill me-1"></i>{{ __('public.students_count_lower', ['count' => number_format($rel->enrolled_count)]) }}</span>
                                    </div>
                                </a>
                                @endforeach
                            </div>
                        </div>
                        @endif

                    </div>
                </div>

            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script src="{{ asset('assets/js/course-detail.js') }}?v={{ file_exists(public_path('assets/js/course-detail.js')) ? filemtime(public_path('assets/js/course-detail.js')) : time() }}"></script>
@endpush
