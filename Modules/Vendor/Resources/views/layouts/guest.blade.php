<!DOCTYPE html>
<html lang="en">
<head>
    @include('agent::layouts.assets')
</head>
<body>
    <div class="container-fluid p-0">
        <div class="login-card login-dark">
            <div style="width: 100%; max-width: @yield('card-width', '450px');">
                <div class="text-center mb-3">
                    <img src="{{ asset('assets/img/HolidayKart.png') }}" alt="Holiday Kart" style="max-height: 60px;">
                </div>
                <div class="login-main" style="width: 100%;">
                    @include('agent::layouts.alerts')
                    @yield('content')
                </div>
            </div>
        </div>
    </div>
    <script src="{{ asset('cuba/js/jquery.min.js') }}"></script>
    <script src="{{ asset('cuba/js/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/first-invalid-field.js') }}"></script>
    @stack('scripts')
</body>
</html>
