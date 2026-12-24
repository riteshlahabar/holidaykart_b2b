<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    
    <title>@yield('title', App\Models\Setting::get('seo_title', 'HolidayKart'))</title>
    <meta name="description" content="@yield('meta_description', App\Models\Setting::get('seo_description', 'Curated Trips, Local Experts'))">
    <meta name="keywords" content="@yield('meta_keywords', App\Models\Setting::get('seo_keywords', 'travel, agency, tour, packages'))">

    <!-- Bootstrap CSS -->
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/jquery-ui.css') }}" rel="stylesheet">
    <!-- Bootstrap Icon CSS -->
    <link href="{{ asset('assets/css/bootstrap-icons.css') }}" rel="stylesheet">
    <!-- CSS -->
    <link href="{{ asset('assets/css/animate.min.css') }}" rel="stylesheet">
    <!-- FancyBox CSS -->
    <link href="{{ asset('assets/css/jquery.fancybox.min.css') }}" rel="stylesheet">
    <!-- Nice Select CSS -->
    <link href="{{ asset('assets/css/nice-select.css') }}" rel="stylesheet">
    <!-- Swiper slider CSS -->
    <link rel="stylesheet" href="{{ asset('assets/css/swiper-bundle.min.css') }}">
    <!-- Slick slider CSS -->
    <link rel="stylesheet" href="{{ asset('assets/css/slick.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/slick-theme.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/daterangepicker.css') }}">
    <!-- BoxIcon CSS -->
    <link href="{{ asset('assets/css/boxicons.min.css') }}" rel="stylesheet">
    <!-- Style CSS -->
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/holidaykart-custom.css') }}?v=36">
    @php
        $frontendTheme = \App\Support\FrontendTheme::current();
    @endphp
    @if($frontendTheme === 'classic')
        <link rel="stylesheet" href="{{ asset('assets/css/holidaykart-classic.css') }}?v={{ @filemtime(public_path('assets/css/holidaykart-classic.css')) ?: 1 }}">
    @endif
    <link rel="stylesheet" href="{{ asset('assets/css/hk-page-loader.css') }}?v=1">
    <style id="hk-loader-critical">body.hk-is-loading{overflow:hidden}</style>
    
    <!-- Favicon -->
    @if(App\Models\Setting::get('site_favicon'))
        <link rel="icon" href="{{ asset(App\Models\Setting::get('site_favicon')) }}" type="image/png">
    @else
        <link rel="icon" href="{{ asset('assets/img/HolidayKart-favicon.png') }}" type="image/gif" sizes="20x20">
    @endif
    
    @yield('styles')
</head>
<body class="hk-is-loading hk-theme-{{ $frontendTheme }} @yield('body_class')" data-frontend-theme="{{ $frontendTheme }}">
@include('partials.hk-page-loader')
<script src="{{ asset('assets/js/hk-page-loader.js') }}?v=1"></script>
@php
    $siteName = App\Models\Setting::get('site_name', 'HolidayKart');
    $vendorName = auth('agent')->user()?->business_name;
    $contactPhone = App\Models\Setting::get('contact_phone', '+916289684135');
    $contactEmail = App\Models\Setting::get('contact_email', 'info@holidaykart.in');
    $contactAddress = App\Models\Setting::get('contact_address', 'Jaipur, Rajasthan, India');
    $whatsappLink = 'https://wa.me/' . preg_replace('/[^0-9]/', '', $contactPhone);
    $headerLogo = App\Models\Setting::get('site_logo') ? asset(App\Models\Setting::get('site_logo')) : asset('assets/img/HolidayKart.png');
    $socialUrl = static function (?string $candidate): ?string {
        $url = trim((string) $candidate);
        if ($url === '' || $url === '#' || str_starts_with(strtolower($url), 'javascript:')) {
            return null;
        }
        if (! preg_match('#^https?://#i', $url)) {
            $url = 'https://'.$url;
        }

        return filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    };
    $facebookUrl = $socialUrl(App\Models\Setting::get('social_facebook'));
    $instagramUrl = $socialUrl(App\Models\Setting::get('social_instagram'));
    $twitterUrl = $socialUrl(App\Models\Setting::get('social_twitter'));
    $youtubeUrl = $socialUrl(App\Models\Setting::get('social_youtube'));
    $hasSocialLinks = $facebookUrl || $instagramUrl || $twitterUrl || $youtubeUrl;
