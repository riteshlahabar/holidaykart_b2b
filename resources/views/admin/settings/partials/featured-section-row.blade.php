@php
    $section = $section ?? [];
    $ids = $section['ids'] ?? [];
    if (!is_array($ids)) {
        $ids = [];
    }
    $type = ($section['type'] ?? 'package') === 'hotel' ? 'hotel' : 'package';
@endphp
<div class="featured-section-row border rounded p-3 mb-3 bg-white" data-index="{{ $index }}">
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div class="form-check form-switch mb-0">
            <input type="hidden" name="featured_sections[{{ $index }}][enabled]" value="0">
            <input class="form-check-input" type="checkbox" name="featured_sections[{{ $index }}][enabled]" value="1" id="fs_enabled_{{ $index }}" {{ !empty($section['enabled']) ? 'checked' : '' }}>
            <label class="form-check-label small fw-semibold" for="fs_enabled_{{ $index }}">Show on homepage</label>
        </div>
        <button type="button" class="btn btn-sm btn-outline-danger remove-featured-section">
            <i class="bi bi-trash"></i> Remove
        </button>
    </div>

    <div class="row g-3">
        <div class="col-md-3">
            <label class="form-label small">Content type</label>
            <select class="form-select section-type-select" name="featured_sections[{{ $index }}][type]">
                <option value="package" {{ $type === 'package' ? 'selected' : '' }}>Travel Packages</option>
                <option value="hotel" {{ $type === 'hotel' ? 'selected' : '' }}>Hotels</option>
            </select>
        </div>
        <div class="col-md-5">
            <label class="form-label small">Section heading</label>
            <input type="text" class="form-control" name="featured_sections[{{ $index }}][title]" value="{{ $section['title'] ?? '' }}" placeholder="e.g. Popular Travel Package">
        </div>
        <div class="col-md-4">
            <label class="form-label small">Button text (optional)</label>
            <input type="text" class="form-control" name="featured_sections[{{ $index }}][cta_text]" value="{{ $section['cta_text'] ?? '' }}" placeholder="View All Packages">
        </div>
        <div class="col-12">
            <label class="form-label small">Subtitle</label>
            <input type="text" class="form-control" name="featured_sections[{{ $index }}][subtitle]" value="{{ $section['subtitle'] ?? '' }}" placeholder="A curated list of the most popular travel packages...">
        </div>
        <div class="col-md-8">
            <label class="form-label small">Button link (optional)</label>
            <input type="text" class="form-control" name="featured_sections[{{ $index }}][cta_link]" value="{{ $section['cta_link'] ?? '' }}" placeholder="/packages or full URL — leave blank for default">
        </div>
        <div class="col-md-4 d-flex align-items-end">
            <div class="form-check mb-2">
                <input type="hidden" name="featured_sections[{{ $index }}][show_hot_badge]" value="0">
                <input class="form-check-input" type="checkbox" name="featured_sections[{{ $index }}][show_hot_badge]" value="1" id="fs_badge_{{ $index }}" {{ !empty($section['show_hot_badge']) ? 'checked' : '' }}>
                <label class="form-check-label small" for="fs_badge_{{ $index }}">Show “Hot Sale!” badge on cards</label>
            </div>
        </div>
        <div class="col-12 item-picker-package" style="{{ $type === 'hotel' ? 'display:none' : '' }}">
            <label class="form-label small">Select packages <span class="text-muted">(Ctrl/Cmd + click for multiple, order = display order)</span></label>
            <select class="form-select item-ids-select" name="featured_sections[{{ $index }}][ids][]" multiple size="6" {{ $type === 'hotel' ? 'disabled' : '' }}>
                @foreach($packageOptions as $pkg)
                <option value="{{ $pkg->id }}" {{ in_array($pkg->id, $ids, true) ? 'selected' : '' }}>
                    {{ $pkg->title }}@if($pkg->location) — {{ $pkg->location }}@endif
                </option>
                @endforeach
            </select>
        </div>
        <div class="col-12 item-picker-hotel" style="{{ $type === 'hotel' ? '' : 'display:none' }}">
            <label class="form-label small">Select hotels <span class="text-muted">(Ctrl/Cmd + click for multiple)</span></label>
            <select class="form-select item-ids-select" name="featured_sections[{{ $index }}][ids][]" multiple size="6" {{ $type === 'hotel' ? '' : 'disabled' }}>
                @foreach($hotelOptions as $hotel)
                <option value="{{ $hotel->id }}" {{ in_array($hotel->id, $ids, true) ? 'selected' : '' }}>
                    {{ $hotel->name }}@if($hotel->location) — {{ $hotel->location }}@endif
                </option>
                @endforeach
            </select>
        </div>
    </div>
</div>
