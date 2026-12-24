{{-- Expects: $period (or null) --}}
<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label small fw-semibold" for="from_date">From Date <span class="text-danger">*</span></label>
        <input type="date" class="form-control @error('from_date') is-invalid @enderror" name="from_date" id="from_date" value="{{ old('from_date', $period?->from_date->format('Y-m-d')) }}" required>
        @error('from_date')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label small fw-semibold" for="to_date">To Date <span class="text-danger">*</span></label>
        <input type="date" class="form-control @error('to_date') is-invalid @enderror" name="to_date" id="to_date" value="{{ old('to_date', $period?->to_date->format('Y-m-d')) }}" required>
        @error('to_date')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label small fw-semibold" for="percentage">Percentage (%) <span class="text-danger">*</span></label>
        <input type="number" step="0.01" min="-99.99" max="100" class="form-control @error('percentage') is-invalid @enderror" name="percentage" id="percentage" value="{{ old('percentage', $period?->percentage) }}" placeholder="e.g. 10 or -10" required>
        @error('percentage')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
</div>
<div class="form-check">
    {{-- An unticked box sends nothing; without this the form would come back ticked after an error. --}}
    <input type="hidden" name="is_active" value="0">
    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $period?->is_active ?? true))>
    <label class="form-check-label small fw-semibold" for="is_active">Active</label>
    @error('is_active')<div class="text-danger small">{{ $message }}</div>@enderror
</div>
<p class="text-muted small mt-3 mb-0">All package prices go up (10) or down (-10) by this percentage for bookings made on these days, both days included. The travel date does not matter.</p>

{{-- defer: date-field.js moves the date boxes first, and a moved box loses the focus. --}}
@push('scripts')
<script src="{{ asset('js/first-invalid-field.js') }}" defer></script>
@endpush
