@extends('layouts.admin')

@section('title', 'Profile Settings')
@section('page-title', 'My Profile Settings')

@section('content')
<div class="row">
    <!-- Account Information -->
    <div class="col-md-6 mb-4">
        <div class="card card-custom">
            <div class="card-header">
                <span>Account Information</span>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.profile.update') }}" method="POST">
                    @csrf
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">My Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" name="name" value="{{ old('name', Auth::user()->name) }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email', Auth::user()->email) }}" required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Access Level / Role</label>
                        <input type="text" class="form-control bg-light" value="{{ ucfirst(str_replace('_', ' ', Auth::user()->role)) }}" disabled>
                    </div>

                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-person-check me-1"></i> Update Information</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Security/Password Change -->
    <div class="col-md-6 mb-4">
        <div class="card card-custom">
            <div class="card-header">
                <span>Security & Password</span>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.change-password') }}" method="POST">
                    @csrf
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Current Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control @error('current_password') is-invalid @enderror" name="current_password" required placeholder="••••••••">
                        @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">New Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control @error('password') is-invalid @enderror" name="password" required placeholder="••••••••">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Confirm New Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="password_confirmation" required placeholder="••••••••">
                    </div>

                    <button type="submit" class="btn btn-dark w-100"><i class="bi bi-shield-lock me-1"></i> Change Password</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
