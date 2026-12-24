@extends('layouts.admin')

@section('title', 'Inquiries')
@section('page-title', 'Manage Customer Inquiries')

@section('content')
<div class="card card-custom">
    <div class="card-header">
        <span>All Inquiries</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Date</th>
                        <th>B2B Vendor</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Subject</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($inquiries as $inquiry)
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
                        <tr class="{{ $inquiry->status === 'unread' ? 'table-warning-subtle' : '' }}">
                            <td class="ps-4 text-muted small">{{ $inquiry->created_at->timezone('Asia/Kolkata')->format('d/m/Y H:i') }}</td>
                            <td>{{ $inquiry->b2bVendor->business_name ?? 'B2C' }}</td>
                            <td class="fw-semibold">{{ $inquiry->name }}</td>
                            <td>{{ $inquiry->email }}</td>
                            <td>{{ $inquiry->phone ?? 'N/A' }}</td>
                            <td>{{ $inquiry->subject ?? 'General Enquiry' }}</td>
                            <td>
                                <span class="badge py-1.5 px-3 rounded-pill {{ $statusBadges[$inquiry->status] ?? 'bg-secondary-subtle text-secondary' }}">
                                    {{ $statusLabels[$inquiry->status] ?? ucfirst(str_replace('_', ' ', $inquiry->status)) }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('admin.inquiries.show', $inquiry->id) }}" class="btn btn-outline-secondary btn-sm rounded-circle" title="Read Inquiry">
                                    <i class="bi bi-envelope-open"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-chat-left-dots fs-1 d-block mb-2"></i>
                                No customer inquiries found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="p-3">
            {{ $inquiries->links() }}
        </div>
    </div>
</div>
@endsection
