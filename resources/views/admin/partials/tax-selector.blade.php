@php
    $taxes = $taxes ?? collect();
    $selectedTaxIds = old('tax_ids', isset($item) ? $item->taxes->pluck('id')->all() : []);
@endphp
<div class="card card-custom mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-percent me-1"></i> Taxes</span>
        <a href="{{ route('admin.taxes.index') }}" target="_blank" class="btn btn-outline-primary btn-sm">Manage Taxes</a>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-3">Select which taxes apply to this {{ $itemLabel ?? 'item' }}. Guests will see tax added at checkout.</p>
        @if($taxes->isEmpty())
            <div class="alert alert-warning small mb-0">
                No taxes defined yet. <a href="{{ route('admin.taxes.create') }}" target="_blank">Create a tax rate</a> first.
            </div>
        @else
            <div class="row g-2">
                @foreach($taxes as $tax)
                <div class="col-md-4 col-sm-6">
                    <label class="d-flex align-items-center gap-2 border rounded p-2 mb-0 w-100 {{ in_array($tax->id, $selectedTaxIds) ? 'border-primary bg-primary-subtle' : '' }}" style="cursor:pointer;">
                        <input type="checkbox" class="form-check-input mt-0" name="tax_ids[]" value="{{ $tax->id }}"
                            {{ in_array($tax->id, $selectedTaxIds) ? 'checked' : '' }}
                            {{ !$tax->is_active ? 'disabled' : '' }}>
                        <span class="small">
                            <strong>{{ $tax->name }}</strong>
                            <span class="text-muted">({{ number_format($tax->percentage, 2) }}%)</span>
                            @if(!$tax->is_active)<span class="badge bg-secondary ms-1">Inactive</span>@endif
                        </span>
                    </label>
                </div>
                @endforeach
            </div>
            @error('tax_ids')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
            @error('tax_ids.*')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
        @endif
    </div>
</div>
