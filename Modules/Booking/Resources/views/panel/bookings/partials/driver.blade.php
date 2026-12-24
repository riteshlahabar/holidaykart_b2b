@php
    $record = $booking->record();
    $fields = [
        'driver_name' => ['Driver Name', 'e.g. John Doe', true],
        'driver_phone' => ['Driver Phone', 'e.g. +66 81 234 5678', false],
        'vehicle_number' => ['Car Number', 'e.g. MH 12 AB 1234', false],
        'vehicle_details' => ['Vehicle Details', 'e.g. Toyota Commuter (White)', false],
        'pickup_address' => ['Pickup Point / Address', 'e.g. Hotel Main Lobby, Gate 3', false],
    ];
@endphp
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Driver &amp; Vehicle Details</h5>
        <span class="badge bg-{{ $record->driver_details_sent ? 'success' : 'warning' }}">{{ $record->driver_details_sent ? 'Sent to customer' : 'Not sent yet' }}</span>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('agent.bookings.driver', $booking->routeParameters()) }}" novalidate>
            @csrf
            @method('PUT')
            <fieldset @disabled($booking->isClosed())>
                <div class="row g-3">
                    @foreach($fields as $field => [$label, $placeholder, $required])
                        <div class="{{ $loop->last ? 'col-12' : 'col-md-6' }}">
                            <label class="form-label" for="{{ $field }}">{{ $label }} @if($required)<span class="text-danger">*</span>@endif</label>
                            <input class="form-control @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}" maxlength="255" value="{{ old($field, $record->{$field}) }}" placeholder="{{ $placeholder }}" @required($required)>
                            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                </div>
                <button class="btn btn-primary mt-3" type="submit">Save Driver Details</button>
            </fieldset>
        </form>
        @if(! $booking->isClosed() && filled($record->driver_name))
            <form class="mt-3 pt-3 border-top" method="POST" action="{{ route('agent.bookings.driver.send', $booking->routeParameters()) }}" onsubmit="return confirm('Send the saved driver details to the customer on WhatsApp?');">
                @csrf
                <button class="btn btn-success" type="submit"><i class="fa-brands fa-whatsapp me-1"></i> Send Driver Details to Customer</button>
                <small class="text-muted d-block mt-2">Sends the saved details to {{ $booking->whatsappPhone() ?: 'the customer' }}.</small>
            </form>
        @endif
    </div>
</div>
