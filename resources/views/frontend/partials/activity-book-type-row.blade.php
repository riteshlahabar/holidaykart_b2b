@php
    $showSic = $offersBoth || ($isSic && !$isPvt);
    $showPvt = $offersBoth || ($isPvt && !$isSic);
    $showTicket = $package->offersTicketOnlyBooking();
    $optionCount = (int) $showSic + (int) $showPvt + (int) $showTicket;

    $defaultOption = old('activity_option', $offersBoth ? 'sic' : ($isPvt && !$isSic ? 'pvt' : 'sic'));
    if ($defaultOption === 'ticket_only' && !$showTicket) {
        $defaultOption = $showSic ? 'sic' : ($showPvt ? 'pvt' : 'sic');
    }
    if ($defaultOption === 'sic' && !$showSic) {
        $defaultOption = $showPvt ? 'pvt' : 'ticket_only';
    }
    if ($defaultOption === 'pvt' && !$showPvt) {
        $defaultOption = $showSic ? 'sic' : 'ticket_only';
    }

    $defaultBookingType = $defaultOption === 'ticket_only' ? 'ticket_only' : 'full';
    $defaultServiceMode = in_array($defaultOption, ['sic', 'pvt'], true) ? $defaultOption : ($isPvt && !$isSic ? 'pvt' : 'sic');
@endphp

@if($optionCount > 0)
<div class="form-inner mb-3" id="activity-option-panel">
    <label class="search-field-title fw-bold text-dark mb-2">
        <i class="bi bi-sliders me-2 text-primary"></i>Choose Option <span class="text-danger">*</span>
    </label>
    <div class="activity-service-pick-row activity-option-pick-row" id="activity-option-pick">
        @if($showSic)
        <label class="activity-service-pick activity-option-pick {{ $defaultOption === 'sic' ? 'is-active' : '' }}">
            <input type="radio" name="activity_option_radio" value="sic" {{ $defaultOption === 'sic' ? 'checked' : '' }}>
            <span class="activity-service-pick__main">
                <strong>SIC Shared</strong>
                <small>Group coach tour</small>
            </span>
        </label>
        @endif

        @if($showPvt)
        <label class="activity-service-pick activity-option-pick {{ $defaultOption === 'pvt' ? 'is-active' : '' }}">
            <input type="radio" name="activity_option_radio" value="pvt" {{ $defaultOption === 'pvt' ? 'checked' : '' }}>
            <span class="activity-service-pick__main">
                <strong>PVT Private</strong>
                <small>Private vehicle / tour</small>
            </span>
        </label>
        @endif

        @if($showTicket)
        <label class="activity-service-pick activity-option-pick {{ $defaultOption === 'ticket_only' ? 'is-active' : '' }}">
            <input type="radio" name="activity_option_radio" value="ticket_only" {{ $defaultOption === 'ticket_only' ? 'checked' : '' }}>
            <span class="activity-service-pick__main">
                <strong>Entry Ticket Only</strong>
                <small>Date &amp; number of persons</small>
            </span>
        </label>
        @endif
    </div>
    <input type="hidden" name="activity_booking_type" id="activity_booking_type" value="{{ $defaultBookingType }}">
</div>
@else
<input type="hidden" name="activity_booking_type" id="activity_booking_type" value="full">
@endif

@if(!$offersBoth && $isActivity)
<input type="hidden" name="activity_service_mode" value="{{ $isPvt && !$isSic ? 'pvt' : 'sic' }}">
@endif
