@extends('agent::layouts.panel')

@section('title', 'Inquiries')

@section('content')
<div class="card">
    <div class="card-header">
        <form method="GET" action="{{ route('agent.inquiries.index') }}" class="row g-3 align-items-end">
            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="direction" value="{{ $direction }}">
            <div class="col-md-5">
                <label class="form-label" for="search">Search</label>
                <input class="form-control" id="search" name="search" maxlength="100" value="{{ request('search') }}" placeholder="Name, email, phone, subject">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="status">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All</option>
                    @foreach($statuses as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button class="btn btn-primary" type="submit">Filter</button>
                <a class="btn btn-outline-secondary" href="{{ route('agent.inquiries.index') }}">Clear</a>
            </div>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-primary">
                    <tr>
                        @include('booking::panel.partials.sort-heading', ['column' => 'created_at', 'label' => 'Date'])
                        @include('booking::panel.partials.sort-heading', ['column' => 'name', 'label' => 'Name'])
                        <th scope="col">Email</th>
                        <th scope="col">Phone</th>
                        @include('booking::panel.partials.sort-heading', ['column' => 'subject', 'label' => 'Subject'])
                        @include('booking::panel.partials.sort-heading', ['column' => 'status', 'label' => 'Status'])
                        <th scope="col" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($inquiries as $inquiry)
                        <tr>
                            <td class="text-nowrap">{{ $inquiry->created_at?->copy()->timezone('Asia/Kolkata')->format('d/m/Y H:i') }}</td>
                            <td class="f-w-600">{{ $inquiry->name }}</td>
                            <td>{{ $inquiry->email }}</td>
                            <td>{{ $inquiry->phone ?? 'N/A' }}</td>
                            <td>{{ $inquiry->subject ?? 'General Enquiry' }}</td>
                            <td>@include('booking::panel.inquiries.status')</td>
                            <td class="text-end"><a class="btn btn-outline-primary btn-xs" href="{{ route('agent.inquiries.show', $inquiry->id) }}" title="View" aria-label="View inquiry from {{ $inquiry->name }}"><i class="fa fa-eye"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">No inquiries found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $inquiries->links() }}</div>
    </div>
</div>
@endsection
