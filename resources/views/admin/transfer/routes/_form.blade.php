@php $route = $route ?? null; @endphp
<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label small fw-semibold">Route / Path Title <span class="text-danger">*</span></label>
        <input type="text" class="form-control" name="title" value="{{ old('title', $route?->title) }}" placeholder="e.g. Pattaya hotel to Bangkok Hotel transfer" required>
        <p class="small text-muted mb-0">Shown on the transfer listing page.</p>
    </div>
    <div class="col-md-4">
        <label class="form-label small fw-semibold">Duration</label>
        <input type="text" class="form-control" name="duration" value="{{ old('duration', $route?->duration) }}" placeholder="e.g. 3 HOURS">
    </div>
    <!-- Route-level pricing hidden — prices are set per vehicle below -->
    <input type="hidden" name="base_price" value="{{ old('base_price', $route?->base_price ?? 0) }}">
    <input type="hidden" name="admin_commission" value="{{ old('admin_commission', $route?->admin_commission ?? 0) }}">
    <input type="hidden" name="discount" value="{{ old('discount', $route?->discount ?? 0) }}">
    <div class="col-md-4">
        <label class="form-label small fw-semibold">Trading Country <span class="text-danger">*</span></label>
        <select class="form-select @error('trading_country_id') is-invalid @enderror"
                name="trading_country_id" id="trading_country_id" required>
            <option value="">— Select Country —</option>
            @foreach($tradingCountries as $country)
                <option value="{{ $country->id }}"
                        data-code="{{ $country->currency_code }}"
                        data-symbol="{{ $country->currency_symbol }}"
                        {{ (int) old('trading_country_id', $route?->trading_country_id) === $country->id ? 'selected' : '' }}>
                    {{ $country->name }} ({{ $country->currency_symbol }})
                </option>
            @endforeach
        </select>
        @error('trading_country_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text"><a href="{{ route('admin.trading-countries.index') }}" target="_blank">Manage countries & currencies</a></div>
    </div>
    <div class="col-md-4">
        <label class="form-label small fw-semibold">Category <span class="text-danger">*</span></label>
        <select class="form-select" name="category" required>
            <option value="arrival" {{ old('category', $route?->category) === 'arrival' ? 'selected' : '' }}>Arrival</option>
            <option value="departure" {{ old('category', $route?->category) === 'departure' ? 'selected' : '' }}>Departure</option>
            <option value="intercity" {{ old('category', $route?->category) === 'intercity' ? 'selected' : '' }}>Intercity</option>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label small fw-semibold">Sort Order</label>
        <input type="number" class="form-control" name="sort_order" min="0" value="{{ old('sort_order', $route?->sort_order ?? 0) }}">
    </div>
    <div class="col-md-4 d-flex align-items-end">
        <div class="form-check mb-2">
            <input type="hidden" name="is_active" value="0">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="route_active" {{ old('is_active', $route?->is_active ?? true) ? 'checked' : '' }}>
            <label class="form-check-label small" for="route_active">Show on website</label>
        </div>
    </div>
    <div class="col-12">
        <label class="form-label small fw-semibold">Card Image</label>
        <div class="input-group">
            <input type="text" class="form-control" name="image" id="route_image_input" value="{{ old('image', $route?->image) }}" placeholder="assets/img/home1/tour-package-img1.jpg">
            <button type="button" class="btn btn-secondary btn-sm" onclick="openMediaPicker('route_image_input', 'route_image_preview')">Browse</button>
        </div>
        <img id="route_image_preview" src="{{ $route?->image ? asset($route->image) : '' }}" class="img-thumbnail mt-2 {{ $route?->image ? '' : 'd-none' }}" style="max-height: 80px;">
    </div>
    <div class="col-md-6">
        <label class="form-label small fw-semibold">Pickup Spot (pre-fill booking form)</label>
        <select class="form-select" name="pickup_spot_id">
            <option value="">— None —</option>
            @foreach($spots as $spot)
            <option value="{{ $spot->id }}" {{ (int) old('pickup_spot_id', $route?->pickup_spot_id) === $spot->id ? 'selected' : '' }}>{{ $spot->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label small fw-semibold">Drop-off Spot (pre-fill booking form)</label>
        <select class="form-select" name="dropoff_spot_id">
            <option value="">— None —</option>
            @foreach($spots as $spot)
            <option value="{{ $spot->id }}" {{ (int) old('dropoff_spot_id', $route?->dropoff_spot_id) === $spot->id ? 'selected' : '' }}>{{ $spot->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label small fw-semibold">Pickup Label (display fallback)</label>
        <input type="text" class="form-control" name="pickup_label" value="{{ old('pickup_label', $route?->pickup_label) }}" placeholder="Pattaya Hotel">
    </div>
    <div class="col-md-6">
        <label class="form-label small fw-semibold">Drop-off Label (display fallback)</label>
        <input type="text" class="form-control" name="dropoff_label" value="{{ old('dropoff_label', $route?->dropoff_label) }}" placeholder="Bangkok Hotel">
    </div>
    <div class="col-12">
        <label class="form-label small fw-semibold">Description (optional)</label>
        <textarea class="form-control" name="description" rows="2">{{ old('description', $route?->description) }}</textarea>
    </div>

    {{-- Vehicles allowed section --}}
    <div class="col-12 mt-4 pt-3 border-top">
        <label class="form-label small fw-semibold mb-1">Vehicles Allowed on This Route</label>
        <p class="small text-muted mb-3">Select which vehicles are available for this route. If none are selected, all active vehicles will be shown by default.</p>
        <div class="row g-3">
            @php
                $allowedIds = is_array($route?->allowed_vehicle_ids) ? $route->allowed_vehicle_ids : [];
                $vehicleBreakdowns = [];
                foreach ($vehicles as $v) {
                    $vehicleBreakdowns[$v->id] = $route ? $route->vehicleBreakdownFor($v->id) : ['base_price' => 0, 'admin_commission' => 0, 'discount' => 0];
                }
            @endphp
            @foreach($vehicles as $vehicle)
            @php
                $vb = $vehicleBreakdowns[$vehicle->id];
            @endphp
            <div class="col-md-4 col-sm-6">
                <div class="card border p-3 h-100 d-flex flex-column justify-content-between gap-3">
                    <div class="form-check flex-row align-items-center gap-2 d-flex mb-0" style="cursor: pointer;">
                        <input class="form-check-input ms-0 mt-0" type="checkbox" name="allowed_vehicle_ids[]" value="{{ $vehicle->id }}" id="vehicle_allowed_{{ $vehicle->id }}"
                            {{ in_array($vehicle->id, $allowedIds) ? 'checked' : '' }}>
                        <label class="form-check-label w-100 style-none ms-1 cursor-pointer" for="vehicle_allowed_{{ $vehicle->id }}">
                            <div class="fw-semibold text-dark">{{ $vehicle->name }}</div>
                            <div class="small text-muted">{{ $vehicle->typeLabel() }} · {{ $vehicle->capacity }} pax</div>
                        </label>
                    </div>
                    <div>
                        <div class="row g-2">
                            <div class="col-4">
                                <label class="form-label small mb-1">Base Price (<span class="js-transfer-currency-symbol">฿</span>)</label>
                                <input type="number" step="0.01" min="0" class="form-control form-control-sm vehicle-price-input"
                                       data-vehicle-id="{{ $vehicle->id }}"
                                       name="vehicle_base_price[{{ $vehicle->id }}]"
                                       value="{{ old('vehicle_base_price.' . $vehicle->id, $vb['base_price'] ?: '') }}">
                            </div>
                            <div class="col-4">
                                <label class="form-label small mb-1">Commission (<span class="js-transfer-currency-symbol">฿</span>)</label>
                                <input type="number" step="0.01" min="0" class="form-control form-control-sm vehicle-price-input"
                                       data-vehicle-id="{{ $vehicle->id }}"
                                       name="vehicle_admin_commission[{{ $vehicle->id }}]"
                                       value="{{ old('vehicle_admin_commission.' . $vehicle->id, $vb['admin_commission'] ?: '') }}">
                            </div>
                            <div class="col-4">
                                <label class="form-label small mb-1">Discount (<span class="js-transfer-currency-symbol">฿</span>)</label>
                                <input type="number" step="0.01" min="0" class="form-control form-control-sm vehicle-price-input"
                                       data-vehicle-id="{{ $vehicle->id }}"
                                       name="vehicle_discount[{{ $vehicle->id }}]"
                                       value="{{ old('vehicle_discount.' . $vehicle->id, $vb['discount'] ?: '') }}">
                            </div>
                        </div>
                        <div class="small text-muted mt-2" style="font-size: 12px;">
                            Sale Price: <strong class="text-success"><span class="js-transfer-currency-symbol">฿</span><span id="vehicle_sale_price_{{ $vehicle->id }}">0.00</span></strong>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- Gallery section --}}
    <div class="col-12 mt-4 pt-3 border-top">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <label class="form-label mb-0 fw-semibold">Route Gallery Images (for GetYourGuide-style top grid)</label>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="addRouteGalleryImgBtn">
                <i class="bi bi-plus-circle me-1"></i> Add Gallery Image
            </button>
        </div>
        
        <input type="hidden" name="gallery" id="gallery_json" value="{{ old('gallery', isset($route) ? json_encode($route->gallery_images ?? []) : '[]') }}">
        
        <div id="routeGalleryContainer">
            @php
                $gallery = is_array($route?->gallery_images) ? $route->gallery_images : [];
                $galleryCounter = 0;
            @endphp
            @foreach($gallery as $img)
                @php $galleryCounter++; @endphp
                <div class="gallery-row-item mb-3" id="route_gallery_row_{{ $galleryCounter }}">
                    <div class="input-group mb-2">
                        <input type="text" class="form-control route-gallery-item" id="route_gallery_input_{{ $galleryCounter }}" value="{{ $img }}" placeholder="assets/img/gallery/pic.jpg">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="openMediaPicker('route_gallery_input_{{ $galleryCounter }}', 'route_gallery_preview_{{ $galleryCounter }}')">Browse</button>
                        <button type="button" class="btn btn-danger btn-sm" onclick="removeGalleryRow({{ $galleryCounter }})"><i class="bi bi-trash"></i></button>
                    </div>
                    <img id="route_gallery_preview_{{ $galleryCounter }}" src="{{ asset($img) }}" class="img-thumbnail" style="max-height: 80px;">
                </div>
            @endforeach
        </div>
    </div>
</div>

@include('admin.partials.tax-selector', ['item' => $route ?? null, 'itemLabel' => 'transfer route'])

@push('scripts')
<script>
    $(document).ready(function() {
        let routeGalleryCount = {{ $galleryCounter ?? 0 }};

        function selectedCurrencySymbol() {
            return $('#trading_country_id').find(':selected').data('symbol') || '฿';
        }

        function updateCurrencySymbols() {
            $('.js-transfer-currency-symbol').text(selectedCurrencySymbol());
            $('.vehicle-price-input').each(function () {
                updateVehiclePricePreview($(this).data('vehicle-id'));
            });
        }

        // Per-vehicle price calculation preview
        function updateVehiclePricePreview(vehicleId) {
            const base = parseFloat($(`input[name="vehicle_base_price[${vehicleId}]"]`).val()) || 0;
            const commission = parseFloat($(`input[name="vehicle_admin_commission[${vehicleId}]"]`).val()) || 0;
            const discount = parseFloat($(`input[name="vehicle_discount[${vehicleId}]"]`).val()) || 0;
            const sale = Math.max(0, base + commission - discount);
            $(`#vehicle_sale_price_${vehicleId}`).text(sale.toFixed(2));
        }

        $('#trading_country_id').on('change', updateCurrencySymbols);
        $('.vehicle-price-input').on('input', function () {
            updateVehiclePricePreview($(this).data('vehicle-id'));
        });
        updateCurrencySymbols();

        $('#addRouteGalleryImgBtn').click(function() {
            routeGalleryCount++;
            const inputId = `route_gallery_input_${routeGalleryCount}`;
            const previewId = `route_gallery_preview_${routeGalleryCount}`;
            const rowId = `route_gallery_row_${routeGalleryCount}`;
            const item = `
                <div class="gallery-row-item mb-3" id="${rowId}">
                    <div class="input-group mb-2">
                        <input type="text" class="form-control route-gallery-item" id="${inputId}" placeholder="assets/img/gallery/pic.jpg">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="openMediaPicker('${inputId}', '${previewId}')">Browse</button>
                        <button type="button" class="btn btn-danger btn-sm" onclick="removeGalleryRow(${routeGalleryCount})"><i class="bi bi-trash"></i></button>
                    </div>
                    <img id="${previewId}" src="" class="img-thumbnail d-none" style="max-height: 80px;">
                </div>
            `;
            $('#routeGalleryContainer').append(item);
        });

        // Intercept form submit to serialize gallery JSON
        $('form').on('submit', function() {
            const gallery = [];
            $('.route-gallery-item').each(function() {
                const val = $(this).val().trim();
                if (val) gallery.push(val);
            });
            $('#gallery_json').val(JSON.stringify(gallery));
        });
    });

    function removeGalleryRow(id) {
        $(`#route_gallery_row_${id}`).remove();
    }
</script>
@endpush
