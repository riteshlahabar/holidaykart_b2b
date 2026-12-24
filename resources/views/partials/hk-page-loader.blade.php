@php
    $loaderLogo = App\Models\Setting::get('site_logo')
        ? asset(App\Models\Setting::get('site_logo'))
        : asset('assets/img/HolidayKart.png');
    $loaderSiteName = App\Models\Setting::get('site_name', 'HolidayKart');
@endphp
<div id="hk-page-loader" class="hk-page-loader" role="status" aria-live="polite" aria-busy="true">
    <div class="hk-page-loader__inner">
        <div class="hk-page-loader__logo-card">
            <img src="{{ $loaderLogo }}" alt="{{ $loaderSiteName }}" width="220" height="56" decoding="async">
        </div>

        <div class="hk-page-loader__flight-track" aria-hidden="true">
            <span class="hk-page-loader__dot hk-page-loader__dot--start"></span>
            <span class="hk-page-loader__track-line"></span>
            <span class="hk-page-loader__plane">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M21 16V14L13 9V3.5C13 2.67 12.33 2 11.5 2S10 2.67 10 3.5V9L2 14V16L10 13.5V19L8 20.5V22L11.5 21L15 22V20.5L13 19V13.5L21 16Z" fill="currentColor"/>
                </svg>
            </span>
            <span class="hk-page-loader__dot hk-page-loader__dot--end"></span>
        </div>

        <p class="hk-page-loader__message">Preparing your journey...</p>

        <div class="hk-page-loader__progress" aria-label="Loading progress">
            <div class="hk-page-loader__progress-bar" id="hk-page-loader-bar"></div>
        </div>
    </div>
</div>
