@extends('layouts.admin')

@section('title', 'Edit Package')
@section('page-title', 'Edit Package: ' . $package->title)

@section('styles')
@include('admin.packages._form-styles')
<style>
    .itinerary-day-box {
        background-color: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 15px;
        position: relative;
    }
    .itinerary-day-box .remove-day-btn {
        position: absolute;
        top: 15px;
        right: 15px;
    }
    .list-builder-item {
        display: flex;
        gap: 10px;
        margin-bottom: 8px;
    }
</style>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-10 mx-auto">
        @include('admin.packages._form-errors')
        <form action="{{ route('admin.packages.update', $package->id) }}" method="POST" id="packageForm">
            @csrf
            @method('PUT')
            
            <!-- Hidden Fields for JSON serialization -->
            <input type="hidden" name="itinerary" id="itinerary_json" value="[]">
            <input type="hidden" name="inclusions" id="inclusions_json" value="[]">
            <input type="hidden" name="exclusions" id="exclusions_json" value="[]">
            <input type="hidden" name="gallery" id="gallery_json" value="[]">
            <input type="hidden" name="person_pricing" id="person_pricing_json" value="{{ old('person_pricing', json_encode($package->person_pricing ?? new \stdClass())) }}">

            <div class="card card-custom mb-4">
                <div class="card-header">
                    <span>Package Basic Information</span>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- Title -->
                        <div class="col-md-8 mb-3">
                            <label class="form-label small fw-semibold">Package Title <span class="req-star">*</span></label>
                            <input type="text" class="form-control @error('title') is-invalid @enderror" name="title" value="{{ old('title', $package->title) }}" required>
                            @error('title')<div class="field-error-hint">{{ $message }}</div>@enderror
                        </div>
                        
                        <!-- Duration -->
                        <div class="col-md-4 mb-3">
                            <label class="form-label small fw-semibold">Duration <span class="req-star">*</span></label>
                            <input type="text" class="form-control @error('duration') is-invalid @enderror" name="duration" value="{{ old('duration', $package->duration) }}" placeholder="e.g. 5 Days / 4 Nights" required>
                            @error('duration')<div class="field-error-hint">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label small fw-semibold text-primary">Pre-filled Destination (Optional)</label>
                            <select class="form-select" id="prefilled_destination">
                                <option value="">-- Choose Destination --</option>
                                @foreach($destinations as $dest)
                                    <option value="{{ $dest->name }}" data-country="{{ $dest->country }}" {{ old('location', $package->location) === $dest->name ? 'selected' : '' }}>{{ $dest->name }} ({{ $dest->country }})</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Trading Country -->
                        <div class="col-md-4 mb-3">
                            <label class="form-label small fw-semibold">Trading Country <span class="req-star">*</span></label>
                            <select class="form-select @error('trading_country_id') is-invalid @enderror" name="trading_country_id" id="trading_country_id" required>
                                <option value="">-- Select Country --</option>
                                @foreach($tradingCountries as $tc)
                                    <option value="{{ $tc->id }}" data-symbol="{{ $tc->currency_symbol }}" {{ old('trading_country_id', $package->trading_country_id) == $tc->id ? 'selected' : '' }}>
                                        {{ $tc->name }} ({{ $tc->currency_symbol }})
                                    </option>
                                @endforeach
                            </select>
                            @error('trading_country_id')<div class="field-error-hint">{{ $message }}</div>@enderror
                        </div>

                        <!-- Location -->
                        <div class="col-md-4 mb-3">
                            <label class="form-label small fw-semibold">Location / City <span class="req-star">*</span></label>
                            <input type="text" class="form-control @error('location') is-invalid @enderror" name="location" id="location_input" value="{{ old('location', $package->location) }}" placeholder="e.g. Bangkok" required>
                            @error('location')<div class="field-error-hint">{{ $message }}</div>@enderror
                        </div>
                        
                        <!-- Slug -->
                        <div class="col-md-4 mb-3">
                            <label class="form-label small fw-semibold">SEO URL Slug (optional)</label>
                            <input type="text" class="form-control @error('slug') is-invalid @enderror" name="slug" value="{{ old('slug', $package->slug) }}">
                            @error('slug')<div class="field-error-hint">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label small fw-semibold">Package Price (per person) <span class="currency-sym">Rs.</span> <span class="req-star">*</span></label>
                            <input type="number" step="0.01" class="form-control @error('base_price') is-invalid @enderror" name="base_price" id="base_price" value="{{ old('base_price', $package->discount_price ?? $package->price ?? $package->base_price) }}" required>
                            <input type="hidden" name="admin_commission" id="admin_commission" value="0">
                            <input type="hidden" name="discount" id="discount" value="0">
                            <div class="form-text">This is the price customers see and pay.</div>
                            @error('base_price')<div class="field-error-hint">{{ $message }}</div>@enderror
                        </div>

                        <!-- Status -->
                        <div class="col-md-2 mb-3">
                            <label class="form-label small fw-semibold">Publish Status <span class="req-star">*</span></label>
                            <select class="form-select @error('status') is-invalid @enderror" name="status" required>
                                <option value="published" {{ old('status', $package->status) === 'published' ? 'selected' : '' }}>Published</option>
                                <option value="draft" {{ old('status', $package->status) === 'draft' ? 'selected' : '' }}>Draft</option>
                            </select>
                        </div>

                        <!-- Featured Package -->
                        <div class="col-md-3 mb-3 d-flex align-items-center">
                            <div class="form-check mt-3">
                                <input class="form-check-input" type="checkbox" name="featured" value="1" id="featured" {{ old('featured', $package->featured) ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold" for="featured">
                                    Feature on Home Page
                                </label>
                            </div>
                        </div>

                        <div class="col-md-3 mb-3 d-flex align-items-center">
                            <div class="form-check mt-3">
                                <input class="form-check-input" type="checkbox" name="inquiry_only" value="1" id="inquiry_only" {{ old('inquiry_only', $package->inquiry_only) ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold" for="inquiry_only">
                                    Inquiry only (hide Buy)
                                </label>
                            </div>
                        </div>
                    </div>

                    @include('admin.partials.tax-selector', ['item' => $package, 'itemLabel' => 'package'])

                    <!-- Overview / Description -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">1. Overview</label>
                        <textarea class="form-control @error('overview') is-invalid @enderror" name="overview" rows="5" placeholder="Describe highlights for the package page…">{{ old('overview', $package->description) }}</textarea>
                        @error('overview')<div class="field-error-hint">{{ $message }}</div>@enderror
                    </div>

                    <!-- Package Details -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">2. Package Details (summary text)</label>
                        <textarea class="form-control @error('package_details') is-invalid @enderror" name="package_details" rows="4" placeholder="Short summary shown above hotels / transfers tabs…">{{ old('package_details', $package->package_details) }}</textarea>
                        @error('package_details')<div class="field-error-hint">{{ $message }}</div>@enderror
                    </div>

                    <!-- Featured Image -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Featured Cover Image</label>
                        <div class="input-group">
                            <input type="text" class="form-control @error('featured_image') is-invalid @enderror" name="featured_image" id="featured_image_input" value="{{ old('featured_image', $package->featured_image) }}" placeholder="Browse to select image path">
                            <button type="button" class="btn btn-secondary" onclick="openMediaPicker('featured_image_input', 'featured_image_preview')">
                                <i class="bi bi-images me-1"></i> Browse
                            </button>
                        </div>
                        <img id="featured_image_preview" src="{{ $package->featured_image ? asset($package->featured_image) : '' }}" class="img-thumbnail mt-2 {{ $package->featured_image ? '' : 'd-none' }}" style="max-height: 120px;">
                    </div>

                    <!-- Gallery Images (multi) -->
                    <div class="mb-0">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label small fw-semibold mb-0">Gallery Images</label>
                            <button type="button" class="btn btn-secondary btn-sm" id="addGalleryImgBtn">
                                <i class="bi bi-plus-circle me-1"></i> Add Image
                            </button>
                        </div>
                        <p class="text-muted small mb-3">Add multiple photos for the package detail page grid. Cover image is shown first; gallery images appear alongside it.</p>
                        <div id="galleryContainer">
                            @php
                                $gallery = is_array($package->gallery_images) ? $package->gallery_images : [];
                                if (old('gallery')) {
                                    $decoded = json_decode(old('gallery'), true);
                                    $gallery = is_array($decoded) ? $decoded : $gallery;
                                }
                                $galleryCounter = 0;
                            @endphp
                            @foreach($gallery as $img)
                                @php $galleryCounter++; @endphp
                                <div class="gallery-row-item mb-3" id="gallery_row_{{ $galleryCounter }}">
                                    <div class="input-group">
                                        <input type="text" class="form-control gallery-item" id="gallery_input_{{ $galleryCounter }}" value="{{ $img }}" placeholder="uploads/gallery/photo.jpg">
                                        <button type="button" class="btn btn-secondary btn-sm" onclick="openMediaPicker('gallery_input_{{ $galleryCounter }}', 'gallery_preview_{{ $galleryCounter }}')">Browse</button>
                                        <button type="button" class="btn btn-danger btn-sm" onclick="$('#gallery_row_{{ $galleryCounter }}').remove()"><i class="bi bi-trash"></i></button>
                                    </div>
                                    <img id="gallery_preview_{{ $galleryCounter }}" src="{{ asset($img) }}" class="img-thumbnail mt-2" style="max-height: 80px;">
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            @include('admin.packages._package-options', ['package' => $package])
            @include('admin.packages._package-rates', ['package' => $package])
            @include('admin.packages._card-boxes', ['package' => $package])

            <!-- Person Count Pricing (optional) -->
            <div class="card card-custom mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Person Count Pricing <span class="text-muted fw-normal small">(optional override)</span></span>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill" id="addPricingRowBtn">
                        <i class="bi bi-plus-circle me-1"></i> Add Rule
                    </button>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">
                        Use this to set fixed totals by group size (e.g. 2 pax, 3 pax). Existing rules will auto-load below.
                    </p>
                    <div id="pricingRowsContainer"></div>
                </div>
            </div>

            <!-- Dynamic Itinerary Builder -->
            <div class="card card-custom mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Itinerary Builder <span class="text-muted fw-normal small">(shown under Package Details)</span></span>
                    <button type="button" class="btn btn-success btn-sm rounded-pill" id="addDayBtn">
                        <i class="bi bi-plus-circle me-1"></i> Add Day
                    </button>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">Fill <strong>Day Title</strong> and <strong>Description</strong> for each day, then click <strong>Update Package Plan</strong>. Empty days are skipped.</p>
                    @error('itinerary')<div class="alert alert-warning py-2 small mb-3">{{ $message }}</div>@enderror
                    <div id="itineraryContainer">
                        @php
                            $itineraryDays = is_array($package->itinerary) ? $package->itinerary : (is_string($package->itinerary) ? json_decode($package->itinerary, true) : []);
                            $itineraryDays = is_array($itineraryDays) ? $itineraryDays : [];
                            $dayCounter = 0;
                        @endphp
                        @foreach($itineraryDays as $day)
                            @php $dayCounter++; @endphp
                            <div class="itinerary-day-box" id="day_box_{{ $dayCounter }}">
                                <button type="button" class="btn btn-danger btn-sm remove-day-btn" onclick="removeDay({{ $dayCounter }})"><i class="bi bi-trash"></i></button>
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label small fw-semibold">Day Number</label>
                                        <input type="number" class="form-control day-no" value="{{ $day['day_no'] ?? $dayCounter }}" min="1">
                                    </div>
                                    <div class="col-md-10 mb-3">
                                        <label class="form-label small fw-semibold">Day Title</label>
                                        <input type="text" class="form-control day-title" value="{{ $day['title'] ?? '' }}" placeholder="e.g. Arrival & Hotel Check-in">
                                    </div>
                                </div>
                                <div class="mb-0">
                                    <label class="form-label small fw-semibold">Day Activities Description</label>
                                    <textarea class="form-control day-desc" rows="3" placeholder="Describe the activities, transport, sightseeing...">{{ $day['description'] ?? '' }}</textarea>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Inclusions and Exclusions -->
            <div class="row">
                <!-- Inclusions -->
                <div class="col-md-6">
                    <div class="card card-custom mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span>3. Inclusions</span>
                            <button type="button" class="btn btn-primary btn-sm rounded-pill" id="addInclusionBtn">
                                <i class="bi bi-plus-circle me-1"></i> Add Line
                            </button>
                        </div>
                        <div class="card-body">
                            <div id="inclusionsContainer">
                                @php
                                    $inclusions = is_array($package->included_services) ? $package->included_services : [];
                                @endphp
                                @forelse($inclusions as $inclusion)
                                    <div class="list-builder-item">
                                        <input type="text" class="form-control inclusion-item" value="{{ $inclusion }}">
                                        <button type="button" class="btn btn-danger btn-sm remove-list-item"><i class="bi bi-dash"></i></button>
                                    </div>
                                @empty
                                    <div class="list-builder-item">
                                        <input type="text" class="form-control inclusion-item" placeholder="e.g. Welcome drink on arrival">
                                        <button type="button" class="btn btn-danger btn-sm remove-list-item"><i class="bi bi-dash"></i></button>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Exclusions -->
                <div class="col-md-6">
                    <div class="card card-custom mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span>3. Exclusions</span>
                            <button type="button" class="btn btn-primary btn-sm rounded-pill" id="addExclusionBtn">
                                <i class="bi bi-plus-circle me-1"></i> Add Line
                            </button>
                        </div>
                        <div class="card-body">
                            <div id="exclusionsContainer">
                                @php
                                    $exclusions = is_array($package->excluded_services) ? $package->excluded_services : [];
                                @endphp
                                @forelse($exclusions as $exclusion)
                                    <div class="list-builder-item">
                                        <input type="text" class="form-control exclusion-item" value="{{ $exclusion }}">
                                        <button type="button" class="btn btn-danger btn-sm remove-list-item"><i class="bi bi-dash"></i></button>
                                    </div>
                                @empty
                                    <div class="list-builder-item">
                                        <input type="text" class="form-control exclusion-item" placeholder="e.g. Flight ticket">
                                        <button type="button" class="btn btn-danger btn-sm remove-list-item"><i class="bi bi-dash"></i></button>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Policies -->
            <div class="card card-custom mb-4">
                <div class="card-header">
                    <span>4. Policies</span>
                </div>
                <div class="card-body">
                    <label class="form-label small fw-semibold">Cancellation, payment &amp; travel policies</label>
                    <textarea class="form-control @error('policies') is-invalid @enderror" name="policies" rows="6" placeholder="e.g. Cancellation rules, payment terms, child policy…">{{ old('policies', $package->policies) }}</textarea>
                    @error('policies')<div class="field-error-hint">{{ $message }}</div>@enderror
                </div>
            </div>

            @include('admin.packages._package-info-sections', ['package' => $package])

            <!-- SEO Meta Data (optional) -->
            <div class="card card-custom mb-4">
                <div class="card-header">
                    <span>SEO Meta Data (Optional)</span>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">SEO Title</label>
                        <input type="text" class="form-control @error('seo_title') is-invalid @enderror" name="seo_title" value="{{ old('seo_title', $package->seo_title) }}" placeholder="SEO title">
                        @error('seo_title')<div class="field-error-hint">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">SEO Description</label>
                        <textarea class="form-control @error('seo_description') is-invalid @enderror" name="seo_description" rows="2" placeholder="SEO description">{{ old('seo_description', $package->seo_description) }}</textarea>
                        @error('seo_description')<div class="field-error-hint">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">SEO Keywords</label>
                        <input type="text" class="form-control @error('seo_keywords') is-invalid @enderror" name="seo_keywords" value="{{ old('seo_keywords', $package->seo_keywords) }}" placeholder="Comma-separated keywords">
                        @error('seo_keywords')<div class="field-error-hint">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="d-flex justify-content-end gap-2 mb-5">
                <a href="{{ route('admin.packages.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary btn-lg px-4">Update Package Plan</button>
            </div>
        </form>
    </div>
</div>

@include('admin.media.picker-modal')
@endsection

@section('scripts')
@include('admin.packages._package-options-script')
<script>
    $(document).ready(function() {
        let dayCount = {{ $dayCounter }};
        let galleryCount = {{ $galleryCounter }};

        $('#prefilled_destination').change(function() {
            const selectedVal = $(this).val();
            if (selectedVal) {
                $('#location_input').val(selectedVal);
            }
        });

        $('#trading_country_id').change(function() {
            const sym = $(this).find(':selected').data('symbol') || 'Rs.';
            $('.currency-sym').text('(' + sym + ')');
            updatePricePreview();
        });
        $('#trading_country_id').trigger('change');

        function getCurrencySym() {
            return $('#trading_country_id').find(':selected').data('symbol') || 'Rs.';
        }

        // Add Day helper
        function addDay() {
            dayCount++;
            const box = `
                <div class="itinerary-day-box" id="day_box_${dayCount}">
                    <button type="button" class="btn btn-danger btn-sm remove-day-btn" onclick="removeDay(${dayCount})"><i class="bi bi-trash"></i></button>
                    <div class="row">
                        <div class="col-md-2 mb-3">
                            <label class="form-label small fw-semibold">Day Number</label>
                            <input type="number" class="form-control day-no" value="${dayCount}" min="1">
                        </div>
                        <div class="col-md-10 mb-3">
                            <label class="form-label small fw-semibold">Day Title</label>
                            <input type="text" class="form-control day-title" placeholder="e.g. Arrival & Hotel Check-in">
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Day Activities Description</label>
                        <textarea class="form-control day-desc" rows="3" placeholder="Describe the activities, transport, sightseeing..."></textarea>
                    </div>
                </div>
            `;
            $('#itineraryContainer').append(box);
        }

        $('#addDayBtn').click(function() {
            addDay();
        });

        // Only auto-add a blank day when there are no saved days
        if (dayCount === 0) {
            addDay();
        }

        // Add gallery item
        $('#addGalleryImgBtn').click(function() {
            galleryCount++;
            const inputId = `gallery_input_${galleryCount}`;
            const previewId = `gallery_preview_${galleryCount}`;
            const item = `
                <div class="gallery-row-item mb-3" id="gallery_row_${galleryCount}">
                    <div class="input-group">
                        <input type="text" class="form-control gallery-item" id="${inputId}" placeholder="uploads/gallery/photo.jpg">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="openMediaPicker('${inputId}', '${previewId}')">Browse</button>
                        <button type="button" class="btn btn-danger btn-sm" onclick="$('#gallery_row_${galleryCount}').remove()"><i class="bi bi-trash"></i></button>
                    </div>
                    <img id="${previewId}" src="" class="img-thumbnail mt-2 d-none" style="max-height: 80px;">
                </div>
            `;
            $('#galleryContainer').append(item);
        });

        // List builder handlers
        $('#addInclusionBtn').click(function() {
            const item = `
                <div class="list-builder-item">
                    <input type="text" class="form-control inclusion-item" placeholder="Enter inclusion detail">
                    <button type="button" class="btn btn-danger btn-sm remove-list-item"><i class="bi bi-dash"></i></button>
                </div>
            `;
            $('#inclusionsContainer').append(item);
        });

        $('#addExclusionBtn').click(function() {
            const item = `
                <div class="list-builder-item">
                    <input type="text" class="form-control exclusion-item" placeholder="Enter exclusion detail">
                    <button type="button" class="btn btn-danger btn-sm remove-list-item"><i class="bi bi-dash"></i></button>
                </div>
            `;
            $('#exclusionsContainer').append(item);
        });

        $(document).on('click', '.remove-list-item', function() {
            $(this).parent().remove();
        });

        // Price calculation preview
        function updatePricePreview() {
            const basePrice = parseFloat($('#base_price').val()) || 0;
            const adminCommission = parseFloat($('#admin_commission').val()) || 0;
            const discount = parseFloat($('#discount').val()) || 0;

            const regularPrice = basePrice + adminCommission;
            const salePrice = regularPrice - discount;

            $('#calc_regular_price').text(getCurrencySym() + ' ' + regularPrice.toFixed(2));
            $('#calc_sale_price').text(getCurrencySym() + ' ' + salePrice.toFixed(2));
        }

        $('#base_price, #admin_commission, #discount').on('input', updatePricePreview);
        updatePricePreview();

        // Form Submit handler: Serialise values
        $('#packageForm').on('submit', function(e) {
            // Gallery images
            const gallery = [];
            $('.gallery-item').each(function() {
                const val = ($(this).val() || '').trim();
                if (val) gallery.push(val);
            });
            $('#gallery_json').val(JSON.stringify(gallery));

            // Itinerary
            const itinerary = [];
            $('.itinerary-day-box').each(function() {
                const dayNo = parseInt($(this).find('.day-no').val(), 10) || 0;
                const title = ($(this).find('.day-title').val() || '').trim();
                const desc = ($(this).find('.day-desc').val() || '').trim();
                if (title || desc) {
                    itinerary.push({ day_no: dayNo, title: title, description: desc });
                }
            });
            $('#itinerary_json').val(JSON.stringify(itinerary));

            // Inclusions / Exclusions
            const inclusions = [];
            $('.inclusion-item').each(function() {
                const val = ($(this).val() || '').trim();
                if (val) inclusions.push(val);
            });
            $('#inclusions_json').val(JSON.stringify(inclusions));

            const exclusions = [];
            $('.exclusion-item').each(function() {
                const val = ($(this).val() || '').trim();
                if (val) exclusions.push(val);
            });
            $('#exclusions_json').val(JSON.stringify(exclusions));

            // Person Count Pricing — keep existing hidden value when UI is hidden
            if ($('.pricing-row').length > 0) {
                const personPricing = {};
                $('.pricing-row').each(function() {
                    const persons = parseInt($(this).find('.pricing-persons').val());
                    const adult = parseFloat($(this).find('.pricing-adult-price').val());
                    const child = parseFloat($(this).find('.pricing-child-price').val()) || 0;
                    const infant = parseFloat($(this).find('.pricing-infant-price').val()) || 0;
                    
                    if (persons > 0 && !isNaN(adult)) {
                        personPricing[persons] = { adult, child, infant };
                    }
                });
                $('#person_pricing_json').val(JSON.stringify(personPricing));
            }

            if (window.HK_PACKAGE_OPTIONS) {
                window.HK_PACKAGE_OPTIONS.serialize();
            }
            if (window.HK_PACKAGE_RATES && typeof window.HK_PACKAGE_RATES.serialize === 'function') {
                window.HK_PACKAGE_RATES.serialize();
            }
        });

        // Pricing Rows Builder
        let pricingRowIdx = 0;
        function updateRowTotal(row) {
            const persons = parseInt(row.find('.pricing-persons').val()) || 0;
            const adult = parseFloat(row.find('.pricing-adult-price').val()) || 0;
            
            if (persons > 0) {
                // Value is the TOTAL for that group size (not per person)
                row.find('.row-total-preview').html('<strong>Preview:</strong> ' + persons + ' Adults → <strong>Total ' + adult.toFixed(2) + '</strong> (group price, not × persons)');
            } else {
                row.find('.row-total-preview').text('');
            }
        }

        function addPricingRow(persons = '', adultPrice = '', childPrice = '', infantPrice = '') {
            pricingRowIdx++;
            const item = `
                <div class="border rounded p-3 mb-3 bg-light pricing-row" id="pricing_row_${pricingRowIdx}">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-2">
                            <label class="form-label small fw-bold">Group Size</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">For</span>
                                <input type="number" class="form-control pricing-persons" value="${persons}" placeholder="e.g. 2" required min="1" max="9">
                                <span class="input-group-text">pax</span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold text-primary">Adult total <span class="currency-sym">Rs.</span></label>
                            <input type="number" step="0.01" class="form-control form-control-sm pricing-adult-price" value="${adultPrice}" placeholder="Total for this group" required min="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold text-success">Child total <span class="currency-sym">Rs.</span></label>
                            <input type="number" step="0.01" class="form-control form-control-sm pricing-child-price" value="${childPrice}" placeholder="Total if all children" min="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold text-info">Infant total <span class="currency-sym">Rs.</span></label>
                            <input type="number" step="0.01" class="form-control form-control-sm pricing-infant-price" value="${infantPrice}" placeholder="Total if all infants" min="0">
                        </div>
                        <div class="col-md-1">
                            <button type="button" class="btn btn-danger btn-sm w-100" onclick="$('#pricing_row_${pricingRowIdx}').remove()"><i class="bi bi-trash"></i></button>
                        </div>
                    </div>
                    <div class="mt-2 small text-muted row-total-preview"></div>
                </div>
            `;
            const $item = $(item);
            $('#pricingRowsContainer').append($item);
            
            $item.find('input').on('input', function() { updateRowTotal($item); });
            updateRowTotal($item);
        }

        $('#addPricingRowBtn').click(function() {
            addPricingRow();
        });

        // Populate existing person pricing rules (only if UI is visible)
        @if(!empty($package->person_pricing) && is_array($package->person_pricing))
        if ($('#pricingRowsContainer').length) {
            @foreach($package->person_pricing as $persons => $data)
                @php
                    $a = is_array($data) ? ($data['adult'] ?? '') : '';
                    $c = is_array($data) ? ($data['child'] ?? '') : '';
                    $i = is_array($data) ? ($data['infant'] ?? '') : '';
                    if (!is_array($data)) {
                        $a = (float)$data / (int)$persons;
                    }
                @endphp
                addPricingRow("{{ $persons }}", "{{ $a }}", "{{ $c }}", "{{ $i }}");
            @endforeach
        }
        @endif

        if (window.HK_PACKAGE_OPTIONS) {
            window.HK_PACKAGE_OPTIONS.bind();
        }
    });

    function removeDay(id) {
        $(`#day_box_${id}`).remove();
    }
</script>
@endsection
