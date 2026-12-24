@php
    $fieldName = $name ?? 'billing_state';
    $fieldId = $id ?? 'billing-state-select';
    $selectedState = old($fieldName, $value ?? '');
    $isRequired = $required ?? true;
    $inputClass = trim('form-control js-billing-state ' . ($class ?? ''));
    $states = \App\Support\IndianStates::list();
@endphp
<div class="{{ $wrapperClass ?? 'mb-3' }}">
    <label class="{{ $labelClass ?? 'form-label small fw-bold text-dark' }}" for="{{ $fieldId }}">
        Billing State <span class="text-danger">*</span>
    </label>
    <select
        name="{{ $fieldName }}"
        id="{{ $fieldId }}"
        class="{{ $inputClass }}"
        {{ $isRequired ? 'required' : '' }}
        data-seller-state="{{ \App\Support\IndianStates::sellerState() }}"
    >
        <option value="" disabled {{ $selectedState === '' ? 'selected' : '' }}>Select your state</option>
        @foreach($states as $state)
            <option value="{{ $state }}" {{ $selectedState === $state ? 'selected' : '' }}>{{ $state }}</option>
        @endforeach
    </select>
</div>
