<div class="card">
    <div class="card-header"><h5 class="mb-0">Sales</h5><small class="text-muted">Excluding cancelled bookings</small></div>
    <div class="card-body">
        @forelse($sales as $line)
            @php $symbol = \App\Support\ExchangeRateService::symbol($line->currency); @endphp
            <div class="d-flex justify-content-between align-items-center py-2 {{ $loop->last ? '' : 'border-bottom' }}">
                <span>{{ $line->currency }}@if($line->currency !== 'INR')<br><small class="text-muted">Rate not available</small>@endif</span>
                <span class="text-end">
                    <strong>{{ $symbol }} {{ number_format((float) $line->sales, 2) }}</strong><br>
                    <small class="text-muted">Tax included: {{ $symbol }} {{ number_format((float) $line->tax, 2) }}</small>
                </span>
            </div>
        @empty
            <p class="text-muted mb-0">No sales yet.</p>
        @endforelse
    </div>
</div>
