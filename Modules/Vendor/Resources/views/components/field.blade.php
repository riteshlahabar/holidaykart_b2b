@props(['name', 'label', 'value' => null, 'type' => 'text', 'required' => false, 'col' => 'col-md-6', 'help' => null])
@php($error = $errors->first($name))
<div class="{{ $col }}">
    <label class="form-label" for="{{ $name }}">{{ $label }}@if ($required) <span class="text-danger">*</span>@endif</label>
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $name }}"
        @unless ($type === 'password') value="{{ is_array(old($name)) ? '' : old($name, $value) }}" @endunless
        @if ($error) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
        {{ $attributes->class(['form-control', 'is-invalid' => $error]) }} @required($required)>
    @if ($error)
        <div class="invalid-feedback" id="{{ $name }}-error">{{ $error }}</div>
    @elseif ($help)
        <small class="text-muted">{{ $help }}</small>
    @endif
</div>
