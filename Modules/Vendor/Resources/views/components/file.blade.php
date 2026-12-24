@props(['name', 'label', 'id', 'accept' => '.pdf,.jpg,.jpeg,.png', 'required' => false, 'help' => 'PDF, JPG or PNG, up to 5 MB', 'col' => 'col-md-6'])
@php($error = $errors->first(str_replace(['[', ']'], ['.', ''], $name)))
<div class="{{ $col }}">
    <label class="form-label" for="{{ $id }}">{{ $label }}@if ($required) <span class="text-danger">*</span>@endif</label>
    <input type="file" name="{{ $name }}" id="{{ $id }}" accept="{{ $accept }}"
        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        class="form-control {{ $error ? 'is-invalid' : '' }}" @required($required)>
    @if ($error)
        <div class="invalid-feedback" id="{{ $id }}-error">{{ $error }}</div>
    @else
        <small class="text-muted">{{ $help }}</small>
    @endif
</div>
