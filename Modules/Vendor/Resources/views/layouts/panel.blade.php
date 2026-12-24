<!DOCTYPE html>
<html lang="en">
<head>
    @include('agent::layouts.assets')
    @stack('styles')
</head>
<body>
    <div class="page-wrapper compact-wrapper" id="pageWrapper">
        <div class="page-header">
            <div class="header-wrapper row m-0">
                <div class="header-logo-wrapper col-auto p-0">
                    <div class="toggle-sidebar"><i class="status_toggle middle sidebar-toggle" data-feather="align-center"></i></div>
                </div>
                <div class="nav-right col-auto right-header p-0 ms-auto d-flex align-items-center gap-3">
                    <span class="f-w-600">{{ auth('agent')->user()->business_name }}</span>
                    <form method="POST" action="{{ route('agent.logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-primary btn-sm">Log out</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="page-body-wrapper">
            @include('agent::layouts.sidebar')
            <div class="page-body">
                <div class="container-fluid">
                    <div class="page-title"><h4>@yield('title')</h4></div>
                </div>
                <div class="container-fluid">
                    @include('agent::layouts.alerts')
                    @yield('content')
                </div>
            </div>
        </div>
    </div>
    <script src="{{ asset('cuba/js/jquery.min.js') }}"></script>
    <script src="{{ asset('cuba/js/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('cuba/js/icons/feather-icon/feather.min.js') }}"></script>
    <script src="{{ asset('js/agent-panel.js') }}"></script>
    <script src="{{ asset('js/date-field.js') }}"></script>
    <script src="{{ asset('js/first-invalid-field.js') }}"></script>
    @stack('scripts')
</body>
</html>
