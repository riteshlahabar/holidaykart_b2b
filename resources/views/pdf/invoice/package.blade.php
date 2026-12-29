{{-- A package or activity from the catalogue. --}}
<table class="details-table">
    <thead>
        <tr>
            <th>Package Description</th>
            <th class="center">Guests</th>
            <th class="right">Unit Price</th>
            <th class="right">Total</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>
                <strong>{{ $invoice->title() }}</strong>
                @foreach($invoice->details() as $detail)
                <br><span class="muted">{{ $detail }}</span>
                @endforeach
            </td>
            <td class="center">{{ $booking->persons }}</td>
            {{-- Before tax and discounts, so it matches the subtotal below. --}}
            <td class="right">{{ $invoice->unitPrice() }}</td>
            <td class="right">{{ $invoice->price->format($invoice->price->subtotal) }}</td>
        </tr>
    </tbody>
</table>
