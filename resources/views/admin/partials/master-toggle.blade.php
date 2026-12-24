{{-- Expects: $path (route name of the list), $record, $name --}}
@php
    $usesStatus = array_key_exists('status', $record->getAttributes());
    $isOn = $usesStatus ? $record->status === 'published' : (bool) $record->is_active;
    $text = $usesStatus ? ($isOn ? 'Published' : 'Draft') : ($isOn ? 'Active' : 'Inactive');
@endphp
<form action="{{ route("admin.{$path}.toggle", $record->id) }}" method="POST">
    @csrf
    @method('PATCH')
    <div class="form-check form-switch mb-0">
        <input class="form-check-input" type="checkbox" role="switch" onchange="this.form.submit()" @checked($isOn)
            autocomplete="off" aria-label="Switch {{ $name }} {{ $isOn ? 'off' : 'on' }}">
        <span class="small {{ $isOn ? 'text-success' : 'text-danger' }}">{{ $text }}</span>
    </div>
</form>
