@extends('layouts.admin')
@section('title', 'Transfer Routes')
@section('page-title', 'Transfer Routes (Paths & Prices)')
@section('content')
@include('admin.transfer._nav')
<div class="card card-custom">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Routes shown on the transfer listing page</span>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.transfer-vehicles.create') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-car-front me-1"></i> Add Vehicle</a>
            @include('admin.partials.master-tools', ['path' => 'transfer-routes'])
            <a href="{{ route('admin.transfer-routes.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i> Add Route</a>
        </div>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Route</th>
                    <th>Duration</th>
                    <th>Trading Country</th>
                    <th>Price</th>
                    <th>Spots</th>
                    <th>Order</th>
                    <th>Status</th>
                    <th class="text-end pe-4">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($routes as $item)
                <tr>
                    <td class="ps-4">
                        <div class="d-flex align-items-center gap-2">
                            @if($item->image)
                            <img src="{{ asset($item->image) }}" alt="" class="rounded" style="width:48px;height:36px;object-fit:cover;">
                            @endif
                            <span class="fw-semibold">{{ $item->title }}</span>
                        </div>
                    </td>
                    <td>{{ $item->duration ?? '—' }}</td>
                    <td>{{ $item->tradingCountry?->name ?? 'Legacy / THB' }}</td>
                    <td class="fw-semibold">{{ $item->formattedLowestVehiclePrice() }}</td>
                    <td class="small text-muted">
                        {{ $item->pickupSpot?->name ?? $item->pickup_label ?? '—' }}
                        →
                        {{ $item->dropoffSpot?->name ?? $item->dropoff_label ?? '—' }}
                    </td>
                    <td>{{ $item->sort_order }}</td>
                    <td>@include('admin.partials.master-toggle', ['path' => 'transfer-routes', 'record' => $item, 'name' => $item->title])</td>
                    <td class="text-end pe-4">
                        <a href="{{ route('transfer.book', ['route' => $item->id]) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Preview</a>
                        <a href="{{ route('admin.transfer-routes.edit', $item) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                        <form action="{{ route('admin.transfer-routes.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this route?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-5 text-muted">No routes yet. Add paths customers see when they click Transfer.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
