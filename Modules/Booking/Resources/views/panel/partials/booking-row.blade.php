<tr>
    <td class="text-nowrap"><a class="f-w-600" href="{{ route('agent.bookings.show', $booking->routeParameters()) }}">{{ $booking->reference() }}</a></td>
    <td>{{ $booking->typeLabel() }}</td>
    <td>{{ $booking->customerName() }}<br><small class="text-muted">{{ $booking->phone() }}</small></td>
    <td>{{ $booking->title() }}</td>
    <td class="text-nowrap">{{ $booking->travelDate()?->format('d/m/Y') }}</td>
    <td class="text-nowrap">{{ $booking->bookedAt()?->format('d/m/Y H:i') }}</td>
    <td>@include('booking::panel.partials.status', ['status' => $booking->rawStatus()])</td>
    <td>{{ $booking->paymentStatus() }}</td>
    <td class="text-end text-nowrap">{{ $booking->money($booking->total()) }}</td>
    <td class="text-end text-nowrap">
        @if($booking->canBePaid())
            <a class="btn btn-primary btn-xs" href="{{ $booking->payUrl() }}">Pay now</a>
        @endif
        <a class="btn btn-outline-primary btn-xs" href="{{ route('agent.bookings.show', $booking->routeParameters()) }}" title="View" aria-label="View {{ $booking->reference() }}"><i class="fa fa-eye"></i></a>
        @if($booking->voucherUrl())
            <a class="btn btn-outline-primary btn-xs" href="{{ $booking->voucherUrl() }}" title="Download Voucher" aria-label="Download Voucher of {{ $booking->reference() }}"><i class="fa fa-suitcase"></i></a>
            <a class="btn btn-outline-primary btn-xs" href="{{ $booking->pdfUrl() }}" target="_blank" rel="noopener" title="Download Invoice" aria-label="Download Invoice of {{ $booking->reference() }}"><i class="fa fa-file-pdf"></i></a>
        @elseif($booking->hasPdf())
            <a class="btn btn-outline-primary btn-xs" href="{{ $booking->pdfUrl() }}" target="_blank" rel="noopener" title="PDF" aria-label="PDF of {{ $booking->reference() }}"><i class="fa fa-file-pdf"></i></a>
        @endif
    </td>
</tr>
