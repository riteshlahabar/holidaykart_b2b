@extends('layouts.admin')
@section('page-title', 'Edit Vendor: ' . $vendor->name)

@section('content')
@include('admin.transfer._nav')

<div class="card card-custom">
    <div class="card-header">Edit Vendor Details</div>
    <div class="card-body">
        <form action="{{ route('admin.vendors.update', $vendor) }}" method="POST">
            @csrf
            @method('PUT')
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Vendor Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $vendor->name) }}" placeholder="Vendor Name" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $vendor->email) }}" placeholder="Email (used for login)" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Password</label>
                    <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" placeholder="Minimum 8 characters">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Leave empty to keep the current password.</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Line Number</label>
                    <input type="text" name="line_number" class="form-control @error('line_number') is-invalid @enderror" value="{{ old('line_number', $vendor->line_number) }}" placeholder="Line Number">
                    @error('line_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Phone Number</label>
                    <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $vendor->phone) }}" placeholder="Phone">
                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">WhatsApp Number</label>
                    <input type="text" name="whatsapp_number" class="form-control @error('whatsapp_number') is-invalid @enderror" value="{{ old('whatsapp_number', $vendor->whatsapp_number) }}" placeholder="WhatsApp Number">
                    @error('whatsapp_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Vendor Type <span class="text-danger">*</span></label>
                    <select name="vendor_type" class="form-select @error('vendor_type') is-invalid @enderror" id="vendorTypeSelect" required>
                        <option value="transfer" {{ old('vendor_type', $vendor->vendor_type) === 'transfer' ? 'selected' : '' }}>Transfer Vendor (Cars/Vehicles)</option>
                        <option value="package" {{ old('vendor_type', $vendor->vendor_type) === 'package' ? 'selected' : '' }}>Activity Vendor (Activities / Packages)</option>
                        <option value="both" {{ old('vendor_type', $vendor->vendor_type) === 'both' ? 'selected' : '' }}>Both (Transfer + Activity)</option>
                    </select>
                    @error('vendor_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6 align-self-end">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="is_active" id="isActive" {{ $vendor->is_active ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="isActive">Active Status</label>
                    </div>
                </div>

                <!-- Vehicles Assignment Section -->
                <div class="col-12 mt-4" id="vehiclesSection">
                    <h5 class="border-bottom pb-2 mb-3">Assign Vehicles</h5>
                    <p class="text-muted small">Select the vehicles that this transfer vendor operates.</p>
                    
                    <div class="row g-3">
                        @forelse($vehicles as $vehicle)
                            <div class="col-md-4 col-sm-6">
                                <div class="border rounded p-3 bg-light d-flex align-items-start gap-2">
                                    <input class="form-check-input mt-1" type="checkbox" name="vehicles[]" value="{{ $vehicle->id }}" id="vehicle-{{ $vehicle->id }}" {{ $vehicle->vendor_id === $vendor->id ? 'checked' : '' }}>
                                    <label class="form-check-label" for="vehicle-{{ $vehicle->id }}">
                                        <strong>{{ $vehicle->name }}</strong><br>
                                        <span class="text-muted small">Type: {{ $vehicle->typeLabel() }}</span>
                                    </label>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <p class="text-danger small mb-0">No vehicles available in the system.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Packages Assignment Section -->
                <div class="col-12 mt-4" id="packagesSection" style="display: none;">
                    <h5 class="border-bottom pb-2 mb-3">Assign Activities / Packages</h5>
                    <p class="text-muted small">Select the activities or packages that this vendor provides.</p>
                    
                    <div class="row g-3">
                        @forelse($packages as $package)
                            <div class="col-md-4 col-sm-6">
                                <div class="border rounded p-3 bg-light d-flex align-items-start gap-2">
                                    <input class="form-check-input mt-1" type="checkbox" name="packages[]" value="{{ $package->id }}" id="package-{{ $package->id }}" {{ $package->vendor_id === $vendor->id ? 'checked' : '' }}>
                                    <label class="form-check-label" for="package-{{ $package->id }}">
                                        <strong>{{ $package->title }}</strong><br>
                                        <span class="text-muted small">Price: {{ $package->currencySymbol() }}{{ number_format($package->price) }}</span>
                                    </label>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <p class="text-danger small mb-0">No travel packages available in the system.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="mt-4 pt-3 border-top d-flex gap-2">
                <button type="submit" class="btn btn-primary">Update Vendor</button>
                <a href="{{ route('admin.vendors.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const typeSelect = document.getElementById('vendorTypeSelect');
        const vehiclesSec = document.getElementById('vehiclesSection');
        const packagesSec = document.getElementById('packagesSection');

        function toggleSections() {
            var type = typeSelect.value;
            vehiclesSec.style.display = (type === 'transfer' || type === 'both') ? 'block' : 'none';
            packagesSec.style.display = (type === 'package' || type === 'both') ? 'block' : 'none';
        }

        typeSelect.addEventListener('change', toggleSections);
        toggleSections();
    });
</script>
@endpush
@endsection
