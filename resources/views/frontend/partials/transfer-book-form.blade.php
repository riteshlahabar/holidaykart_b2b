@php
    $hasTransportOptions = !empty($transportTypes);
    $minTravelDate = $minTravelDate ?? \App\Support\TransferBookingRules::minTravelDateString();
    $travelDateClosedMessage = \App\Support\TransferBookingRules::dateClosedMessage();
    $minTravelDateLabel = \Carbon\Carbon::parse($minTravelDate)->format('d/m/Y');
    $transferAdvanceRestriction = $transferAdvanceRestriction ?? \App\Support\TransferBookingRules::advanceRestrictionEnabled();
    if (!empty($travelDate) && $transferAdvanceRestriction && !\App\Support\TransferBookingRules::isAllowedDate($travelDate)) {
        $travelDate = null;
    }
    $contactPhone = \App\Models\Setting::get('contact_phone', '+916289684135');
    $transferWhatsappUrl = 'https://wa.me/' . preg_replace('/[^0-9]/', '', $contactPhone);
    $waText = 'Hi, I need a last minute transfer booking. Can you help?';
    if (!empty($selectedRoute)) {
        $waText = 'Hi, I need a booking for: ' . $selectedRoute->title;
    }
    $transferWhatsappUrl .= '?text=' . urlencode($waText);

    $groupedVehicles = $vehiclesList->groupBy('vehicle_type');
    $vehicleTypesMap = \App\Models\TransferVehicle::types();
@endphp

@if($hasTransportOptions)
<script id="transfer-transport-types" type="application/json">@json($transportTypes)</script>
@endif

<div class="transfer-capacity-bar mb-3 d-none" id="transfer-capacity-bar">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="small text-muted" id="transfer-capacity-label">Passengers: 1 · Seats selected: 0</span>
        <span class="capacity-status small fw-semibold" id="transfer-capacity-status"></span>
    </div>
    <p class="small text-muted mb-0 mt-1">Need more seats? Add multiple vehicle types (e.g. 1 van + 1 sedan for 15 guests).</p>
</div>

