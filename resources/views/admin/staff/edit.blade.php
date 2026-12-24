@extends('layouts.admin')

@section('title', 'Edit Staff Member')
@section('page-title', 'Edit Staff Member')

@section('content')
<div class="mb-4">
    <a href="{{ route('admin.staff.index') }}" class="btn btn-light btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back to List
    </a>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card card-custom">
            <div class="card-header">
                <h5 class="mb-0">Edit Staff Member Details & Access Control</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.staff.update', $staff) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="name" class="form-label fw-semibold">Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $staff->name) }}" required placeholder="e.g. John Doe">
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $staff->email) }}" required placeholder="e.g. john@example.com">
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label fw-semibold">Password</label>
                        <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" placeholder="Leave blank to keep current password">
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <hr class="my-4">

                    <div class="mb-4">
                        <label class="form-label fw-semibold d-block mb-3">Select Allowed Sections / Permissions</label>
                        <p class="text-muted small">Select the modules this staff member can access. Unticked modules will be hidden from their sidebar and access will be restricted.</p>
                        
                        <div class="row">
                            @foreach($permissions as $key => $label)
                                @php
                                    $isChecked = false;
                                    if (is_array(old('permissions'))) {
                                        $isChecked = in_array($key, old('permissions'));
                                    } elseif ($staff->permissions && is_array($staff->permissions)) {
                                        $isChecked = in_array($key, $staff->permissions);
                                    }
                                @endphp
                                <div class="col-md-6 mb-3">
                                    <div class="form-check card-custom p-3 border border-light shadow-sm" style="margin-bottom: 0;">
                                        <input class="form-check-input ms-0 me-3" type="checkbox" name="permissions[]" value="{{ $key }}" id="perm_{{ $key }}" {{ $isChecked ? 'checked' : '' }}>
                                        <label class="form-check-label fw-medium" for="perm_{{ $key }}">
                                            {{ $label }}
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Update Staff Member
                        </button>
                        <a href="{{ route('admin.staff.index') }}" class="btn btn-light ms-2">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
