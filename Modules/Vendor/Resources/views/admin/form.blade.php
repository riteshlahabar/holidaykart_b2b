{{-- Expects: $vendor (or null) --}}
<h6 class="mb-3">Business details</h6>
<div class="row g-3">
    @include('agent::partials.business-fields', ['locked' => false])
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
