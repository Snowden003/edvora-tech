<!DOCTYPE html>
<html lang="fa" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- PWA & Mobile Web App Meta & Manifest -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#4f46e5">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Edvora">
    <link rel="apple-touch-icon" href="/icons/icon-192x192.png">
    <link rel="apple-touch-icon" sizes="152x152" href="/icons/icon-152x152.png">
    <link rel="apple-touch-icon" sizes="192x192" href="/icons/icon-192x192.png">
    <link rel="apple-touch-icon" sizes="512x512" href="/icons/icon-512x512.png">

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
    @inertia

    {{-- Floating Ask AI Widget --}}
    @if(!request()->is('ai-chat*', 'assistant*'))
        @include('components.ai-chatbot')
    @endif

    <!-- PWA Service Worker Registration & Install Prompt Capture -->
    <script>
        window.addEventListener('beforeinstallprompt', function(e) {
            e.preventDefault();
            window.deferredPwaPrompt = e;
            window.dispatchEvent(new CustomEvent('pwa-prompt-ready'));
        });
        window.addEventListener('appinstalled', function() {
            window.deferredPwaPrompt = null;
        });

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js', { scope: '/' })
                .then(function(reg) {
                    if (reg.waiting) {
                        reg.waiting.postMessage({ type: 'SKIP_WAITING' });
                    }
                })
                .catch(function(err) {
                    console.warn('PWA ServiceWorker registration failed:', err);
                });
        }
    </script>
</body>

</html>