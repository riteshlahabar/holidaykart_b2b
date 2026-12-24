{{-- $money: Modules\Admin\Support\BookingMoney, $title, $selected: currency shown first --}}
<div class="card card-custom mt-3" id="price-converter-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-currency-exchange me-1"></i> {{ $title }}</span>
        <span class="badge bg-secondary-subtle text-secondary small">Base: {{ $money->currency->code }}</span>
    </div>
    <div class="card-body pb-2">
        <div class="mb-3">
            <label class="form-label small fw-semibold mb-1" for="currency-selector">View in Currency</label>
            <select class="form-select form-select-sm" id="currency-selector">
                @foreach($money->conversions() as $code => $data)
                    <option value="{{ $code }}" @selected($code === $selected)>{{ $data['flag'] }} {{ $code }} — {{ $data['name'] }}</option>
                @endforeach
            </select>
        </div>

        @foreach($money->conversions() as $code => $data)
        <div class="currency-block" data-code="{{ $code }}" @if($code !== $selected) style="display:none;" @endif>
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                <span class="text-muted small">Total Amount</span>
                <span class="fw-bold text-success fs-6 num">{{ $data['total'] }}</span>
            </div>
            @if($money->subtotal > 0)
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                <span class="text-muted small">Subtotal (before tax)</span>
                <span class="fw-semibold">{{ $data['subtotal'] }}</span>
            </div>
            @endif
            @if($money->tax > 0)
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                <span class="text-muted small">Tax</span>
                <span class="fw-semibold">{{ $data['tax'] }}</span>
            </div>
            @endif
            @if($money->unitPrice > 0)
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                <span class="text-muted small">Unit Price / Guest</span>
                <span class="fw-semibold">{{ $data['unit'] }}</span>
            </div>
            @endif
            @if($code !== $money->currency->code)
            <div class="pt-2 text-center">
                <small class="text-muted">
                    <i class="bi bi-info-circle me-1"></i>
                    Converted from {{ $money->currency->code }} {{ number_format($money->total, 0) }} at {{ $code === 'INR' && $money->usesSavedRate() ? 'the rate saved with the booking' : "today's rate" }}
                </small>
            </div>
            @endif
        </div>
        @endforeach
    </div>
</div>
<script>
(function () {
    const selector = document.getElementById('currency-selector');
    selector.addEventListener('change', function () {
        document.querySelectorAll('.currency-block').forEach(function (block) {
            block.style.display = block.dataset.code === selector.value ? '' : 'none';
        });
    });
})();
</script>
