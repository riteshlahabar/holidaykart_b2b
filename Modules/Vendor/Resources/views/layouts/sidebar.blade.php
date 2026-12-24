<div class="sidebar-wrapper" data-sidebar-layout="stroke-svg">
    <div>
        <div class="logo-wrapper">
            <a href="{{ route('agent.dashboard') }}"><img class="img-fluid" src="{{ asset('assets/img/HolidayKart.png') }}" alt="Holiday Kart" style="max-height: 40px;"></a>
            <div class="toggle-sidebar"><i class="status_toggle middle sidebar-toggle" data-feather="grid"></i></div>
        </div>
        <nav class="sidebar-main">
            <div id="sidebar-menu">
                <ul class="sidebar-links" id="simple-bar" style="display: block;">
                    <li class="sidebar-list">
                        <a class="sidebar-link sidebar-title link-nav {{ request()->routeIs('agent.dashboard') ? 'active' : '' }}" href="{{ route('agent.dashboard') }}"><i data-feather="home"></i><span>Dashboard</span></a>
                    </li>
                    <li class="sidebar-list">
                        <a class="sidebar-link sidebar-title link-nav {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}"><i data-feather="plus-circle"></i><span>New Booking</span></a>
                    </li>
                    <li class="sidebar-list">
                        <a class="sidebar-link sidebar-title link-nav {{ request()->routeIs('agent.bookings.*') ? 'active' : '' }}" href="{{ route('agent.bookings.index') }}"><i data-feather="calendar"></i><span>My Bookings</span></a>
                    </li>
                    <li class="sidebar-list">
                        <a class="sidebar-link sidebar-title link-nav {{ request()->routeIs('agent.inquiries.*') ? 'active' : '' }}" href="{{ route('agent.inquiries.index') }}"><i data-feather="message-square"></i><span>Inquiries</span></a>
                    </li>
                    <li class="sidebar-list">
                        <a class="sidebar-link sidebar-title link-nav {{ request()->routeIs('agent.reports.*') ? 'active' : '' }}" href="{{ route('agent.reports.index') }}"><i data-feather="bar-chart-2"></i><span>Reports</span></a>
                    </li>
                    <li class="sidebar-list">
                        <a class="sidebar-link sidebar-title link-nav {{ request()->routeIs('agent.profile.*') ? 'active' : '' }}" href="{{ route('agent.profile.edit') }}"><i data-feather="user"></i><span>Profile &amp; Documents</span></a>
                    </li>
                </ul>
            </div>
        </nav>
    </div>
</div>
