<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ثبت‌نام - Edvora Tech</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link href="{{ asset('assets/css/auth-3d.css?v=2') }}" rel="stylesheet" />
    @vite('resources/js/smooth-scroll.js')
</head>
<body>

@include('components.page-loader')

<div class="bg-shapes">
    <div class="shape shape-1"></div>
    <div class="shape shape-2"></div>
    <div class="shape shape-3"></div>
</div>

<div class="login-wrapper">
    <div class="glass-card" id="glassCard">
        
        <!-- Back to Home Link -->
        <a href="{{ route('home') }}" class="back-home-link" title="بازگشت به خانه">
            <i class="bi bi-arrow-left"></i>
            <span>خانه</span>
        </a>

        <!-- Branding Section (Left Column - Desktop) -->
        <div class="brand-section d-none d-md-flex flex-column justify-content-center align-items-center">
            <div class="text-center w-100">
                <div class="mb-4 z-group">
                    <i class="bi bi-mortarboard-fill" style="font-size: 5rem; color: #00F0FF; filter: drop-shadow(0 0 15px rgba(0, 240, 255, 0.5));"></i>
                </div>
                <h1 class="brand-title">Edvora Tech</h1>
                <p class="brand-tagline">قدرت‌بخش کردن زنان افغانستان از طریق آموزش رایگان و کاربردی مهارت‌های دیجیتال.</p>
                
                <div class="mt-5 z-group">
                    <div style="width: 60px; height: 3px; background: #1F8FFF; margin: 0 auto; box-shadow: 0 0 10px #1F8FFF;"></div>
                </div>
            </div>
        </div>

        <!-- Form Section (Right Column) -->
        <div class="form-section">
            
            <!-- Mobile Brand Header -->
            <div class="mobile-brand-header">
                <a href="{{ route('home') }}">
                    <div class="mb-1">
                        <i class="bi bi-mortarboard-fill brand-icon-mobile"></i>
                    </div>
                    <div class="brand-title-mobile">Edvora Tech</div>
                </a>
                <p class="brand-tagline-mobile">قدرت‌بخش کردن زنان افغانستان از طریق آموزش فنی</p>
            </div>

            <div class="text-center">
                <h2 class="auth-title">به Edvora بپیوندید!</h2>
                <p class="auth-subtitle">حساب کاربری خود بسازید و سفر خود را آغاز کنید</p>
            </div>

            @if ($errors->any())
            <div class="alert alert-danger py-2 border-0 mb-3" style="background: rgba(220, 53, 69, 0.15); color: #ffb3b3">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                    <li class="small">{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <form method="POST" action="{{ route('register') }}">
                @csrf

                {{-- Full Name --}}
                <div class="mb-3 auth-input-group z-group">
                    <label for="name" class="form-label">نام کامل</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" placeholder="نام کامل خود را وارد کنید" required autofocus>
                    </div>
                    @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                {{-- Username --}}
                <div class="mb-3 auth-input-group z-group">
                    <label for="username" class="form-label">نام کاربری</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-at"></i></span>
                        <input type="text" class="form-control @error('username') is-invalid @enderror" id="username" name="username" value="{{ old('username') }}" placeholder="یک نام کاربری انتخاب کنید (مثلاً zahra_ahmadi)" minlength="3" maxlength="30" pattern="[A-Za-z0-9_\-]{3,30}" autocomplete="username" required>
                    </div>
                    <div class="form-text small" style="color: rgba(255,255,255,0.5)">3–30 کاراکتر. فقط حروف، اعداد، زیرخط و خط تیره مجاز است. برای ورود می‌توانید از آن استفاده کنید.</div>
                    @error('username')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                {{-- Email --}}
                <div class="mb-3 auth-input-group z-group">
                    <label for="email" class="form-label">آدرس ایمیل</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="ایمیل خود را وارد کنید" required>
                    </div>
                    @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                {{-- Password --}}
                <div class="mb-3 auth-input-group z-group">
                    <label for="password" class="form-label">رمز عبور</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" placeholder="یک رمز عبور بسازید (حداقل 8 کاراکتر)" required autocomplete="new-password">
                        <button class="btn btn-toggle-pass" type="button" id="togglePassword" aria-label="نمایش یا مخفی کردن رمز عبور" tabindex="-1">
                            <i class="bi bi-eye" id="togglePasswordIcon"></i>
                        </button>
                    </div>
                    @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                {{-- Confirm Password --}}
                <div class="mb-3 auth-input-group z-group">
                    <label for="password_confirmation" class="form-label">تأیید رمز عبور</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" placeholder="رمز عبور خود را تکرار کنید" required autocomplete="new-password">
                        <button class="btn btn-toggle-pass" type="button" id="toggleConfirmPassword" aria-label="نمایش یا مخفی کردن تایید رمز عبور" tabindex="-1">
                            <i class="bi bi-eye" id="toggleConfirmPasswordIcon"></i>
                        </button>
                    </div>
                </div>

                {{-- Terms --}}
                <div class="mb-3 z-group">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="agreeTerms" required>
                        <label class="form-check-label small" for="agreeTerms">
                            من موافقم با
                            <a href="{{ route('terms') }}" class="auth-link">شرایط استفاده</a>
                            و <a href="{{ route('privacy') }}" class="auth-link">سیاست حفظ حریم خصوصی</a>
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn btn-login w-100 mb-3 z-group">
                    <i class="bi bi-person-plus-fill me-2"></i>ایجاد حساب کاربری
                </button>

                <a href="{{ route('google.redirect') }}" id="google-auth-link" class="btn btn-google w-100 mb-4 d-flex align-items-center justify-content-center z-group">
                    <i class="bi bi-google me-2" style="color: #ea4335;"></i>ادامه با گوگل
                </a>

                <p class="text-center small mb-0 z-group" style="color: rgba(255,255,255,0.6)">
                    قبلاً حساب کاربری داشته‌اید؟
                    <a href="{{ route('login') }}" class="auth-link fw-bold">اینجا وارد شوید</a>
                </p>
            </form>
        </div>

    </div>
</div>

<script src="{{ asset('assets/js/auth-3d.js?v=2') }}"></script>
</body>
</html>
