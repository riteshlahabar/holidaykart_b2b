@extends('layouts.admin')
@section('title', 'B2B Vendor')
@section('page-title', 'B2B Vendor: '.$vendor->business_name)

@php
    $pending = $vendor->status === Modules\Vendor\Enums\VendorStatus::Pending;
    $details = [
        'Business name' => $vendor->business_name, 'Contact person' => $vendor->name, 'Mobile' => $vendor->phone,
        'Email' => $vendor->email, 'PAN' => $vendor->pan_number, 'GST number' => $vendor->gst_number,
        'Vendor discount' => (float) $vendor->discount_percent.'%',
        'Address' => $vendor->address, 'Area/Locality' => $vendor->area, 'City/Village' => $vendor->city,
        'Landmark' => $vendor->landmark, 'District' => $vendor->district, 'State' => $vendor->state, 'Pincode' => $vendor->pincode,
        'Joined' => $vendor->created_at->timezone('Asia/Kolkata')->format('d/m/Y H:i'),
        'Approved' => $vendor->approved_at?->timezone('Asia/Kolkata')->format('d/m/Y H:i'),
    ];
@endphp

@section('content')
<div class="card card-custom">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <span class="badge text-bg-{{ $vendor->status->color() }}">{{ $vendor->status->label() }}</span>
            @include('agent::admin.toggle')
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.b2b-vendors.edit', $vendor) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i> Edit</a>
            <a href="{{ route('admin.b2b-vendors.index') }}" class="btn btn-sm btn-light">Back to list</a>
        </div>
    </div>
    <div class="card-body">
        @if ($vendor->rejection_reason)
            <div class="alert alert-danger">Rejected: {{ $vendor->rejection_reason }}</div>
        @endif
        @if ($logoUrl)
            <img src="{{ $logoUrl }}" alt="Vendor logo" class="mb-3" style="max-height: 80px; max-width: 220px;">
        @endif
        <div class="row g-3">
            @foreach ($details as $label => $value)
                <div class="col-md-4"><div class="text-muted small">{{ $label }}</div><div class="fw-semibold text-break">{{ filled($value) ? $value : '-' }}</div></div>
            @endforeach
        </div>
    </div>
</div>

<div class="card card-custom">
    <div class="card-header">Documents</div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light"><tr><th>Document</th><th>File</th><th>Uploaded</th><th></th></tr></thead>
                <tbody>
                    @forelse ($vendor->documents as $document)
                        <tr>
                            <td>{{ $document->type->label() }}</td>
                            <td class="text-break">{{ $document->original_name }}</td>
                            <td>{{ $document->updated_at->timezone('Asia/Kolkata')->format('d/m/Y H:i') }}</td>
                            <td><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.b2b-vendors.document', [$vendor, $document]) }}" target="_blank" rel="noopener"><i class="bi bi-eye"></i> View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">No documents uploaded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@unless ($vendor->isApproved())
<div class="card card-custom">
    <div class="card-header">Decision</div>
    <div class="card-body">
        <form action="{{ route('admin.b2b-vendors.approve', $vendor) }}" method="POST">
            @csrf
            @method('PATCH')
            <input type="hidden" name="reviewed_version" value="{{ $reviewedVersion }}">
            <button class="btn btn-success" type="submit"><i class="bi bi-check-circle"></i> Approve</button>
        </form>
        @if ($pending)
            <form action="{{ route('admin.b2b-vendors.reject', $vendor) }}" method="POST" class="mt-4">
                @csrf
                @method('PATCH')
                <label class="form-label fw-semibold" for="rejection_reason">Reason for rejection <span class="text-danger">*</span></label>
                <textarea name="rejection_reason" id="rejection_reason" rows="3" maxlength="500" class="form-control @error('rejection_reason') is-invalid @enderror" required>{{ old('rejection_reason') }}</textarea>
                @error('rejection_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <button class="btn btn-danger mt-3" type="submit"><i class="bi bi-x-circle"></i> Reject</button>
            </form>
        @endif
    </div>
</div>
@endunless
@endsection

@push('scripts')
<script src="{{ asset('js/first-invalid-field.js') }}"></script>
@endpush
