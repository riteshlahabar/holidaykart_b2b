@php
    $rates = old('package_rates');
    if (is_string($rates)) {
        $rates = json_decode($rates, true);
    }
    if (!is_array($rates)) {
        $rates = is_array($package->package_rates ?? null) ? $package->package_rates : [];
    }
    if (empty($rates)) {
        $rates = [['pax_type' => '', 'rate' => '']];
    }
@endphp

<input type="hidden" name="package_rates" id="package_rates_json" value="[]">

<div class="card card-custom mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>3. Package Rates (Table)</span>
        <button type="button" class="btn btn-primary btn-sm rounded-pill" id="addRateRowBtn">
            <i class="bi bi-plus-circle me-1"></i> Add Rate Row
        </button>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-4">This table appears under the <strong>Overview</strong> section on the package page. Useful for showing sharing-based pricing.</p>

        <div id="ratesContainer">
            <div class="table-responsive">
                <table class="table table-sm table-bordered" id="ratesTable">
                    <thead class="bg-light">
                        <tr>
                            <th>Pax Type / Room Sharing</th>
                            <th>Rate / Person</th>
                            <th style="width: 50px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rates as $rate)
                        <tr class="rate-row">
                            <td>
                                <input type="text" class="form-control form-control-sm rate-pax-type" value="{{ $rate['pax_type'] ?? '' }}" placeholder="e.g. Adult (Double Sharing)">
                            </td>
                            <td>
                                <input type="text" class="form-control form-control-sm rate-amount" value="{{ $rate['rate'] ?? '' }}" placeholder="e.g. INR 30,000">
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-danger btn-sm remove-rate-row" title="Remove"><i class="bi bi-trash"></i></button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function() {
    const table = document.getElementById('ratesTable');
    const tbody = table.querySelector('tbody');
    const addBtn = document.getElementById('addRateRowBtn');
    const jsonInput = document.getElementById('package_rates_json');

    function createRowHtml() {
        const tr = document.createElement('tr');
        tr.className = 'rate-row';
        tr.innerHTML = `
            <td>
                <input type="text" class="form-control form-control-sm rate-pax-type" placeholder="e.g. Adult (Double Sharing)">
            </td>
            <td>
                <input type="text" class="form-control form-control-sm rate-amount" placeholder="e.g. INR 30,000">
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-danger btn-sm remove-rate-row" title="Remove"><i class="bi bi-trash"></i></button>
            </td>
        `;
        return tr;
    }

    function serializeRates() {
        const data = [];
        tbody.querySelectorAll('.rate-row').forEach(tr => {
            const paxType = tr.querySelector('.rate-pax-type').value.trim();
            const rate = tr.querySelector('.rate-amount').value.trim();
            if (paxType !== '') {
                data.push({ pax_type: paxType, rate: rate });
            }
        });
        jsonInput.value = JSON.stringify(data);
    }

    addBtn.addEventListener('click', () => {
        tbody.appendChild(createRowHtml());
    });

    tbody.addEventListener('click', (e) => {
        if (e.target.closest('.remove-rate-row')) {
            const row = e.target.closest('.rate-row');
            if (tbody.querySelectorAll('.rate-row').length > 1) {
                row.remove();
            } else {
                row.querySelector('input').value = '';
                row.querySelectorAll('input').forEach(i => i.value = '');
            }
            serializeRates();
        }
    });

    tbody.addEventListener('input', serializeRates);

    // Initial serialization
    serializeRates();

    // Hook into form submit if needed, though input event should cover it
    const form = jsonInput.closest('form');
    if (form) {
        form.addEventListener('submit', serializeRates);
    }
})();
</script>
@endpush
