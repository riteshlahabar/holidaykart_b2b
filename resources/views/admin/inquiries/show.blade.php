@extends('layouts.admin')

@section('title', 'Inquiry Details')
@section('page-title', 'Read Customer Inquiry')

@section('content')
<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="card card-custom mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Message Details</span>
                @php
                    $statusBadges = [
                        'unread' => 'bg-danger-subtle text-danger',
                        'read' => 'bg-secondary-subtle text-secondary',
                        'replied' => 'bg-info-subtle text-info',
                        'deal_done' => 'bg-success-subtle text-success',
                        'canceled' => 'bg-dark-subtle text-dark',
                    ];
                    $statusLabels = [
                        'unread' => 'Unread',
                        'read' => 'Read',
                        'replied' => 'Replied',
                        'deal_done' => 'Deal Done',
                        'canceled' => 'Canceled',
                    ];
                @endphp
                <span class="badge py-1.5 px-3 rounded-pill {{ $statusBadges[$inquiry->status] ?? 'bg-secondary-subtle text-secondary' }}">
                    {{ $statusLabels[$inquiry->status] ?? ucfirst(str_replace('_', ' ', $inquiry->status)) }}
                </span>
            </div>
            <div class="card-body">
                <div class="mb-3 text-muted small">
                    <i class="bi bi-clock-history me-1"></i> Received at: {{ $inquiry->created_at->timezone('Asia/Kolkata')->format('d/m/Y H:i') }}
                </div>
                
                <div class="mb-4">
                    <label class="text-muted small d-block">B2B Vendor</label>
                    <span class="fw-semibold">{{ $inquiry->b2bVendor->business_name ?? 'B2C' }}</span>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6">
                        <label class="text-muted small d-block">Sender Name</label>
                        <span class="fw-semibold fs-5">{{ $inquiry->name }}</span>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small d-block">Sender Email</label>
                        <span class="fw-semibold fs-5">
                            <a href="mailto:{{ $inquiry->email }}" class="text-decoration-none">{{ $inquiry->email }}</a>
                        </span>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6">
                        <label class="text-muted small d-block">Phone Number</label>
                        <span>{{ $inquiry->phone ?? 'N/A' }}</span>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small d-block">Subject</label>
                        <span class="fw-semibold">{{ $inquiry->subject ?? 'General Inquiry' }}</span>
                    </div>
                </div>

                <hr class="my-4">

                <div class="mb-4">
                    <label class="text-muted small d-block mb-2">Message</label>
                    <div class="p-3 bg-light rounded text-dark" style="white-space: pre-line; line-height: 1.6;">
                        {{ $inquiry->message }}
                    </div>
                </div>

                <!-- Update Status Form -->
                <div class="d-flex justify-content-between align-items-center border-top pt-4">
                    <form action="{{ route('admin.inquiries.update', $inquiry->id) }}" method="POST" class="d-flex align-items-center gap-2">
                        @csrf
                        @method('PUT')
                        <label class="small fw-semibold text-muted text-nowrap">Mark as:</label>
                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="unread" {{ $inquiry->status === 'unread' ? 'selected' : '' }}>Unread</option>
                            <option value="read" {{ $inquiry->status === 'read' ? 'selected' : '' }}>Read</option>
                            <option value="replied" {{ $inquiry->status === 'replied' ? 'selected' : '' }}>Replied</option>
                            <option value="deal_done" {{ $inquiry->status === 'deal_done' ? 'selected' : '' }}>Deal Done</option>
                            <option value="canceled" {{ $inquiry->status === 'canceled' ? 'selected' : '' }}>Canceled</option>
                        </select>
                    </form>
                    
                    <div class="d-flex gap-2">
                        <a href="{{ route('admin.inquiries.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
                        <a href="mailto:{{ $inquiry->email }}?subject=Re: {{ rawurlencode($inquiry->subject ?? 'Your Inquiry') }}" class="btn btn-primary btn-sm">
                            <i class="bi bi-reply me-1"></i> Send Email Reply
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
