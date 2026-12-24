@php $record = $booking->record(); @endphp
<div class="card">
    <div class="card-header"><h5 class="mb-0">Payment Details</h5></div>
    <div class="card-body">
        @foreach(\Modules\Booking\Support\Panel\PriceLines::of($booking) as $line)
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">{{ $line['label'] }}</span><span>{{ $line['amount'] }}</span></div>
        @endforeach
        <div class="d-flex justify-content-between border-top pt-2"><strong>Total</strong><strong>{{ $booking->money($booking->total()) }}</strong></div>
        @if($booking->hasOtherTotalOnPdf())
            <div class="d-flex justify-content-between mt-1"><small class="text-muted">On the customer's PDF</small><small>{{ $booking->customerTotal() }}</small></div>
        @endif
        @php $charge = $booking->charge(); @endphp
        @if($charge->percent > 0)
            <div class="d-flex justify-content-between mt-2"><span class="text-muted">Your discount ({{ $charge->percent }}%)</span><span>- {{ $booking->price()->format($charge->discount()) }}</span></div>
            <div class="d-flex justify-content-between mt-1"><strong>You pay</strong><strong>{{ $booking->price()->format($charge->payable) }}</strong></div>
        @endif
        <hr>
        <div class="d-flex justify-content-between mb-2"><span class="text-muted">Status</span><span class="badge bg-{{ $booking->paymentStatus() === 'Paid' ? 'success' : 'warning' }}">{{ $booking->paymentStatus() }}</span></div>
        @if($record->payment_method)
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Method</span><span>{{ $record->payment_method }}</span></div>
        @endif
        @if($record->payment_transaction_id)
            <div class="d-flex justify-content-between"><span class="text-muted me-3">Txn ID</span><span class="text-end text-break">{{ $record->payment_transaction_id }}</span></div>
        @endif
        @if($booking->canBePaid())
            <a class="btn btn-primary w-100 mt-3" href="{{ $booking->payUrl() }}">Pay now</a>
        @endif
    </div>
</div>
