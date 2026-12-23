@php
    $memberName = $member->name ?: 'Edvora Member';
    $memberRole = $member->role_title ?: 'Team Member';
    $isActive = $member->status === 'active';

    $channels = [];

    if ($member->phone) {
        $channels[] = [
            'label'    => 'Phone',
            'value'    => $member->phone,
            'href'     => 'tel:' . preg_replace('/[^0-9+]/', '', $member->phone),
            'icon'     => 'phone',
            'tone'     => 'emerald',
            'external' => false,
        ];
    }

    if ($member->email) {
        $channels[] = [
            'label'    => 'Email',
            'value'    => $member->email,
            'href'     => 'mailto:' . $member->email,
            'icon'     => 'mail',
            'tone'     => 'sky',
            'external' => false,
        ];
    }

    if ($member->telegram) {
        $telegramHandle = ltrim($member->telegram, '@');
        $channels[] = [
            'label'    => 'Telegram',
            'value'    => '@' . $telegramHandle,
            'href'     => 'https://t.me/' . $telegramHandle,
            'icon'     => 'telegram',
            'tone'     => 'blue',
            'external' => true,
        ];
    }

    if ($member->linkedin) {
        $linkedinRaw = trim($member->linkedin);
        $linkedinUrl = str_starts_with($linkedinRaw, 'http')
            ? $linkedinRaw
            : 'https://linkedin.com/in/' . ltrim($linkedinRaw, '/');
        $channels[] = [
            'label'    => 'LinkedIn',
            'value'    => preg_replace('#^https?://(www\.)?#i', '', rtrim($linkedinUrl, '/')),
            'href'     => $linkedinUrl,
            'icon'     => 'linkedin',
            'tone'     => 'indigo',
            'external' => true,
        ];
    }

    if ($member->github) {
        $githubRaw = trim($member->github);
        $githubUrl = str_starts_with($githubRaw, 'http')
            ? $githubRaw
            : 'https://github.com/' . ltrim($githubRaw, '/');
        $channels[] = [
            'label'    => 'GitHub',
            'value'    => preg_replace('#^https?://(www\.)?#i', '', rtrim($githubUrl, '/')),
            'href'     => $githubUrl,
            'icon'     => 'github',
            'tone'     => 'slate',
            'external' => true,
        ];
    }
