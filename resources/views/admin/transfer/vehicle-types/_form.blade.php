@php $type = $type ?? null; @endphp
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label small fw-semibold">Display name <span class="text-danger">*</span></label>
        <input type="text" class="form-control" name="label" id="vehicle_type_label"
            value="{{ old('label', $type?->label) }}" required placeholder="e.g. Luxury SUV">
        <p class="small text-muted mb-0">Shown on admin and booking pages (e.g. badge “SUV”).</p>
    </div>
    <div class="col-md-6">
        <label class="form-label small fw-semibold">Type key (slug) <span class="text-danger">*</span></label>
        <input type="text" class="form-control font-monospace" name="slug" id="vehicle_type_slug"
            value="{{ old('slug', $type?->slug) }}" required
            pattern="[a-z0-9_]+" maxlength="64"
            placeholder="luxury_suv"
            {{ $type ? '' : '' }}>
        <p class="small text-muted mb-0">Lowercase letters, numbers, underscores only. Used when saving vehicles.</p>
    </div>
    <div class="col-md-4">
        <label class="form-label small fw-semibold">Sort order</label>
        <input type="number" class="form-control" name="sort_order" min="0"
            value="{{ old('sort_order', $type?->sort_order ?? 0) }}">
    </div>
    <div class="col-md-4 d-flex align-items-end">
        <div class="form-check mb-2">
            <input type="hidden" name="is_active" value="0">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="type_is_active"
                {{ old('is_active', $type?->is_active ?? true) ? 'checked' : '' }}>
            <label class="form-check-label small" for="type_is_active">Active (available when adding vehicles)</label>
        </div>
    </div>
</div>
@if(!$type)
@push('scripts')
<script>
(function () {
    var label = document.getElementById('vehicle_type_label');
    var slug = document.getElementById('vehicle_type_slug');
    if (!label || !slug) return;
    var touched = slug.value.length > 0;
    slug.addEventListener('input', function () { touched = true; });
    label.addEventListener('input', function () {
        if (touched) return;
        slug.value = label.value.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '').slice(0, 64);
    });
})();
</script>
@endpush
@endif
