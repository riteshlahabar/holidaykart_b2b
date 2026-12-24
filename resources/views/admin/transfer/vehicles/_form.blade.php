<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label small fw-semibold d-flex justify-content-between align-items-center gap-2">
            <span>Vehicle type <span class="text-danger">*</span></span>
            <a href="{{ route('admin.transfer-vehicle-types.create') }}" class="small fw-normal" target="_blank" rel="noopener"><i class="bi bi-tag"></i> Add type</a>
        </label>
        <select name="vehicle_type" class="form-select" required>
            @foreach($types as $key => $label)
            <option value="{{ $key }}" {{ old('vehicle_type', $vehicle->vehicle_type ?? array_key_first($types)) === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label small fw-semibold">Display name <span class="text-danger">*</span></label>
        <input type="text" class="form-control" name="name" value="{{ old('name', $vehicle->name ?? '') }}" required placeholder="e.g. Toyota Innova Crysta">
    </div>
    <div class="col-md-2 mb-3">
        <label class="form-label small fw-semibold">Passenger capacity <span class="text-danger">*</span></label>
        <input type="number" class="form-control" name="capacity" min="1" max="99" value="{{ old('capacity', $vehicle->capacity ?? 4) }}" required>
        <small class="text-muted">Max people</small>
    </div>
    <div class="col-md-2 mb-3">
        <label class="form-label small fw-semibold">Luggage (bags)</label>
        <input type="number" class="form-control" name="luggage_capacity" min="0" max="99" value="{{ old('luggage_capacity', $vehicle->luggage_capacity ?? '') }}" placeholder="Optional">
    </div>
    <div class="col-md-4 mb-3 d-none">
        <label class="form-label small fw-semibold">Price per transfer (₹) <span class="text-danger">*</span></label>
        <input type="number" step="0.01" class="form-control" name="price" min="0" value="{{ old('price', $vehicle->price ?? 0) }}">
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label small fw-semibold">Sort order</label>
        <input type="number" class="form-control" name="sort_order" min="0" value="{{ old('sort_order', $vehicle->sort_order ?? 0) }}">
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label small fw-semibold">Vehicle image (optional)</label>
        <div class="input-group">
            <input type="text" class="form-control" name="image" id="vehicle_image_input" value="{{ old('image', $vehicle->image ?? '') }}">
            <button type="button" class="btn btn-secondary btn-sm" onclick="openMediaPicker('vehicle_image_input')">Browse</button>
        </div>
    </div>
    <div class="col-12 mb-3">
        <label class="form-label small fw-semibold">Description</label>
        <textarea class="form-control" name="description" rows="2" placeholder="AC, Wi-Fi, child seat available, etc.">{{ old('description', $vehicle->description ?? '') }}</textarea>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label small fw-semibold">Custom Cancellation Policy Line 1 (optional)</label>
        <input type="text" class="form-control" name="cancel_policy_1" value="{{ old('cancel_policy_1', $vehicle->cancel_policy_1 ?? '') }}" placeholder="e.g. Non-refundable booking">
        <small class="text-muted">If empty, falls back to: <em>"{{ App\Models\Setting::get('transfer_cancel_policy_1', 'Free cancellation up to 24 hours in advance for a full refund') }}"</em></small>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label small fw-semibold">Custom Cancellation Policy Line 2 (optional)</label>
        <input type="text" class="form-control" name="cancel_policy_2" value="{{ old('cancel_policy_2', $vehicle->cancel_policy_2 ?? '') }}" placeholder="e.g. Instant confirmation required">
        <small class="text-muted">If empty, falls back to: <em>"{{ App\Models\Setting::get('transfer_cancel_policy_2', 'Reserve now & pay later to keep your travel plans flexible') }}"</em></small>
    </div>
    <div class="col-12 mb-3">
        <div class="form-check">
            <input type="hidden" name="is_active" value="0">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="vehicle_is_active" {{ old('is_active', $vehicle->is_active ?? true) ? 'checked' : '' }}>
            <label class="form-check-label" for="vehicle_is_active">Active (show on transfer booking page when capacity matches)</label>
        </div>
    </div>
    <div class="col-12 mb-3">
        <div class="p-3 border rounded bg-light">
            <div class="form-check mb-2">
                <input type="hidden" name="available_for_activity" value="0">
                <input class="form-check-input" type="checkbox" name="available_for_activity" value="1" id="vehicle_available_for_activity"
                    {{ old('available_for_activity', $vehicle->available_for_activity ?? false) ? 'checked' : '' }}>
                <label class="form-check-label fw-bold text-dark" for="vehicle_available_for_activity">For acitivty</label>
                <small class="text-muted d-block">Use when this vehicle can also be booked for PVT activity tours (may have different passenger capacity).</small>
            </div>
            
            <div class="row g-3 mt-1" id="activity_capacity_wrap" style="{{ old('available_for_activity', $vehicle->available_for_activity ?? false) ? '' : 'display:none' }}">
                <div class="col-12">
                    <label class="form-label small fw-semibold">Activity capacity <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" name="activity_capacity" id="activity_capacity_input" min="1" max="99"
                        value="{{ old('activity_capacity', $vehicle->activity_capacity ?? '') }}" placeholder="e.g. 6">
                    <small class="text-muted">Max people for activity booking</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 mb-3">
        <div class="form-check">
            <input type="hidden" name="is_luxury" value="0">
            <input class="form-check-input" type="checkbox" name="is_luxury" value="1" id="vehicle_is_luxury"
                {{ old('is_luxury', $vehicle->is_luxury ?? false) ? 'checked' : '' }}>
            <label class="form-check-label fw-bold text-dark" for="vehicle_is_luxury">Luxury car</label>
            <small class="text-muted d-block">Luxury cars are not auto-selected when passengers change — customers pick them manually.</small>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var activityCb = document.getElementById('vehicle_available_for_activity');
    var activityWrap = document.getElementById('activity_capacity_wrap');
    var activityInput = document.getElementById('activity_capacity_input');
    if (!activityCb || !activityWrap) return;

    function toggleActivityCapacity() {
        var show = activityCb.checked;
        activityWrap.style.display = show ? '' : 'none';
        if (activityInput) {
            activityInput.required = show;
            if (!show) activityInput.value = '';
        }
    }

    activityCb.addEventListener('change', toggleActivityCapacity);
    toggleActivityCapacity();
});
</script>
@endpush
