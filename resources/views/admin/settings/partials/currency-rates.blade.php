{{-- $currencyRates: from Modules\Admin\Services\CurrencyRateTable --}}
<div class="tab-pane fade" id="currency-pane" role="tabpanel" aria-labelledby="currency-tab">
    <h6 class="fw-semibold mb-3">Currency Rates</h6>
    <p class="small text-muted mb-4">Leave empty to use the online rate.</p>

    @foreach(session('currency_warnings', []) as $warning)
        <div class="alert alert-warning small"><i class="bi bi-exclamation-triangle me-1"></i> {{ $warning }}</div>
    @endforeach

    @error('rates')<div class="alert alert-danger small">{{ $message }}</div>@enderror

    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light">
                <tr><th>Currency</th><th>Online rate</th><th>Your rate</th><th>In use now</th></tr>
            </thead>
            <tbody>
                @forelse($currencyRates as $row)
                @php($field = 'rates.'.$row['currency'])
                <tr>
                    <td class="fw-semibold">{{ $row['currency'] }}</td>
                    <td>
                        @if($row['onlineRate'] === null)
                            <span class="text-muted">Not available</span>
                        @else
                            1 {{ $row['currency'] }} = ₹ {{ number_format($row['onlineRate'], 4) }}
                            @if($row['fetchedAt'])<br><small class="text-muted">{{ $row['fetchedAt'] }}</small>@endif
                        @endif
                    </td>
                    <td>
                        <div class="input-group input-group-sm has-validation">
                            <span class="input-group-text">1 {{ $row['currency'] }} = ₹</span>
                            <input type="number" step="0.0001" min="0.0001" form="currency-rates-form" name="rates[{{ $row['currency'] }}]"
                                class="form-control @error($field) is-invalid @enderror" value="{{ old($field, $row['ownRate']) }}" aria-label="Your rate for {{ $row['currency'] }}">
                            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </td>
                    <td>
                        @if($row['ownRate'] !== '')
                            <span class="badge bg-primary-subtle text-primary">Your rate</span>
                        @elseif($row['onlineRate'] !== null)
                            <span class="badge bg-success-subtle text-success">Online rate</span>
                        @else
                            <span class="badge bg-danger-subtle text-danger">No rate</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center text-muted py-4">No trading country uses another currency than INR.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($currencyRates !== [])
    <div class="text-end">
        <button type="submit" form="currency-rates-form" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Save Currency Rates</button>
    </div>
    @endif
</div>
