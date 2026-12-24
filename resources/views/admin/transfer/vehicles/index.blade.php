@extends('layouts.admin')
@section('title', 'Transfer Vehicles')
@section('page-title', 'Transfer Vehicles — Type & Capacity')
@section('content')
@include('admin.transfer._nav')

<div class="alert alert-info small">
    Add each car type with <strong>passenger capacity</strong>. Customers see only vehicles that fit their group size on the transfer booking page.
    Use <strong>Sort Order</strong> below to control the display order on the frontend (lowest number shows first).
</div>

<div class="card card-custom">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>All vehicles</span>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.transfer-vehicle-types.create') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-tag me-1"></i> Add Vehicle Type</a>
            <a href="{{ route('admin.transfer-vehicle-types.index') }}" class="btn btn-outline-secondary btn-sm">Manage types</a>
            @include('admin.partials.master-tools', ['path' => 'transfer-vehicles'])
            <a href="{{ route('admin.transfer-vehicles.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i> Add Vehicle</a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Type</th>
                    <th>Name</th>
                    <th>Passengers</th>
                    <th>Activity</th>
                    <th>Luggage</th>
                    <th>Sort Order</th>
                    <th>Status</th>
                    <th class="text-end pe-4">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vehicles as $v)
                <tr>
                    <td class="ps-4"><span class="badge bg-primary">{{ $v->typeLabel() }}</span></td>
                    <td class="fw-semibold">{{ $v->name }}</td>
                    <td><strong>{{ $v->capacity }}</strong> pax</td>
                    <td>
                        @if($v->available_for_activity)
                            <span class="badge bg-info text-dark">{{ $v->activity_capacity ?? $v->capacity }} pax</span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                        @if($v->is_luxury)
                            <span class="badge bg-warning text-dark ms-1">Luxury</span>
                        @endif
                    </td>
                    <td>{{ $v->luggage_capacity ? $v->luggage_capacity . ' bags' : '—' }}</td>
                    <td>
                        <form action="{{ route('admin.transfer-vehicles.sort-order', $v) }}" method="POST" class="d-flex align-items-center gap-1">
                            @csrf
                            @method('PATCH')
                            <input type="number" name="sort_order" min="0" value="{{ $v->sort_order }}" class="form-control form-control-sm" style="width: 70px;">
                            <button type="submit" class="btn btn-sm btn-outline-secondary" title="Save sort order"><i class="bi bi-check-lg"></i></button>
                        </form>
                    </td>
                    <td>@include('admin.partials.master-toggle', ['path' => 'transfer-vehicles', 'record' => $v, 'name' => $v->name])</td>
                    <td class="text-end pe-4">
                        <a href="{{ route('admin.transfer-vehicles.edit', $v) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                        <form action="{{ route('admin.transfer-vehicles.destroy', $v) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this vehicle?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-5">
                        <p class="text-muted mb-3">No vehicles yet. Add car types with passenger capacity for the booking page.</p>
                        <a href="{{ route('admin.transfer-vehicles.create') }}" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-1"></i> Add Vehicle
                        </a>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
