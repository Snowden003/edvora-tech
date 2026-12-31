@extends('layouts.app')

@section('title', 'بنیاد Edvora Tech')

@push('styles')
<link href="{{ asset('assets/css/foundation.css') }}" rel="stylesheet" />
<link href="{{ asset('assets/css/dashboard.css') }}" rel="stylesheet" />
<link href="{{ asset('assets/css/events-pages.css') }}" rel="stylesheet" />
<link href="{{ asset('assets/css/courses-pages.css') }}" rel="stylesheet" />
<link href="{{ asset('assets/css/auth-pages.css') }}" rel="stylesheet" />
@endpush

@section('content')
<!-- Hero Section with Donation Form -->
<x-page-hero
    layout="split"
    badgeIcon="bi bi-heart-fill text-danger"
    badgeText="بنیاد Edvora"
    badgeClass="badge-gold"
    titlePrefix="پشتیبانی از آینده"
    highlight="آموزش فنی"
    subtitle="کمک شما به دانش‌آموزان و جوانان برای دسترسی به دوره‌های فنی سطح جهانی، مراقبت عملی و گواهینامه‌های شغلی کمک می‌کند. هر کمک، تأثیر مستقیم می‌گذارد."
    :stats="[
        ['icon' => 'bi bi-people-fill', 'value' => number_format($totalStudents), 'label' => 'دانش‌آموزان'],
        ['icon' => 'bi bi-heart-fill text-danger', 'value' => number_format($totalSupporters), 'label' => 'حمایت‌کنندگان'],
        ['icon' => 'bi bi-currency-dollar text-success', 'value' => '$' . number_format($totalDonations), 'label' => 'جمع‌آوری شده'],
    ]"
    :floatingIcons="['bi bi-heart', 'bi bi-gem', 'bi bi-star', 'bi bi-award', 'bi bi-mortarboard']"
>
    <x-slot:mediaSlot>
        <div class="donation-card text-start">
            <div class="card-header">
                <div class="heart-icon">
                    <i class="fas fa-heart"></i>
                </div>
                <h2>قيام با کمک</h2>
                <p>یک مبلغ را برای پشتیبانی از دانش‌آموزان انتخاب کنید</p>
            </div>
            
            <form class="donation-form" id="donationForm">
                <!-- Quick Amount Buttons -->
                <div class="amount-grid">
                    <button type="button" class="amount-chip" data-amount="25">$25</button>
                    <button type="button" class="amount-chip" data-amount="50">$50</button>
                    <button type="button" class="amount-chip" data-amount="100">$100</button>
                    <button type="button" class="amount-chip" data-amount="250">$250</button>
                    <button type="button" class="amount-chip" data-amount="500">$500</button>
                    <button type="button" class="amount-chip other">سایر</button>
                </div>
                
                <!-- Custom Amount Input -->
                <div class="custom-amount-wrapper">
                    <span class="currency">$</span>
                    <input type="number" class="custom-input" id="customAmount" placeholder="مبلغ را وارد کنید">
                </div>
                
                <!-- Personal Info -->
                <div class="form-fields">
                    <div class="input-group">
                        <i class="fas fa-user"></i>
                        <input type="text" id="donorName" placeholder="نام کامل" required>
                    </div>
                    <div class="input-group">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="donorEmail" placeholder="آدرس ایمیل" required>
                    </div>
                    <div class="input-group">
                        <i class="fas fa-phone"></i>
                        <input type="tel" id="donorPhone" placeholder="شماره تلفن" required>
                    </div>
                    <div class="input-group textarea">
                        <i class="fas fa-comment"></i>
                        <textarea id="donorMessage" rows="2" placeholder="پیام (اختیاری)"></textarea>
                    </div>
                </div>
                
                <!-- Privacy Checkbox -->
                <label class="privacy-check">
                    <input type="checkbox" id="showName" checked>
                    <span class="checkmark"></span>
                    <span class="label-text">نام من را در لیست حمایت‌کنندگان نشان بده</span>
                </label>
                
                <!-- Submit Button -->
                <button type="submit" class="btn-donate-submit">
                    <i class="fas fa-heart"></i>
                    <span>کمک کنید اکنون</span>
                    <div class="btn-loader">
                        <i class="fas fa-spinner fa-spin"></i>
                    </div>
                </button>
                
                <!-- Security Note -->
                <div class="security-note">
                    <i class="fas fa-lock"></i>
                    <span>پرداخت امن. اطلاعات شما محافظت شده است.</span>
                </div>
            </form>
        </div>
    </x-slot:mediaSlot>
</x-page-hero>

<!-- Impact Section -->
<section class="impact-section">
    <div class="container">
        <div class="section-header text-center">
            <h2>تأثیر شما</h2>
            <p>ببینید چگونه کمک‌ها به دانش‌آموزان ما کمک می‌کنند</p>
        </div>
        
        <div class="impact-cards">
            <div class="impact-card">
                <div class="card-icon blue">
                    <i class="fas fa-laptop"></i>
                </div>
                <h3>تجهیزات</h3>
                <p>تأمین لپتاپ و ابزارها برای دانش‌آموزان محتاج</p>
                <span class="impact-price">$500</span>
            </div>
            <div class="impact-card">
                <div class="card-icon green">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <h3>بورسیه</h3>
                <p>پشتیبانی از مسیر کامل آموزش یک دانش‌آموز</p>
                <span class="impact-price">$2,000</span>
            </div>
            <div class="impact-card">
                <div class="card-icon purple">
                    <i class="fas fa-users"></i>
                </div>
                <h3>جامعه</h3>
                <p>حمایت از کارگاه‌ها و رویدادهای جامعه</p>
                <span class="impact-price">$100</span>
            </div>
        </div>
    </div>
</section>

<!-- Monthly Chart -->
@if(array_sum($chartData) > 0)
<section class="chart-section">
    <div class="container">
        <div class="chart-box">
            <h3><i class="fas fa-chart-line"></i> پیشرفت کمک‌ها</h3>
            <div class="chart-wrapper">
                <canvas id="monthlyChart"></canvas>
            </div>
        </div>
    </div>
</section>
@endif

<!-- Top Donor -->
@if($topDonor)
<section class="top-donor">
    <div class="container">
        <div class="donor-spotlight">
            <div class="crown">
                <i class="fas fa-crown"></i>
            </div>
            <img src="https://ui-avatars.com/api/?name={{ urlencode($topDonor->name) }}&size=150&background=ffd700&color=fff" alt="{{ $topDonor->name }}">
            <h3>{{ $topDonor->name }}</h3>
            <p class="donor-tag">بزرگترین حمایت‌کننده</p>
            <p class="donation-amount">${{ number_format($topDonor->amount) }}</p>
            @if($topDonor->message)
            <p class="donor-quote">"{{ $topDonor->message }}"</p>
            @endif
        </div>
    </div>
</section>
@endif

    <!-- Modern Footer -->
    

    <!-- Bootstrap 5 JS -->
    
    <!-- Chart.js -->
    
    <!-- Custom JS -->
@endsection

@push('scripts')
<script>
    // Pass dynamic chart data from Laravel to JavaScript
    window.foundationChartData = {
        labels: @json($chartLabels),
        data: @json($chartData)
    };
</script>
<script src="{{ asset('assets/js/foundation.js') }}"></script>
@endpush
