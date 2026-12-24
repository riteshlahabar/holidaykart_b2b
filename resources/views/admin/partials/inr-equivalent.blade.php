{{-- $money: Modules\Admin\Support\BookingMoney --}}
<div class="mt-2 p-2 rounded" style="background:#f0fdf4; border:1px solid #bbf7d0;">
    <div class="d-flex justify-content-between align-items-center">
        <span class="small fw-semibold text-success">₹ INR Equivalent</span>
        <span class="fw-bold text-success num">{{ $money->inr($money->total) }}</span>
    </div>
    @if($money->subtotal > 0)
    <div class="d-flex justify-content-between small text-muted mt-1">
        <span>Subtotal</span>
        <span>{{ $money->inr($money->subtotal) }}</span>
    </div>
    @endif
    @if($money->tax > 0)
    <div class="d-flex justify-content-between small text-muted">
        <span>Tax</span>
        <span>{{ $money->inr($money->tax) }}</span>
    </div>
    @endif
    <div class="small text-muted mt-1">{{ $money->usesSavedRate() ? 'At the rate saved with the booking' : "At today's rate" }}</div>
</div>
