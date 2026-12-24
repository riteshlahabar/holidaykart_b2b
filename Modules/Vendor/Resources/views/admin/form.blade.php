{{-- Expects: $vendor (or null) --}}
<h6 class="mb-3">Business details</h6>
<div class="row g-3">
    @include('agent::partials.business-fields', ['locked' => false])
    <x-agent::field name="discount_percent" label="Vendor discount (%)" type="number" min="0" max="99" step="0.01" :value="$vendor?->discount_percent ?? 0" help="The vendor pays the price minus this %. The customer's PDF shows the full price." required />
</div>
<h6 class="mt-4 mb-3">Documents (optional)</h6>
<div class="row g-3">
    @include('agent::partials.document-fields', ['onFile' => $vendor?->documentTypesOnFile() ?? [], 'mandatory' => false])
</div>
<h6 class="mt-4 mb-3">Address</h6>
<div class="row g-3">
    @include('agent::partials.address-fields')
</div>

@push('scripts')
<script src="{{ asset('js/first-invalid-field.js') }}"></script>
@endpush
