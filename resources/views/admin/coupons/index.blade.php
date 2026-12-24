@extends('layouts.admin')

@section('title', 'Coupons & Discounts')
@section('page-title', 'Coupons & Discounts')

@section('content')
<div class="card card-custom">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <span class="fw-semibold">Coupon Codes</span>
            <p class="text-muted small mb-0 mt-1">Create discount coupons for customers to apply at cart checkout.</p>
        </div>
        <a href="{{ route('admin.coupons.create') }}" class="btn btn-primary btn-sm rounded-pill">
            <i class="bi bi-plus-circle me-1"></i> Create Coupon
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Code</th>
                        <th>Discount</th>
                        <th>Min Order</th>
                        <th>Usage</th>
                        <th>Validity</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($coupons as $coupon)
                        <tr>
                            <td class="ps-4">
                                <span class="fw-bold text-primary">{{ $coupon->code }}</span>
                                @if($coupon->description)
                                    <div class="text-muted small">{{ $coupon->description }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary">
                                    {{ $coupon->valueLabel() }}
                                </span>
                                <div class="text-muted small">{{ $coupon->typeLabel() }}</div>
                            </td>
                            <td>
                                @if((float) $coupon->min_order_amount > 0)
                                    ₹{{ number_format($coupon->min_order_amount, 0) }}
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="small">{{ $coupon->used_count }}{{ $coupon->max_uses ? ' / ' . $coupon->max_uses : '' }}</span>
                                <div class="text-muted small">{{ $coupon->usages_count }} redemption(s)</div>
                            </td>
                            <td class="small">
                                @if($coupon->starts_at || $coupon->expires_at)
                                    @if($coupon->starts_at)
                                        <div>From: {{ $coupon->starts_at->timezone('Asia/Kolkata')->format('d/m/Y H:i') }}</div>
                                    @endif
                                    @if($coupon->expires_at)
                                        <div>Until: {{ $coupon->expires_at->timezone('Asia/Kolkata')->format('d/m/Y H:i') }}</div>
                                    @endif
                                @else
                                    <span class="text-muted">No expiry</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge py-1.5 px-3 rounded-pill {{ $coupon->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                    {{ $coupon->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('admin.coupons.edit', $coupon) }}" class="btn btn-outline-secondary btn-sm rounded-circle" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('admin.coupons.destroy', $coupon) }}" method="POST" onsubmit="return confirm('Delete this coupon?');">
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
                                <i class="bi bi-ticket-perforated fs-1 d-block mb-2"></i>
                                No coupons yet. Create your first discount code.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