@endphp

    <div id="magic-cursor">
        <div id="ball"></div>
    </div>

    <!-- Back To Top -->
    <div class="progress-wrap">
        <svg class="progress-circle svg-content" width="100%" height="100%" viewBox="-1 -1 102 102">
            <path d="M50,1 a49,49 0 0,1 0,98 a49,49 0 0,1 0,-98" />
        </svg>
        <svg class="arrow" width="22" height="25" viewBox="0 0 24 23" xmlns="http://www.w3.org/2000/svg">
            <path d="M0.556131 11.4439L11.8139 0.186067L13.9214 2.29352L13.9422 20.6852L9.70638 20.7061L9.76793 8.22168L3.6064 14.4941L0.556131 11.4439Z" />
            <path d="M23.1276 11.4999L16.0288 4.40105L15.9991 10.4203L20.1031 14.5243L23.1276 11.4999Z" />
        </svg>
    </div>

    @if($frontendTheme === 'classic')
        @include('frontend.partials.classic.header')
    @else
        @include('frontend.partials.modern.header')
    @endif

    <!-- Currency Conversion Disclaimer -->
    <div id="hk-currency-disclaimer" class="hk-currency-disclaimer" style="display:none;"></div>

    <!-- Dynamic Content -->
    @yield('content')

    @if($frontendTheme === 'classic')
        @include('frontend.partials.classic.footer')
    @else
        @include('frontend.partials.modern.footer')
    @endif

    <!-- Main jQuery -->
    <script src="{{ asset('assets/js/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('assets/js/jquery-ui.js') }}"></script>
    <script src="{{ asset('assets/js/moment.min.js') }}"></script>
    <script src="{{ asset('assets/js/daterangepicker.min.js') }}"></script>
    <!-- Popper and Bootstrap JS -->
    <script src="{{ asset('assets/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('assets/js/popper.min.js') }}"></script>
    <!-- Swiper slider JS -->
    <script src="{{ asset('assets/js/swiper-bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/slick.js') }}"></script>
    <!-- Waypoints JS -->
    <script src="{{ asset('assets/js/waypoints.min.js') }}"></script>
    <script src="{{ asset('assets/js/jquery.counterup.min.js') }}"></script>
    <!-- Nice Select JS -->
    <script src="{{ asset('assets/js/jquery.nice-select.min.js') }}"></script>
    <!-- Wow JS -->
    <script src="{{ asset('assets/js/wow.min.js') }}"></script>
    <!-- Gsap JS -->
    <script src="{{ asset('assets/js/gsap.min.js') }}"></script>
    <script src="{{ asset('assets/js/ScrollTrigger.min.js') }}"></script>
    <script src="{{ asset('assets/js/jquery.fancybox.min.js') }}"></script>
    <!-- Custom JS -->
    <script src="{{ asset('assets/js/select-dropdown.js') }}"></script>
    <script src="{{ asset('assets/js/custom.js') }}?v=11"></script>
    <script>window.HK_RATES = @json((object) \App\Support\ExchangeRateService::ratesForBrowser());</script>
    <script src="{{ asset('assets/js/hk-currency-switcher.js') }}?v=6"></script>
    @if($frontendTheme === 'classic')
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var toggle = document.getElementById('hkc-menu-toggle');
        var menu = document.getElementById('hkc-menu');
        if (toggle && menu) {
            toggle.addEventListener('click', function () {
                var open = menu.classList.toggle('is-open');
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        }
        document.querySelectorAll('.hkc-has-dropdown > a').forEach(function (link) {
            link.addEventListener('click', function (e) {
                if (window.matchMedia('(max-width: 991.98px)').matches) {
                    e.preventDefault();
                    link.parentElement.classList.toggle('is-open');
                }
            });
        });
    });
    </script>
    @endif
    <script src="{{ asset('js/date-field.js') }}"></script>
    <script src="{{ asset('js/first-invalid-field.js') }}"></script>
    @stack('scripts')
    @yield('scripts')
</body>
</html>
