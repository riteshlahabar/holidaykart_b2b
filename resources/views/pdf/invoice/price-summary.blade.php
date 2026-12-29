{{-- The lines always add up to the total, see Modules\Booking\Support\Invoice\InvoicePrice. --}}
@php $price = $invoice->price; @endphp
<table class="summary-table">
    <tr>
        <td>Subtotal:</td>
        <td class="amount">{{ $price->format($price->subtotal) }}</td>
    </tr>
    @foreach($price->taxes as $tax)
    <tr>
        <td>{{ $tax['label'] }}:</td>
        <td class="amount">{{ $price->format($tax['amount']) }}</td>
    </tr>
    @endforeach
    @if($price->points > 0)
    <tr>
        <td>Points Discount:</td>
        <td class="amount">-{{ $price->format($price->points) }}</td>
    </tr>
    @endif
    @if($price->discount > 0)
    <tr>
        <td>Coupon / Other Discount:</td>
        <td class="amount">-{{ $price->format($price->discount) }}</td>
    </tr>
    @endif
    @if($price->adjustment > 0)
    <tr>
        <td>Price Adjustment:</td>
        <td class="amount">{{ $price->format($price->adjustment) }}</td>
    </tr>
    @endif
    <tr class="total-row">
        <td>Amount Paid:</td>
        <td class="amount">{{ $price->format($price->total) }}</td>
    </tr>
</table>
