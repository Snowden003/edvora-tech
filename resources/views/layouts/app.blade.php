@php
    $currentLocale = app()->getLocale() === 'fa' ? 'fa' : 'en';
    $isRtl = $currentLocale === 'fa';
@endphp
<!doctype html>
<html lang="{{ $currentLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="{{ $isRtl ? 'rtl-layout' : '' }}" style="color-scheme: dark;">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" />
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <meta name="pusher-key" content="{{ config('broadcasting.connections.pusher.key') }}">
    <meta name="pusher-cluster" content="{{ config('broadcasting.connections.pusher.options.cluster') ?? 'mt1' }}">

    @php
        $metaTitle = trim($__env->yieldContent('meta_title', $__env->yieldContent('title', __('public.meta_default_title'))));
        $metaDescription = trim($__env->yieldContent('meta_description', __('public.meta_default_description')));
        $canonicalUrl = trim($__env->yieldContent('canonical', url()->current()));
        $metaImage = trim($__env->yieldContent('meta_image', asset('logo.png')));
        $metaType = trim($__env->yieldContent('meta_type', 'website'));
    @endphp
    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:type" content="{{ $metaType }}">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $metaImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $metaTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $metaImage }}">
    @stack('structured_data')
    @php
        $isHomePage = request()->routeIs('home');
    @endphp

    <script>
        @php
            $edvoraI18n = [
                'sending' => __('public.contact_sending'),
                'fixErrors' => __('public.contact_fix_errors'),
                'genericError' => __('public.contact_error_generic'),
                'networkError' => __('public.contact_error_network'),
                'newsletterSuccess' => __('public.footer_newsletter_success'),
                'newsletterInvalid' => __('public.footer_newsletter_invalid'),
                'enrolling' => __('public.enrolling'),
                'enrollNow' => __('public.enroll_now'),
                'enrolledSuccessfully' => __('public.enrolled_successfully'),
                'alreadyEnrolled' => __('public.already_enrolled'),
                'enrollmentClosed' => __('public.enrollment_closed'),
                'courseFull' => __('public.course_full'),
                'inWishlist' => __('public.in_wishlist'),
                'addToWishlist' => __('public.add_to_wishlist'),
            ];
        @endphp
        window.EDVORA_LANG = @json($currentLocale);
        window.EDVORA_I18N = @json($edvoraI18n);
        /* Hide the hero until the motion layer has prepared its entrance.
           The timeout reveals it if the bundle fails to load. */
        document.documentElement.classList.add('motion-js');
        setTimeout(function () {
            document.documentElement.classList.remove('motion-js');
        }, 1500);
    </script>

    @if($isRtl)
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet" />
    @else
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    @endif
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @if($isRtl)
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Vazirmatn:wght@400;500;600;700;800;900&display=swap" rel="stylesheet" />
    @else
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    @endif

    <style>
        [dir="rtl"], .rtl-layout {
            font-family: 'Vazirmatn', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
            letter-spacing: 0 !important;
        }
        [dir="rtl"] body, .rtl-layout body {
            font-family: 'Vazirmatn', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
            font-weight: 500;
        }
        /* Bootstrap 5 Carousel RTL support */
        [dir="rtl"] .carousel-item,
        .rtl-layout .carousel-item {
            float: right;
            margin-right: 0 !important;
            margin-left: -100% !important;
        }
        [dir="rtl"] .carousel-item.active:not(.carousel-item-start):not(.carousel-item-end),
        .rtl-layout .carousel-item.active:not(.carousel-item-start):not(.carousel-item-end) {
            margin-right: 0 !important;
            margin-left: 0 !important;
            float: none;
        }
        [dir="rtl"] .carousel-item-next:not(.carousel-item-start),
        [dir="rtl"] .active.carousel-item-end,
        .rtl-layout .carousel-item-next:not(.carousel-item-start),
        .rtl-layout .active.carousel-item-end {
            transform: translateX(-100%) !important;
        }
        [dir="rtl"] .carousel-item-prev:not(.carousel-item-end),
        [dir="rtl"] .active.carousel-item-start,
        .rtl-layout .carousel-item-prev:not(.carousel-item-end),
        .rtl-layout .active.carousel-item-start {
            transform: translateX(100%) !important;
        }
    </style>

    <link href="{{ asset('assets/css/variables.css') }}?v={{ file_exists(public_path('assets/css/variables.css')) ? filemtime(public_path('assets/css/variables.css')) : time() }}" rel="stylesheet" />
    <link href="{{ asset('assets/css/global.css') }}?v={{ file_exists(public_path('assets/css/global.css')) ? filemtime(public_path('assets/css/global.css')) : time() }}" rel="stylesheet" />
    <link href="{{ asset('assets/css/animations.css') }}?v={{ file_exists(public_path('assets/css/animations.css')) ? filemtime(public_path('assets/css/animations.css')) : time() }}" rel="stylesheet" />
    <link href="{{ asset('assets/css/style.css') }}?v={{ file_exists(public_path('assets/css/style.css')) ? filemtime(public_path('assets/css/style.css')) : time() }}" rel="stylesheet" />
    <link href="{{ asset('assets/css/page-hero.css') }}?v={{ file_exists(public_path('assets/css/page-hero.css')) ? filemtime(public_path('assets/css/page-hero.css')) : time() }}" rel="stylesheet" />

    @stack('styles')

    <link href="{{ asset('assets/css/modern-footer.css') }}?v={{ file_exists(public_path('assets/css/modern-footer.css')) ? filemtime(public_path('assets/css/modern-footer.css')) : time() }}" rel="stylesheet" />
    <link href="{{ asset('assets/css/ai-chatbot.css') }}?v={{ file_exists(public_path('assets/css/ai-chatbot.css')) ? filemtime(public_path('assets/css/ai-chatbot.css')) : time() }}" rel="stylesheet" />
    @if($isRtl)
        <link href="{{ asset('assets/css/rtl-public.css') }}?v={{ file_exists(public_path('assets/css/rtl-public.css')) ? filemtime(public_path('assets/css/rtl-public.css')) : time() }}" rel="stylesheet" />
    @endif
    @auth
    <link href="{{ asset('assets/css/notifications.css') }}?v={{ file_exists(public_path('assets/css/notifications.css')) ? filemtime(public_path('assets/css/notifications.css')) : time() }}" rel="stylesheet" />
    @vite('resources/js/app.js')
    @endauth
    @vite('resources/js/smooth-scroll.js')
    @if(app()->environment('production'))
        <!-- Google tag (gtag.js) -->
        <script async src="https://www.googletagmanager.com/gtag/js?id=G-GKLFPS4011"></script>
        <script>
          window.dataLayer = window.dataLayer || [];
          function gtag(){dataLayer.push(arguments);}
          gtag('js', new Date());

          gtag('config', 'G-GKLFPS4011');
        </script>
    @endif
</head>

<body class="edvora-theme {{ $isHomePage ? 'page-home' : '' }} {{ $isRtl ? 'rtl-layout' : '' }} @yield('body-class')" data-user-role="{{ Auth::check() ? Auth::user()->role : 'guest' }}" data-user-id="{{ Auth::check() ? Auth::id() : '' }}">
    @include('components.page-loader')

    @if (!View::hasSection('hide_header'))
        @include('layouts.partials.header')
    @endif

    @yield('content')

    @if (!View::hasSection('hide_footer'))
        @include('layouts.partials.footer')
    @endif

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
    <script src="{{ asset('assets/js/main.js') }}" data-cfasync="false" defer></script>
    <script src="{{ asset('assets/js/modern-footer.js') }}" defer></script>
    @auth
    <script src="{{ asset('assets/js/notifications.js') }}" defer></script>
    @include('components.banned-account-modal')
    @endauth

    {{-- Floating Ask AI Widget (authenticated users only, except on the full-screen AI chat page) --}}
    @auth
        @if(!request()->is('ai-chat*', 'assistant*') && !View::hasSection('hide_ai_chatbot'))
            @include('components.ai-chatbot')
        @endif
    @endauth

    @stack('scripts')
</body>
</html>
