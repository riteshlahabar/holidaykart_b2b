@extends('layouts.admin')
@section('title', 'Transfer Spots')
@section('page-title', 'Transfer Pickup / Drop-off Spots')
@section('content')
@include('admin.transfer._nav')
<div class="card card-custom">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Predefined spots</span>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.transfer-vehicles.create') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-car-front me-1"></i> Add Vehicle</a>
            @include('admin.partials.master-tools', ['path' => 'transfer-spots'])
            <a href="{{ route('admin.transfer-spots.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i> Add Spot</a>
        </div>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th class="ps-4">Name</th><th>Type</th><th>City</th><th>Order</th><th>Status</th><th class="text-end pe-4">Actions</th></tr></thead>
            <tbody>
                @forelse($spots as $spot)
                <tr>
                    <td class="ps-4 fw-semibold">{{ $spot->name }}</td>
                    <td><span class="badge bg-secondary">{{ ucfirst($spot->type) }}</span></td>
                    <td>{{ $spot->city ?? '—' }}</td>
                    <td>{{ $spot->sort_order }}</td>
                    <td>@include('admin.partials.master-toggle', ['path' => 'transfer-spots', 'record' => $spot, 'name' => $spot->name])</td>
                    <td class="text-end pe-4">
                        <a href="{{ route('admin.transfer-spots.edit', $spot) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                        <form action="{{ route('admin.transfer-spots.destroy', $spot) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this spot?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-4 text-muted">No spots yet. Add airports, hotels, and landmarks.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
