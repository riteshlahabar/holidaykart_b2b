<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label small fw-semibold">Spot name <span class="text-danger">*</span></label>
        <input type="text" class="form-control" name="name" value="{{ old('name', $spot->name ?? '') }}" required placeholder="e.g. Suvarnabhumi Airport">
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label small fw-semibold">Type</label>
        <select name="type" class="form-select">
            @foreach($types as $key => $label)
            <option value="{{ $key }}" {{ old('type', $spot->type ?? 'airport') === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label small fw-semibold">City</label>
        <input type="text" class="form-control" name="city" value="{{ old('city', $spot->city ?? '') }}" placeholder="Bangkok">
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label small fw-semibold">Sort order</label>
        <input type="number" class="form-control" name="sort_order" min="0" value="{{ old('sort_order', $spot->sort_order ?? 0) }}">
    </div>
    <div class="col-12 mb-3">
        <label class="form-label small fw-semibold">Address / notes</label>
        <input type="text" class="form-control" name="address" value="{{ old('address', $spot->address ?? '') }}">
    </div>
    <div class="col-12 mb-3">
        <div class="form-check">
            <input type="hidden" name="is_active" value="0">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" {{ old('is_active', $spot->is_active ?? true) ? 'checked' : '' }}>
            <label class="form-check-label" for="is_active">Active (show on transfer booking form)</label>
        </div>
    </div>
</div>