@endphp
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#f4f7fb">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <title>{{ $memberName }} | Verified Member Pass - Edvora Tech</title>

    <meta name="description" content="Verified digital identity and credentials for {{ $memberName }}, {{ $memberRole }} at Edvora Tech.">
    <meta property="og:title" content="{{ $memberName }} - {{ $memberRole }} | Edvora Tech">
    <meta property="og:description" content="Verified member identity for {{ $memberName }} at Edvora Tech.">
    <meta property="og:image" content="{{ $member->avatar_url }}">
    <meta property="og:type" content="profile">
    <meta property="og:url" content="{{ $member->public_url }}">
    <meta name="twitter:card" content="summary_large_image">

    <link rel="preconnect" href="https://ui-avatars.com">

    {{-- Site styles compiled by Vite: self-hosted Vazirmatn font + base reset --}}
    @vite('resources/css/app.css')

    <style>
        :root {
            color-scheme: light;
            --vp-bg: #f4f7fb;
            --vp-surface: #ffffff;
            --vp-surface-muted: #f8fafc;
            --vp-border: #e2e8f0;
            --vp-border-strong: #cbd5e1;
            --vp-text: #0f172a;
            --vp-text-body: #334155;
            --vp-text-muted: #5a6a80;
            --vp-brand: #016ec7;
            --vp-brand-hover: #0258a1;
            --vp-brand-soft: #f0f7ff;
            --vp-brand-border: #bae0fd;
            --vp-success: #059669;
            --vp-success-strong: #047857;
            --vp-success-soft: #ecfdf5;
            --vp-success-border: #a7f3d0;
            --vp-radius: 26px;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
        }

        html {
            -webkit-text-size-adjust: 100%;
            scroll-behavior: smooth;
        }

        body.vp-page {
            font-family: 'Vazirmatn', 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif;
            background-color: var(--vp-bg);
            background-image:
                radial-gradient(900px 420px at 10% -8%, rgba(12, 141, 233, 0.10), transparent 62%),
                radial-gradient(720px 360px at 92% 2%, rgba(16, 185, 129, 0.08), transparent 60%);
            background-repeat: no-repeat;
            color: var(--vp-text-body);
            min-height: 100vh;
            min-height: 100dvh;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            line-height: 1.5;
        }

        body.vp-page img {
            max-width: 100%;
        }

        .vp-sprite {
            position: absolute;
            width: 0;
            height: 0;
            overflow: hidden;
        }

        /* Icons */
        .vp-ico {
            width: 1.15em;
            height: 1.15em;
            fill: none;
            stroke: currentColor;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
            flex: 0 0 auto;
        }

        .vp-ico--fill {
            fill: currentColor;
            stroke: none;
        }

        /* Skip link */
        .vp-skip {
            position: fixed;
            top: 10px;
            left: 10px;
            z-index: 100;
            transform: translateY(-160%);
            background: var(--vp-brand);
            color: #fff;
            padding: 10px 14px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 700;
            text-decoration: none;
            transition: transform 0.18s ease;
        }

        .vp-skip:focus {
            transform: translateY(0);
        }

        /* Focus visibility */
        body.vp-page a:focus-visible,
        body.vp-page button:focus-visible {
            outline: 2px solid var(--vp-brand);
            outline-offset: 2px;
            border-radius: 12px;
        }

        .vp-shell {
            width: 100%;
            max-width: 1040px;
            margin: 0 auto;
            padding:
                max(18px, env(safe-area-inset-top))
                clamp(16px, 4vw, 32px)
                calc(28px + env(safe-area-inset-bottom));
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            min-height: 100dvh;
        }

        /* Top bar */
        .vp-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 18px;
        }

        .vp-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--vp-text);
            border-radius: 14px;
            min-width: 0;
            min-height: 44px;
        }

        .vp-brand__mark {
            width: 38px;
            height: 38px;
            flex: 0 0 auto;
            border-radius: 12px;
            background: var(--vp-surface);
            border: 1px solid var(--vp-border);
            display: grid;
            place-items: center;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
        }

        .vp-brand__mark img {
            width: 26px;
            height: 26px;
            object-fit: contain;
            display: block;
        }

        .vp-brand__text {
            display: flex;
            flex-direction: column;
            line-height: 1.1;
            min-width: 0;
        }

        .vp-brand__name {
            font-size: 0.82rem;
            font-weight: 800;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--vp-text);
        }

        .vp-brand__name span {
            color: var(--vp-brand);
        }

        .vp-brand__sub {
            font-size: 0.68rem;
            font-weight: 600;
            color: var(--vp-text-muted);
        }

        .vp-navlink {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            min-height: 44px;
            padding: 10px 15px;
            border-radius: 999px;
            background: var(--vp-surface);
            border: 1px solid var(--vp-border);
            color: var(--vp-text-body);
            font-size: 0.78rem;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            transition: background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease;
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }

        .vp-navlink:hover {
            background: var(--vp-brand-soft);
            border-color: var(--vp-brand-border);
            color: var(--vp-brand);
        }

        /* Verified banner */
        .vp-verified {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 14px;
            padding: 16px 18px;
            margin-bottom: 18px;
            border-radius: 22px;
            background: var(--vp-success-soft);
            border: 1px solid var(--vp-success-border);
            box-shadow: 0 10px 24px -18px rgba(5, 150, 105, 0.55);
        }

        .vp-verified__seal {
            width: 50px;
            height: 50px;
            flex: 0 0 auto;
            border-radius: 15px;
            background: var(--vp-success);
            color: #fff;
            display: grid;
            place-items: center;
            box-shadow: 0 10px 20px -10px rgba(5, 150, 105, 0.65);
        }

        .vp-verified__seal .vp-ico {
            width: 27px;
            height: 27px;
        }

        .vp-verified__body {
            flex: 1 1 220px;
            min-width: 0;
        }

        .vp-verified__title {
            margin: 0;
            font-size: 1.02rem;
            font-weight: 800;
            letter-spacing: -0.01em;
            line-height: 1.3;
            color: #065f46;
        }

        .vp-verified__text {
            margin: 2px 0 0;
            font-size: 0.82rem;
            line-height: 1.45;
            color: var(--vp-success-strong);
        }

        .vp-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            flex: 0 0 auto;
            padding: 6px 11px;
            border-radius: 999px;
            background: #fff;
            border: 1px solid var(--vp-success-border);
            color: var(--vp-success-strong);
            font-size: 0.72rem;
            font-weight: 800;
            white-space: nowrap;
        }

        .vp-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #10b981;
            animation: vpPulse 2.6s ease-in-out infinite;
        }

        @keyframes vpPulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.4; }
        }

        /* Layout */
        .vp-grid {
            display: grid;
            grid-template-columns: minmax(0, 0.92fr) minmax(0, 1.08fr);
            gap: 18px;
            align-items: start;
        }

        .vp-card {
            background: var(--vp-surface);
            border: 1px solid var(--vp-border);
            border-radius: var(--vp-radius);
            box-shadow: 0 16px 36px -28px rgba(15, 23, 42, 0.35);
            min-width: 0;
        }

        /* Identity card */
        .vp-idcard {
            overflow: hidden;
        }

        .vp-idcard__accent {
            height: 5px;
            background: var(--vp-brand);
        }

        .vp-idcard__inner {
            padding: 20px 22px 22px;
        }

        .vp-passrow {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 18px;
        }

        .vp-eyebrow {
            font-size: 0.66rem;
            font-weight: 800;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--vp-text-muted);
        }

        .vp-passid {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 9px;
            border-radius: 9px;
            background: var(--vp-surface-muted);
            border: 1px solid var(--vp-border);
            color: var(--vp-text-body);
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.7rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .vp-passid .vp-ico {
            width: 14px;
            height: 14px;
            color: var(--vp-brand);
        }

        .vp-identity {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        .vp-avatar {
            position: relative;
            width: 112px;
            height: 112px;
            margin-bottom: 14px;
            flex: 0 0 auto;
        }

        .vp-avatar img {
            display: block;
            width: 112px;
            height: 112px;
            border-radius: 32px;
            object-fit: cover;
            background: #f1f5f9;
            border: 1px solid var(--vp-border);
            box-shadow: 0 16px 30px -20px rgba(2, 6, 23, 0.45);
        }

        .vp-avatar__check {
            position: absolute;
            right: -6px;
            bottom: -6px;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: var(--vp-success);
            border: 3px solid #fff;
            color: #fff;
            display: grid;
            place-items: center;
            box-shadow: 0 8px 16px -8px rgba(5, 150, 105, 0.6);
        }

        .vp-avatar__check .vp-ico {
            width: 15px;
            height: 15px;
            stroke-width: 2.5;
        }

        .vp-name {
            margin: 0;
            font-size: clamp(1.5rem, 4vw, 1.9rem);
            font-weight: 800;
            letter-spacing: -0.02em;
            line-height: 1.15;
            color: var(--vp-text);
            overflow-wrap: anywhere;
            text-wrap: balance;
        }

        .vp-role {
            margin: 5px 0 0;
            font-size: 0.92rem;
            font-weight: 700;
            color: var(--vp-brand);
            overflow-wrap: anywhere;
        }

        .vp-chips {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
            margin-top: 13px;
        }

        .vp-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            max-width: 100%;
            padding: 6px 10px;
            border-radius: 999px;
            background: var(--vp-surface-muted);
            border: 1px solid var(--vp-border);
            color: var(--vp-text-body);
            font-size: 0.75rem;
            font-weight: 600;
        }

        .vp-chip .vp-ico {
            width: 14px;
            height: 14px;
            color: var(--vp-brand);
        }

        .vp-chip span {
            overflow-wrap: anywhere;
        }

        /* QR block */
        .vp-qrrow {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-top: 20px;
            padding: 12px;
            border-radius: 18px;
            background: var(--vp-surface-muted);
            border: 1px solid var(--vp-border);
        }

        .vp-qrbox {
            flex: 0 0 auto;
            width: 88px;
            height: 88px;
            padding: 8px;
            border-radius: 14px;
            background: #fff;
            border: 1px solid var(--vp-border);
            display: grid;
            place-items: center;
        }

        .vp-qrbox svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        .vp-qrtext {
            min-width: 0;
        }

        .vp-qrtext strong {
            display: block;
            font-size: 0.8rem;
            font-weight: 800;
            color: var(--vp-text);
        }

        .vp-qrtext span {
            display: block;
            margin-top: 2px;
            font-size: 0.73rem;
            line-height: 1.45;
            color: var(--vp-text-muted);
        }

        /* Buttons */
        .vp-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            width: 100%;
            min-height: 46px;
            padding: 12px 16px;
            border-radius: 16px;
            border: 1px solid transparent;
            cursor: pointer;
            text-decoration: none;
            font-family: inherit;
            font-size: 0.85rem;
            font-weight: 800;
            line-height: 1.2;
            transition: background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease, transform 0.12s ease;
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }

        .vp-btn .vp-ico {
            width: 17px;
            height: 17px;
        }

        .vp-btn:active {
            transform: translateY(1px);
        }

        .vp-btn--primary {
            margin-top: 14px;
            background: var(--vp-brand);
            color: #fff;
            box-shadow: 0 12px 24px -14px rgba(1, 110, 199, 0.65);
        }

        .vp-btn--primary:hover {
            background: var(--vp-brand-hover);
        }

        .vp-btn--ghost {
            background: var(--vp-surface);
            border-color: var(--vp-border);
            color: var(--vp-text-body);
        }

        .vp-btn--ghost:hover {
            background: var(--vp-brand-soft);
            border-color: var(--vp-brand-border);
            color: var(--vp-brand);
        }

        /* Right column */
        .vp-stack {
            display: flex;
            flex-direction: column;
            gap: 18px;
            min-width: 0;
        }

        .vp-section {
            padding: 20px 22px;
        }

        .vp-section__title {
            margin: 0 0 12px;
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--vp-text-muted);
        }

        .vp-bio {
            margin: 0;
            font-size: 0.9rem;
            line-height: 1.7;
            color: var(--vp-text-body);
            overflow-wrap: anywhere;
            text-wrap: pretty;
        }

        /* Contact channels */
        .vp-channels {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .vp-channel {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
            padding: 10px 12px;
            border-radius: 16px;
            border: 1px solid var(--vp-border);
            background: var(--vp-surface);
            color: inherit;
            text-decoration: none;
            transition: background-color 0.18s ease, border-color 0.18s ease;
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }

        .vp-channel:hover {
            background: #f8fbff;
            border-color: var(--vp-brand-border);
        }

        .vp-channel__icon {
            flex: 0 0 auto;
            width: 38px;
            height: 38px;
            border-radius: 12px;
            display: grid;
            place-items: center;
        }

        .vp-channel__icon .vp-ico {
            width: 18px;
            height: 18px;
        }

        .vp-channel__body {
            flex: 1 1 auto;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        .vp-channel__label {
            font-size: 0.66rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--vp-text-muted);
        }

        .vp-channel__value {
            font-size: 0.84rem;
            font-weight: 700;
            color: var(--vp-text);
            overflow-wrap: anywhere;
        }

        .vp-channel__arrow {
            flex: 0 0 auto;
            width: 16px;
            height: 16px;
            color: #7a8aa0;
            transition: color 0.18s ease;
        }

        .vp-channel:hover .vp-channel__arrow {
            color: var(--vp-brand);
        }

        .vp-tone--emerald { background: #ecfdf5; color: #047857; }
        .vp-tone--sky { background: #f0f9ff; color: #0369a1; }
        .vp-tone--blue { background: #eff6ff; color: #1d4ed8; }
        .vp-tone--indigo { background: #eef2ff; color: #4338ca; }
        .vp-tone--slate { background: #f1f5f9; color: #334155; }

        /* Pass details */
        .vp-dl {
            margin: 0;
            display: grid;
        }

        .vp-dl__row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
            padding: 9px 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .vp-dl__row:first-child {
            padding-top: 0;
        }

        .vp-dl__row:last-child {
            border-bottom: 0;
            padding-bottom: 0;
        }

        .vp-dl dt {
            margin: 0;
            flex: 0 0 auto;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--vp-text-muted);
        }

        .vp-dl dd {
            margin: 0;
            min-width: 0;
            text-align: right;
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--vp-text);
            overflow-wrap: anywhere;
        }

        .vp-dl dd.vp-mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--vp-text-body);
            font-variant-numeric: tabular-nums;
        }

        .vp-status-ok {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--vp-success-strong);
        }

        .vp-status-ok .vp-ico {
            width: 14px;
            height: 14px;
            stroke-width: 2.5;
        }

        .vp-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 16px;
        }

        /* Footer */
        .vp-foot {
            margin: 22px 0 0;
            padding: 0 8px;
            text-align: center;
            font-size: 0.7rem;
            line-height: 1.55;
            color: #58687e;
            text-wrap: balance;
        }

        .vp-foot strong {
            color: #475569;
            font-weight: 700;
        }

        .vp-foot__proto {
            display: inline;
        }

        @media (max-width: 560px) {
            .vp-foot__sep {
                display: none;
            }

            .vp-foot__proto {
                display: block;
            }
        }

        /* Toast */
        .vp-toast {
            position: fixed;
            left: 50%;
            bottom: calc(20px + env(safe-area-inset-bottom));
            z-index: 60;
            display: flex;
            align-items: center;
            gap: 9px;
            max-width: calc(100vw - 32px);
            padding: 11px 16px;
            border-radius: 14px;
            background: #0f172a;
            color: #fff;
            font-size: 0.8rem;
            font-weight: 600;
            box-shadow: 0 20px 44px -18px rgba(2, 6, 23, 0.6);
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transform: translate(-50%, 16px);
            transition: opacity 0.22s ease, transform 0.22s ease, visibility 0.22s ease;
        }

        .vp-toast.is-visible {
            opacity: 1;
            visibility: visible;
            transform: translate(-50%, 0);
        }

        .vp-toast .vp-ico {
            width: 16px;
            height: 16px;
            color: #34d399;
            stroke-width: 2.5;
        }

        /* Responsive */
        @media (max-width: 820px) {
            .vp-grid {
                grid-template-columns: minmax(0, 1fr);
            }
        }

        @media (max-width: 420px) {
            .vp-idcard__inner {
                padding: 18px 16px 18px;
            }

            .vp-section {
                padding: 18px 16px;
            }

            .vp-qrrow {
                gap: 12px;
                padding: 10px;
            }

            .vp-qrbox {
                width: 78px;
                height: 78px;
            }

            .vp-actions {
                grid-template-columns: 1fr;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto;
            }

            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }

            .vp-dot {
                animation: none;
            }
        }
    </style>
