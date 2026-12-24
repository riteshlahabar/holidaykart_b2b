<div class="transfer-book-modal-inner container-fluid transfer-book-modal-inner--polished">
    @if($errors->any())
    <div class="alert alert-danger mb-3">
        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
    @endif
    @if(!empty($travelDateError) && !$errors->has('travel_date'))
    <div class="alert alert-warning mb-3 transfer-date-error-banner">{{ $travelDateError }}</div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            @include('frontend.partials.transfer-book-form')
        </div>
        <div class="col-lg-4">
            <div class="booking-summary-card" style="position: sticky; top: 10px;">
                <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
                    <div class="card-header bg-dark text-white p-3">
                        <h5 class="mb-0 text-white"><i class="bi bi-receipt-cutoff me-2"></i>Booking Summary</h5>
                    </div>
                    <div class="card-body p-4 bg-white border">
                        @if(!empty($selectedRoute))
                        <div class="mb-4">
                            <h6 class="text-muted text-uppercase mb-1" style="font-size: 11px; letter-spacing: 1px;">Selected Route</h6>
                            <h5 class="mb-2 text-dark">{{ $selectedRoute->title }}</h5>
                            <span class="badge bg-secondary mb-3"><i class="bi bi-clock me-1"></i>{{ $selectedRoute->durationLabel() }}</span>
                        </div>
                        <div class="d-flex justify-content-between border-bottom pb-2 mb-3">
                            <span class="text-muted">Vehicle Price:</span>
                            <span class="fw-bold text-dark" id="summary-base-price">{{ $selectedRoute?->currencySymbol() ?? '฿' }}0</span>
                        </div>
                        @else
                        <div class="mb-4">
                            <h6 class="text-muted text-uppercase mb-1" style="font-size: 11px; letter-spacing: 1px;">Selected Route</h6>
                            <h5 class="mb-2 text-dark">Custom Route Transfer</h5>
                        </div>
                        <div class="d-flex justify-content-between border-bottom pb-2 mb-3">
                            <span class="text-muted">Vehicle Price:</span>
                            <span class="fw-bold text-dark" id="summary-base-price">{{ $selectedRoute?->currencySymbol() ?? '฿' }}0</span>
                        </div>
                        @endif

                        <div class="mb-3">
                            <h6 class="text-muted text-uppercase mb-2" style="font-size: 11px; letter-spacing: 1px;">Selected Vehicles</h6>
                            <div id="summary-vehicles-list" class="small text-muted">
                                <p class="mb-0">No vehicles selected</p>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-3 border-top mt-4">
                            <h5 class="mb-0 text-dark">Total Price:</h5>
                            <h3 class="mb-0 text-primary fw-bold" id="summary-total-price">{{ $selectedRoute?->currencySymbol() ?? '฿' }}0</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@php
    $routeTaxesJson = isset($routeTaxes)
        ? (is_object($routeTaxes) ? $routeTaxes->values()->all() : $routeTaxes)
        : [];
@endphp
<script>
window.TRANSFER_BOOKING = window.TRANSFER_BOOKING || {};
window.TRANSFER_BOOKING.taxes = @json($routeTaxesJson);
window.TRANSFER_BOOKING.currencyCode = @json($selectedRoute?->currencyCode() ?? 'THB');
window.TRANSFER_BOOKING.currencySymbol = @json($selectedRoute?->currencySymbol() ?? '฿');
</script>
