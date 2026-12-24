@php $admin = Auth::guard('web')->user(); @endphp
<div class="transfer-admin-nav mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <ul class="nav nav-pills gap-2 flex-wrap mb-0">
            @if($admin->hasPermission('transfer'))
            <li class="nav-item">
                <a class="nav-link {{ Request::routeIs('admin.transfer-routes.*') ? 'active' : '' }}" href="{{ route('admin.transfer-routes.index') }}">
                    <i class="bi bi-signpost-split me-1"></i> Transfer Routes (Paths &amp; Price)
                </a>
            </li>
            @endif
            @if($admin->hasPermission('transfer'))
            <li class="nav-item">
                <a class="nav-link {{ Request::routeIs('admin.transfer-spots.*') ? 'active' : '' }}" href="{{ route('admin.transfer-spots.index') }}">
                    <i class="bi bi-geo-alt me-1"></i> Pickup / Drop-off Spots
                </a>
            </li>
            @endif
            @if($admin->hasPermission('transfer'))
            <li class="nav-item">
                <a class="nav-link {{ Request::routeIs('admin.transfer-vehicle-types.*') ? 'active' : '' }}" href="{{ route('admin.transfer-vehicle-types.index') }}">
                    <i class="bi bi-tags me-1"></i> Vehicle Types
                </a>
            </li>
            @endif
            @if($admin->hasPermission('transfer'))
            <li class="nav-item">
                <a class="nav-link {{ Request::routeIs('admin.transfer-vehicles.*') ? 'active' : '' }}" href="{{ route('admin.transfer-vehicles.index') }}">
                    <i class="bi bi-car-front me-1"></i> Vehicles (Type &amp; Capacity)
                </a>
            </li>
            @endif
            @if($admin->hasPermission('vendors'))
            <li class="nav-item">
                <a class="nav-link {{ Request::routeIs('admin.vendors.*') ? 'active' : '' }}" href="{{ route('admin.vendors.index') }}">
                    <i class="bi bi-people me-1"></i> Vendors
                </a>
            </li>
            @endif
            @if($admin->hasPermission('bookings'))
            <li class="nav-item">
                <a class="nav-link {{ Request::routeIs('admin.transfer-bookings.*') ? 'active' : '' }}" href="{{ route('admin.transfer-bookings.index') }}">
                    <i class="bi bi-journal-text me-1"></i> Transfer Bookings
                </a>
            </li>
            @endif
        </ul>
        <div class="d-flex flex-wrap gap-2 transfer-admin-nav__actions">
            @if($admin->hasPermission('vendors'))
            <a href="{{ route('admin.vendors.create') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Add Vendor
            </a>
            @endif
            @if($admin->hasPermission('transfer'))
            <a href="{{ route('admin.transfer-routes.create') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Add Route
            </a>
            @endif
            @if($admin->hasPermission('transfer'))
            <a href="{{ route('admin.transfer-spots.create') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Add Spot
            </a>
            @endif
            @if($admin->hasPermission('transfer'))
            <a href="{{ route('admin.transfer-vehicle-types.create') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-tag me-1"></i> Add Vehicle Type
            </a>
            @endif
            @if($admin->hasPermission('transfer'))
            <a href="{{ route('admin.transfer-vehicles.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Add Vehicle
            </a>
            @endif
        </div>
    </div>
</div>