</head>
<body class="vp-page">
    @include('components.page-loader')

    {{-- Inline SVG icon sprite (no icon CDN dependency) --}}
    <svg class="vp-sprite" aria-hidden="true" focusable="false" width="0" height="0">
        <defs>
            <symbol id="vp-i-shield" viewBox="0 0 24 24">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                <path d="m8.5 12 2.5 2.5 4.5-5"/>
            </symbol>
            <symbol id="vp-i-check" viewBox="0 0 24 24">
                <path d="M20 6 9 17l-5-5"/>
            </symbol>
            <symbol id="vp-i-building" viewBox="0 0 24 24">
                <path d="M3 21h18"/>
                <path d="M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16"/>
                <path d="M9 7h2M13 7h2M9 11h2M13 11h2M9 15h2M13 15h2"/>
            </symbol>
            <symbol id="vp-i-calendar" viewBox="0 0 24 24">
                <rect x="3" y="4" width="18" height="18" rx="2"/>
                <path d="M16 2v4M8 2v4M3 10h18"/>
            </symbol>
            <symbol id="vp-i-badge" viewBox="0 0 24 24">
                <rect x="2" y="4" width="20" height="16" rx="3"/>
                <circle cx="8.5" cy="11" r="2"/>
                <path d="M5.5 16c.6-1.2 1.8-1.8 3-1.8s2.4.6 3 1.8M14 9h5M14 13h5"/>
            </symbol>
            <symbol id="vp-i-phone" viewBox="0 0 24 24">
                <path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.2a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>
            </symbol>
            <symbol id="vp-i-mail" viewBox="0 0 24 24">
                <rect x="2" y="4" width="20" height="16" rx="2"/>
                <path d="m22 7-10 7L2 7"/>
            </symbol>
            <symbol id="vp-i-copy" viewBox="0 0 24 24">
                <rect x="9" y="9" width="13" height="13" rx="2"/>
                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
            </symbol>
            <symbol id="vp-i-share" viewBox="0 0 24 24">
                <circle cx="18" cy="5" r="3"/>
                <circle cx="6" cy="12" r="3"/>
                <circle cx="18" cy="19" r="3"/>
                <path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/>
            </symbol>
            <symbol id="vp-i-download" viewBox="0 0 24 24">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                <path d="m7 10 5 5 5-5"/>
                <path d="M12 15V3"/>
            </symbol>
            <symbol id="vp-i-people" viewBox="0 0 24 24">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>
            </symbol>
            <symbol id="vp-i-arrow" viewBox="0 0 24 24">
                <path d="m9 18 6-6-6-6"/>
            </symbol>
            <symbol id="vp-i-telegram" viewBox="0 0 24 24">
                <path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/>
            </symbol>
            <symbol id="vp-i-linkedin" viewBox="0 0 24 24">
                <path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 0 1-2.063-2.065 2.064 2.064 0 1 1 2.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/>
            </symbol>
            <symbol id="vp-i-github" viewBox="0 0 24 24">
                <path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 5.92.42.36.81 1.096.81 2.22 0 1.606-.015 2.896-.015 3.286 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"/>
            </symbol>
        </defs>
    </svg>

    <a class="vp-skip" href="#memberCard">Skip to verified member details</a>

    <div class="vp-shell">
        <header class="vp-topbar">
            <a class="vp-brand" href="{{ url('/') }}" aria-label="Edvora Tech home">
                <span class="vp-brand__mark" aria-hidden="true">
                    <img src="{{ asset('favicon.png') }}" alt="" width="26" height="26" decoding="async">
                </span>
                <span class="vp-brand__text">
                    <span class="vp-brand__name" translate="no">EDVORA <span>TECH</span></span>
                    <span class="vp-brand__sub">Team Verification</span>
                </span>
            </a>

            <a class="vp-navlink" href="{{ route('team.index') }}">
                <svg class="vp-ico" aria-hidden="true"><use href="#vp-i-people"></use></svg>
                <span>Our Team</span>
            </a>
        </header>

        <main id="memberCard">
            <section class="vp-verified" aria-label="Verification status">
                <div class="vp-verified__seal" aria-hidden="true">
                    <svg class="vp-ico"><use href="#vp-i-shield"></use></svg>
                </div>
                <div class="vp-verified__body">
                    <p class="vp-verified__title">Verified Member at Edvora Tech</p>
                    <p class="vp-verified__text">Edvora Tech has verified this identity as an official team member.</p>
                </div>
                <span class="vp-pill">
                    <span class="vp-dot" aria-hidden="true"></span>
                    {{ $isActive ? 'Active' : ucfirst((string) $member->status) }} &middot; Verified
                </span>
            </section>

            <div class="vp-grid">
                {{-- Identity card --}}
                <section class="vp-card vp-idcard" aria-labelledby="memberName">
                    <div class="vp-idcard__accent" aria-hidden="true"></div>
                    <div class="vp-idcard__inner">
                        <div class="vp-passrow">
                            <span class="vp-eyebrow">Digital Member Pass</span>
                            @if($member->employee_id)
                                <span class="vp-passid" translate="no">
                                    <svg class="vp-ico" aria-hidden="true"><use href="#vp-i-badge"></use></svg>
                                    {{ $member->employee_id }}
                                </span>
                            @endif
                        </div>

                        <div class="vp-identity">
                            <div class="vp-avatar">
                                <img
                                    src="{{ $member->avatar_url }}"
                                    alt="Portrait of {{ $memberName }}"
                                    width="112"
                                    height="112"
                                    fetchpriority="high"
                                    decoding="async"
                                    onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($memberName) }}&amp;background=016ec7&amp;color=ffffff&amp;size=224&amp;bold=true';"
                                >
                                @if($isActive)
                                    <span class="vp-avatar__check" title="Verified member" aria-hidden="true">
                                        <svg class="vp-ico"><use href="#vp-i-check"></use></svg>
                                    </span>
                                @endif
                            </div>

                            <h1 class="vp-name" id="memberName" dir="auto" translate="no">{{ $memberName }}</h1>
                            <p class="vp-role" dir="auto">{{ $memberRole }}</p>

                            <div class="vp-chips">
                                @if($member->department)
                                    <span class="vp-chip">
                                        <svg class="vp-ico" aria-hidden="true"><use href="#vp-i-building"></use></svg>
                                        <span dir="auto">{{ $member->department }}</span>
                                    </span>
                                @endif
                                @if($member->joined_date)
                                    <span class="vp-chip">
                                        <svg class="vp-ico" aria-hidden="true"><use href="#vp-i-calendar"></use></svg>
                                        <span>Joined <time datetime="{{ $member->joined_date->toDateString() }}">{{ $member->joined_date->format('M Y') }}</time></span>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="vp-qrrow">
                            <div class="vp-qrbox" role="img" aria-label="QR code linking to this verified Edvora Tech profile">
                                {!! $qrSvg !!}
                            </div>
                            <div class="vp-qrtext">
                                <strong>Scan to verify</strong>
                                <span>Point a phone camera at the code to open this verified profile.</span>
                            </div>
                        </div>

                        <a href="{{ $member->vcard_url }}" class="vp-btn vp-btn--primary" data-haptic>
                            <svg class="vp-ico" aria-hidden="true"><use href="#vp-i-download"></use></svg>
                            <span>Save Contact to Phone (vCard)</span>
                        </a>
                    </div>
                </section>

                {{-- Details column --}}
                <div class="vp-stack">
                    @if(filled($member->bio))
                        <section class="vp-card vp-section" aria-labelledby="aboutHeading">
                            <h2 class="vp-section__title" id="aboutHeading">About</h2>
                            <p class="vp-bio" dir="auto">{{ $member->bio }}</p>
                        </section>
                    @endif

                    @if(count($channels) > 0)
                        <section class="vp-card vp-section" aria-labelledby="contactHeading">
                            <h2 class="vp-section__title" id="contactHeading">Contact</h2>
                            <div class="vp-channels">
                                @foreach($channels as $channel)
                                    <a
                                        class="vp-channel"
                                        href="{{ $channel['href'] }}"
                                        @if($channel['external']) target="_blank" rel="noopener noreferrer" @endif
                                        data-haptic
                                    >
                                        <span class="vp-channel__icon vp-tone--{{ $channel['tone'] }}" aria-hidden="true">
                                            <svg class="vp-ico{{ in_array($channel['icon'], ['telegram', 'linkedin', 'github'], true) ? ' vp-ico--fill' : '' }}">
                                                <use href="#vp-i-{{ $channel['icon'] }}"></use>
                                            </svg>
                                        </span>
                                        <span class="vp-channel__body">
                                            <span class="vp-channel__label">{{ $channel['label'] }}</span>
                                            <span class="vp-channel__value">{{ $channel['value'] }}</span>
                                        </span>
                                        <svg class="vp-ico vp-channel__arrow" aria-hidden="true"><use href="#vp-i-arrow"></use></svg>
                                    </a>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    <section class="vp-card vp-section" aria-labelledby="passHeading">
                        <h2 class="vp-section__title" id="passHeading">Pass Details</h2>
                        <dl class="vp-dl">
                            <div class="vp-dl__row">
                                <dt>Status</dt>
                                <dd>
                                    <span class="vp-status-ok">
                                        <svg class="vp-ico" aria-hidden="true"><use href="#vp-i-check"></use></svg>
                                        <span>{{ $isActive ? 'Active' : ucfirst((string) $member->status) }} &middot; Verified</span>
                                    </span>
                                </dd>
                            </div>
                            @if($member->joined_date)
                                <div class="vp-dl__row">
                                    <dt>Member since</dt>
                                    <dd>
                                        <time datetime="{{ $member->joined_date->toDateString() }}">{{ $member->joined_date->format('F Y') }}</time>
                                    </dd>
                                </div>
                            @endif
                            <div class="vp-dl__row">
                                <dt>Pass ID</dt>
                                <dd class="vp-mono" translate="no">{{ $member->uuid }}</dd>
                            </div>
                            <div class="vp-dl__row">
                                <dt>Issued by</dt>
                                <dd>Edvora Tech Learning Ecosystem</dd>
                            </div>
                        </dl>

                        <div class="vp-actions">
                            <button type="button" id="vpCopyBtn" class="vp-btn vp-btn--ghost" data-haptic>
                                <svg class="vp-ico" aria-hidden="true"><use href="#vp-i-copy"></use></svg>
                                <span id="vpCopyLabel">Copy Link</span>
                            </button>
                            <button type="button" id="vpShareBtn" class="vp-btn vp-btn--ghost" aria-label="Share this verified profile" data-haptic>
                                <svg class="vp-ico" aria-hidden="true"><use href="#vp-i-share"></use></svg>
                                <span>Share</span>
                            </button>
                        </div>
                    </section>
                </div>
            </div>

            <p class="vp-foot">
                <strong>Official Edvora Tech Digital Member Pass</strong><br>
                <span>Authenticated by Edvora Tech Learning Ecosystem</span><span class="vp-foot__sep"> &middot; </span><span class="vp-foot__proto">Protocol EDV&#8209;2026</span>
            </p>
        </main>
    </div>

    <div id="vpToast" class="vp-toast" role="status" aria-live="polite" aria-atomic="true">
        <svg class="vp-ico" aria-hidden="true"><use href="#vp-i-check"></use></svg>
        <span id="vpToastText">Profile link copied to clipboard.</span>
    </div>

    <script>
        (function () {
            'use strict';

            var memberName = @json($memberName);
            var memberRole = @json($memberRole);
            var toast = document.getElementById('vpToast');
            var toastText = document.getElementById('vpToastText');
            var toastTimer = null;

            function showToast(message) {
                if (!toast || !toastText) return;
                toastText.textContent = message;
                toast.classList.add('is-visible');
                window.clearTimeout(toastTimer);
                toastTimer = window.setTimeout(function () {
                    toast.classList.remove('is-visible');
                }, 2600);
            }

            function triggerHaptic() {
                if (navigator.vibrate) {
                    try { navigator.vibrate(35); } catch (error) {}
                }
            }

            document.querySelectorAll('[data-haptic]').forEach(function (element) {
                element.addEventListener('click', triggerHaptic);
            });

            var copyLabel = document.getElementById('vpCopyLabel');

            function copyLink() {
                if (!navigator.clipboard || typeof navigator.clipboard.writeText !== 'function') {
                    showToast('Copy is not available in this browser.');
                    return;
                }

                navigator.clipboard.writeText(window.location.href).then(function () {
                    showToast('Profile link copied to clipboard.');
                    if (copyLabel) {
                        var original = copyLabel.textContent;
                        copyLabel.textContent = 'Copied';
                        window.setTimeout(function () {
                            copyLabel.textContent = original;
                        }, 1800);
                    }
                }).catch(function () {
                    showToast('Could not copy the link. Please copy it from the address bar.');
                });
            }

            var copyBtn = document.getElementById('vpCopyBtn');
            if (copyBtn) {
                copyBtn.addEventListener('click', copyLink);
            }

            var shareBtn = document.getElementById('vpShareBtn');
            if (shareBtn) {
                shareBtn.addEventListener('click', function () {
                    if (navigator.share) {
                        navigator.share({
                            title: memberName + ' | Edvora Tech Verified Member',
                            text: 'View the verified Edvora Tech profile of ' + memberName + ' (' + memberRole + ').',
                            url: window.location.href,
                        }).catch(function () {
                            /* User cancelled the share sheet */
                        });
                    } else {
                        copyLink();
                    }
                });
            }
        })();
    </script>
</body>
</html>
