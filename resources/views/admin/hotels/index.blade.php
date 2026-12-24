@extends('layouts.admin')

@section('title', 'Hotels')
@section('page-title', 'Manage Hotels')

@section('content')
<div class="card card-custom">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>All Hotels</span>
        <a href="{{ route('admin.hotels.create') }}" class="btn btn-primary btn-sm rounded-pill">
            <i class="bi bi-plus-circle me-1"></i> Add Hotel
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Image</th>
                        <th>Hotel Name</th>
                        <th>Location</th>
                        <th>Price/Night</th>
                        <th>Rating</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($hotels as $hotel)
                        <tr>
                            <td class="ps-4">
                                @if($hotel->featured_image)
                                    <img src="{{ asset($hotel->featured_image) }}" alt="{{ $hotel->name }}" class="rounded object-fit-cover" style="width: 60px; height: 40px;">
                                @else
                                    <div class="bg-light text-muted d-flex align-items-center justify-content-center rounded" style="width: 60px; height: 40px;">
                                        <i class="bi bi-image"></i>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $hotel->name }}</div>
                                <span class="text-muted small">/hotels/{{ $hotel->slug }}</span>
                            </td>
                            <td>{{ $hotel->location }}</td>
                            <td class="fw-semibold">₹{{ number_format($hotel->price) }}</td>
                            <td>
                                <div class="text-warning">
                                    @for($i = 1; $i <= 5; $i++)
                                        <i class="bi bi-star{{ $i <= $hotel->rating ? '-fill' : '' }}"></i>
                                    @endfor
                                    <span class="text-muted small ms-1">({{ $hotel->rating }})</span>
                                </div>
                            </td>
                            <td>
                                <span class="badge py-1.5 px-3 rounded-pill {{ $hotel->status === 'published' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                    {{ ucfirst($hotel->status) }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('admin.hotels.edit', $hotel->id) }}" class="btn btn-outline-secondary btn-sm rounded-circle" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    
                                    <form action="{{ route('admin.hotels.destroy', $hotel->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this hotel?');">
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
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-buildings fs-1 d-block mb-2"></i>
                                No hotels found. Click 'Add Hotel' to register one.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
