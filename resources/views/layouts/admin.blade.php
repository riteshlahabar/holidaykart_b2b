<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | Admin Panel - {{ App\Models\Setting::get('site_name', 'HolidayKart') }}</title>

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
            overflow-y: auto;
        }
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }
        .sidebar::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.1);
        }
        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.15);
            border-radius: 3px;
        }
        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.3);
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
            color: #5b9bd5;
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
            border-left-color: #012f63;
        }
        .btn-primary {
            --bs-btn-bg: #012f63;
            --bs-btn-border-color: #012f63;
            --bs-btn-hover-bg: #024a7a;
            --bs-btn-hover-border-color: #024a7a;
            --bs-btn-active-bg: #011f4d;
            --bs-btn-active-border-color: #011f4d;
            --bs-btn-focus-shadow-rgb: 1, 47, 99;
        }
        .btn-outline-primary {
            --bs-btn-color: #012f63;
            --bs-btn-border-color: #012f63;
            --bs-btn-hover-bg: #012f63;
            --bs-btn-hover-border-color: #012f63;
            --bs-btn-active-bg: #012f63;
            --bs-btn-active-border-color: #012f63;
        }
        .sidebar-menu li a i {
            margin-right: 15px;
            font-size: 18px;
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
        .stats-card {
            padding: 25px;
            border-radius: 12px;
            color: #fff;
            position: relative;
            overflow: hidden;
        }
        .stats-card .stats-icon {
            position: absolute;
            right: 15px;
            bottom: 5px;
            font-size: 60px;
            opacity: 0.15;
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
        .badge-confirmed { background-color: #d3f9d8; color: #2b8a3e; }
        .badge-cancelled { background-color: #ffe3e3; color: #c92a2a; }
        .badge-completed { background-color: #e8eef5; color: #012f63; }

        /* Activity form — keep cards readable (incl. browser forced dark mode) */
        .activity-admin-form .card-custom {
            color-scheme: light;
            background-color: #fff !important;
            color: #2b303a !important;
        }
        .activity-admin-form .card-custom .card-header {
            color: #2b303a;
        }
        .activity-admin-form .card-custom .form-label,
        .activity-admin-form .card-custom .form-check-label {
            color: #2b303a;
        }
        .activity-admin-form .activity-ticket-card {
            border: 1px solid #c5d8f0 !important;
        }
        .activity-admin-form .activity-ticket-card .card-header {
            background: linear-gradient(135deg, #eef4fb 0%, #e3edf8 100%);
            border-bottom: 1px solid #c5d8f0;
            color: #012f63;
        }
        .activity-admin-form .activity-ticket-card .card-body {
            background-color: #f8fbff !important;
        }
        .activity-admin-form .activity-ticket-help {
            color: #4a5d73 !important;
            line-height: 1.5;
        }
        .activity-admin-form .activity-ticket-card .form-control {
            background-color: #fff;
            color: #2b303a;
            border-color: #cbd5e1;
        }

        /* Theme picker cards (website theme in Site Settings) */
        .theme-option-card {
            border: 2px solid #edf2f9;
            border-radius: 10px;
            padding: 16px;
            cursor: pointer;
            transition: border-color 0.2s, box-shadow 0.2s;
            background: #fff;
            height: 100%;
        }
        .theme-option-card:hover { border-color: #012f63; }
        .theme-option-card.is-selected {
            border-color: #012f63;
            box-shadow: 0 0 0 3px rgba(1, 47, 99, 0.12);
        }
        .theme-option-card input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }
        .theme-preview {
            height: 72px;
            border-radius: 6px;
            overflow: hidden;
            display: flex;
            margin-bottom: 12px;
            border: 1px solid #dde3ea;
        }
        .theme-preview .tp-sidebar { width: 28%; }
        .theme-preview .tp-main { flex: 1; display: flex; flex-direction: column; }
        .theme-preview .tp-nav { height: 18px; }
        .theme-preview .tp-body { flex: 1; padding: 6px; }
        .theme-preview .tp-card { height: 100%; border-radius: 3px; }
        .theme-preview.modern-preview .tp-sidebar { background: #012f63; }
        .theme-preview.modern-preview .tp-nav { background: #fff; border-bottom: 1px solid #edf2f9; }
        .theme-preview.modern-preview .tp-body { background: #f5f7fb; }
        .theme-preview.modern-preview .tp-card { background: #F47B20; opacity: 0.85; }
        .theme-preview.classic-preview .tp-sidebar { background: #1a3c34; }
        .theme-preview.classic-preview .tp-nav { background: #f4efe6; border-bottom: 2px solid #c4a574; }
        .theme-preview.classic-preview .tp-body { background: #efe8db; }
        .theme-preview.classic-preview .tp-card { background: #c4a574; border-radius: 0; }
    </style>
    @yield('styles')
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="logo-area">
            <h3>{{ App\Models\Setting::get('site_name', 'HolidayKart') }}</h3>
            <span class="text-muted small">Admin Control Panel</span>
        </div>
        <ul class="sidebar-menu">
            <li class="{{ Request::routeIs('admin.dashboard') ? 'active' : '' }}">
                <a href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2"></i> Dashboard</a>
            </li>
            
            @if(Auth::user()->hasPermission('destinations'))
                <li class="{{ Request::routeIs('admin.destinations.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.destinations.index') }}"><i class="bi bi-geo-alt"></i> Destinations</a>
                </li>
            @endif
            @if(Auth::user()->hasPermission('hotels'))
                <li class="{{ Request::routeIs('admin.hotels.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.hotels.index') }}"><i class="bi bi-buildings"></i> Hotels</a>
                </li>
            @endif
            @if(Auth::user()->hasPermission('packages'))
                <li class="{{ Request::routeIs('admin.packages.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.packages.index') }}"><i class="bi bi-journal-bookmark"></i> Packages</a>
                </li>
                <li class="{{ Request::routeIs('admin.package-price-periods.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.package-price-periods.index') }}"><i class="bi bi-graph-up-arrow"></i> Package Price Changes</a>
                </li>
                <li class="{{ Request::routeIs('admin.activities.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.activities.index') }}"><i class="bi bi-compass"></i> Activities</a>
                </li>
                <li class="{{ Request::routeIs('admin.trading-countries.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.trading-countries.index') }}"><i class="bi bi-currency-exchange"></i> Countries & Currency</a>
                </li>
                <li class="{{ Request::routeIs('admin.taxes.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.taxes.index') }}"><i class="bi bi-percent"></i> Taxes</a>
                </li>
                <li class="{{ Request::routeIs('admin.coupons.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.coupons.index') }}"><i class="bi bi-ticket-perforated"></i> Coupons & Discounts</a>
                </li>
            @endif
            @if(Auth::user()->hasPermission('transfer'))
                <li class="{{ Request::routeIs('admin.transfer-*') ? 'active' : '' }}">
                    <a href="{{ route('admin.transfer-routes.index') }}"><i class="bi bi-bus-front"></i> Transfer</a>
                </li>
            @endif
            @if(Auth::user()->hasPermission('blog'))
                <li class="{{ Request::routeIs('admin.blog.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.blog.index') }}"><i class="bi bi-file-earmark-post"></i> Blog Posts</a>
                </li>
                <li class="{{ Request::routeIs('admin.blog-categories.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.blog-categories.index') }}"><i class="bi bi-tags"></i> Blog Categories</a>
                </li>
            @endif
            @if(Auth::user()->hasPermission('media'))
                <li class="{{ Request::routeIs('admin.media.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.media.index') }}"><i class="bi bi-images"></i> Media Manager</a>
                </li>
            @endif
            @if(Auth::user()->hasPermission('inquiries'))
                <li class="{{ Request::routeIs('admin.inquiries.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.inquiries.index') }}"><i class="bi bi-chat-left-dots"></i> Inquiries</a>
                </li>
            @endif

            @if(Auth::user()->hasPermission('b2b_vendors') || Auth::user()->hasPermission('bookings') || Auth::user()->hasPermission('reports') || Auth::user()->hasPermission('vendors') || Auth::user()->hasPermission('settings'))
                <li class="mt-3"><hr class="border-secondary mx-3"></li>
            @endif

            @if(Auth::user()->hasPermission('b2b_vendors'))
                <li class="{{ Request::routeIs('admin.b2b-vendors.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.b2b-vendors.index') }}">
                        <i class="bi bi-person-badge"></i> B2B Vendors
                        @if($pendingVendorCount > 0)
                            <span class="badge bg-warning text-dark ms-auto" title="Pending requests">{{ $pendingVendorCount }}</span>
                        @endif
                    </a>
                </li>
            @endif

            @if(Auth::user()->hasPermission('bookings'))
                <li class="nav-item">
                    <a href="#bookingsDropdown" data-bs-toggle="collapse" class="d-flex align-items-center justify-content-between {{ Request::routeIs('admin.bookings.*') || Request::routeIs('admin.transfer-bookings.*') ? 'active text-white' : '' }}" aria-expanded="{{ Request::routeIs('admin.bookings.*') || Request::routeIs('admin.transfer-bookings.*') ? 'true' : 'false' }}" style="padding: 12px 25px; color: #a9b7d0; font-weight: 500; font-size: 14px; text-decoration: none; border-left: 4px solid transparent;">
                        <span><i class="bi bi-calendar-check me-2"></i> Bookings</span>
                        <i class="bi bi-chevron-down ms-auto small"></i>
                    </a>
                    <div class="collapse {{ Request::routeIs('admin.bookings.*') || Request::routeIs('admin.transfer-bookings.*') ? 'show' : '' }}" id="bookingsDropdown" style="background: rgba(0,0,0,0.15);">
                        <ul class="list-unstyled mb-0 py-1">
                            <li>
                                <a href="{{ route('admin.bookings.index') }}" class="py-2 ps-5 d-flex align-items-center text-decoration-none {{ Request::routeIs('admin.bookings.*') ? 'text-white fw-bold' : '' }}" style="font-size: 13px; color: #a9b7d0; transition: color 0.2s;">
                                    <i class="bi bi-journal-bookmark me-2"></i> Activity Bookings
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.transfer-bookings.index') }}" class="py-2 ps-5 d-flex align-items-center text-decoration-none {{ Request::routeIs('admin.transfer-bookings.*') ? 'text-white fw-bold' : '' }}" style="font-size: 13px; color: #a9b7d0; transition: color 0.2s;">
                                    <i class="bi bi-bus-front me-2"></i> Transfer Bookings
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
            @endif

            @if(Auth::user()->hasPermission('reports'))
                <li class="{{ Request::routeIs('admin.reports.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.reports.index') }}"><i class="bi bi-graph-up-arrow"></i> Reports</a>
                </li>
            @endif

            @if(Auth::user()->hasPermission('vendors'))
                <li class="{{ Request::routeIs('admin.vendors.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.vendors.index') }}"><i class="bi bi-truck"></i> Suppliers</a>
                </li>
            @endif

            @if(Auth::user()->hasPermission('settings'))
                <li class="{{ Request::routeIs('admin.settings.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.settings.index') }}"><i class="bi bi-gear"></i> Site Settings</a>
                </li>
                <li class="{{ Request::routeIs('admin.smtp.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.smtp.index') }}"><i class="bi bi-envelope-at"></i> SMTP Settings</a>
                </li>
            @endif

            @if(Auth::user()->isSuperAdmin() || Auth::user()->isAdmin())
                <li class="mt-3"><hr class="border-secondary mx-3"></li>
                <li class="{{ Request::routeIs('admin.staff.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.staff.index') }}"><i class="bi bi-person-gear"></i> Staff Management</a>
                </li>
                @if(Auth::user()->isSuperAdmin())
                <li class="{{ Request::routeIs('admin.system-health.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.system-health.index') }}"><i class="bi bi-hdd-network"></i> Database Health</a>
                </li>
                @endif
            @endif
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
                <a href="{{ route('agent.login') }}" target="_blank" class="btn btn-outline-secondary btn-sm rounded-pill">
                    <i class="bi bi-globe"></i> View Website
                </a>
                
                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle rounded-pill" type="button" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-user-circle me-1"></i> {{ Auth::user()->name }} ({{ ucfirst(str_replace('_', ' ', Auth::user()->role)) }})
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" aria-labelledby="userMenu">
                        <li><a class="dropdown-item py-2" href="{{ route('admin.profile') }}"><i class="bi bi-person me-2"></i> Profile Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('admin.logout') }}" method="POST">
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

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> Please fix the errors below:
                    <ul class="mb-0 mt-2">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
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
