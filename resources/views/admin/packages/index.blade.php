@extends('layouts.admin')

@section('title', 'Packages')
@section('page-title', 'Manage Travel Packages')

@section('content')
<div class="card card-custom">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>All Packages</span>
        <a href="{{ route('admin.packages.create') }}" class="btn btn-primary btn-sm rounded-pill">
            <i class="bi bi-plus-circle me-1"></i> Add Package
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Image</th>
                        <th>Package Title</th>
                        <th>Country</th>
                        <th>Duration</th>
                        <th>Price (Sale/Regular)</th>
                        <th>Featured</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($packages as $package)
                        @php $sym = $package->currencySymbol(); @endphp
                        <tr>
                            <td class="ps-4">
                                @if($package->featured_image)
                                    <img src="{{ asset($package->featured_image) }}" alt="{{ $package->title }}" class="rounded object-fit-cover" style="width: 60px; height: 40px;">
                                @else
                                    <div class="bg-light text-muted d-flex align-items-center justify-content-center rounded" style="width: 60px; height: 40px;">
                                        <i class="bi bi-image"></i>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold text-wrap" style="max-width: 250px;">{{ $package->title }}</div>
                                <span class="text-muted small">/packages/{{ $package->slug }}</span>
                            </td>
                            <td>{{ $package->tradingCountry->name ?? $package->country }}</td>
                            <td>{{ $package->duration }}</td>
                            <td>
                                <div class="d-flex flex-column">
                                    <span class="fw-semibold text-success">{{ $sym }} {{ number_format($package->discount_price ?? $package->price) }}</span>
                                    @if($package->discount_price && $package->price > $package->discount_price)
                                        <span class="text-decoration-line-through text-muted small">{{ $sym }} {{ number_format($package->price) }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if($package->featured)
                                    <span class="badge bg-warning-subtle text-warning py-1.5 px-3 rounded-pill"><i class="bi bi-star-fill me-1"></i> Featured</span>
                                @else
                                    <span class="text-muted small">No</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge py-1.5 px-3 rounded-pill {{ $package->status === 'published' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                    {{ ucfirst($package->status) }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('admin.packages.edit', $package->id) }}" class="btn btn-outline-secondary btn-sm rounded-circle" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    
                                    <form action="{{ route('admin.packages.destroy', $package->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this package?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-circle" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-journal-bookmark fs-1 d-block mb-2"></i>
                                No travel packages found. Click 'Add Package' to build one.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
