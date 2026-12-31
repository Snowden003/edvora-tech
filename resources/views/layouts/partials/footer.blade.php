@php
    $brandName = \App\Support\PublicLocalization::translateSetting($siteSettings->get('company_name', 'Edvora Tech'), 'company_name');
    $brandTagline = \App\Support\PublicLocalization::translateSetting(
        $siteSettings->get('company_tagline', 'Empowering learners worldwide with quality education and innovative teaching methods.'),
        'company_tagline'
    );
    $newsletterText = \App\Support\PublicLocalization::translateSetting(
        $siteSettings->get('footer_newsletter_text', 'Get the latest updates on courses, events, and educational content.'),
        'footer_newsletter_text'
    );
    $copyrightText = \App\Support\PublicLocalization::translateSetting(
        $siteSettings->get('footer_copyright', 'Edvora Tech. All rights reserved.'),
        'footer_copyright'
    );
@endphp
<footer class="modern-footer">
    <div class="footer-bg-glow" aria-hidden="true"></div>

    <div class="container">
        <div class="row g-4 footer-main">
            <div class="col-lg-4">
                <div class="footer-brand">
                    <div class="brand-logo">
                        <img src="{{ $siteSettings->get('company_logo') ? asset('storage/' . $siteSettings->get('company_logo')) : asset('logo.webp') }}" alt="{{ $brandName }}" class="footer-logo" width="44" height="44" decoding="async" />
                        <h4>{{ $brandName }}</h4>
                    </div>
                    <p class="brand-description">
                        {{ $brandTagline }}
                    </p>
                    <div class="social-links">
                        @if($siteSettings->get('social_facebook'))
                        <a href="{{ $siteSettings->get('social_facebook') }}" class="social-link facebook" target="_blank" rel="noopener" aria-label="Facebook">
                            <i class="bi bi-facebook" aria-hidden="true"></i>
                        </a>
                        @endif
                        @if($siteSettings->get('social_twitter'))
                        <a href="{{ $siteSettings->get('social_twitter') }}" class="social-link twitter" target="_blank" rel="noopener" aria-label="Twitter">
                            <i class="bi bi-twitter" aria-hidden="true"></i>
                        </a>
                        @endif
                        @if($siteSettings->get('social_instagram'))
                        <a href="{{ $siteSettings->get('social_instagram') }}" class="social-link instagram" target="_blank" rel="noopener" aria-label="Instagram">
                            <i class="bi bi-instagram" aria-hidden="true"></i>
                        </a>
                        @endif
                        @if($siteSettings->get('social_linkedin'))
                        <a href="{{ $siteSettings->get('social_linkedin') }}" class="social-link linkedin" target="_blank" rel="noopener" aria-label="LinkedIn">
                            <i class="bi bi-linkedin" aria-hidden="true"></i>
                        </a>
                        @endif
                        @if($siteSettings->get('social_youtube'))
                        <a href="{{ $siteSettings->get('social_youtube') }}" class="social-link youtube" target="_blank" rel="noopener" aria-label="YouTube">
                            <i class="bi bi-youtube" aria-hidden="true"></i>
                        </a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-2 col-md-6">
                <div class="footer-section">
                    <h6 class="footer-title">{{ __('public.footer_quick_links') }}</h6>
                    <ul class="footer-links">
                        <li><a href="{{ route('about') }}">{{ __('public.nav_about_us') }}</a></li>
                        <li><a href="{{ route('team.index') }}">{{ __('public.nav_our_team') }}</a></li>
                        <li><a href="{{ route('courses.index') }}">{{ __('public.nav_courses') }}</a></li>
                        <li><a href="{{ route('teachers.index') }}">{{ __('public.nav_teachers') }}</a></li>
                        <li><a href="{{ route('events.index') }}">{{ __('public.nav_events') }}</a></li>
                        <li><a href="{{ route('leaderboard') }}">{{ __('public.nav_leaderboard') }}</a></li>
                        <li><a href="{{ route('contact') }}">{{ __('public.nav_contact') }}</a></li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-2 col-md-6">
                <div class="footer-section">
                    <h6 class="footer-title">{{ __('public.footer_support') }}</h6>
                    <ul class="footer-links">
                        <li><a href="{{ route('faq') }}">{{ __('public.footer_faq') }}</a></li>
                        <li><a href="{{ route('terms') }}">{{ __('public.footer_terms_of_service') }}</a></li>
                        <li><a href="{{ route('privacy') }}">{{ __('public.footer_privacy_policy') }}</a></li>
                        <li><a href="#">{{ __('public.footer_help_center') }}</a></li>
                        <li><a href="{{ route('foundation') }}">{{ __('public.nav_foundation') }}</a></li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="footer-section">
                    <h6 class="footer-title">{{ __('public.footer_stay_connected') }}</h6>
                    <p class="newsletter-description">
                        {{ $newsletterText }}
                    </p>
                    <form class="newsletter-form">
                        <div class="input-group">
                            <input type="email" class="newsletter-input" name="email" placeholder="{{ __('public.footer_email_placeholder') }}" autocomplete="email" spellcheck="false" required aria-label="{{ __('public.footer_email_aria') }}" />
                            <button class="newsletter-btn" type="submit" aria-label="{{ __('public.footer_subscribe_aria') }}">
                                <i class="bi bi-send" aria-hidden="true"></i>
                            </button>
                        </div>
                    </form>
                    <div class="footer-stats">
                        <div class="stat-item">
                            <span class="stat-number">{{ $footerStudents ?? 0 }}</span>
                            <span class="stat-label">{{ __('public.footer_students') }}</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number">{{ $footerCourses ?? 0 }}</span>
                            <span class="stat-label">{{ __('public.footer_courses') }}</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number">{{ $footerTeachers ?? 0 }}</span>
                            <span class="stat-label">{{ __('public.footer_teachers') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="copyright">
                        &copy; {{ date('Y') }} {{ $copyrightText }}
                    </p>
                </div>
                <div class="col-md-6">
                    <div class="footer-bottom-links">
                        <a href="{{ route('privacy') }}">{{ __('public.nav_privacy') }}</a>
                        <a href="{{ route('terms') }}">{{ __('public.nav_terms') }}</a>
                        <a href="#">{{ __('public.footer_cookies') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>
