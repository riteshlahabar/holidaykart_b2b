<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | Vendor Portal - {{ App\Models\Setting::get('site_name', 'HolidayKart') }}</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" rel="stylesheet">
    
    <!-- Custom Style -->
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f5f7fb;
            color: #2b303a;
        }
        .sidebar {
            width: 260px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background-color: #0b132b;
            color: #fff;
            z-index: 100;
            transition: all 0.3s;
        }
        .sidebar .logo-area {
            padding: 20px;
            background-color: #0c1834;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .sidebar .logo-area h3 {
            margin: 0;
            font-size: 20px;
            font-weight: 700;
            color: #0d6efd;
        }
        .sidebar-menu {
            padding: 20px 0;
            list-style: none;
            margin: 0;
        }
        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 12px 25px;
            color: #a9b7d0;
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.2s;
            border-left: 4px solid transparent;
        }
        .sidebar-menu li a:hover, .sidebar-menu li.active a {
            color: #fff;
            background-color: rgba(255, 255, 255, 0.05);
            border-left-color: #0d6efd;
        }
        .main-content {
            margin-left: 260px;
            min-height: 100vh;
            position: relative;
            padding-bottom: 60px;
        }
        .navbar-admin {
            background-color: #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.04);
            padding: 15px 30px;
            border-bottom: 1px solid #edf2f9;
        }
        .page-content {
            padding: 30px;
        }
        .card-custom {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
            background-color: #fff;
            margin-bottom: 30px;
        }
        .card-custom .card-header {
            background-color: transparent;
            border-bottom: 1px solid #edf2f9;
            padding: 20px 25px;
            font-weight: 600;
        }
        .card-custom .card-body {
            padding: 25px;
        }
        .footer-admin {
            position: absolute;
            bottom: 0;
            width: 100%;
            height: 60px;
            background-color: #fff;
            border-top: 1px solid #edf2f9;
            display: flex;
            align-items: center;
            padding: 0 30px;
            font-size: 13px;
            color: #7c8ba1;
        }
        .badge-pending { background-color: #ffe8cc; color: #fd7e14; }
        .badge-assigned { background-color: #e2f0fd; color: #0d6efd; }
        .badge-vendor-confirmed { background-color: #e5dbff; color: #7048e8; }
        .badge-confirmed { background-color: #d3f9d8; color: #2b8a3e; }
        .badge-cancelled { background-color: #ffe3e3; color: #c92a2a; }
        .badge-completed { background-color: #e8eef5; color: #012f63; }
    </style>
    @yield('styles')
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="logo-area">
            <h3>{{ App\Models\Setting::get('site_name', 'HolidayKart') }}</h3>
            <span class="text-muted small">Vendor Portal</span>
        </div>
        <ul class="sidebar-menu">
            <li class="{{ Request::routeIs('vendor.bookings') || Request::routeIs('vendor.dashboard') ? 'active' : '' }}">
                <a href="{{ route('vendor.bookings') }}"><i class="bi bi-journal-text"></i> Assigned Bookings</a>
            </li>
        </ul>
    </div>

    <!-- Main Content Area -->
    <div class="main-content">
        <!-- Top Navbar -->
        <nav class="navbar navbar-expand-lg navbar-admin d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <span class="fw-semibold fs-5">@yield('page-title', 'Dashboard')</span>
            </div>
            
            <div class="d-flex align-items-center gap-3">
                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle rounded-pill" type="button" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle me-1"></i> {{ Auth::guard('vendor')->user()->name }}
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" aria-labelledby="userMenu">
                        <li>
                            <form action="{{ route('vendor.logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item py-2 text-danger"><i class="bi bi-box-arrow-right me-2"></i> Logout</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>

        <!-- Dynamic Content -->
        <div class="page-content">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </div>

        <!-- Footer -->
        <div class="footer-admin">
            <span>&copy; {{ date('Y') }} {{ App\Models\Setting::get('site_name', 'HolidayKart') }}. All rights reserved.</span>
        </div>
    </div>

    <!-- Bootstrap Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    @stack('scripts')
    @yield('scripts')
    <script src="{{ asset('js/date-field.js') }}"></script>
</body>
</html>
