<!DOCTYPE html>
<html lang="en" dir="ltr" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <title>{{ $member->name }} | Verified Faculty Pass - Edvora Tech</title>

    <meta name="description" content="Official verified digital identity and faculty credentials for {{ $member->name }}, {{ $member->role_title }} at Edvora Tech.">
    <meta property="og:title" content="{{ $member->name }} - {{ $member->role_title }} | Edvora Tech">
    <meta property="og:description" content="Verified personnel digital identity and direct communication channels for {{ $member->name }} at Edvora Tech.">
    <meta property="og:image" content="{{ $member->avatar_url }}">
    <meta property="og:type" content="profile">
    <meta property="og:url" content="{{ $member->public_url }}">
    <meta name="theme-color" content="#030712">

    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    {{-- Site styles compiled by Vite: replaces the runtime Tailwind CDN --}}
    @vite('resources/css/app.css')
    <style>
        body {
            font-family: 'Plus Jakarta Sans', 'Vazirmatn', system-ui, -apple-system, sans-serif;
            background-color: #030712;
            color: #f8fafc;
            min-height: 100vh;
            min-height: 100dvh;
            overflow-x: hidden;
            position: relative;
        }

        .font-mono, code, kbd {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, monospace;
        }

        * {
            -webkit-tap-highlight-color: transparent;
        }

        #bg-canvas {
            position: fixed;
            inset: 0;
            width: 100vw;
            height: 100vh;
            height: 100dvh;
            z-index: 0;
            pointer-events: none;
        }

        /* Glass surfaces */
        .glass-card {
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.82) 0%, rgba(3, 7, 18, 0.94) 100%);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(255, 255, 255, 0.12);
            box-shadow:
                0 25px 60px -15px rgba(0, 0, 0, 0.8),
                0 0 0 1px rgba(255, 255, 255, 0.06),
                inset 0 1px 0 0 rgba(255, 255, 255, 0.15);
        }

        .glass-subtle {
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        /* Animated glowing border */
        .glow-border {
            position: relative;
        }

        .glow-border::before {
            content: '';
            position: absolute;
            inset: -1.5px;
            border-radius: inherit;
            padding: 1.5px;
            background: linear-gradient(135deg, rgba(12, 141, 233, 0.65), rgba(14, 165, 233, 0.25), rgba(168, 85, 247, 0.55), rgba(12, 141, 233, 0.65));
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            pointer-events: none;
            z-index: 25;
            animation: borderGradient 9s linear infinite;
        }

        @keyframes borderGradient {
            0% { filter: hue-rotate(0deg); }
            100% { filter: hue-rotate(360deg); }
        }

        /* QR render container */
        .qr-render svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        /* Shimmer highlight on the primary CTA */
        .shimmer-btn {
            position: relative;
            overflow: hidden;
        }

        .shimmer-btn::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(
                60deg,
                transparent 30%,
                rgba(255, 255, 255, 0.18) 40%,
                rgba(255, 255, 255, 0.35) 50%,
                rgba(255, 255, 255, 0.18) 60%,
                transparent 70%
            );
            transform: rotate(30deg) translateX(-150%);
            animation: shimmerEffect 4.5s infinite ease-in-out;
            pointer-events: none;
        }

        @keyframes shimmerEffect {
            0% { transform: rotate(30deg) translateX(-150%); }
            40%, 100% { transform: rotate(30deg) translateX(150%); }
        }

        /* Ambient orbs */
        .orb-float {
            animation: floatSlow 7s ease-in-out infinite;
        }

        .orb-float-reverse {
            animation: floatSlow 9s ease-in-out infinite reverse;
        }

        @keyframes floatSlow {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-14px) scale(1.04); }
        }

        /* Keyboard focus */
        a:focus-visible,
        button:focus-visible {
            outline: 2px solid #36a7f7;
            outline-offset: 2px;
            border-radius: 6px;
        }

        /* Respect reduced-motion preferences */
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }

            #bg-canvas {
                display: none;
            }
        }
    </style>
