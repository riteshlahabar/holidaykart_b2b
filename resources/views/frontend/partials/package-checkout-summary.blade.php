@php
    $booking = $booking ?? null;
    if (! $booking) {
        return;
    }

    $booking->loadMissing('package.tradingCountry');
    $package = $booking->package;
    $meta = is_array($booking->activity_meta) ? $booking->activity_meta : [];
    $persons = max(1, (int) $booking->persons);
    $adults = (int) ($meta['adults'] ?? 0);
    $children = (int) ($meta['children'] ?? 0);
    $infants = (int) ($meta['infants'] ?? 0);
    if ($adults + $children + $infants < 1) {
        $adults = $persons;
    }

    $travelerParts = [];
    if ($adults > 0) {
        $travelerParts[] = $adults.' Adult'.($adults === 1 ? '' : 's');
    }
    if ($children > 0) {
        $travelerParts[] = $children.' Child'.($children === 1 ? '' : 'ren');
    }
    if ($infants > 0) {
        $travelerParts[] = $infants.' Infant'.($infants === 1 ? '' : 's');
    }
    $travelersLabel = $travelerParts ? implode(', ', $travelerParts) : $persons.' Person(s)';

    $subtotal = (float) ($booking->subtotal_amount ?? 0);
    $total = (float) ($booking->total_amount ?? 0);
    $unitPrice = (float) ($meta['unit_price'] ?? 0);
    if ($unitPrice <= 0 && $subtotal > 0) {
        $unitPrice = round($subtotal / $persons, 2);
    }
    if ($unitPrice <= 0 && $package) {
        $unitPrice = $package->customerDisplayPrice();
    }
    if ($subtotal <= 0 && $unitPrice > 0) {
        $subtotal = $unitPrice * $persons;
    }
    if ($total <= 0) {
        $total = $subtotal + (float) ($booking->tax_amount ?? 0);
    }

    $taxLines = is_array($booking->tax_breakdown) ? $booking->tax_breakdown : [];
    $travelDate = $booking->travel_date
        ? $booking->travel_date->format('d/m/Y')
        : '—';
    $priceOpts = $package
        ? ['package' => $package]
        : ['currencyCode' => strtoupper((string) ($booking->display_currency_code ?: 'INR'))];
@endphp

<div class="gyg-sidebar-summary-box text-start mb-0">
    <h5 class="fw-bold"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Booking Summary</h5>
    <div class="summary-details">
        <div class="d-flex justify-content-between">
            <span class="text-muted">Booking ID:</span>
            <span class="text-dark text-end"><strong class="text-primary">#{{ $booking->booking_id }}</strong></span>
        </div>
        <div class="d-flex justify-content-between">
            <span class="text-muted">Package:</span>
            <span class="text-dark text-end">{{ $package ? \Illuminate\Support\Str::limit($package->title, 40) : 'N/A' }}</span>
        </div>
        @if($package?->duration)
        <div class="d-flex justify-content-between">
            <span class="text-muted">Duration:</span>
            <span class="text-dark">{{ $package->duration }}</span>
        </div>
        @endif
        @if(($meta['booking_type'] ?? 'full') === 'ticket_only')
        <div class="d-flex justify-content-between">
            <span class="text-muted">Booking:</span>
            <span class="text-dark">Entry Ticket Only</span>
        </div>
        @elseif(!empty($meta['selected_service_mode']))
        <div class="d-flex justify-content-between">
            <span class="text-muted">Service:</span>
            <span class="text-dark">{{ strtoupper($meta['selected_service_mode']) === 'PVT' ? 'PVT Private' : 'SIC Shared' }}</span>
        </div>
        @endif
        @if(!empty($meta['route_title']))
        <div class="d-flex justify-content-between">
            <span class="text-muted">Route:</span>
            <span class="text-dark text-end">{{ $meta['route_title'] }}</span>
        </div>
        @endif
        @if(!empty($meta['vehicle_mix_label']) || !empty($meta['vehicle_name']))
        <div class="d-flex justify-content-between">
            <span class="text-muted">Vehicle:</span>
            <span class="text-dark text-end">{{ $meta['vehicle_mix_label'] ?? $meta['vehicle_name'] }}</span>
        </div>
        @endif
        <div class="d-flex justify-content-between">
            <span class="text-muted">Travelers:</span>
            <span class="text-dark">{{ $travelersLabel }}</span>
        </div>
        <div class="d-flex justify-content-between">
            <span class="text-muted">Travel Date:</span>
            <span class="text-dark">{{ $travelDate }}</span>
        </div>
        @if($unitPrice > 0)
        <div class="d-flex justify-content-between">
            <span class="text-muted">Per person:</span>
            @include('frontend.partials.hk-price', $priceOpts + ['amount' => $unitPrice, 'class' => 'text-dark', 'decimals' => 2])
        </div>
        @endif
        @if($subtotal > 0 && count($taxLines) > 0)
        <div class="d-flex justify-content-between">
            <span class="text-muted">Subtotal (excl. tax):</span>
            @include('frontend.partials.hk-price', $priceOpts + ['amount' => $subtotal, 'class' => 'text-dark'])
        </div>
        @endif
        @foreach($taxLines as $taxLine)
        <div class="d-flex justify-content-between">
            <span class="text-muted">{{ $taxLine['name'] ?? 'Tax' }} ({{ rtrim(rtrim(number_format((float) ($taxLine['percentage'] ?? 0), 2), '0'), '.') }}%):</span>
            @include('frontend.partials.hk-price', $priceOpts + ['amount' => (float) ($taxLine['amount'] ?? 0), 'class' => 'text-dark', 'decimals' => 2])
        </div>
        @endforeach
    </div>
    <div class="d-flex justify-content-between align-items-center pkg-summary-total-row">
        <span class="fw-bold pkg-summary-total-label">Total Price:</span>
        @include('frontend.partials.hk-price', $priceOpts + ['amount' => $total, 'class' => 'fw-bold pkg-summary-total-val'])
    </div>
</div>
