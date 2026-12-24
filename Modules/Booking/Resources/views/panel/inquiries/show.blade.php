@extends('agent::layouts.panel')

@section('title', 'Inquiry Details')

@section('content')
<a class="btn btn-light mb-3" href="{{ route('agent.inquiries.index') }}">Back to list</a>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">{{ $inquiry->subject ?? 'General Inquiry' }}</h5>
        @include('booking::panel.inquiries.status')
    </div>
    <div class="card-body">
        <div class="row g-3 mb-4">
            <div class="col-md-3"><small class="text-muted d-block">Customer Name</small><strong>{{ $inquiry->name }}</strong></div>
            <div class="col-md-3"><small class="text-muted d-block">Email</small><a href="mailto:{{ $inquiry->email }}">{{ $inquiry->email }}</a></div>
            <div class="col-md-3"><small class="text-muted d-block">Phone Number</small><strong>{{ $inquiry->phone ?? 'N/A' }}</strong></div>
            <div class="col-md-3"><small class="text-muted d-block">Sent on</small><strong>{{ $inquiry->created_at?->copy()->timezone('Asia/Kolkata')->format('d/m/Y H:i') }}</strong></div>
        </div>
        <small class="text-muted d-block mb-2">Message</small>
        <div class="p-3 bg-light rounded" style="white-space: pre-line;">{{ $inquiry->message }}</div>
        @if(filled($inquiry->reply))
            <small class="text-muted d-block mt-4 mb-2">Reply</small>
            <div class="p-3 bg-light rounded" style="white-space: pre-line;">{{ $inquiry->reply }}</div>
        @endif
    </div>
</div>
@endsection
