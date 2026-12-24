@extends('layouts.admin')
@section('title', 'Vehicle Types')
@section('page-title', 'Transfer Vehicle Types')
@section('content')
@include('admin.transfer._nav')

<div class="alert alert-info small">
    Types are categories like <strong>Sedan</strong>, <strong>SUV</strong>, or <strong>Van</strong>. Add a type here, then create vehicles under
    <a href="{{ route('admin.transfer-vehicles.index') }}">Vehicles</a> and pick the type for each car.
</div>

<div class="card card-custom">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>All vehicle types</span>
        <div class="d-flex flex-wrap gap-2">
            @include('admin.partials.master-tools', ['path' => 'transfer-vehicle-types'])
            <a href="{{ route('admin.transfer-vehicle-types.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Add Vehicle Type
            </a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Label</th>
                    <th>Key (slug)</th>
                    <th>Vehicles</th>
                    <th>Order</th>
                    <th>Status</th>
                    <th class="text-end pe-4">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($types as $t)
                <tr>
                    <td class="ps-4 fw-semibold">{{ $t->label }}</td>
                    <td><code>{{ $t->slug }}</code></td>
                    <td>{{ $t->vehiclesCount() }}</td>
                    <td>{{ $t->sort_order }}</td>
                    <td>@include('admin.partials.master-toggle', ['path' => 'transfer-vehicle-types', 'record' => $t, 'name' => $t->label])</td>
                    <td class="text-end pe-4">
                        <a href="{{ route('admin.transfer-vehicle-types.edit', $t) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                        <form action="{{ route('admin.transfer-vehicle-types.destroy', $t) }}" method="POST" class="d-inline"
                            onsubmit="return confirm('Delete this vehicle type?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger" {{ $t->vehiclesCount() > 0 ? 'disabled title=Has vehicles using this type' : '' }}>Delete</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-5">
                        <p class="text-muted mb-3">No vehicle types yet.</p>
                        <a href="{{ route('admin.transfer-vehicle-types.create') }}" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-1"></i> Add Vehicle Type
                        </a>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
