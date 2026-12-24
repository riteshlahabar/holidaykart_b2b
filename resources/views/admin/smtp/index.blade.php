@extends('layouts.admin')

@section('title', 'SMTP Settings')
@section('page-title', 'SMTP Settings Configuration')

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="row g-4">
            <!-- SMTP Configuration Form -->
            <div class="col-md-8">
                <div class="card card-custom">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 fw-semibold text-dark">
                            <i class="bi bi-envelope-at me-2 text-primary"></i>SMTP Server Configuration
                        </h5>
                        <span class="badge {{ $settings->status ? 'bg-success' : 'bg-secondary' }}">
                            {{ $settings->status ? 'Active' : 'Inactive' }}
                        </span>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('admin.smtp.update') }}" method="POST" id="smtpSettingsForm">
                            @csrf

                            <!-- Status Toggle -->
                            <div class="mb-4 p-3 bg-light rounded d-flex align-items-center justify-content-between">
                                <div>
                                    <h6 class="mb-0 fw-semibold">Enable SMTP Mailer</h6>
                                    <small class="text-muted">When enabled, the system routes all outgoing emails through this SMTP server instead of using local server mailers.</small>
                                </div>
                                <div class="form-check form-switch">
                                    <input type="hidden" name="status" value="0">
                                    <input class="form-check-input" type="checkbox" name="status" value="1" id="smtp_status" {{ old('status', $settings->status) ? 'checked' : '' }}>
                                    <label class="form-check-label visually-hidden" for="smtp_status">Enable SMTP Status</label>
                                </div>
                            </div>

                            <div class="row">
                                <!-- SMTP Host -->
                                <div class="col-md-8 mb-3">
                                    <label for="smtp_host" class="form-label small fw-semibold">SMTP Host</label>
                                    <input type="text" name="host" id="smtp_host" class="form-control @error('host') is-invalid @enderror" value="{{ old('host', $settings->host) }}" placeholder="e.g. smtp.mailgun.org or smtp.gmail.com" required>
                                    @error('host')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- SMTP Port -->
                                <div class="col-md-4 mb-3">
                                    <label for="smtp_port" class="form-label small fw-semibold">SMTP Port</label>
                                    <input type="number" name="port" id="smtp_port" class="form-control @error('port') is-invalid @enderror" value="{{ old('port', $settings->port) }}" placeholder="e.g. 587 or 465" required min="1" max="65535">
                                    @error('port')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="row">
                                <!-- SMTP Username -->
                                <div class="col-md-6 mb-3">
                                    <label for="smtp_username" class="form-label small fw-semibold">SMTP Username</label>
                                    <input type="text" name="username" id="smtp_username" class="form-control @error('username') is-invalid @enderror" value="{{ old('username', $settings->username) }}" placeholder="e.g. postmaster@yourdomain.com">
                                    @error('username')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- SMTP Password -->
                                <div class="col-md-6 mb-3">
                                    <label for="smtp_password" class="form-label small fw-semibold">SMTP Password</label>
                                    <div class="input-group">
                                        <input type="password" name="password" id="smtp_password" class="form-control @error('password') is-invalid @enderror" placeholder="{{ $settings->password ? '•••••••• (Leave blank to keep existing)' : 'Enter SMTP password' }}">
                                        <button class="btn btn-outline-secondary" type="button" id="togglePassword" aria-label="Toggle password visibility">
                                            <i class="bi bi-eye" id="togglePasswordIcon"></i>
                                        </button>
                                        @error('password')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <!-- Encryption Type -->
                                <div class="col-md-6 mb-3">
                                    <label for="smtp_encryption" class="form-label small fw-semibold">Encryption Type</label>
                                    <select name="encryption" id="smtp_encryption" class="form-select @error('encryption') is-invalid @enderror" required>
                                        <option value="none" {{ old('encryption', $settings->encryption) === 'none' ? 'selected' : '' }}>None (Clear Text)</option>
                                        <option value="tls" {{ old('encryption', $settings->encryption) === 'tls' ? 'selected' : '' }}>TLS (Recommended for 587)</option>
                                        <option value="ssl" {{ old('encryption', $settings->encryption) === 'ssl' ? 'selected' : '' }}>SSL (Recommended for 465)</option>
                                    </select>
                                    @error('encryption')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <hr class="my-4">
                            <h6 class="fw-semibold mb-3 text-dark">Sender Information</h6>

                            <div class="row">
                                <!-- From Email -->
                                <div class="col-md-6 mb-3">
                                    <label for="smtp_from_email" class="form-label small fw-semibold">From Email Address</label>
                                    <input type="email" name="from_email" id="smtp_from_email" class="form-control @error('from_email') is-invalid @enderror" value="{{ old('from_email', $settings->from_email) }}" placeholder="e.g. noreply@yourwebsite.com" required>
                                    @error('from_email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- From Name -->
                                <div class="col-md-6 mb-3">
                                    <label for="smtp_from_name" class="form-label small fw-semibold">From Sender Name</label>
                                    <input type="text" name="from_name" id="smtp_from_name" class="form-control @error('from_name') is-invalid @enderror" value="{{ old('from_name', $settings->from_name) }}" placeholder="e.g. HolidayKart Support" required>
                                    @error('from_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="mt-4">
                                <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
                                    <i class="bi bi-save me-2"></i>Save Configurations
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Send Test Email -->
            <div class="col-md-4">
                <div class="card card-custom h-100">
                    <div class="card-header">
                        <h5 class="mb-0 fw-semibold text-dark">
                            <i class="bi bi-send me-2 text-success"></i>Send Test Email
                        </h5>
                    </div>
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div>
                            <p class="small text-muted mb-4">
                                Enter a recipient email address to send a test message using the saved SMTP credentials. This will test connection, routing, and authentication parameters without needing to globally activate the mailer first.
                            </p>
                            
                            @if(!$settings->exists)
                                <div class="alert alert-warning border-0 small shadow-sm mb-0">
                                    <i class="bi bi-exclamation-triangle-fill me-2"></i>Please fill out and save the SMTP server configuration first before sending a test email.
                                </div>
                            @else
                                <form action="{{ route('admin.smtp.test') }}" method="POST" id="smtpTestForm">
                                    @csrf
                                    <div class="mb-3">
                                        <label for="smtp_test_email" class="form-label small fw-semibold">Recipient Email Address</label>
                                        <input type="email" name="test_email" id="smtp_test_email" class="form-control @error('test_email') is-invalid @enderror" value="{{ old('test_email') }}" placeholder="e.g. yourname@example.com" required>
                                        @error('test_email')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <button type="submit" class="btn btn-success w-100 py-2 fw-semibold" id="btnSendTest">
                                        <i class="bi bi-paperplane me-2"></i>Send Test Mail
                                    </button>
                                </form>
                            @endif
                        </div>
                        
                        <!-- Connection Help Info -->
                        <div class="mt-4 p-3 bg-light rounded border border-light">
                            <h6 class="small fw-semibold text-dark"><i class="bi bi-info-circle me-1 text-primary"></i>Troubleshooting Guide</h6>
                            <ul class="small text-muted ps-3 mb-0 mt-2">
                                <li class="mb-1"><strong>SSL (Port 465)</strong>: Uses secure sockets layer connection.</li>
                                <li class="mb-1"><strong>TLS (Port 587)</strong>: Uses opportunistic TLS (STARTTLS).</li>
                                <li class="mb-1"><strong>Gmail SMTP</strong>: Requires creating an <em>App Password</em> in Google account settings instead of using your account password.</li>
                                <li>Ensure external server ports are opened in hosting firewall (cPanel/AWS SG).</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const togglePasswordBtn = document.getElementById('togglePassword');
        if (togglePasswordBtn) {
            togglePasswordBtn.addEventListener('click', function () {
                const pwdInput = document.getElementById('smtp_password');
                const icon = document.getElementById('togglePasswordIcon');
                if (pwdInput.type === 'password') {
                    pwdInput.type = 'text';
                    icon.classList.remove('bi-eye');
                    icon.classList.add('bi-eye-slash');
                } else {
                    pwdInput.type = 'password';
                    icon.classList.remove('bi-eye-slash');
                    icon.classList.add('bi-eye');
                }
            });
        }

        // Test form loading indicator
        const testForm = document.getElementById('smtpTestForm');
        const btnSendTest = document.getElementById('btnSendTest');
        if (testForm && btnSendTest) {
            testForm.addEventListener('submit', function() {
                btnSendTest.disabled = true;
                btnSendTest.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Sending...';
            });
        }
    });
</script>
@endpush
