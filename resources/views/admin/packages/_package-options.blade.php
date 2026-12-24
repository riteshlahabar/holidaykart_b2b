@php
    $opts = old('package_options');
    if (is_string($opts)) {
        $opts = json_decode($opts, true);
    }
    if (!is_array($opts)) {
        $opts = is_array($package->package_options ?? null) ? $package->package_options : [];
    }
    $hotels = array_values($opts['hotels'] ?? []);
    $transfers = array_values($opts['transfers'] ?? []);
    $sightseeing = array_values($opts['sightseeing'] ?? []);
    $meals = array_values($opts['meals'] ?? []);
    if (empty($hotels)) {
        $hotels = [['location' => '', 'hotel_name' => '', 'room_category' => '', 'meal_plan' => '']];
    }
    if (empty($transfers)) {
        $transfers = [['title' => '', 'description' => '']];
    }
    if (empty($sightseeing)) {
        $sightseeing = [['title' => '', 'description' => '']];
    }
    if (empty($meals)) {
        $meals = [['title' => '', 'description' => '']];
    }
@endphp

<input type="hidden" name="package_options" id="package_options_json" value="{}">

<div class="card card-custom mb-4">
    <div class="card-header">
        <span>2. Package Options — Hotels, Transfer, Sightseeing, Meals</span>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-4">These appear as icon tabs under <strong>Package Details</strong> on the package page. Leave a section empty to hide that tab.</p>

        <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="mb-0 fw-semibold"><i class="bi bi-building me-1"></i> Hotels</h6>
            <button type="button" class="btn btn-primary btn-sm rounded-pill" id="addHotelRowBtn">
                <i class="bi bi-plus-circle me-1"></i> Add Hotel
            </button>
        </div>
        <div id="hotelsContainer" class="mb-4">
            @foreach($hotels as $hotel)
            <div class="border rounded p-3 mb-2 bg-light hotel-option-row">
                <div class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Location / Nights</label>
                        <input type="text" class="form-control form-control-sm hotel-location" value="{{ $hotel['location'] ?? '' }}" placeholder="e.g. Pattaya 2 Nights">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Hotel Name</label>
                        <input type="text" class="form-control form-control-sm hotel-name" value="{{ $hotel['hotel_name'] ?? '' }}" placeholder="e.g. Hotel Name">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Room Category</label>
                        <input type="text" class="form-control form-control-sm hotel-room" value="{{ $hotel['room_category'] ?? '' }}" placeholder="e.g. Standard">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Meal Plan</label>
                        <input type="text" class="form-control form-control-sm hotel-meal" value="{{ $hotel['meal_plan'] ?? '' }}" placeholder="e.g. MAP">
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="button" class="btn btn-danger btn-sm w-100 remove-option-row" title="Remove"><i class="bi bi-trash"></i></button>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="mb-0 fw-semibold"><i class="bi bi-bus-front me-1"></i> Transfer</h6>
            <button type="button" class="btn btn-primary btn-sm rounded-pill" id="addTransferRowBtn">
                <i class="bi bi-plus-circle me-1"></i> Add Transfer
            </button>
        </div>
        <div id="transfersContainer" class="mb-4">
            @foreach($transfers as $item)
            <div class="list-builder-item align-items-start simple-option-row" data-type="transfer">
                <div class="flex-grow-1">
                    <input type="text" class="form-control form-control-sm mb-1 option-title" value="{{ $item['title'] ?? '' }}" placeholder="e.g. Airport to Hotel">
                    <input type="text" class="form-control form-control-sm option-desc" value="{{ $item['description'] ?? '' }}" placeholder="Optional note">
                </div>
                <button type="button" class="btn btn-danger btn-sm remove-option-row"><i class="bi bi-dash"></i></button>
            </div>
            @endforeach
        </div>

        <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="mb-0 fw-semibold"><i class="bi bi-camera me-1"></i> Sightseeing</h6>
            <button type="button" class="btn btn-primary btn-sm rounded-pill" id="addSightseeingRowBtn">
                <i class="bi bi-plus-circle me-1"></i> Add Sightseeing
            </button>
        </div>
        <div id="sightseeingContainer" class="mb-4">
            @foreach($sightseeing as $item)
            <div class="list-builder-item align-items-start simple-option-row" data-type="sightseeing">
                <div class="flex-grow-1">
                    <input type="text" class="form-control form-control-sm mb-1 option-title" value="{{ $item['title'] ?? '' }}" placeholder="e.g. Coral Island Tour">
                    <input type="text" class="form-control form-control-sm option-desc" value="{{ $item['description'] ?? '' }}" placeholder="Optional note">
                </div>
                <button type="button" class="btn btn-danger btn-sm remove-option-row"><i class="bi bi-dash"></i></button>
            </div>
            @endforeach
        </div>

        <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="mb-0 fw-semibold"><i class="bi bi-cup-hot me-1"></i> Meals</h6>
            <button type="button" class="btn btn-primary btn-sm rounded-pill" id="addMealRowBtn">
                <i class="bi bi-plus-circle me-1"></i> Add Meal
            </button>
        </div>
        <div id="mealsContainer">
            @foreach($meals as $item)
            <div class="list-builder-item align-items-start simple-option-row" data-type="meal">
                <div class="flex-grow-1">
                    <input type="text" class="form-control form-control-sm mb-1 option-title" value="{{ $item['title'] ?? '' }}" placeholder="e.g. Breakfast & Dinner">
                    <input type="text" class="form-control form-control-sm option-desc" value="{{ $item['description'] ?? '' }}" placeholder="Optional note">
                </div>
                <button type="button" class="btn btn-danger btn-sm remove-option-row"><i class="bi bi-dash"></i></button>
            </div>
            @endforeach
        </div>
    </div>
</div>
