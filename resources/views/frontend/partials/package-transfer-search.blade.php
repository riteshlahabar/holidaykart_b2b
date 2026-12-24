@php
    $transferSpots = collect();
    if (\Illuminate\Support\Facades\Schema::hasTable('transfer_spots')) {
        $transferSpots = \App\Models\TransferSpot::active()->orderBy('sort_order')->orderBy('name')->get();
        if ($transferSpots->isEmpty()) {
            $transferSpots = \App\Models\TransferSpot::orderBy('sort_order')->orderBy('name')->get();
        }
    }
    $minTravelDate = \App\Support\TransferBookingRules::minTravelDateString();
    $formId = $formId ?? 'pkg-transfer-search';
    $title = $title ?? 'Need a transfer?';
    $subtitle = $subtitle ?? 'Search pickup and drop-off to book airport or hotel transfers.';
@endphp

<section class="hk-pkg-section" id="pkg-transfer-search">
    <div class="hk-pkg-card hk-pkg-transfer-search-card">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
            <div>
                <h2 class="hk-pkg-card__title mb-1">{{ $title }}</h2>
                <p class="text-muted small mb-0">{{ $subtitle }}</p>
            </div>
            <a href="{{ route('transfer') }}" class="btn btn-sm btn-outline-primary rounded-pill">
                Browse all transfers
            </a>
        </div>

        <form action="{{ route('transfer.book') }}" method="GET" class="hk-pkg-transfer-search-form" id="{{ $formId }}">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1" for="{{ $formId }}-pickup">Pickup</label>
                    <select name="pickup_spot_id" id="{{ $formId }}-pickup" class="form-select form-select-sm" required>
                        <option value="">Select pickup</option>
                        @foreach($transferSpots as $spot)
                            <option value="{{ $spot->id }}">{{ $spot->name }}{{ $spot->city ? ' · '.$spot->city : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1" for="{{ $formId }}-dropoff">Drop-off</label>
                    <select name="dropoff_spot_id" id="{{ $formId }}-dropoff" class="form-select form-select-sm" required>
                        <option value="">Select drop-off</option>
                        @foreach($transferSpots as $spot)
                            <option value="{{ $spot->id }}">{{ $spot->name }}{{ $spot->city ? ' · '.$spot->city : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1" for="{{ $formId }}-date">Travel date</label>
                    <input type="date" name="travel_date" id="{{ $formId }}-date" class="form-control form-control-sm" min="{{ $minTravelDate }}" required>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100 rounded-pill fw-semibold">
                        <i class="bi bi-search me-1"></i> Search
                    </button>
                </div>
            </div>
            <input type="hidden" name="passengers" value="1">
        </form>
    </div>
</section>
