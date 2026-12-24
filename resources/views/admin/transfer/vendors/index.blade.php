@extends('layouts.admin')
@section('page-title', 'Manage Vendors')

@section('content')
@include('admin.transfer._nav')

<div class="card card-custom">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Vendors List</span>
        <a href="{{ route('admin.vendors.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle me-1"></i> Add Vendor
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Email</th>
                        <th>Phone / WhatsApp</th>
                        <th>Assigned Items</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($vendors as $vendor)
                    <tr>
                        <td>{{ $vendor->id }}</td>
                        <td><strong>{{ $vendor->name }}</strong></td>
                        <td>
                            @if($vendor->vendor_type === 'both')
                                <span class="badge bg-success">Transfer + Activity</span>
                            @elseif($vendor->vendor_type === 'package')
                                <span class="badge bg-info">Activity Vendor</span>
                            @else
                                <span class="badge bg-primary">Transfer Vendor</span>
                            @endif
                        </td>
                        <td>{{ $vendor->email }}</td>
                        <td>
                            @if($vendor->phone) Phone: {{ $vendor->phone }}<br>@endif
                            @if($vendor->whatsapp_number) WhatsApp: {{ $vendor->whatsapp_number }}<br>@endif
                            @if($vendor->line_number) Line: {{ $vendor->line_number }}@endif
                        </td>
                        <td>
                            @if($vendor->handlesTransfer())
                                <span class="badge bg-secondary">{{ $vendor->vehicles_count }} Vehicles</span>
                            @endif
                            @if($vendor->handlesPackage())
                                <span class="badge bg-secondary">{{ $vendor->packages_count }} Activities</span>
                            @endif
                        </td>
                        <td>
                            @if($vendor->is_active)
                                <span class="badge bg-success">Active</span>
                            @else
                                <span class="badge bg-danger">Inactive</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-2">
                                <a href="{{ route('admin.vendors.edit', $vendor) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                <form action="{{ route('admin.vendors.destroy', $vendor) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this vendor?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">No vendors found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">
            {{ $vendors->links() }}
        </div>
    </div>
</div>
@endsection
