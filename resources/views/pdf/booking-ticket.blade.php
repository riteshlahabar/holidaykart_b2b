<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Booking Confirmation - {{ $booking->booking_id }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #333;
            line-height: 1.5;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        .title {
            text-align: center;
            margin: 20px 0;
            color: #012f63;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .details-table th, .details-table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
            font-size: 13px;
        }
        .details-table th {
            background-color: #f5f5f5;
            font-weight: bold;
            color: #012f63;
        }
        .summary-box {
            float: right;
            width: 300px;
            margin-top: 20px;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
        }
        .summary-table td {
            padding: 8px 10px;
            font-size: 13px;
        }
        .summary-table .total-row td {
            font-weight: bold;
            font-size: 16px;
            border-top: 2px solid #012f63;
            color: #012f63;
        }
        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 11px;
            color: #999;
            border-top: 1px solid #ddd;
            padding-top: 20px;
        }
    </style>
</head>
<body>
    @php
        $package = $booking->package;
        $package?->loadMissing('tradingCountry');
        $fmt = fn($amount) => \App\Support\CurrencyFormatter::formatPdfForBooking($booking, $amount);
        $persons = max(1, (int) $booking->persons);
        // Final payable amount (after tax / coupon / points), not package base unit × guests.
        $finalTotal = (float) $booking->total_amount;
        $finalUnit = round($finalTotal / $persons, 2);
    @endphp
    <div class="container">
        @include('pdf.partials.brand-header', ['label' => 'Invoice'])

        <h2 class="title">Booking Confirmation Ticket</h2>
        @if($booking->display_currency_code && $package && strtoupper($booking->display_currency_code) !== strtoupper(\App\Support\CurrencyFormatter::codeForPackage($package)))
        <p style="text-align: center; font-size: 11px; color: #666; margin: -10px 0 15px;">
            Prices shown in {{ strtoupper($booking->display_currency_code) }} (approximate). Booking is charged in {{ strtoupper(\App\Support\CurrencyFormatter::codeForPackage($package)) }}.
        </p>
        @endif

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
                <td>{{ $booking->created_at->timezone('Asia/Kolkata')->format('d/m/Y') }}</td>
            </tr>
            <tr>
                <td><strong>Phone:</strong></td>
                <td>{{ $booking->phone }}</td>
                <td><strong>Travel Date:</strong></td>
                <td>{{ $booking->travel_date->format('d/m/Y') }}</td>
            </tr>
        </table>

        <table class="details-table">
            <thead>
                <tr>
                    <th>Package Description</th>
                    <th style="text-align: center;">Guests</th>
                    <th style="text-align: right;">Unit Price</th>
                    <th style="text-align: right;">Total</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong>{{ $booking->package->title ?? 'N/A' }}</strong><br>
                        <span style="font-size: 11px; color: #666;">Location: {{ $booking->package->location ?? 'N/A' }} | Duration: {{ $booking->package->duration ?? 'N/A' }}</span>
                        @if(($booking->activity_meta['booking_type'] ?? 'full') === 'ticket_only')
                        <br><span style="font-size: 11px; color: #666;">Booking: Entry Ticket Only</span>
                        @endif
                        @if(!empty($booking->activity_meta['selected_service_mode']))
                        <br><span style="font-size: 11px; color: #666;">Service: {{ strtoupper($booking->activity_meta['selected_service_mode']) }}</span>
                        @endif
                        @if(!empty($booking->activity_meta['route_title']))
                        <br><span style="font-size: 11px; color: #666;">Route: {{ $booking->activity_meta['route_title'] }}</span>
                        @endif
                        @if(!empty($booking->activity_meta['selected_spots']))
                        <br><span style="font-size: 11px; color: #666;">Add-ons: {{ implode(', ', $booking->activity_meta['selected_spots']) }}</span>
                        @endif
                    </td>
                    <td style="text-align: center;">{{ $booking->persons }}</td>
                    <td style="text-align: right;">{{ $fmt($finalUnit) }}</td>
                    <td style="text-align: right;">{{ $fmt($finalTotal) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="summary-box">
            <table class="summary-table">
                <tr>
                    <td>Subtotal:</td>
                    <td style="text-align: right;">{{ $fmt($booking->subtotal_amount ?: $finalTotal) }}</td>
                </tr>
                @if($booking->tax_breakdown)
                    @foreach($booking->tax_breakdown as $taxLine)
                    <tr>
                        <td>{{ $taxLine['name'] ?? 'Tax' }} ({{ number_format($taxLine['percentage'] ?? 0, 2) }}%):</td>
                        <td style="text-align: right;">{{ $fmt($taxLine['amount'] ?? 0) }}</td>
                    </tr>
                    @endforeach
                @elseif($booking->tax_amount > 0)
                <tr>
                    <td>Tax:</td>
                    <td style="text-align: right;">{{ $fmt($booking->tax_amount) }}</td>
                </tr>
                @endif
                @if($booking->points_redeemed > 0)
                <tr>
                    <td>Points Discount:</td>
                    <td style="text-align: right;">-{{ $fmt($booking->points_redeemed * \App\Models\Setting::get('points_value', 1.0)) }}</td>
                </tr>
                @endif
                <tr class="total-row">
                    <td>Amount Paid:</td>
                    <td style="text-align: right;">{{ $fmt($booking->total_amount) }}</td>
                </tr>
            </table>
        </div>

        <div style="clear: both;"></div>

        @if($booking->notes)
        <div style="margin-top: 30px; border: 1px solid #ddd; padding: 15px; border-radius: 4px; page-break-inside: avoid;">
            <strong style="color: #012f63; font-size: 13px;">Special Instructions:</strong>
            <p style="margin: 5px 0 0; font-size: 12px; color: #555;">{{ $booking->notes }}</p>
        </div>
        @endif

        <div class="footer">
            Thank you for choosing {{ $brand['name'] }}! We wish you a safe and memorable journey.<br>
            For any queries or modifications, please contact us at {{ $brand['email'] }} or {{ $brand['phone'] }}.
        </div>
    </div>
</body>
</html>
