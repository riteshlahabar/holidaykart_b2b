@php
    $boxes = old('card_boxes');
    if (is_string($boxes)) {
        $decoded = json_decode($boxes, true);
        $boxes = is_array($decoded) ? $decoded : [];
    }
    if (! is_array($boxes)) {
        $boxes = is_array($package->card_boxes ?? null) ? $package->card_boxes : [];
    }
    if (empty($boxes)) {
        // Prefill from seo_keywords for easier migration
        $themes = [];
        if (! empty($package->seo_keywords ?? null)) {
            $themes = array_values(array_filter(array_map('trim', preg_split('/[,|]+/', (string) $package->seo_keywords) ?: [])));
        }
        $boxes = [
            ['title' => 'Package Theme', 'items' => $themes],
            ['title' => '', 'items' => []],
        ];
    }
    while (count($boxes) < 2) {
        $boxes[] = ['title' => '', 'items' => []];
    }
    $boxes = array_slice($boxes, 0, 2);
@endphp

<input type="hidden" name="card_boxes" id="card_boxes_json" value="[]">

<div class="card card-custom mb-4">
    <div class="card-header">
        <span><i class="bi bi-ui-checks-grid me-2"></i>Package Card Boxes</span>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-4">
            These boxes appear on the package listing card (left side, above View Details / Book Now).
            You can add up to <strong>2 boxes</strong> — e.g. <em>Package Theme</em> and another custom box.
        </p>

        <div class="row g-4" id="cardBoxesContainer">
            @foreach($boxes as $index => $box)
            @php
                $items = $box['items'] ?? [];
                if (is_string($items)) {
                    $items = preg_split('/[,|\n]+/', $items) ?: [];
                }
                $itemsText = implode(', ', array_filter(array_map('trim', is_array($items) ? $items : [])));
            @endphp
            <div class="col-md-6 card-box-row" data-box-index="{{ $index }}">
                <div class="border rounded-3 p-3 h-100 bg-light">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label small fw-bold mb-0">Box {{ $index + 1 }}</label>
                        @if($index === 0)
                            <span class="badge text-bg-secondary">Primary</span>
                        @else
                            <span class="badge text-bg-light border">Optional</span>
                        @endif
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Box Title</label>
                        <input type="text" class="form-control form-control-sm card-box-title"
                               value="{{ $box['title'] ?? '' }}"
                               placeholder="{{ $index === 0 ? 'e.g. Package Theme' : 'e.g. Best For / Highlights' }}">
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Items (comma-separated)</label>
                        <textarea class="form-control form-control-sm card-box-items" rows="3"
                                  placeholder="e.g. Adventure, Family, Beach, Culture">{{ $itemsText }}</textarea>
                        <p class="text-muted small mb-0 mt-1">Shown as checklist items on the card. Leave title empty to hide this box.</p>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const jsonInput = document.getElementById('card_boxes_json');
    if (!jsonInput) return;

    function serializeCardBoxes() {
        const data = [];
        document.querySelectorAll('.card-box-row').forEach(function (row) {
            const title = (row.querySelector('.card-box-title')?.value || '').trim();
            const itemsRaw = (row.querySelector('.card-box-items')?.value || '').trim();
            const items = itemsRaw
                .split(/[,|\n]+/)
                .map(function (s) { return s.trim(); })
                .filter(Boolean);
            if (title && items.length) {
                data.push({ title: title, items: items.slice(0, 6) });
            }
        });
        jsonInput.value = JSON.stringify(data);
    }

    document.querySelectorAll('.card-box-title, .card-box-items').forEach(function (el) {
        el.addEventListener('input', serializeCardBoxes);
    });

    const form = jsonInput.closest('form');
    if (form) {
        form.addEventListener('submit', serializeCardBoxes);
    }
    serializeCardBoxes();
})();
</script>
@endpush
