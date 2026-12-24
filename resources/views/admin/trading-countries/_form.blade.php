<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label small fw-semibold">Country Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('name') is-invalid @enderror" name="name" value="{{ old('name', $country->name ?? '') }}" placeholder="e.g. Thailand" required>
        @error('name')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label small fw-semibold">Country Code</label>
        <input type="text" class="form-control @error('code') is-invalid @enderror" name="code" value="{{ old('code', $country->code ?? '') }}" placeholder="e.g. TH" maxlength="10">
        @error('code')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label small fw-semibold">Sort Order</label>
        <input type="number" class="form-control" name="sort_order" value="{{ old('sort_order', $country->sort_order ?? 0) }}" min="0">
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label small fw-semibold">Currency Code <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('currency_code') is-invalid @enderror" name="currency_code" value="{{ old('currency_code', $country->currency_code ?? '') }}" placeholder="e.g. THB, USD, INR" required>
        @error('currency_code')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label small fw-semibold">Currency Symbol <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('currency_symbol') is-invalid @enderror" name="currency_symbol" id="currency_symbol_input" value="{{ old('currency_symbol', $country->currency_symbol ?? '') }}" placeholder="e.g. THB, $, Rs." required>
        <div class="form-text">Use ASCII symbols (Rs., $, THB) for best PDF compatibility.</div>
        @error('currency_symbol')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3 d-flex align-items-end">
        <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" {{ old('is_active', $country->is_active ?? true) ? 'checked' : '' }}>
            <label class="form-check-label small fw-semibold" for="is_active">Active for trading</label>
        </div>
    </div>
    <div class="col-12">
        <div class="p-3 rounded border bg-light">
            <span class="text-muted small">Preview:</span>
            <span class="fw-bold ms-2" id="currency_preview">{{ old('currency_symbol', $country->currency_symbol ?? 'Rs.') }} 1,250.00</span>
        </div>
    </div>
</div>