</head>
<body class="flex flex-col items-center justify-center min-h-screen p-3 sm:p-6 lg:p-10">

    <a href="#mainCard" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2 focus:rounded-xl focus:bg-brand-600 focus:text-white focus:text-xs focus:font-bold">
        Skip to faculty pass
    </a>

    <!-- Optional 3D particle background -->
    <canvas id="bg-canvas" aria-hidden="true"></canvas>

    <!-- Ambient gradient orbs (pure CSS, no blur filters) -->
    <div class="fixed top-12 left-1/4 w-80 h-80 rounded-full pointer-events-none orb-float" style="background: radial-gradient(circle, rgba(12,141,233,0.18), transparent 70%)" aria-hidden="true"></div>
    <div class="fixed bottom-12 right-1/4 w-96 h-96 rounded-full pointer-events-none orb-float-reverse" style="background: radial-gradient(circle, rgba(168,85,247,0.14), transparent 70%)" aria-hidden="true"></div>
    <div class="fixed top-1/2 right-12 w-64 h-64 rounded-full pointer-events-none" style="background: radial-gradient(circle, rgba(14,165,233,0.10), transparent 70%)" aria-hidden="true"></div>

    <div class="w-full max-w-5xl mx-auto my-auto relative z-10 space-y-4">

        <!-- Verified security banner -->
        <header class="glass-subtle rounded-2xl px-4 sm:px-5 py-3 flex items-center justify-between gap-3 shadow-2xl">
            <div class="flex items-center gap-3 min-w-0">
                <span class="relative flex h-2.5 w-2.5 shrink-0" aria-hidden="true">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                </span>
                <span class="text-[10px] sm:text-xs font-bold tracking-wider uppercase text-emerald-400 font-mono truncate">
                    Official Cryptographic Faculty Pass
                </span>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('team.index') }}" class="text-xs font-semibold text-brand-400 hover:text-brand-300 transition-colors flex items-center gap-1.5 px-3 py-1 rounded-xl bg-slate-800/80 hover:bg-slate-700/80 border border-slate-700">
                    <i class="bi bi-people" aria-hidden="true"></i>
                    <span>All Faculty</span>
                </a>
                <a href="{{ url('/') }}" class="hidden sm:flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-white transition-colors group">
                    <span class="font-bold text-slate-300 group-hover:text-brand-400 transition-colors">Edvora Tech</span>
                    <i class="bi bi-arrow-up-right text-[10px] group-hover:translate-x-0.5 group-hover:-translate-y-0.5 transition-transform" aria-hidden="true"></i>
                </a>
            </div>
        </header>

        <!-- Identity card -->
        <main id="mainCard" class="glass-card rounded-[2.5rem] overflow-hidden relative glow-border">
            <div class="grid grid-cols-1 md:grid-cols-12 items-stretch">

                <!-- Left column: identity & QR showcase -->
                <div class="md:col-span-5 bg-gradient-to-b from-slate-900/90 via-slate-950/95 to-slate-950/95 p-6 sm:p-8 flex flex-col justify-between border-b md:border-b-0 md:border-r border-white/10 relative overflow-hidden">

                    <!-- Cyber grid watermark -->
                    <div class="absolute inset-0 opacity-15 bg-[radial-gradient(#38bdf8_1px,transparent_1px)] [background-size:16px_16px] pointer-events-none" aria-hidden="true"></div>
                    <div class="absolute -top-16 -left-16 w-48 h-48 rounded-full pointer-events-none" style="background: radial-gradient(circle, rgba(12,141,233,0.25), transparent 70%)" aria-hidden="true"></div>
                    <div class="absolute -bottom-16 -right-16 w-48 h-48 rounded-full pointer-events-none" style="background: radial-gradient(circle, rgba(14,165,233,0.20), transparent 70%)" aria-hidden="true"></div>

                    <!-- ID header -->
                    <div class="relative z-10 flex items-center justify-between gap-2 mb-6">
                        @if($member->employee_id)
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-950/80 backdrop-blur-md border border-white/15 text-xs font-mono font-bold text-slate-200 shadow-sm">
                            <span class="text-brand-400">ID:</span>
                            <span>{{ $member->employee_id }}</span>
                        </div>
                        @endif

                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-950/70 border border-emerald-500/30 text-[11px] font-bold text-emerald-400">
                            <i class="bi bi-patch-check-fill" aria-hidden="true"></i>
                            <span>Verified Member</span>
                        </div>
                    </div>

                    <!-- Avatar & identity -->
                    <div class="relative z-10 flex flex-col items-center text-center space-y-4 mb-6">
                        <div class="relative">
                            <div class="absolute -inset-1.5 rounded-[2rem] bg-gradient-to-r from-brand-400 via-sky-500 to-purple-500 opacity-60 blur-md" aria-hidden="true"></div>

                            <img
                                src="{{ $member->avatar_url }}"
                                alt="Portrait of {{ $member->name }}"
                                width="128"
                                height="128"
                                class="relative w-28 h-28 sm:w-32 sm:h-32 rounded-[1.8rem] object-cover border-4 border-slate-950 shadow-2xl bg-slate-900"
                                onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($member->name) }}&background=0c8de9&color=ffffff&size=256&bold=true'"
                            />

                            @if($member->status === 'active')
                            <div class="absolute -bottom-1 -right-1 w-7 h-7 rounded-full bg-emerald-500 border-4 border-slate-950 flex items-center justify-center text-white text-xs shadow-lg" title="Active faculty member">
                                <i class="bi bi-check-lg" aria-hidden="true"></i>
                            </div>
                            @endif
                        </div>

                        <div class="space-y-1">
                            <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight leading-tight">
                                {{ $member->name }}
                            </h1>
                            <p class="text-sm sm:text-base font-bold bg-gradient-to-r from-brand-300 via-cyan-300 to-sky-400 bg-clip-text text-transparent">
                                {{ $member->role_title }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center justify-center gap-2">
                            @if($member->department)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-slate-900/90 border border-slate-800 text-xs font-semibold text-slate-300">
                                <i class="bi bi-buildings text-brand-400" aria-hidden="true"></i>
                                <span>{{ $member->department }}</span>
                            </span>
                            @endif
                            @if($member->joined_date)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-slate-900/90 border border-slate-800 text-xs font-semibold text-slate-300">
                                <i class="bi bi-calendar3 text-brand-400" aria-hidden="true"></i>
                                <span>Joined {{ $member->joined_date->format('M Y') }}</span>
                            </span>
                            @endif
                        </div>
                    </div>

                    <!-- QR code -->
                    <div class="relative z-10 p-4 rounded-3xl bg-slate-950/70 border border-slate-800/80 text-center space-y-3">
                        <div class="p-3 bg-white rounded-2xl shadow-xl border border-slate-200 inline-block mx-auto max-w-[170px]">
                            <div class="w-32 h-32 qr-render" role="img" aria-label="QR code linking to this verified profile">
                                {!! $qrSvg !!}
                            </div>
                        </div>
                        <p class="text-[11px] text-slate-400 font-mono">
                            Scan with phone camera for verified check
                        </p>
                    </div>

                    <!-- Save contact -->
                    <div class="relative z-10 pt-4">
                        <a
                            href="{{ $member->vcard_url }}"
                            data-haptic
                            class="shimmer-btn w-full flex items-center justify-center gap-2 py-3 px-4 rounded-2xl bg-gradient-to-r from-brand-600 via-sky-500 to-purple-600 hover:from-brand-500 hover:to-sky-400 text-white font-extrabold text-xs sm:text-sm shadow-xl shadow-brand-500/25 active:scale-[0.98] transition-all"
                        >
                            <i class="bi bi-person-plus-fill text-base" aria-hidden="true"></i>
                            <span>Save Contact to Phone (vCard)</span>
                        </a>
                    </div>
                </div>

                <!-- Right column: bio, direct channels & verification -->
                <div class="md:col-span-7 p-6 sm:p-8 flex flex-col justify-between bg-slate-950/80 relative">
                    <div>
                        <!-- Action bar -->
                        <div class="flex flex-wrap items-center justify-between gap-3 pb-5 mb-5 border-b border-slate-800/80">
                            <h2 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-300 font-mono">
                                <span class="w-2 h-2 rounded-full bg-cyan-400" aria-hidden="true"></span>
                                Faculty Credentials &amp; Direct Channels
                            </h2>

                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    id="copyLinkBtn"
                                    aria-label="Copy profile link"
                                    class="flex items-center gap-1.5 py-1.5 px-3 rounded-xl bg-slate-900/80 hover:bg-slate-800 text-slate-200 hover:text-white text-xs font-bold border border-slate-700 transition-colors active:scale-95"
                                >
                                    <i class="bi bi-copy text-brand-400" aria-hidden="true"></i>
                                    <span id="copyBtnText">Copy Link</span>
                                </button>

                                <button
                                    type="button"
                                    id="shareBtn"
                                    aria-label="Share profile"
                                    class="flex items-center gap-1.5 py-1.5 px-3 rounded-xl bg-slate-900/80 hover:bg-slate-800 text-slate-200 hover:text-white text-xs font-bold border border-slate-700 transition-colors active:scale-95"
                                >
                                    <i class="bi bi-share text-sky-400" aria-hidden="true"></i>
                                    <span>Share</span>
                                </button>
                            </div>
                        </div>

                        <!-- Executive bio -->
                        @if($member->bio)
                        <section class="mb-6" aria-labelledby="bioHeading">
                            <h2 id="bioHeading" class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2 font-mono">
                                Executive Statement &amp; Responsibilities
                            </h2>
                            <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 text-xs sm:text-sm text-slate-200 leading-relaxed relative overflow-hidden">
                                <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-gradient-to-b from-brand-400 via-cyan-400 to-purple-500" aria-hidden="true"></div>
                                <p class="pl-3 italic break-words">
                                    &ldquo;{{ $member->bio }}&rdquo;
                                </p>
                            </div>
                        </section>
                        @endif

                        <!-- Direct channels -->
                        <section aria-labelledby="channelsHeading" class="mb-6">
                            <h2 id="channelsHeading" class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2 font-mono">
                                Direct Verified Channels
                            </h2>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                @if($member->phone)
                                <a href="tel:{{ $member->phone }}" class="flex items-center justify-between p-3 rounded-2xl bg-slate-900/60 hover:bg-slate-800/90 border border-slate-800 hover:border-slate-700 transition-colors group active:scale-[0.99]">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-sm group-hover:scale-110 transition-transform">
                                            <i class="bi bi-telephone-fill" aria-hidden="true"></i>
                                        </div>
                                        <div>
                                            <span class="text-[10px] text-slate-400 uppercase font-mono block">Direct Phone</span>
                                            <span class="text-xs font-bold text-white font-mono">{{ $member->phone }}</span>
                                        </div>
                                    </div>
                                    <i class="bi bi-chevron-right text-slate-600 group-hover:text-emerald-400 group-hover:translate-x-0.5 transition text-xs" aria-hidden="true"></i>
                                </a>
                                @endif

                                @if($member->email)
                                <a href="mailto:{{ $member->email }}" class="flex items-center justify-between p-3 rounded-2xl bg-slate-900/60 hover:bg-slate-800/90 border border-slate-800 hover:border-slate-700 transition-colors group active:scale-[0.99]">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-9 h-9 rounded-xl bg-sky-500/10 text-sky-400 flex items-center justify-center text-sm group-hover:scale-110 transition-transform shrink-0">
                                            <i class="bi bi-envelope-fill" aria-hidden="true"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="text-[10px] text-slate-400 uppercase font-mono block">Official Email</span>
                                            <span class="text-xs font-bold text-white font-mono truncate block">{{ $member->email }}</span>
                                        </div>
                                    </div>
                                    <i class="bi bi-chevron-right text-slate-600 group-hover:text-sky-400 group-hover:translate-x-0.5 transition text-xs shrink-0" aria-hidden="true"></i>
                                </a>
                                @endif

                                @if($member->telegram)
                                <a href="https://t.me/{{ ltrim($member->telegram, '@') }}" target="_blank" rel="noreferrer" class="flex items-center justify-between p-3 rounded-2xl bg-slate-900/60 hover:bg-slate-800/90 border border-slate-800 hover:border-slate-700 transition-colors group active:scale-[0.99]">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-xl bg-blue-500/10 text-blue-400 flex items-center justify-center text-sm group-hover:scale-110 transition-transform">
                                            <i class="bi bi-telegram" aria-hidden="true"></i>
                                        </div>
                                        <div>
                                            <span class="text-[10px] text-slate-400 uppercase font-mono block">Telegram Handle</span>
                                            <span class="text-xs font-bold text-white font-mono">@{{ ltrim($member->telegram, '@') }}</span>
                                        </div>
                                    </div>
                                    <i class="bi bi-box-arrow-up-right text-slate-600 group-hover:text-blue-400 transition text-xs" aria-hidden="true"></i>
                                </a>
                                @endif

                                @if($member->linkedin)
                                <a href="{{ str_starts_with($member->linkedin, 'http') ? $member->linkedin : 'https://linkedin.com/in/' . $member->linkedin }}" target="_blank" rel="noreferrer" class="flex items-center justify-between p-3 rounded-2xl bg-slate-900/60 hover:bg-slate-800/90 border border-slate-800 hover:border-slate-700 transition-colors group active:scale-[0.99]">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-9 h-9 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center text-sm group-hover:scale-110 transition-transform shrink-0">
                                            <i class="bi bi-linkedin" aria-hidden="true"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="text-[10px] text-slate-400 uppercase font-mono block">LinkedIn Profile</span>
                                            <span class="text-xs font-bold text-white font-mono truncate block">{{ $member->linkedin }}</span>
                                        </div>
                                    </div>
                                    <i class="bi bi-box-arrow-up-right text-slate-600 group-hover:text-indigo-400 transition text-xs shrink-0" aria-hidden="true"></i>
                                </a>
                                @endif

                                @if($member->github)
                                <a href="{{ str_starts_with($member->github, 'http') ? $member->github : 'https://github.com/' . $member->github }}" target="_blank" rel="noreferrer" class="flex items-center justify-between p-3 rounded-2xl bg-slate-900/60 hover:bg-slate-800/90 border border-slate-800 hover:border-slate-700 transition-colors group active:scale-[0.99] sm:col-span-2">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-9 h-9 rounded-xl bg-slate-800 text-slate-200 flex items-center justify-center text-sm group-hover:scale-110 transition-transform shrink-0">
                                            <i class="bi bi-github" aria-hidden="true"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="text-[10px] text-slate-400 uppercase font-mono block">GitHub Repository</span>
                                            <span class="text-xs font-bold text-white font-mono truncate block">{{ $member->github }}</span>
                                        </div>
                                    </div>
                                    <i class="bi bi-box-arrow-up-right text-slate-600 group-hover:text-white transition text-xs shrink-0" aria-hidden="true"></i>
                                </a>
                                @endif
                            </div>
                        </section>
                    </div>

                    <!-- Cryptographic authentication footer -->
                    <footer class="pt-5 mt-4 border-t border-slate-800/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-center sm:text-left">
                        <div class="space-y-0.5">
                            <div class="flex items-center justify-center sm:justify-start gap-1.5 text-xs text-slate-300 font-semibold">
                                <i class="bi bi-shield-check text-brand-400" aria-hidden="true"></i>
                                <span>Authenticated by Edvora Tech Learning Ecosystem</span>
                            </div>
                            <p class="text-[10px] text-slate-500 font-mono tracking-wider">
                                CRYPTOGRAPHIC SEC-UUID: {{ $member->uuid }}
                            </p>
                        </div>

                        <a href="{{ route('team.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-cyan-500/10 hover:bg-cyan-500/20 text-cyan-400 border border-cyan-500/30 text-xs font-bold transition-colors shrink-0 group">
                            <span>Browse All Faculty</span>
                            <i class="bi bi-arrow-right group-hover:translate-x-1 transition-transform" aria-hidden="true"></i>
                        </a>
                    </footer>
                </div>

            </div>
        </main>

        <p class="text-center text-[11px] text-slate-500 px-4 leading-normal font-mono">
            Official Executive Landscape ID Pass &bull; Validated under Edvora Cryptographic Protocol EDV-2026
        </p>

    </div>

    <!-- Toast notification -->
    <div
        id="toast"
        role="status"
        aria-live="polite"
        class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 transition-all duration-300 transform translate-y-20 opacity-0 pointer-events-none flex items-center gap-2.5 bg-slate-900/95 text-white text-xs font-bold px-5 py-3 rounded-2xl border border-slate-700 shadow-2xl"
    >
        <i class="bi bi-check-circle-fill text-emerald-400 text-sm" aria-hidden="true"></i>
        <span id="toastMessage">Link copied to clipboard!</span>
    </div>

    <script>
        const memberName = @json($member->name);
        const memberRole = @json($member->role_title);

        function triggerHaptic() {
            if (navigator.vibrate) {
                navigator.vibrate(40);
            }
        }

        document.querySelectorAll('[data-haptic]').forEach((element) => {
            element.addEventListener('click', triggerHaptic);
        });

        const toast = document.getElementById('toast');
        const toastMessage = document.getElementById('toastMessage');
        let toastTimer = null;

        function showToast(message) {
            toastMessage.textContent = message;
            toast.classList.remove('translate-y-20', 'opacity-0', 'pointer-events-none');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => {
                toast.classList.add('translate-y-20', 'opacity-0', 'pointer-events-none');
            }, 3000);
        }

        const copyBtnText = document.getElementById('copyBtnText');

        async function copyLink() {
            triggerHaptic();
            try {
                await navigator.clipboard.writeText(window.location.href);
                showToast('Verified profile link copied to clipboard!');
                const original = copyBtnText.textContent;
                copyBtnText.textContent = 'Copied!';
                setTimeout(() => {
                    copyBtnText.textContent = original;
                }, 2000);
            } catch (error) {
                showToast('Could not copy the link.');
            }
        }

        document.getElementById('copyLinkBtn').addEventListener('click', copyLink);

        document.getElementById('shareBtn').addEventListener('click', async () => {
            triggerHaptic();
            if (navigator.share) {
                try {
                    await navigator.share({
                        title: `${memberName} | Edvora Tech Faculty Pass`,
                        text: `View verified credentials and channels of ${memberName} (${memberRole}) at Edvora Tech.`,
                        url: window.location.href,
                    });
                } catch (error) {
                    /* User cancelled the share sheet */
                }
            } else {
                copyLink();
            }
        });
    </script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <script>
        (function initThreeBackground() {
            const canvas = document.getElementById('bg-canvas');
            const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (!canvas || reducedMotion) return;

            let attempts = 0;

            function boot() {
                if (typeof THREE === 'undefined') {
                    attempts += 1;
                    if (attempts < 8) setTimeout(boot, 700);
                    return;
                }

                const scene = new THREE.Scene();
                const camera = new THREE.PerspectiveCamera(60, window.innerWidth / window.innerHeight, 0.1, 1000);
                camera.position.z = 80;

                const renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: window.innerWidth > 768 });
                renderer.setSize(window.innerWidth, window.innerHeight);
                renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.5));

                const particleCount = window.innerWidth < 768 ? 90 : 260;
                const geometry = new THREE.BufferGeometry();
                const positions = new Float32Array(particleCount * 3);
                const colors = new Float32Array(particleCount * 3);
                const palette = [
                    new THREE.Color(0x0c8de9),
                    new THREE.Color(0x0ea5e9),
                    new THREE.Color(0xa855f7),
                    new THREE.Color(0x10b981),
                ];

                for (let i = 0; i < particleCount; i++) {
                    positions[i * 3] = (Math.random() - 0.5) * 160;
                    positions[i * 3 + 1] = (Math.random() - 0.5) * 160;
                    positions[i * 3 + 2] = (Math.random() - 0.5) * 120;

                    const color = palette[Math.floor(Math.random() * palette.length)];
                    colors[i * 3] = color.r;
                    colors[i * 3 + 1] = color.g;
                    colors[i * 3 + 2] = color.b;
                }

                geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
                geometry.setAttribute('color', new THREE.BufferAttribute(colors, 3));

                const particles = new THREE.Points(geometry, new THREE.PointsMaterial({
                    size: 2.2,
                    vertexColors: true,
                    transparent: true,
                    opacity: 0.65,
                    blending: THREE.AdditiveBlending,
                }));
                scene.add(particles);

                const poly1 = new THREE.Mesh(
                    new THREE.IcosahedronGeometry(22, 1),
                    new THREE.MeshBasicMaterial({ color: 0x0c8de9, wireframe: true, transparent: true, opacity: 0.22 })
                );
                poly1.position.set(-35, 20, -25);
                scene.add(poly1);

                const poly2 = new THREE.Mesh(
                    new THREE.DodecahedronGeometry(18, 0),
                    new THREE.MeshBasicMaterial({ color: 0xa855f7, wireframe: true, transparent: true, opacity: 0.18 })
                );
                poly2.position.set(40, -25, -20);
                scene.add(poly2);

                window.addEventListener('resize', () => {
                    camera.aspect = window.innerWidth / window.innerHeight;
                    camera.updateProjectionMatrix();
                    renderer.setSize(window.innerWidth, window.innerHeight);
                    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.5));
                });

                let mouseX = 0;
                let mouseY = 0;
                let targetX = 0;
                let targetY = 0;

                window.addEventListener('mousemove', (event) => {
                    mouseX = (event.clientX - window.innerWidth / 2) * 0.05;
                    mouseY = (event.clientY - window.innerHeight / 2) * 0.05;
                });

                let isVisible = true;
                document.addEventListener('visibilitychange', () => {
                    isVisible = !document.hidden;
                });

                const clock = new THREE.Clock();

                function animate() {
                    requestAnimationFrame(animate);
                    if (!isVisible) return;

                    const delta = clock.getDelta();
                    particles.rotation.y += delta * 0.04;
                    particles.rotation.x += delta * 0.015;
                    poly1.rotation.x += delta * 0.12;
                    poly1.rotation.y += delta * 0.15;
                    poly2.rotation.x -= delta * 0.1;
                    poly2.rotation.y += delta * 0.18;

                    targetX += (mouseX - targetX) * 0.03;
                    targetY += (mouseY - targetY) * 0.03;
                    camera.position.x = targetX * 0.3;
                    camera.position.y = -targetY * 0.3;
                    camera.lookAt(scene.position);

                    renderer.render(scene, camera);
                }

                animate();
            }

            boot();
        })();
    </script>
</body>
</html>
