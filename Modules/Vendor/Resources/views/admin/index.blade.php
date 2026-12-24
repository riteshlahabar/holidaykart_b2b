@extends('layouts.admin')
@section('title', 'B2B Vendors')
@section('page-title', 'B2B Vendors')

@php
    $tabs = ['' => 'All', 'pending' => 'Pending requests', 'approved' => 'Approved', 'rejected' => 'Rejected'];
    $columns = ['business_name' => 'Business', 'name' => 'Contact person', 'email' => 'Email / Mobile', 'city' => 'City', 'status' => 'Status', 'created_at' => 'Joined'];
@endphp

@section('content')
<ul class="nav nav-tabs mb-3">
    @foreach ($tabs as $value => $label)
        <li class="nav-item">
            <a class="nav-link {{ ($filter->status?->value ?? '') === $value ? 'active' : '' }}" href="{{ route('admin.b2b-vendors.index', array_filter(['status' => $value, 'search' => $filter->search])) }}">{{ $label }}</a>
        </li>
    @endforeach
</ul>

<div class="card card-custom">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <form method="GET" action="{{ route('admin.b2b-vendors.index') }}" class="d-flex gap-2">
            @if ($filter->status)
                <input type="hidden" name="status" value="{{ $filter->status->value }}">
            @endif
            <input type="search" name="search" value="{{ $filter->search }}" maxlength="100" class="form-control form-control-sm" placeholder="Name, email, mobile, PAN, GST, city" aria-label="Search vendors" style="min-width: 280px;">
            <button class="btn btn-outline-primary btn-sm" type="submit">Search</button>
        </form>
        <div class="d-flex flex-wrap gap-2">
            @include('admin.partials.master-tools', ['path' => 'b2b-vendors'])
            <a href="{{ route('admin.b2b-vendors.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i> Add Vendor</a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        @foreach ($columns as $column => $label)
                            <th @if ($filter->sort === $column) aria-sort="{{ $filter->direction === 'asc' ? 'ascending' : 'descending' }}" @endif>
                                <a class="text-decoration-none text-dark" href="{{ route('admin.b2b-vendors.index', $filter->sortLink($column)) }}">{{ $label }}
                                    <i class="bi {{ $filter->sort !== $column ? 'bi-arrow-down-up text-muted' : ($filter->direction === 'asc' ? 'bi-arrow-up' : 'bi-arrow-down') }} small"></i></a>
                            </th>
                        @endforeach
                        <th>Active</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($vendors as $vendor)
                    <tr>
                        <td><a href="{{ route('admin.b2b-vendors.show', $vendor) }}" class="fw-semibold text-decoration-none">{{ $vendor->business_name }}</a></td>
                        <td>{{ $vendor->name }}</td>
                        <td>{{ $vendor->email }}<br><span class="text-muted">{{ $vendor->phone }}</span></td>
                        <td>{{ $vendor->city }}</td>
                        <td><span class="badge text-bg-{{ $vendor->status->color() }}">{{ $vendor->status->label() }}</span></td>
                        <td>{{ $vendor->created_at->timezone('Asia/Kolkata')->format('d/m/Y') }}</td>
                        <td>@include('agent::admin.toggle')</td>
                        <td>
                            <div class="d-flex gap-2">
                                <a href="{{ route('admin.b2b-vendors.show', $vendor) }}" class="btn btn-sm btn-outline-secondary" title="View" aria-label="View {{ $vendor->business_name }}"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('admin.b2b-vendors.edit', $vendor) }}" class="btn btn-sm btn-outline-primary" title="Edit" aria-label="Edit {{ $vendor->business_name }}"><i class="bi bi-pencil"></i></a>
                                <form action="{{ route('admin.b2b-vendors.destroy', $vendor) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this vendor?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Delete" aria-label="Delete {{ $vendor->business_name }}"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No vendors found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $vendors->links() }}</div>
    </div>
</div>
@endsection
