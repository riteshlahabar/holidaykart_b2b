@php
    $currencyMap = $tradingCountries->mapWithKeys(fn($c) => [$c->id => $c->currency_symbol]);
@endphp

<style>
    .activity-mode-card {
        border: 2px solid #e8eef5;
        border-radius: 14px;
        padding: 1.25rem;
        cursor: pointer;
        transition: all 0.2s ease;
        height: 100%;
        background: #fff;
    }
    .activity-mode-card:hover { border-color: #5b9bd5; box-shadow: 0 8px 24px rgba(1,47,99,0.08); }
    .activity-mode-card.active {
        border-color: #012f63;
        background: linear-gradient(135deg, #f8fbff 0%, #eef4fb 100%);
    }
    .activity-mode-card .mode-icon {
        width: 48px; height: 48px; border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.4rem; margin-bottom: 0.75rem;
    }
    .sic-panel .mode-icon { background: #e8f4fd; color: #012f63; }
    .pvt-panel .mode-icon { background: #fff3e0; color: #e65100; }
    .route-card {
        border: 1px solid #dee2e6;
        border-radius: 12px;
        padding: 1.25rem;
        margin-bottom: 1rem;
        background: #fafbfc;
        position: relative;
    }
    .route-card .route-badge {
        position: absolute; top: 12px; right: 12px;
        font-size: 11px; font-weight: 600; letter-spacing: 0.5px;
    }
    .spot-addon-row {
        display: grid;
        grid-template-columns: 1fr 120px 120px 36px;
        gap: 8px;
        align-items: end;
    }
    @media (max-width: 767.98px) {
        .spot-addon-row {
            grid-template-columns: 1fr 1fr;
        }
        .spot-addon-row .remove-spot {
            grid-column: 1 / -1;
            justify-self: end;
        }
    }
    .spot-addon-block {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 10px;
        margin-bottom: 10px;
        background: #fff;
    }
    .spot-addon-image-row {
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px dashed #e8eef5;
    }
    .spot-image-preview {
        width: 72px;
        height: 72px;
        object-fit: cover;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        flex-shrink: 0;
        background: #f1f5f9;
    }
    .spots-zone {
        background: #fff;
        border: 1px dashed #c5d3e8;
        border-radius: 10px;
        padding: 12px;
        margin-top: 12px;
    }
    .spots-zone-title {
        font-size: 12px; font-weight: 600; color: #012f63;
        text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 10px;
    }
    .currency-tag {
        display: inline-block;
        background: #012f63;
        color: #fff;
        font-size: 11px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 6px;
        margin-left: 6px;
        vertical-align: middle;
    }
    .price-field-wrap label .currency-tag { background: #5b9bd5; }
    .section-pill {
        display: inline-flex; align-items: center; gap: 6px;
        background: #eef4fb; color: #012f63;
        font-size: 12px; font-weight: 600;
        padding: 4px 12px; border-radius: 20px; margin-bottom: 12px;
    }
    .route-pvt-pricing {
        background: #fff8f0;
        border: 1px solid #ffe0b2;
        border-radius: 10px;
        padding: 12px;
        margin-top: 10px;
    }
    .route-pvt-pricing__head {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #e65100;
        margin-bottom: 10px;
    }
    .route-sale-box {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 8px 10px;
        font-size: 12px;
    }
    .activity-mode-card .mode-check {
        position: absolute;
        top: 12px;
        right: 12px;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        border: 2px solid #cbd5e1;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        color: transparent;
        background: #fff;
    }
    .activity-mode-card { position: relative; }
    .activity-mode-card.active .mode-check {
        border-color: #012f63;
        background: #012f63;
        color: #fff;
    }
</style>

<input type="hidden" name="sic_routes" id="sic_routes_json" value="[]">
<input type="hidden" name="pvt_routes" id="pvt_routes_json" value="[]">
<input type="hidden" name="itinerary" id="itinerary_json" value="[]">
<input type="hidden" name="inclusions" id="inclusions_json" value="[]">
<input type="hidden" name="exclusions" id="exclusions_json" value="[]">
<input type="hidden" name="gallery" id="gallery_json" value="{{ old('gallery', isset($activity) && is_array($activity->gallery_images) ? json_encode($activity->gallery_images) : '[]') }}">

{{-- Basic Info --}}
<div class="card card-custom mb-4">
    <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-compass text-primary"></i>
        <span>Activity Details</span>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-8 mb-3">
                <label class="form-label small fw-semibold">Activity Title <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('title') is-invalid @enderror" name="title" value="{{ old('title', $activity->title ?? '') }}" placeholder="e.g. Phi Phi Island Day Tour" required>
                @error('title')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label small fw-semibold">Duration <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="duration" value="{{ old('duration', $activity->duration ?? '') }}" placeholder="e.g. Full Day (8 hrs)" required>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label small fw-semibold">Trading Country <span class="text-danger">*</span></label>
                <select class="form-select @error('trading_country_id') is-invalid @enderror" name="trading_country_id" id="trading_country_id" required>
                    <option value="">— Select Country —</option>
                    @foreach($tradingCountries as $tc)
                        <option value="{{ $tc->id }}" data-symbol="{{ $tc->currency_symbol }}" {{ old('trading_country_id', $activity->trading_country_id ?? '') == $tc->id ? 'selected' : '' }}>
                            {{ $tc->name }} ({{ $tc->currency_symbol }})
                        </option>
                    @endforeach
                </select>
                @error('trading_country_id')<div class="text-danger small">{{ $message }}</div>@enderror
                <div class="form-text"><a href="{{ route('admin.trading-countries.index') }}" target="_blank">Manage countries & currencies</a></div>
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label small fw-semibold">Location / City <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="location" id="location_input" value="{{ old('location', $activity->location ?? '') }}" required>
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label small fw-semibold">SEO Slug</label>
                <input type="text" class="form-control" name="slug" value="{{ old('slug', $activity->slug ?? '') }}" placeholder="auto-generated if empty">
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Overview</label>
            <textarea class="form-control" name="overview" rows="4" placeholder="Describe the experience...">{{ old('overview', $activity->description ?? '') }}</textarea>
        </div>
        <div class="row">
            <div class="col-md-3 mb-3">
                <label class="form-label small fw-semibold">Status</label>
                <select class="form-select" name="status">
                    <option value="published" {{ old('status', $activity->status ?? 'published') === 'published' ? 'selected' : '' }}>Published</option>
                    <option value="draft" {{ old('status', $activity->status ?? '') === 'draft' ? 'selected' : '' }}>Draft</option>
                </select>
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label small fw-semibold">Sort Order</label>
                <input type="number" class="form-control" name="sort_order" min="0" value="{{ old('sort_order', $activity->sort_order ?? 0) }}" placeholder="0">
                <p class="small text-muted mb-0 mt-1">Lower numbers show first on the website.</p>
            </div>
            <div class="col-md-3 mb-3 d-flex align-items-end">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="featured" value="1" id="featured" {{ old('featured', $activity->featured ?? false) ? 'checked' : '' }}>
                    <label class="form-check-label small fw-semibold" for="featured">Feature on homepage</label>
                </div>
            </div>
        </div>

        @php
            $currentOffDays = old('weekday_off', $activity->weekday_off ?? []);
            if (is_string($currentOffDays)) $currentOffDays = json_decode($currentOffDays, true) ?: [];
            $dayLabels = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        @endphp
        <div class="mb-3">
            <label class="form-label small fw-semibold"><i class="bi bi-calendar-x me-1 text-danger"></i>Weekly Off Days</label>
            <p class="text-muted small mb-2">Customers won't be able to book on selected days. Leave all unchecked if the activity runs every day.</p>
            <div class="d-flex flex-wrap gap-3">
                @foreach($dayLabels as $idx => $dayName)
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="weekday_off[]" value="{{ $idx }}" id="weekday_off_{{ $idx }}" {{ in_array($idx, $currentOffDays) ? 'checked' : '' }}>
                    <label class="form-check-label small" for="weekday_off_{{ $idx }}">{{ $dayName }}</label>
                </div>
                @endforeach
            </div>
        </div>
        @php
            $currentTimeSlots = old('time_slots', isset($activity) ? ($activity->time_slots ?? []) : []);
            if (is_string($currentTimeSlots)) $currentTimeSlots = json_decode($currentTimeSlots, true) ?: [];
            $currentTimeSlots = array_values(array_filter((array) $currentTimeSlots));
        @endphp
        <div class="mb-3">
            <label class="form-label small fw-semibold"><i class="bi bi-clock me-1 text-primary"></i>Available Time Slots</label>
            <p class="text-muted small mb-2">Add the start times guests can pick for this activity in the cart. Leave empty to let guests choose any time.</p>
            <div id="time-slots-container" class="d-flex flex-wrap gap-2 mb-2">
                @foreach($currentTimeSlots as $slot)
                <div class="input-group time-slot-row" style="width:auto;">
                    <input type="time" class="form-control" name="time_slots[]" value="{{ $slot }}" style="max-width:130px;">
                    <button type="button" class="btn btn-outline-danger js-remove-time-slot" aria-label="Remove slot"><i class="bi bi-x-lg"></i></button>
                </div>
                @endforeach
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary" id="add-time-slot"><i class="bi bi-plus-lg me-1"></i>Add time slot</button>
        </div>
        <div class="mb-0">
            <label class="form-label small fw-semibold">Cover Image</label>
            <div class="input-group">
                <input type="text" class="form-control" name="featured_image" id="featured_image_input" value="{{ old('featured_image', $activity->featured_image ?? '') }}">
                <button type="button" class="btn btn-secondary" onclick="openMediaPicker('featured_image_input', 'featured_image_preview')"><i class="bi bi-images"></i></button>
            </div>
            <img id="featured_image_preview" src="{{ !empty($activity?->featured_image) ? asset($activity->featured_image) : '' }}" class="img-thumbnail mt-2 {{ empty($activity?->featured_image) ? 'd-none' : '' }}" style="max-height:100px;">
        </div>
    </div>
</div>

{{-- Entry Ticket Option --}}
<div class="card card-custom activity-ticket-card mb-4">
    <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-ticket-perforated text-primary"></i>
        <span class="fw-semibold">Entry Ticket Option</span>
    </div>
    <div class="card-body">
        <p class="activity-ticket-help small mb-3">Full activity bookings include the entry ticket. Enable this to let guests book <strong>entry tickets only</strong> (select date + number of persons, no route or SIC/PVT).</p>
        <div class="row align-items-end g-3">
            <div class="col-md-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="offers_ticket_only" value="1" id="offers_ticket_only"
                        {{ old('offers_ticket_only', $activity?->offers_ticket_only ?? false) ? 'checked' : '' }}>
                    <label class="form-check-label fw-semibold" for="offers_ticket_only">Allow ticket-only booking</label>
                </div>
            </div>
            <div class="col-md-4" id="ticket_price_panel" style="{{ old('offers_ticket_only', $activity?->offers_ticket_only ?? false) ? '' : 'display:none' }}">
                <label class="form-label small fw-semibold">Ticket Price (per person) <span class="currency-tag" id="sym_ticket">Rs.</span></label>
                <input type="number" step="0.01" min="0" class="form-control @error('ticket_price') is-invalid @enderror" name="ticket_price" id="ticket_price"
                    value="{{ old('ticket_price', $activity?->ticket_price ?? '') }}" placeholder="e.g. 500">
                @error('ticket_price')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4" id="ticket_tax_panel" style="{{ old('offers_ticket_only', $activity?->offers_ticket_only ?? false) ? '' : 'display:none' }}">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="ticket_apply_tax" value="1" id="ticket_apply_tax"
                        {{ old('ticket_apply_tax', $activity?->ticket_apply_tax ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label small fw-semibold" for="ticket_apply_tax">Apply taxes on ticket-only bookings</label>
                </div>
                <div class="form-text small activity-ticket-help">When unchecked, ticket price is tax-inclusive at checkout.</div>
            </div>
        </div>
    </div>
</div>

{{-- Gallery Images --}}
<div class="card card-custom mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-images me-2"></i>Gallery Images</span>
        <button type="button" class="btn btn-secondary btn-sm" id="addGalleryImgBtn">
            <i class="bi bi-plus-circle me-1"></i> Add Gallery Image
        </button>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-3">Add multiple photos for the activity detail page grid. The cover image above is shown first; gallery images appear alongside it.</p>
        <div id="galleryContainer">
            @php
                $gallery = [];
                if (old('gallery')) {
                    $decoded = json_decode(old('gallery'), true);
                    $gallery = is_array($decoded) ? $decoded : [];
                } elseif (!empty($activity) && is_array($activity->gallery_images)) {
                    $gallery = $activity->gallery_images;
                }
                $galleryCounter = 0;
            @endphp
            @foreach($gallery as $img)
                @php $galleryCounter++; @endphp
                <div class="gallery-row-item mb-3" id="gallery_row_{{ $galleryCounter }}">
                    <div class="input-group mb-2">
                        <input type="text" class="form-control gallery-item" id="gallery_input_{{ $galleryCounter }}" value="{{ $img }}" placeholder="assets/img/gallery/photo.jpg">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="openMediaPicker('gallery_input_{{ $galleryCounter }}', 'gallery_preview_{{ $galleryCounter }}')">Browse</button>
                        <button type="button" class="btn btn-danger btn-sm" data-remove-gallery="{{ $galleryCounter }}"><i class="bi bi-trash"></i></button>
                    </div>
                    <img id="gallery_preview_{{ $galleryCounter }}" src="{{ asset($img) }}" class="img-thumbnail" style="max-height: 80px;">
                </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Activity Mode: SIC / PVT / Both --}}
<div class="card card-custom mb-4">
    <div class="card-header"><i class="bi bi-signpost-split me-2"></i>Activity Services</div>
    <div class="card-body">
        @php
            $currentMode = old('activity_mode', $activity->activity_mode ?? 'sic');
            $offerSic = old('offer_sic', in_array($currentMode, ['sic', 'both'], true) ? '1' : '0');
            $offerPvt = old('offer_pvt', in_array($currentMode, ['pvt', 'both'], true) ? '1' : '0');
        @endphp
        <input type="hidden" name="activity_mode" id="activity_mode_input" value="{{ $currentMode }}">
        <p class="text-muted small mb-3">Enable one or both services. Guests choose SIC or PVT at booking when both are on.</p>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="activity-mode-card sic-panel w-100 mb-0 {{ filter_var($offerSic, FILTER_VALIDATE_BOOLEAN) ? 'active' : '' }}" data-mode="sic" style="cursor:pointer;">
                    <input type="checkbox" name="offer_sic" value="1" class="form-check-input activity-offer-cb d-none" id="offer_sic_cb" {{ filter_var($offerSic, FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' }}>
                    <span class="mode-check"><i class="bi bi-check-lg"></i></span>
                    <div class="mode-icon"><i class="bi bi-people-fill"></i></div>
                    <h6 class="fw-bold mb-1">SIC — Shared In Coach</h6>
                    <p class="text-muted small mb-0">Fixed group price per person. Optional routes &amp; spot visits with add-on pricing.</p>
                </label>
            </div>
            <div class="col-md-6">
                <label class="activity-mode-card pvt-panel w-100 mb-0 {{ filter_var($offerPvt, FILTER_VALIDATE_BOOLEAN) ? 'active' : '' }}" data-mode="pvt" style="cursor:pointer;">
                    <input type="checkbox" name="offer_pvt" value="1" class="form-check-input activity-offer-cb d-none" id="offer_pvt_cb" {{ filter_var($offerPvt, FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' }}>
                    <span class="mode-check"><i class="bi bi-check-lg"></i></span>
                    <div class="mode-icon"><i class="bi bi-car-front-fill"></i></div>
                    <h6 class="fw-bold mb-1">PVT — Private Tour</h6>
                    <p class="text-muted small mb-0">Private vehicle routes with per-route pricing and optional spot add-ons.</p>
                </label>
            </div>
        </div>
        @error('offer_sic')<div class="text-danger small mb-2">{{ $message }}</div>@enderror

        {{-- SIC flat pricing — only when there are no SIC routes (otherwise set prices on each route) --}}
        <div id="sic_pricing_panel" class="mb-4" style="display:none">
            <div class="section-pill mb-2"><i class="bi bi-currency-exchange"></i> SIC base pricing</div>
            <p class="text-muted small mb-3">Per-person vendor base rates for this activity. Sale price = base + commission − discount. If you add SIC routes below, set pricing on each route instead.</p>
            <div class="row g-3 align-items-end">
                <div class="col-md-3 price-field-wrap">
                    <label class="small fw-semibold">Adult base price <span class="currency-tag" id="sym_adult_base">Rs.</span></label>
                    <input type="number" step="0.01" min="0" class="form-control form-control-sm" name="adult_base_price" id="adult_base_price"
                        value="{{ old('adult_base_price', $activity->adult_base_price ?? $activity->base_price ?? '') }}" placeholder="e.g. 5000">
                </div>
                <div class="col-md-3 price-field-wrap">
                    <label class="small fw-semibold">Children base price <span class="currency-tag" id="sym_child_base">Rs.</span></label>
                    <input type="number" step="0.01" min="0" class="form-control form-control-sm" name="children_base_price" id="children_base_price"
                        value="{{ old('children_base_price', $activity->children_base_price ?? '') }}" placeholder="Same as adult if blank">
                </div>
                <div class="col-md-2 price-field-wrap">
                    <label class="small fw-semibold">Commission <span class="currency-tag" id="sym_comm">Rs.</span></label>
                    <input type="number" step="0.01" min="0" class="form-control form-control-sm" name="admin_commission" id="admin_commission"
                        value="{{ old('admin_commission', $activity->admin_commission ?? 0) }}">
                </div>
                <div class="col-md-2 price-field-wrap">
                    <label class="small fw-semibold">Discount <span class="currency-tag" id="sym_disc">Rs.</span></label>
                    <input type="number" step="0.01" min="0" class="form-control form-control-sm" name="discount" id="discount"
                        value="{{ old('discount', $activity->discount ?? 0) }}">
                </div>
                <div class="col-md-2">
                    <div class="route-sale-box">
                        <div class="d-flex justify-content-between small"><span class="text-muted">Adult sale:</span><strong class="text-success" id="sic_adult_sale_price">—</strong></div>
                        <div class="d-flex justify-content-between small mt-1"><span class="text-muted">Child sale:</span><strong class="text-success" id="sic_child_sale_price">—</strong></div>
                    </div>
                </div>
            </div>
            <input type="hidden" name="base_price" id="base_price" value="{{ old('base_price', $activity->base_price ?? 0) }}">
        </div>

        {{-- SIC routes --}}
        <div id="sic_routes_panel" class="mt-4" style="{{ filter_var($offerSic, FILTER_VALIDATE_BOOLEAN) ? '' : 'display:none' }}">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <div class="section-pill mb-1"><i class="bi bi-people-fill"></i> SIC Routes & Spot Visits</div>
                    <p class="text-muted small mb-0">Shared-coach routes with adult/child base pricing and optional spot add-ons.</p>
                </div>
                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill" id="addSicRouteBtn"><i class="bi bi-plus-circle me-1"></i> Add SIC Route</button>
            </div>
            <div id="sicRoutesContainer"></div>
            @error('sic_routes')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>

        {{-- PVT routes --}}
        <div id="pvt_routes_panel" class="mt-4" style="{{ filter_var($offerPvt, FILTER_VALIDATE_BOOLEAN) ? '' : 'display:none' }}">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <div class="section-pill mb-1"><i class="bi bi-car-front-fill"></i> PVT Routes & Spot Visits</div>
                    <p class="text-muted small mb-0">Required when PVT is enabled. Set per-route private pricing and optional spot add-ons.</p>
                </div>
                <button type="button" class="btn btn-success btn-sm rounded-pill" id="addPvtRouteBtn"><i class="bi bi-plus-circle me-1"></i> Add PVT Route</button>
            </div>
            <div id="pvtRoutesContainer"></div>
            @error('pvt_routes')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
    </div>
</div>

@include('admin.partials.tax-selector', ['item' => $activity ?? null, 'itemLabel' => 'activity'])

{{-- Inclusions / Gallery / SEO -- simplified --}}
<div class="row">
    <div class="col-md-6">
        <div class="card card-custom mb-4">
            <div class="card-header d-flex justify-content-between">
                <span>Inclusions</span>
                <button type="button" class="btn btn-primary btn-sm rounded-pill" id="addInclusionBtn"><i class="bi bi-plus"></i></button>
            </div>
            <div class="card-body" id="inclusionsContainer">
                <div class="list-builder-item d-flex gap-2 mb-2">
                    <input type="text" class="form-control inclusion-item" placeholder="e.g. Hotel pickup">
                    <button type="button" class="btn btn-danger btn-sm remove-list-item"><i class="bi bi-dash"></i></button>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card card-custom mb-4">
            <div class="card-header d-flex justify-content-between">
                <span>Exclusions</span>
                <button type="button" class="btn btn-primary btn-sm rounded-pill" id="addExclusionBtn"><i class="bi bi-plus"></i></button>
            </div>
            <div class="card-body" id="exclusionsContainer">
                <div class="list-builder-item d-flex gap-2 mb-2">
                    <input type="text" class="form-control exclusion-item" placeholder="e.g. Personal expenses">
                    <button type="button" class="btn btn-danger btn-sm remove-list-item"><i class="bi bi-dash"></i></button>
                </div>
            </div>
        </div>
    </div>
</div>

@include('admin.packages._package-info-sections', ['activity' => $activity ?? null])

<div class="card card-custom mb-4">
    <div class="card-header">SEO (Optional)</div>
    <div class="card-body">
        <input type="text" class="form-control mb-3" name="seo_title" value="{{ old('seo_title', $activity->seo_title ?? '') }}" placeholder="SEO Title">
        <textarea class="form-control mb-3" name="seo_description" rows="2" placeholder="SEO Description">{{ old('seo_description', $activity->seo_description ?? '') }}</textarea>
        <input type="text" class="form-control" name="seo_keywords" value="{{ old('seo_keywords', $activity->seo_keywords ?? '') }}" placeholder="Keywords">
    </div>
</div>

<script>
window.ACTIVITY_FORM = {
    currencyMap: @json($currencyMap),
    mediaAssetBase: @json(asset('')),
    activityVehicles: @json($activityVehicles ?? []),
    transferVehiclesUrl: @json($transferVehiclesUrl ?? ''),
    existingSicRoutes: @json(old('sic_routes') ? json_decode(old('sic_routes'), true) : ($activity->sic_routes ?? [])),
    existingPvtRoutes: @json(old('pvt_routes') ? json_decode(old('pvt_routes'), true) : ($activity->pvt_routes ?? [])),
    existingInclusions: @json(old('inclusions') ? json_decode(old('inclusions'), true) : ($activity->included_services ?? [])),
    existingExclusions: @json(old('exclusions') ? json_decode(old('exclusions'), true) : ($activity->excluded_services ?? [])),
    galleryCounter: {{ $galleryCounter ?? 0 }},
};
</script>

<script>
(function () {
    var container = document.getElementById('time-slots-container');
    var addBtn = document.getElementById('add-time-slot');
    if (!container || !addBtn) return;

    function createRow(value) {
        var row = document.createElement('div');
        row.className = 'input-group time-slot-row';
        row.style.width = 'auto';
        row.innerHTML =
            '<input type="time" class="form-control" name="time_slots[]" value="' + (value || '') + '" style="max-width:130px;">' +
            '<button type="button" class="btn btn-outline-danger js-remove-time-slot" aria-label="Remove slot"><i class="bi bi-x-lg"></i></button>';
        return row;
    }

    addBtn.addEventListener('click', function () {
        var row = createRow('');
        container.appendChild(row);
        row.querySelector('input').focus();
    });

    container.addEventListener('click', function (e) {
        var removeBtn = e.target.closest('.js-remove-time-slot');
        if (!removeBtn) return;
        var row = removeBtn.closest('.time-slot-row');
        if (row) row.remove();
    });
})();
</script>
