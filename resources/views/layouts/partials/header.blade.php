@php
    $isRtl = app()->getLocale() === 'fa';
    $brandName = \App\Support\PublicLocalization::translateSetting($siteSettings->get('company_name', 'Edvora Tech'), 'company_name');
@endphp
<a class="edvora-skip-link" href="#main-content">{{ __('public.skip_to_content') }}</a>
{{-- ===== MOBILE DRAWER (outside navbar, fully custom) ===== --}}
<div class="mobile-nav-overlay" id="mobileNavOverlay"></div>
<div class="mobile-drawer" id="mobileDrawer">
    <div class="mobile-drawer-header">
        <a class="navbar-brand fw-bold" href="{{ route('home') }}">
            <i class="bi bi-mortarboard-fill me-2"></i>{{ $brandName }}
        </a>
        <button class="mobile-drawer-close" id="mobileDrawerClose" aria-label="{{ __('public.close') }}">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    <div class="mobile-drawer-body">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">
                    <i class="bi bi-house"></i>{{ __('public.nav_home') }}
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('courses.*') ? 'active' : '' }}" href="{{ route('courses.index') }}">
                    <i class="bi bi-journal-bookmark"></i>{{ __('public.nav_courses') }}
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('books.*') ? 'active' : '' }}" href="{{ route('books.index') }}">
                    <i class="bi bi-book"></i>{{ __('public.nav_books') }}
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('teachers.*') ? 'active' : '' }}" href="{{ route('teachers.index') }}">
                    <i class="bi bi-person-workspace"></i>{{ __('public.nav_teachers') }}
                </a>
            </li>

            {{-- Community dropdown --}}
            <li class="nav-item dropdown {{ request()->routeIs(['events.*','leaderboard']) ? 'open' : '' }}">
                <a class="nav-link dropdown-toggle" href="#" role="button">
                    <i class="bi bi-people"></i>{{ __('public.nav_community') }}
                </a>
                <ul class="mobile-sub-menu {{ request()->routeIs(['events.*','leaderboard']) ? 'open' : '' }}">
                    <span class="dropdown-header-label">{{ __('public.nav_engage') }}</span>
                    <li><a class="dropdown-item {{ request()->routeIs('events.*') ? 'active' : '' }}" href="{{ route('events.index') }}"><i class="bi bi-calendar-event"></i>{{ __('public.nav_events') }}</a></li>
                    <li><a class="dropdown-item {{ request()->routeIs('leaderboard') ? 'active' : '' }}" href="{{ route('leaderboard') }}"><i class="bi bi-bar-chart-steps"></i>{{ __('public.nav_leaderboard') }}</a></li>
                </ul>
            </li>

            {{-- Resources dropdown --}}
            <li class="nav-item dropdown {{ request()->routeIs(['roadmap','foundation']) ? 'open' : '' }}">
                <a class="nav-link dropdown-toggle" href="#" role="button">
                    <i class="bi bi-layers"></i>{{ __('public.nav_resources') }}
                </a>
                <ul class="mobile-sub-menu {{ request()->routeIs(['roadmap','foundation']) ? 'open' : '' }}">
                    <span class="dropdown-header-label">{{ __('public.nav_learn') }}</span>
                    <li><a class="dropdown-item {{ request()->routeIs('roadmap') ? 'active' : '' }}" href="{{ route('roadmap') }}"><i class="bi bi-signpost-split"></i>{{ __('public.nav_roadmap') }}</a></li>
                    <li><a class="dropdown-item {{ request()->routeIs('foundation') ? 'active' : '' }}" href="{{ route('foundation') }}"><i class="bi bi-building"></i>{{ __('public.nav_foundation') }}</a></li>
                </ul>
            </li>

            {{-- About dropdown --}}
            <li class="nav-item dropdown {{ request()->routeIs(['about','story','how-we-work','terms','privacy','team.index']) ? 'open' : '' }}">
                <a class="nav-link dropdown-toggle" href="#" role="button">
                    <i class="bi bi-info-circle"></i>{{ __('public.nav_about') }}
                </a>
                <ul class="mobile-sub-menu {{ request()->routeIs(['about','story','how-we-work','terms','privacy','team.index']) ? 'open' : '' }}">
                    <span class="dropdown-header-label">{{ __('public.nav_company') }}</span>
                    <li><a class="dropdown-item {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}"><i class="bi bi-info-circle"></i>{{ __('public.nav_about_us') }}</a></li>
                    <li><a class="dropdown-item {{ request()->routeIs('story') ? 'active' : '' }}" href="{{ route('story') }}"><i class="bi bi-book"></i>{{ __('public.nav_our_story') }}</a></li>
                    <li><a class="dropdown-item {{ request()->routeIs('how-we-work') ? 'active' : '' }}" href="{{ route('how-we-work') }}"><i class="bi bi-gear"></i>{{ __('public.nav_how_we_work') }}</a></li>
                    <li><a class="dropdown-item {{ request()->routeIs('team.index') ? 'active' : '' }}" href="{{ route('team.index') }}"><i class="bi bi-people"></i>{{ __('public.nav_our_team') }}</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item {{ request()->routeIs('terms') ? 'active' : '' }}" href="{{ route('terms') }}"><i class="bi bi-file-text"></i>{{ __('public.nav_terms') }}</a></li>
                    <li><a class="dropdown-item {{ request()->routeIs('privacy') ? 'active' : '' }}" href="{{ route('privacy') }}"><i class="bi bi-shield-check"></i>{{ __('public.nav_privacy') }}</a></li>
                </ul>
            </li>

            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('contact') ? 'active' : '' }}" href="{{ route('contact') }}">
                    <i class="bi bi-envelope"></i>{{ __('public.nav_contact') }}
                </a>
            </li>
        </ul>

        <div class="edvora-mobile-lang-switcher mb-3" role="group" aria-label="{{ __('public.lang_switch_label') }}">
            <a href="{{ route('language.switch', 'fa') }}" data-lang-switch="fa" class="edvora-lang-pill {{ $isRtl ? 'active' : '' }}">
                <i class="bi bi-globe2"></i> فارسی (دری)
            </a>
            <a href="{{ route('language.switch', 'en') }}" data-lang-switch="en" class="edvora-lang-pill {{ !$isRtl ? 'active' : '' }}">
                English
            </a>
        </div>

        <div class="mobile-drawer-auth">
            @guest
                <a href="{{ route('login') }}" class="btn btn-outline-light rounded-pill">{{ __('public.login') }}</a>
                <a href="{{ route('register') }}" class="btn btn-primary rounded-pill btn-glow">{{ __('public.sign_up') }}</a>
            @else
                @php
                    $notifRoute = Auth::user()->role === 'teacher' ? route('teacher.notifications.index') : (Auth::user()->role === 'student' ? route('student.notifications.index') : route('admin.dashboard'));
                    $unreadHeaderCount = \App\Models\Notification::where('user_id', Auth::id())->unread()->count();
                @endphp
                <div class="d-flex align-items-center gap-2 mb-3">
                    <a href="{{ $notifRoute }}" class="edvora-nav-notif-link" title="{{ __('public.notifications') }}">
                        <i class="bi bi-bell-fill"></i>
                        <span class="edvora-nav-notif-badge {{ $unreadHeaderCount > 0 ? 'has-unread' : '' }}" data-notif-badge style="{{ $unreadHeaderCount > 0 ? '' : 'display:none;' }}">
                            {{ $unreadHeaderCount }}
                        </span>
                    </a>
                    <a href="{{ $notifRoute }}" class="text-white text-decoration-none small fw-semibold">{{ __('public.notifications') }}</a>
                </div>
                <div class="dropdown">
                    <button class="btn btn-outline-light rounded-pill dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle me-2"></i>{{ Auth::user()->name }}
                    </button>
                    <ul class="dropdown-menu glass-dropdown">
                        <li><a class="dropdown-item" href="{{ route('profile') }}"><i class="bi bi-person-circle"></i>{{ __('public.profile') }}</a></li>
                        @if(Auth::user()->role === 'student')
                            <li><a class="dropdown-item" href="{{ route('student.dashboard') }}"><i class="bi bi-grid-1x2"></i>{{ __('public.dashboard') }}</a></li>
                        @elseif(Auth::user()->role === 'teacher')
                            <li><a class="dropdown-item" href="{{ route('teacher.dashboard') }}"><i class="bi bi-grid-1x2"></i>{{ __('public.dashboard') }}</a></li>
                        @elseif(Auth::user()->role === 'admin')
                            <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2"></i>{{ __('public.admin_panel') }}</a></li>
                            <li><a class="dropdown-item" href="{{ url('/admin-panel/company-pages') }}"><i class="bi bi-file-earmark-text"></i>{{ __('public.company_pages') }}</a></li>
                            <li><a class="dropdown-item" href="{{ url('/admin-panel/site-settings') }}"><i class="bi bi-gear"></i>{{ __('public.site_settings') }}</a></li>
                        @endif
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item" style="color:#ff6b6b"><i class="bi bi-box-arrow-right" style="color:#ff6b6b"></i>{{ __('public.logout') }}</button>
                            </form>
                        </li>
                    </ul>
                </div>
            @endguest
        </div>
    </div>
