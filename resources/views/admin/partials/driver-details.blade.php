{{-- $booking: package or transfer booking --}}
<div class="card card-custom mb-4">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-car-front me-1"></i> Driver &amp; Vehicle Details</span>
        @if($booking->driver_details_sent)
            <span class="badge bg-success-subtle text-success"><i class="bi bi-send-check me-1"></i>Sent to customer</span>
        @else
            <span class="badge bg-warning-subtle text-warning"><i class="bi bi-clock-history me-1"></i>Not sent yet</span>
        @endif
    </div>
    <div class="card-body">
        @foreach([
            'Driver Name' => $booking->driver_name,
            'Driver Phone' => $booking->driver_phone,
            'Vehicle Number' => $booking->vehicle_number,
            'Vehicle Details' => $booking->vehicle_details,
            'Pickup Point / Address' => $booking->pickup_address,
        ] as $label => $value)
        <div class="d-flex justify-content-between gap-3 py-2 {{ $loop->last ? '' : 'border-bottom' }}">
            <span class="text-muted small">{{ $label }}</span>
            <strong class="text-end">{{ $value ?: '—' }}</strong>
        </div>
        @endforeach
    </div>
</div>
