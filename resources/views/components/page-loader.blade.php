@php
    $loaderLocale = app()->getLocale() === 'fa' ? 'fa' : 'en';
@endphp
{{-- Global page loader: visible from first paint until the DOM is ready (not window.load). --}}
<div
    id="edvoraPageLoader"
    class="edvora-page-loader{{ $loaderLocale === 'fa' ? ' is-rtl' : '' }}"
    role="status"
    aria-live="polite"
    aria-label="Loading page, please wait..."
    data-aria-en="Loading page, please wait..."
    data-aria-fa="در حال بارگذاری صفحه، لطفاً صبر کنید..."
>
    <style>
        html.epl-is-loading,
        html.epl-is-loading body {
            overflow: hidden !important;
        }

        .edvora-page-loader {
            position: fixed;
            inset: 0;
            z-index: 2147483000;
            display: grid;
            place-items: center;
            overflow: hidden;
            background:
                radial-gradient(circle at 50% 30%, rgba(14, 165, 233, 0.20), transparent 34%),
                radial-gradient(circle at 80% 82%, rgba(99, 102, 241, 0.18), transparent 36%),
                linear-gradient(145deg, #020617 0%, #071328 48%, #030b1c 100%);
            color: #fff;
            opacity: 1;
            visibility: visible;
            transition: opacity 0.25s cubic-bezier(0.4, 0, 0.2, 1), visibility 0.25s ease;
        }

        .edvora-page-loader[hidden] {
            display: none !important;
        }

        .edvora-page-loader.is-hiding {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }

        .epl-grid {
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(56, 189, 248, 0.055) 1px, transparent 1px),
                linear-gradient(90deg, rgba(56, 189, 248, 0.055) 1px, transparent 1px);
            background-size: 52px 52px;
            -webkit-mask-image: radial-gradient(circle at center, #000 0%, transparent 72%);
            mask-image: radial-gradient(circle at center, #000 0%, transparent 72%);
            pointer-events: none;
        }

        .epl-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(72px);
            opacity: 0.5;
            pointer-events: none;
            animation: eplFloat 9s ease-in-out infinite;
        }

        .epl-orb--one {
            width: 300px;
            height: 300px;
            top: 8%;
            left: 10%;
            background: #0ea5e9;
        }

        .epl-orb--two {
            width: 260px;
            height: 260px;
            right: 8%;
            bottom: 6%;
            background: #6366f1;
            animation-delay: -4s;
            animation-direction: reverse;
        }

        .epl-content {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 24px;
            text-align: center;
            font-family: 'Poppins', 'Vazirmatn', system-ui, -apple-system, sans-serif;
        }

        .epl-emblem {
            position: relative;
            display: grid;
            place-items: center;
            width: 132px;
            height: 132px;
            margin-bottom: 24px;
        }

        .epl-ring {
            position: absolute;
            border-radius: 50%;
            border: 2px solid transparent;
        }

        .epl-ring--outer {
            inset: 0;
            border-top-color: #38bdf8;
            border-right-color: rgba(56, 189, 248, 0.22);
            box-shadow: 0 0 30px rgba(56, 189, 248, 0.2);
            animation: eplSpin 1.7s linear infinite;
        }

        .epl-ring--middle {
            inset: 14px;
            border-bottom-color: #818cf8;
            border-left-color: rgba(129, 140, 248, 0.2);
            animation: eplSpinReverse 1.15s linear infinite;
        }

        .epl-ring--inner {
            inset: 28px;
            border-top-color: #22d3ee;
            animation: eplSpin 0.85s linear infinite;
        }

        .epl-logo-shell {
            position: relative;
            display: grid;
            place-items: center;
            width: 64px;
            height: 64px;
            overflow: hidden;
            border-radius: 20px;
            border: 1px solid rgba(56, 189, 248, 0.38);
            background: linear-gradient(145deg, rgba(15, 23, 42, 0.96), rgba(15, 23, 42, 0.72));
            box-shadow:
                0 0 34px rgba(14, 165, 233, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.14);
        }

        .epl-logo-shell img {
            width: 44px;
            height: 44px;
            object-fit: contain;
            filter: drop-shadow(0 0 12px rgba(56, 189, 248, 0.35));
        }

        .epl-brand {
            font-size: 1.08rem;
            font-weight: 800;
            line-height: 1;
            letter-spacing: 0.28em;
            text-transform: uppercase;
            color: #f8fafc;
            text-shadow: 0 0 24px rgba(56, 189, 248, 0.22);
        }

        .epl-brand span {
            color: #38bdf8;
        }

        .epl-status {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 16px;
            font-size: 0.84rem;
            font-weight: 500;
            letter-spacing: 0.04em;
            color: #cbd5e1;
        }

        .epl-status-text {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .epl-status-divider {
            color: rgba(148, 163, 184, 0.45);
        }

        .epl-dots {
            display: inline-flex;
            gap: 4px;
        }

        .epl-dots i {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #38bdf8;
            animation: eplBounce 1.2s ease-in-out infinite;
        }

        .epl-dots i:nth-child(2) {
            animation-delay: 0.15s;
        }

        .epl-dots i:nth-child(3) {
            animation-delay: 0.3s;
        }

        .epl-progress {
            position: relative;
            width: 220px;
            max-width: 62vw;
            height: 4px;
            margin-top: 22px;
            overflow: hidden;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.16);
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.04);
        }

        .epl-progress span {
            position: absolute;
            inset: 0;
            width: 45%;
            border-radius: inherit;
            background: linear-gradient(90deg, transparent, #22d3ee, #818cf8, transparent);
            animation: eplLoad 1.35s cubic-bezier(0.4, 0, 0.2, 1) infinite;
        }

        .edvora-page-loader.is-rtl .epl-progress span {
            animation-direction: reverse;
        }

        @keyframes eplSpin {
            to { transform: rotate(360deg); }
        }

        @keyframes eplSpinReverse {
            to { transform: rotate(-360deg); }
        }

        @keyframes eplFloat {
            0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
            50% { transform: translate3d(20px, -18px, 0) scale(1.08); }
        }

        @keyframes eplBounce {
            0%, 80%, 100% { transform: scale(0.65); opacity: 0.45; }
            40% { transform: scale(1); opacity: 1; }
        }

        @keyframes eplLoad {
            0% { transform: translateX(-120%); }
            100% { transform: translateX(320%); }
        }

        @media (prefers-reduced-motion: reduce) {
            .epl-orb,
            .epl-dots i {
                animation: none;
            }

            .epl-ring--outer,
            .epl-ring--middle,
            .epl-ring--inner,
            .epl-progress span {
                animation-duration: 2.4s;
            }
        }
    </style>

    <div class="epl-grid" aria-hidden="true"></div>
    <div class="epl-orb epl-orb--one" aria-hidden="true"></div>
    <div class="epl-orb epl-orb--two" aria-hidden="true"></div>

    <div class="epl-content">
        <div class="epl-emblem" aria-hidden="true">
            <span class="epl-ring epl-ring--outer"></span>
            <span class="epl-ring epl-ring--middle"></span>
            <span class="epl-ring epl-ring--inner"></span>
            <span class="epl-logo-shell">
                <img src="{{ asset('favicon.png') }}" alt="" width="44" height="44" decoding="async">
            </span>
        </div>

        <div class="epl-brand">EDVORA <span>TECH</span></div>

        <div class="epl-status">
            <span class="epl-dots" aria-hidden="true"><i></i><i></i><i></i></span>
            <span class="epl-status-text" data-epl-label>
                <span lang="en" dir="ltr">Loading, please wait...</span>
                <span class="epl-status-divider" aria-hidden="true">•</span>
                <span lang="fa" dir="rtl">در حال بارگذاری، لطفاً صبر کنید...</span>
            </span>
        </div>

        <div class="epl-progress" aria-hidden="true"><span></span></div>
    </div>
</div>

<noscript>
    <style>.edvora-page-loader { display: none !important; }</style>
</noscript>

<script data-cfasync="false">
    (function () {
        'use strict';

        var loader = document.getElementById('edvoraPageLoader');
        if (!loader) return;

        var label = loader.querySelector('[data-epl-label]');
        var MIN_VISIBLE = 150;
        var FADE_DURATION = 280;
        var SAFETY_TIMEOUT = 1500;
        var visibleSince = performance.now();
        var hideDelayTimer = null;
        var hideFinishTimer = null;
        var safetyTimer = null;

        function isPersian() {
            var lang = (document.documentElement.lang || '').toLowerCase();
            return lang.indexOf('fa') === 0 || document.documentElement.dir === 'rtl' || window.EDVORA_LANG === 'fa';
        }

        function updateLabel() {
            var persian = isPersian();
            loader.classList.toggle('is-rtl', persian);
            loader.setAttribute(
                'aria-label',
                persian ? loader.dataset.ariaFa : loader.dataset.ariaEn
            );
            if (label) {
                label.setAttribute('lang', persian ? 'fa' : 'en');
                label.setAttribute('dir', persian ? 'rtl' : 'ltr');
            }
        }

        function lockScroll() {
            document.documentElement.classList.add('epl-is-loading');
            window.dispatchEvent(new CustomEvent('edvora:loader-locked'));
        }

        function unlockScroll() {
            document.documentElement.classList.remove('epl-is-loading');
            window.dispatchEvent(new CustomEvent('edvora:loader-unlocked'));
        }

        function show() {
            window.clearTimeout(hideDelayTimer);
            window.clearTimeout(hideFinishTimer);
            window.clearTimeout(safetyTimer);

            visibleSince = performance.now();
            updateLabel();
            loader.hidden = false;
            loader.classList.remove('is-hiding');
            loader.setAttribute('aria-hidden', 'false');
            lockScroll();

            safetyTimer = window.setTimeout(function () {
                hide(true);
            }, SAFETY_TIMEOUT);
        }

        function hide(immediate) {
            window.clearTimeout(hideDelayTimer);
            window.clearTimeout(hideFinishTimer);
            window.clearTimeout(safetyTimer);

            var elapsed = performance.now() - visibleSince;
            var wait = immediate ? 0 : Math.max(0, MIN_VISIBLE - elapsed);

            hideDelayTimer = window.setTimeout(function () {
                loader.classList.add('is-hiding');
                loader.setAttribute('aria-hidden', 'true');
                unlockScroll();

                hideFinishTimer = window.setTimeout(function () {
                    loader.hidden = true;
                    loader.classList.remove('is-hiding');
                }, FADE_DURATION);
            }, wait);
        }

        window.EdvoraPageLoader = { show: show, hide: hide };

        updateLabel();
        lockScroll();

        // Always arm a backstop so the loader can never remain stuck
        // indefinitely (e.g. if a blocking external resource prevents
        // `window.load` from ever firing).
        safetyTimer = window.setTimeout(function () {
            hide(true);
        }, SAFETY_TIMEOUT);

        // Hide as soon as the DOM is ready. Waiting for window.load meant the
        // overlay stayed up while images, fonts and third-party scripts loaded,
        // and delayed scripts (e.g. Cloudflare Rocket Loader) could miss the
        // load event entirely. If this script already runs after DOMContentLoaded,
        // readyState is no longer "loading" and we hide immediately.
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function () {
                hide();
            }, { once: true });
        } else {
            hide();
        }

        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                loader.hidden = true;
                loader.classList.remove('is-hiding');
                unlockScroll();
            }
        });
    })();
</script>