</div>

{{-- ===== DESKTOP NAVBAR ===== --}}
<nav class="navbar navbar-expand-lg navbar-dark sticky-top glass-header" aria-label="{{ __('public.main_navigation') }}">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('home') }}" aria-label="{{ $brandName }} {{ __('public.nav_home') }}">
            <span class="edvora-brand-mark" aria-hidden="true"><i class="bi bi-mortarboard-fill"></i></span>
            <span class="edvora-brand-name">{{ $brandName }}</span>
        </a>

        <button class="navbar-toggler" id="mobileNavToggler" type="button" aria-label="{{ __('public.open_navigation_menu') }}" aria-controls="mobileDrawer" aria-expanded="false">
            <span class="edvora-menu-icon" aria-hidden="true"><span></span><span></span></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">{{ __('public.nav_home') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('courses.*') ? 'active' : '' }}" href="{{ route('courses.index') }}">{{ __('public.nav_courses') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('books.*') ? 'active' : '' }}" href="{{ route('books.index') }}">{{ __('public.nav_books') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('teachers.*') ? 'active' : '' }}" href="{{ route('teachers.index') }}">{{ __('public.nav_teachers') }}</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle {{ request()->routeIs(['events.*', 'leaderboard']) ? 'active' : '' }}" href="#" role="button" data-bs-toggle="dropdown">
                        {{ __('public.nav_community') }}
                    </a>
                    <ul class="dropdown-menu glass-dropdown">
                        <li><span class="dropdown-header-label">{{ __('public.nav_engage') }}</span></li>
                        <li><a class="dropdown-item {{ request()->routeIs('events.*') ? 'active' : '' }}" href="{{ route('events.index') }}"><i class="bi bi-calendar-event"></i>{{ __('public.nav_events') }}</a></li>
                        <li><a class="dropdown-item {{ request()->routeIs('leaderboard') ? 'active' : '' }}" href="{{ route('leaderboard') }}"><i class="bi bi-bar-chart-steps"></i>{{ __('public.nav_leaderboard') }}</a></li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle {{ request()->routeIs(['roadmap', 'foundation']) ? 'active' : '' }}" href="#" role="button" data-bs-toggle="dropdown">
                        {{ __('public.nav_resources') }}
                    </a>
                    <ul class="dropdown-menu glass-dropdown">
                        <li><span class="dropdown-header-label">{{ __('public.nav_learn') }}</span></li>
                        <li><a class="dropdown-item {{ request()->routeIs('roadmap') ? 'active' : '' }}" href="{{ route('roadmap') }}"><i class="bi bi-signpost-split"></i>{{ __('public.nav_roadmap') }}</a></li>
                        <li><a class="dropdown-item {{ request()->routeIs('foundation') ? 'active' : '' }}" href="{{ route('foundation') }}"><i class="bi bi-building"></i>{{ __('public.nav_foundation') }}</a></li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle {{ request()->routeIs(['about', 'story', 'how-we-work', 'terms', 'privacy', 'team.index']) ? 'active' : '' }}" href="#" role="button" data-bs-toggle="dropdown">
                        {{ __('public.nav_about') }}
                    </a>
                    <ul class="dropdown-menu glass-dropdown">
                        <li><span class="dropdown-header-label">{{ __('public.nav_company') }}</span></li>
                        <li><a class="dropdown-item {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}"><i class="bi bi-info-circle"></i>{{ __('public.nav_about_us') }}</a></li>
                        <li><a class="dropdown-item {{ request()->routeIs('story') ? 'active' : '' }}" href="{{ route('story') }}"><i class="bi bi-book"></i>{{ __('public.nav_our_story') }}</a></li>
                        <li><a class="dropdown-item {{ request()->routeIs('how-we-work') ? 'active' : '' }}" href="{{ route('how-we-work') }}"><i class="bi bi-gear"></i>{{ __('public.nav_how_we_work') }}</a></li>
                        <li><a class="dropdown-item {{ request()->routeIs('team.index') ? 'active' : '' }}" href="{{ route('team.index') }}"><i class="bi bi-people"></i>{{ __('public.nav_our_team') }}</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item {{ request()->routeIs('terms') ? 'active' : '' }}" href="{{ route('terms') }}"><i class="bi bi-file-text"></i>{{ __('public.nav_terms') }}</a></li>
                        <li><a class="dropdown-item {{ request()->routeIs('privacy') ? 'active' : '' }}" href="{{ route('privacy') }}"><i class="bi bi-shield-check"></i>{{ __('public.nav_privacy') }}</a></li>
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('contact') ? 'active' : '' }}" href="{{ route('contact') }}">{{ __('public.nav_contact') }}</a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                {{-- Language Switcher Dropdown --}}
                <div class="dropdown">
                    <button class="btn btn-outline-light btn-sm rounded-pill px-3 dropdown-toggle edvora-lang-btn" type="button" data-bs-toggle="dropdown" aria-label="{{ __('public.lang_switch_label') }}">
                        <i class="bi bi-globe2 me-1"></i>
                        <span>{{ $isRtl ? 'دری' : 'EN' }}</span>
                    </button>
                    <ul class="dropdown-menu glass-dropdown dropdown-menu-end edvora-lang-dropdown">
                        <li>
                            <a class="dropdown-item {{ $isRtl ? 'active' : '' }}" href="{{ route('language.switch', 'fa') }}" data-lang-switch="fa">
                                <i class="bi bi-translate"></i> فارسی (دری)
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item {{ !$isRtl ? 'active' : '' }}" href="{{ route('language.switch', 'en') }}" data-lang-switch="en">
                                <i class="bi bi-globe"></i> English
                            </a>
                        </li>
                    </ul>
                </div>

                @guest
                    <a class="btn btn-outline-light btn-sm rounded-pill px-4" href="{{ route('login') }}">{{ __('public.login') }}</a>
                    <a class="btn btn-primary btn-sm rounded-pill px-4 btn-glow" href="{{ route('register') }}">{{ __('public.sign_up') }}</a>
                @else
                    @php
                        $notifRoute = Auth::user()->role === 'teacher' ? route('teacher.notifications.index') : (Auth::user()->role === 'student' ? route('student.notifications.index') : route('admin.dashboard'));
                        $unreadHeaderCount = \App\Models\Notification::where('user_id', Auth::id())->unread()->count();
                    @endphp
                    <a href="{{ $notifRoute }}" class="edvora-nav-notif-link me-1" title="{{ __('public.notifications') }}">
                        <i class="bi bi-bell-fill"></i>
                        <span class="edvora-nav-notif-badge {{ $unreadHeaderCount > 0 ? 'has-unread' : '' }}" data-notif-badge style="{{ $unreadHeaderCount > 0 ? '' : 'display:none;' }}">
                            {{ $unreadHeaderCount }}
                        </span>
                    </a>

                    <div class="dropdown">
                        <button class="btn btn-outline-light btn-sm rounded-pill px-4 dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            {{ Auth::user()->name }}
                        </button>
                        <ul class="dropdown-menu glass-dropdown dropdown-menu-end">
                            <li><a class="dropdown-item" href="{{ route('profile') }}"><i class="bi bi-person-circle"></i>{{ __('public.profile') }}</a></li>
                            @if(Auth::user()->role === 'student')
                                <li><a class="dropdown-item" href="{{ route('student.dashboard') }}"><i class="bi bi-grid-1x2"></i>{{ __('public.dashboard') }}</a></li>
                            @elseif(Auth::user()->role === 'teacher')
                                <li><a class="dropdown-item" href="{{ route('teacher.dashboard') }}"><i class="bi bi-grid-1x2"></i>{{ __('public.dashboard') }}</a></li>
                            @elseif(Auth::user()->role === 'admin')
                                <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2"></i>{{ __('public.admin_panel') }}</a></li>
                                <li><a class="dropdown-item" href="{{ url('/admin-panel/company-pages') }}"><i class="bi bi-file-earmark-text"></i>{{ __('public.company_pages') }}</a></li>
                                <li><a class="dropdown-item" href="{{ url('/admin-panel/site-settings') }}"><i class="bi bi-gear"></i>{{ __('public.site_settings') }}</a></li>
                            @endif
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right" style="color:#dc3545!important"></i>{{ __('public.logout') }}</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @endguest
            </div>
        </div>
    </div>
    <span class="navbar-progress" data-scroll-progress aria-hidden="true"></span>
</nav>
<script>
    document.addEventListener('click', function (e) {
        var link = e.target.closest('[data-lang-switch]');
        if (!link) return;
        try {
            localStorage.setItem('edvora_lang', link.getAttribute('data-lang-switch'));
        } catch (err) {}
    });
</script>
