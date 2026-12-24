@extends('layouts.admin')

@section('title', 'Activities')
@section('page-title', 'Manage Activities')

@section('content')
<div class="card card-custom">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <span class="fw-semibold">All Activities</span>
            <p class="text-muted small mb-0 mt-1">SIC (shared) and PVT (private with routes & add-ons)</p>
        </div>
        <a href="{{ route('admin.activities.create') }}" class="btn btn-primary btn-sm rounded-pill">
            <i class="bi bi-plus-circle me-1"></i> Add Activity
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4" style="width:72px;">Order</th>
                        <th>Activity</th>
                        <th>Country</th>
                        <th>Mode</th>
                        <th>Routes</th>
                        <th>Location</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($activities as $activity)
                        @php $sym = $activity->currencySymbol(); @endphp
                        <tr>
                            <td class="ps-4">
                                <span class="badge bg-light text-dark border">{{ $activity->sort_order }}</span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    @if($activity->featured_image)
                                        <img src="{{ asset($activity->featured_image) }}" class="rounded" style="width:52px;height:40px;object-fit:cover;">
                                    @else
                                        <div class="bg-light rounded d-flex align-items-center justify-content-center" style="width:52px;height:40px;"><i class="bi bi-image text-muted"></i></div>
                                    @endif
                                    <div>
                                        <div class="fw-semibold">{{ $activity->title }}</div>
                                        <span class="text-muted small">{{ $activity->duration }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $activity->tradingCountry->name ?? $activity->country }}</td>
                            <td>
                                @if($activity->offersBothServices())
                                    <span class="badge bg-info-subtle text-info me-1">SIC</span>
                                    <span class="badge bg-warning-subtle text-warning">PVT</span>
                                @elseif($activity->activity_mode === 'pvt')
                                    <span class="badge bg-warning-subtle text-warning">PVT</span>
                                @else
                                    <span class="badge bg-info-subtle text-info">SIC</span>
                                @endif
                            </td>
                            <td>
                                @if($activity->hasActivityRoutes())
                                    <span class="badge bg-secondary-subtle text-secondary">{{ $activity->routeCountLabel() }}</span>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td>{{ $activity->location }}</td>
                            <td>
                                @if($activity->hasActivityRoutes())
                                    <span class="text-muted small">From</span>
                                    <strong class="text-success">{{ $sym }} {{ number_format($activity->displayPrice()) }}</strong>
                                @else
                                    <strong class="text-success">{{ $sym }} {{ number_format($activity->discount_price ?? $activity->price) }}</strong>
                                @endif
                            </td>
                            <td>
                                <span class="badge py-1.5 px-3 rounded-pill {{ $activity->status === 'published' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                    {{ ucfirst($activity->status) }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('admin.activities.edit', $activity->id) }}" class="btn btn-outline-secondary btn-sm rounded-circle"><i class="bi bi-pencil"></i></a>
                                <form action="{{ route('admin.activities.destroy', $activity->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this activity?');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-outline-danger btn-sm rounded-circle"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-compass fs-1 d-block mb-2"></i>
                                No activities yet. Create your first SIC or PVT activity.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
