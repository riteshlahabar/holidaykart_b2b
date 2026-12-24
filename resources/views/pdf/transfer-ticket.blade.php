<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Transfer Confirmation - {{ $booking->booking_ref }}</title>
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
        $fmt = fn($amount) => \App\Support\CurrencyFormatter::formatPdfForTransferBooking($booking, $amount);
    @endphp
    <div class="container">
        @include('pdf.partials.brand-header', ['label' => 'Invoice'])

        <h2 class="title">Transfer Booking Confirmation</h2>

        <table class="details-table">
            <tr>
                <th colspan="2">Customer Details</th>
                <th colspan="2">Booking Details</th>
            </tr>
            <tr>
                <td><strong>Name:</strong></td>
                <td>{{ $booking->customer_name }}</td>
                <td><strong>Booking Ref:</strong></td>
                <td>{{ $booking->booking_ref }}</td>
            </tr>
            <tr>
                <td><strong>Email:</strong></td>
                <td>{{ $booking->customer_email }}</td>
                <td><strong>Booking Date:</strong></td>
                <td>{{ $booking->created_at->timezone('Asia/Kolkata')->format('d/m/Y') }}</td>
            </tr>
            <tr>
                <td><strong>Phone:</strong></td>
                <td>{{ $booking->customer_phone }}</td>
                <td><strong>Status:</strong></td>
                <td><span style="text-transform: uppercase; font-weight: bold; color: {{ $booking->status === 'confirmed' ? '#2e7d32' : '#e65100' }}">{{ $booking->status }}</span></td>
            </tr>
        </table>

        <table class="details-table">
            <thead>
                <tr>
                    <th colspan="2">Transfer Route Details</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="width: 30%;"><strong>Route:</strong></td>
                    <td>{{ $booking->transferRoute->title ?? 'Custom Route' }}</td>
                </tr>
                <tr>
                    <td><strong>Pickup Location:</strong></td>
                    <td>{{ $booking->pickupLabel() }}</td>
                </tr>
                <tr>
                    <td><strong>Drop-off Location:</strong></td>
                    <td>{{ $booking->dropoffLabel() }}</td>
                </tr>
                <tr>
                    <td><strong>Date & Time:</strong></td>
                    <td>{{ $booking->travel_date->format('d/m/Y') }} at {{ $booking->pickup_time }} HRS</td>
                </tr>
                @if($booking->flight_number)
                <tr>
                    <td><strong>Flight Number:</strong></td>
                    <td>{{ $booking->flight_number }}</td>
                </tr>
                @endif
                <tr>
                    <td><strong>Passengers:</strong></td>
                    <td>{{ $booking->passengersLabel() }}</td>
                </tr>
                <tr>
                    <td><strong>Transport Type:</strong></td>
                    <td>{{ $booking->vehiclesSelectionLabel() }}</td>
                </tr>
            </tbody>
        </table>

        <div class="summary-box">
            <table class="summary-table">
                <tr>
                    <td>Subtotal:</td>
                    <td style="text-align: right;">{{ $fmt($booking->subtotal_amount ?: $booking->quoted_price) }}</td>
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
                    <td>Amount:</td>
                    <td style="text-align: right;">{{ $fmt($booking->quoted_price) }}</td>
                </tr>
            </table>
        </div>

        <div style="clear: both;"></div>

        @if($booking->notes)
        <div style="margin-top: 30px; border: 1px solid #ddd; padding: 15px; border-radius: 4px;">
            <strong style="color: #012f63; font-size: 13px;">Special Instructions / Notes:</strong>
            <p style="margin: 5px 0 0; font-size: 12px; color: #555;">{!! nl2br(e($booking->notes)) !!}</p>
        </div>
        @endif

        <div class="footer">
            Thank you for booking your transfer with {{ $brand['name'] }}!<br>
            For any queries or updates regarding your transfer, please contact us at {{ $brand['email'] }} or {{ $brand['phone'] }}.
        </div>
    </div>
</body>
</html>
