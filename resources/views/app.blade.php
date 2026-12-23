<!DOCTYPE html>
<html lang="fa" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Early Lang/RTL + theme detection to eliminate layout and theme flash -->
    <script>
        (function () {
            try {
                var root = document.documentElement;
                var savedLang = localStorage.getItem('edvora_lang') || 'fa';
                var isRtl = savedLang === 'fa';
                root.lang = savedLang;
                root.dir = isRtl ? 'rtl' : 'ltr';
                if (isRtl) {
                    root.classList.add('rtl-layout');
                }

                var savedTheme = localStorage.getItem('edvora_theme') || localStorage.getItem('edvora_student_theme') || 'dark';
                if (savedTheme === 'light') {
                    root.classList.remove('dark');
                    root.setAttribute('data-theme', 'light');
                    root.style.colorScheme = 'light';
                } else {
                    root.classList.add('dark');
                    root.setAttribute('data-theme', 'dark');
                    root.style.colorScheme = 'dark';
                }
            } catch (e) { }
        })();
    </script>

    <!-- Self-hosted Vazirmatn (variable) — no Google Fonts / CDN round-trips -->
    <link rel="preload" href="{{ asset('assets/fonts/vazirmatn-arabic.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('assets/fonts/vazirmatn-latin.woff2') }}" as="font" type="font/woff2" crossorigin>

    <!-- Bootstrap Icons (also used by the floating AI chat widget) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />

    @unless (request()->is('teacher*'))
        <!-- Legacy pages only: Edvora Sidebar CSS is not used by the React instructor portal -->
        <link
            href="{{ asset('assets/css/sidebar-v2.css') }}?v={{ file_exists(public_path('assets/css/sidebar-v2.css')) ? filemtime(public_path('assets/css/sidebar-v2.css')) : time() }}"
            rel="stylesheet" />
    @endunless

    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.jsx'])
    @inertiaHead
</head>

<body class="bg-slate-50 text-slate-900 font-sans antialiased selection:bg-brand-500 selection:text-white min-h-screen">
    @include('components.page-loader')

    @inertia

    {{-- Floating Ask AI Widget (authenticated users only) --}}
    @auth
        @if(!request()->is('ai-chat*', 'assistant*'))
            @include('components.ai-chatbot')
        @endif
    @endauth
</body>

</html>