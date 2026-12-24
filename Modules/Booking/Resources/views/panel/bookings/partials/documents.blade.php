@if($booking->documents() !== [])
<div class="card">
    <div class="card-header"><h5 class="mb-0">Customer Documents</h5></div>
    <div class="card-body">
        @foreach($booking->documents() as $field => $label)
            @php $url = route('agent.bookings.document', $booking->routeParameters() + ['document' => $field]); @endphp
            <div class="d-flex justify-content-between align-items-center py-2 {{ $loop->last ? '' : 'border-bottom' }}">
                <span>{{ $label }}</span>
                <span class="text-nowrap">
                    <a class="btn btn-outline-primary btn-xs" href="{{ $url }}" target="_blank" rel="noopener" title="View" aria-label="View {{ $label }}"><i class="fa fa-eye"></i></a>
                    <a class="btn btn-outline-primary btn-xs" href="{{ $url }}" download title="Download" aria-label="Download {{ $label }}"><i class="fa fa-download"></i></a>
                </span>
            </div>
        @endforeach
    </div>
</div>
@endif
