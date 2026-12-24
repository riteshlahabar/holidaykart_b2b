<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label small fw-semibold">Tax Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('name') is-invalid @enderror" name="name" value="{{ old('name', $tax->name ?? '') }}" placeholder="e.g. GST, VAT, Service Tax" required>
        @error('name')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label small fw-semibold">Percentage (%) <span class="text-danger">*</span></label>
        <input type="number" step="0.01" min="0" max="100" class="form-control @error('percentage') is-invalid @enderror" name="percentage" value="{{ old('percentage', $tax->percentage ?? '') }}" placeholder="e.g. 5.00" required>
        @error('percentage')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3 mb-3 d-flex align-items-end">
        <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="tax_is_active" {{ old('is_active', $tax->is_active ?? true) ? 'checked' : '' }}>
            <label class="form-check-label small fw-semibold" for="tax_is_active">Active</label>
        </div>
    </div>
</div>
