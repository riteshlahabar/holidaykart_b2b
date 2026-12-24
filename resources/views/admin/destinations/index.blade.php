@extends('layouts.admin')

@section('title', 'Destinations')
@section('page-title', 'Manage Destinations')

@section('content')
<div class="card card-custom">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>All Destinations</span>
        <a href="{{ route('admin.destinations.create') }}" class="btn btn-primary btn-sm rounded-pill">
            <i class="bi bi-plus-circle me-1"></i> Add Destination
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Image</th>
                        <th>Name</th>
                        <th>Country</th>
                        <th>Status</th>
                        <th>Packages Linked</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($destinations as $destination)
                        <tr>
                            <td class="ps-4">
                                @if($destination->featured_image)
                                    <img src="{{ asset($destination->featured_image) }}" alt="{{ $destination->name }}" class="rounded object-fit-cover" style="width: 60px; height: 40px;">
                                @else
                                    <div class="bg-light text-muted d-flex align-items-center justify-content-center rounded" style="width: 60px; height: 40px;">
                                        <i class="bi bi-image"></i>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $destination->name }}</div>
                                <span class="text-muted small">/destinations/{{ $destination->slug }}</span>
                            </td>
                            <td>{{ $destination->country }}</td>
                            <td>
                                <span class="badge py-1.5 px-3 rounded-pill {{ $destination->status === 'published' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                    {{ ucfirst($destination->status) }}
                                </span>
                            </td>
                            <td>
                                <!-- Fetch count of packages linked using a raw query or simple Eloquent count -->
                                {{ \App\Models\TravelPackage::where('location', 'like', "%{$destination->name}%")->count() }} packages
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('admin.destinations.edit', $destination->id) }}" class="btn btn-outline-secondary btn-sm rounded-circle" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    
                                    <form action="{{ route('admin.destinations.destroy', $destination->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this destination?');">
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
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-geo-alt fs-1 d-block mb-2"></i>
                                No destinations found. Click 'Add Destination' to create one.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
