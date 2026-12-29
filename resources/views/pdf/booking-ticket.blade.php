{{-- Invoice of a package booking. $invoice is Modules\Booking\Support\Invoice\Invoice, $brand comes from TicketPdf. --}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Booking Confirmation - {{ $booking->booking_id }}</title>
    @include('pdf.invoice.styles')
</head>
<body>
    {{-- First in the page, so it is printed at the bottom of every page. --}}
    <div class="footer">
        Thank you for choosing {{ $brand['name'] }}! We wish you a safe and memorable journey.<br>
        For any queries or modifications, please contact us at {{ $brand['email'] }} or {{ $brand['phone'] }}.
    </div>

    @include('pdf.partials.brand-header', ['label' => 'Invoice'])

    <h2 class="title">Booking Confirmation Ticket</h2>

    <table class="details-table">
        <tr>
            <th colspan="2">Customer Details</th>
            <th colspan="2">Booking Details</th>
        </tr>
        <tr>
            <td><strong>Name:</strong></td>
            <td>{{ $booking->customer_name }}</td>
            <td><strong>Booking ID:</strong></td>
            <td>#{{ $booking->booking_id }}</td>
        </tr>
        <tr>
            <td><strong>Email:</strong></td>
            <td>{{ $booking->email }}</td>
            <td><strong>Booking Date:</strong></td>
            <td>{{ $booking->created_at?->timezone('Asia/Kolkata')->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td><strong>Phone:</strong></td>
            <td>{{ $booking->phone }}</td>
            <td><strong>Travel Date:</strong></td>
            <td>{{ $booking->travel_date->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td><strong>Booking Status:</strong></td>
            <td>{{ ucfirst((string) $booking->booking_status) }}</td>
            <td><strong>Payment Status:</strong></td>
            <td>{{ ucfirst((string) $booking->payment_status) }}</td>
        </tr>
    </table>

    @include($invoice->isCustom() ? 'pdf.invoice.custom-itinerary' : 'pdf.invoice.package')
    @include('pdf.invoice.price-summary')

    @if($booking->notes)
    <div class="notes">
        <strong>Special Instructions:</strong>
        <p>{!! nl2br(e($invoice->notes())) !!}</p>
    </div>
    @endif
</body>
</html>
