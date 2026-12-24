<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">{{ $booking->typeLabel() }} Booking</h5>
        @include('booking::panel.partials.status', ['status' => $booking->rawStatus()])
    </div>
    <div class="card-body">
        <div class="row g-3">
            @foreach($booking->tripDetails() as $label => $value)
                <div class="col-md-6">
                    <small class="text-muted d-block">{{ $label }}</small>
                    <strong>{{ $value }}</strong>
                </div>
            @endforeach
        </div>
        @if(filled($booking->notes()))
            <div class="mt-4 p-3 bg-light rounded">
                <strong>Notes</strong><br>
                <span style="white-space: pre-line;">{{ $booking->notes() }}</span>
            </div>
        @endif
    </div>
</div>