{{-- Left-side option cards list --}}
<div class="car-options-section mb-4">
    <h4 class="mb-4 font-poppins fw-bold text-dark">{{ App\Models\Setting::get('transfer_options_title', 'Choose from available options') }}</h4>

    @error('vehicles')
    <div class="alert alert-danger is-invalid" tabindex="-1">{{ $message }}</div>
    @enderror

    @if($vehiclesList->isEmpty())
    <div class="alert alert-warning">No vehicle types configured. Please contact us to complete your booking.</div>
    @else
        @php $cardIndex = 0; @endphp
        @foreach($vehiclesList as $vehicle)
            @php
                $typeLabel = $vehicleTypesMap[$vehicle->vehicle_type] ?? ucfirst($vehicle->vehicle_type);
                $cardIndex++;
                $isLuxury = (bool) $vehicle->is_luxury;
                $startExpanded = $cardIndex === 1 && !$isLuxury;

                // Fallback vehicle images based on type if not explicitly set in database
                $vehicleImg = $vehicle->image;
                if (empty($vehicleImg)) {
                    if ($vehicle->vehicle_type === 'sedan') {
                        $vehicleImg = App\Models\Setting::get('transfer_fallback_image_sedan', 'assets/img/transfer/car_gallery_1.png');
                    } elseif ($vehicle->vehicle_type === 'muv') {
                        $vehicleImg = App\Models\Setting::get('transfer_fallback_image_muv', 'assets/img/transfer/car_gallery_2.png');
                    } elseif ($vehicle->vehicle_type === 'van') {
                        $vehicleImg = App\Models\Setting::get('transfer_fallback_image_van', 'assets/img/transfer/car_gallery_3.png');
                    } else {
                        $vehicleImg = App\Models\Setting::get('transfer_fallback_image_default', 'assets/img/transfer/car_gallery_1.png');
                    }
                }
            @endphp
            <div class="gyg-option-card js-car-card {{ $startExpanded ? '' : 'is-collapsed' }}" 
                 data-vehicle-type="{{ $vehicle->vehicle_type }}" 
                 data-capacity="{{ $vehicle->capacity }}" 
                 data-price="{{ $vehicle->price }}"
                 data-id="{{ $vehicle->id }}"
                 data-is-luxury="{{ $vehicle->is_luxury ? '1' : '0' }}">
                
                {{-- Header --}}
                <div class="gyg-option-header js-gyg-toggle">
                    <h5 class="gyg-option-title">
                        {{ $typeLabel }} Transfer - {{ $vehicle->name }}
                        @if($vehicle->is_luxury)
                            <span class="badge bg-warning text-dark ms-1" style="font-size: 10px; vertical-align: middle;">Luxury</span>
                        @endif
                        <span class="gyg-qty-label text-primary small d-none" style="font-weight: 600; margin-left: 8px;"></span>
                    </h5>
                    <i class="bi bi-chevron-up gyg-option-arrow"></i>
                </div>

                {{-- Body --}}
                <div class="gyg-option-body">
                    <div class="row gyg-option-content-row">
                        @php
                            $lines = array_filter(array_map('trim', explode("\n", str_replace("\r", "", $vehicle->description))));
                            $descText = 'Private transfer with professional driver. High quality vehicles clean and fully insured to ensure a safe and comfortable ride.';
                            $specs = [];
                            if (!empty($lines)) {
                                if (count($lines) === 1) {
                                    $descText = $lines[0];
                                } else {
                                    $descText = array_shift($lines);
                                    $specs = $lines;
                                }
                            }
                        @endphp
                        <div class="col-md-7 gyg-option-content-left">
                            <p class="gyg-option-desc">{{ $descText }}</p>
                            
                            <div class="gyg-option-specs">
                                <div class="gyg-spec-item">
                                    <i class="bi bi-people-fill"></i>
                                    <span>Up to {{ $vehicle->capacity }} passengers</span>
                                </div>
                                <div class="gyg-spec-item">
                                    <i class="bi bi-briefcase-fill"></i>
                                    <span>{{ $vehicle->luggage_capacity ?? 2 }} luggage bags</span>
                                </div>
                                @if(!empty($specs))
                                    @foreach($specs as $line)
                                        @php
                                            // Strip common bullet characters if present
                                            $cleanLine = ltrim($line, "-*• ");
                                            $specIcon = 'bi-patch-check-fill';
                                            $lineLower = strtolower($cleanLine);
                                            if (str_contains($lineLower, 'air') || str_contains($lineLower, 'ac')) {
                                                $specIcon = 'bi-wind';
                                            } elseif (str_contains($lineLower, 'driver') || str_contains($lineLower, 'operator') || str_contains($lineLower, 'speak')) {
                                                $specIcon = 'bi-translate';
                                            } elseif (str_contains($lineLower, 'meet') || str_contains($lineLower, 'greet')) {
                                                $specIcon = 'bi-patch-check-fill';
                                            } elseif (str_contains($lineLower, 'wifi') || str_contains($lineLower, 'internet') || str_contains($lineLower, 'wi-fi')) {
                                                $specIcon = 'bi-wifi';
                                            } elseif (str_contains($lineLower, 'water') || str_contains($lineLower, 'drink') || str_contains($lineLower, 'bottle')) {
                                                $specIcon = 'bi-cup-hot-fill';
                                            } elseif (str_contains($lineLower, 'insurance') || str_contains($lineLower, 'insured') || str_contains($lineLower, 'insure')) {
                                                $specIcon = 'bi-shield-fill-check';
                                            }
                                        @endphp
                                        <div class="gyg-spec-item">
                                            <i class="bi {{ $specIcon }}"></i>
                                            <span>{{ $cleanLine }}</span>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="gyg-spec-item">
                                        <i class="bi bi-patch-check-fill"></i>
                                        <span>Meet &amp; Greet service included</span>
                                    </div>
                                    <div class="gyg-spec-item">
                                        <i class="bi bi-wind"></i>
                                        <span>Fully Air-Conditioned Vehicle</span>
                                    </div>
                                    <div class="gyg-spec-item">
                                        <i class="bi bi-translate"></i>
                                        <span>Driver: English speaking operator</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-5 gyg-option-content-right">
                            <div class="gyg-option-car-gallery">
                                <a href="{{ asset($vehicleImg) }}" data-fancybox="car-gallery-{{ $vehicle->id }}">
                                    <img src="{{ asset($vehicleImg) }}" alt="{{ $vehicle->name }}" class="gyg-car-main-img img-fluid rounded-3">
                                </a>
                            </div>
                        </div>
                    </div>

                    {{-- Starting Time Picker --}}
                    <div class="gyg-time-picker-wrap d-none">
                        <label class="gyg-time-label">{{ App\Models\Setting::get('transfer_time_label', 'Select a starting time') }}</label>
                        <div class="gyg-time-date-sub" id="gyg-date-sub-display-{{ $vehicle->id }}">Wednesday, June 3, 2026</div>
                        <input type="time" name="pickup_time" class="gyg-time-input js-gyg-time-field form-control" style="width: 140px; display: inline-block;" value="00:00">
                    </div>

                    <div class="gyg-cancellation-row">
                        <div class="gyg-cancel-item">
                            <i class="bi bi-check-lg"></i>
                            <span>{{ $vehicle->cancel_policy_1 ?: App\Models\Setting::get('transfer_cancel_policy_1', 'Free cancellation up to 24 hours in advance for a full refund') }}</span>
                        </div>
                        <div class="gyg-cancel-item">
                            <i class="bi bi-check-lg"></i>
                            <span>{{ $vehicle->cancel_policy_2 ?: App\Models\Setting::get('transfer_cancel_policy_2', 'Reserve now & pay later to keep your travel plans flexible') }}</span>
                        </div>
                    </div>

                    {{-- Footer --}}
                    <div class="gyg-option-footer d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div class="gyg-price-wrap">
                            <div class="gyg-price-num-row">
                                @include('frontend.partials.hk-price', [
                                    'amount' => $vehicle->price,
                                    'currencyCode' => $selectedRoute?->currencyCode() ?? 'THB',
                                    'symbol' => $selectedRoute?->currencySymbol() ?? '฿',
                                    'class' => 'gyg-price-active',
                                ])
                            </div>
                        </div>

                        {{-- Manual Vehicle Quantity Selector --}}
                        <div class="gyg-vehicle-qty-selector d-flex align-items-center gap-2">
                            <span class="text-muted small fw-semibold me-1">Vehicles:</span>
                            <button type="button" class="gyg-qty-btn js-gyg-qty-minus" data-id="{{ $vehicle->id }}" aria-label="Decrease vehicle quantity">−</button>
                            <span class="gyg-qty-value js-gyg-qty-val" id="gyg-vehicle-qty-val-{{ $vehicle->id }}">1</span>
                            <button type="button" class="gyg-qty-btn js-gyg-qty-plus" data-id="{{ $vehicle->id }}" aria-label="Increase vehicle quantity">+</button>
                        </div>

                        <div class="gyg-actions-wrap">
                            <button type="button" class="gyg-btn-continue js-gyg-continue-btn" data-type="{{ $vehicle->vehicle_type }}">Continue</button>
                            <button type="button" class="gyg-btn-add-to-cart js-gyg-add-to-cart-btn" data-type="{{ $vehicle->vehicle_type }}">Add to Cart</button>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    @endif
</div>


