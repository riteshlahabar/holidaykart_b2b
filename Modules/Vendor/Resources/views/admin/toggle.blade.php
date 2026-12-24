{{-- Expects: $vendor --}}
<form action="{{ route('admin.b2b-vendors.toggle', $vendor) }}" method="POST">
    @csrf
    @method('PATCH')
    <div class="form-check form-switch mb-0">
        <input class="form-check-input" type="checkbox" role="switch" onchange="this.form.submit()" @checked($vendor->is_active)
            autocomplete="off" aria-label="Switch {{ $vendor->business_name }} {{ $vendor->is_active ? 'off' : 'on' }}">
        <span class="small {{ $vendor->is_active ? 'text-success' : 'text-danger' }}">{{ $vendor->is_active ? 'Active' : 'Inactive' }}</span>
    </div>
</form>
