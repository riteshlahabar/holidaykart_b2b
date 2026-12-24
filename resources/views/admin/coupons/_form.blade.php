<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label small fw-semibold">Coupon Code <span class="text-danger">*</span></label>
        <input type="text" class="form-control text-uppercase @error('code') is-invalid @enderror" name="code" value="{{ old('code', $coupon->code ?? '') }}" placeholder="e.g. WELCOME10" required>
        @error('code')<div class="text-danger small">{{ $message }}</div>@enderror
        <div class="form-text">Customers enter this code at checkout. Stored in uppercase.</div>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label small fw-semibold">Discount Type <span class="text-danger">*</span></label>
        <select class="form-select @error('type') is-invalid @enderror" name="type" id="coupon_type" required>
            <option value="percent" {{ old('type', $coupon->type ?? 'percent') === 'percent' ? 'selected' : '' }}>Percentage (%)</option>
            <option value="flat" {{ old('type', $coupon->type ?? '') === 'flat' ? 'selected' : '' }}>Flat amount (₹)</option>
        </select>
        @error('type')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label small fw-semibold">Discount Value <span class="text-danger">*</span></label>
        <input type="number" step="0.01" min="0.01" class="form-control @error('value') is-invalid @enderror" name="value" id="coupon_value" value="{{ old('value', $coupon->value ?? '') }}" placeholder="e.g. 10 or 500" required>
        @error('value')<div class="text-danger small">{{ $message }}</div>@enderror
        <div class="form-text" id="coupon_value_hint">Enter percentage (max 100) or flat ₹ amount.</div>
    </div>
</div>

<div class="row">
    <div class="col-md-8 mb-3">
        <label class="form-label small fw-semibold">Description</label>
        <input type="text" class="form-control @error('description') is-invalid @enderror" name="description" value="{{ old('description', $coupon->description ?? '') }}" placeholder="e.g. New customer welcome offer">
        @error('description')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3 d-flex align-items-end">
        <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="coupon_is_active" {{ old('is_active', $coupon->is_active ?? true) ? 'checked' : '' }}>
            <label class="form-check-label small fw-semibold" for="coupon_is_active">Active</label>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-3 mb-3">
        <label class="form-label small fw-semibold">Min Order Amount (₹)</label>
        <input type="number" step="0.01" min="0" class="form-control @error('min_order_amount') is-invalid @enderror" name="min_order_amount" value="{{ old('min_order_amount', $coupon->min_order_amount ?? 0) }}" placeholder="0">
        @error('min_order_amount')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label small fw-semibold">Max Total Uses</label>
        <input type="number" min="1" class="form-control @error('max_uses') is-invalid @enderror" name="max_uses" value="{{ old('max_uses', $coupon->max_uses ?? '') }}" placeholder="Unlimited">
        @error('max_uses')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label small fw-semibold">Max Uses Per Customer</label>
        <input type="number" min="1" class="form-control @error('max_uses_per_customer') is-invalid @enderror" name="max_uses_per_customer" value="{{ old('max_uses_per_customer', $coupon->max_uses_per_customer ?? '') }}" placeholder="Unlimited">
        @error('max_uses_per_customer')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
</div>

<div class="row">
    <div class="col-md-3 mb-3">
        <label class="form-label small fw-semibold">Valid From</label>
        <input type="datetime-local" class="form-control @error('starts_at') is-invalid @enderror" name="starts_at" value="{{ old('starts_at', isset($coupon->starts_at) ? $coupon->starts_at->timezone('Asia/Kolkata')->format('Y-m-d\TH:i') : '') }}">
        @error('starts_at')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label small fw-semibold">Valid Until</label>
        <input type="datetime-local" class="form-control @error('expires_at') is-invalid @enderror" name="expires_at" value="{{ old('expires_at', isset($coupon->expires_at) ? $coupon->expires_at->timezone('Asia/Kolkata')->format('Y-m-d\TH:i') : '') }}">
        @error('expires_at')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var typeEl = document.getElementById('coupon_type');
    var hintEl = document.getElementById('coupon_value_hint');
    var valueEl = document.getElementById('coupon_value');
    function syncHint() {
        if (!typeEl || !hintEl) return;
        if (typeEl.value === 'flat') {
            hintEl.textContent = 'Flat discount in ₹ (e.g. 500 for ₹500 off).';
            if (valueEl) valueEl.removeAttribute('max');
        } else {
            hintEl.textContent = 'Percentage off (e.g. 10 for 10% off, max 100).';
            if (valueEl) valueEl.setAttribute('max', '100');
        }
    }
    if (typeEl) {
        typeEl.addEventListener('change', syncHint);
        syncHint();
    }
});
</script>
@endpush
