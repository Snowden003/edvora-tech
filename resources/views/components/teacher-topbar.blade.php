@props(['title' => ''])

@once
@push('styles')
<link href="{{ asset('assets/css/portal-topbar.css') }}" rel="stylesheet" />
@endpush
@endonce

<header class="portal-topbar" dir="rtl">
    <h2 class="portal-topbar-title">{{ $title }}</h2>

    <button type="button"
            class="portal-topbar-toggle"
            aria-label="باز کردن منوی کنار"
            onclick="document.getElementById('sidebarMobileToggle')?.click()">
        <i class="bi bi-list"></i>
    </button>
</header>
