<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $isPaid ? 'Transfer Booking Confirmation' : 'Transfer Booking Received' }}</title>
    <style>
        body {
            font-family: 'Segoe UI', Helvetica, Arial, sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: antialiased;
        }
        .container {
            max-width: 600px;
            margin: 40px auto;
            background: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid #eef2f5;
        }
        .header {
            background-color: #0b132b;
            color: #ffffff;
            padding: 30px 40px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        .content {
            padding: 40px;
            color: #333333;
            line-height: 1.6;
        }
        .content h2 {
            margin-top: 0;
            color: #0b132b;
            font-size: 20px;
            font-weight: 600;
        }
        .badge {
            display: inline-block;
            padding: 6px 16px;
            font-size: 14px;
            font-weight: 600;
            border-radius: 50px;
            margin-bottom: 25px;
            text-transform: uppercase;
        }
        .badge-success {
            background-color: #d3f9d8;
            color: #2b8a3e;
        }
        .badge-warning {
            background-color: #fff3bf;
            color: #e67e22;
        }
        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin: 25px 0;
            background-color: #fafbfc;
            border-radius: 8px;
            overflow: hidden;
        }
        .details-table td {
            padding: 14px 20px;
            border-bottom: 1px solid #f1f3f5;
            font-size: 14px;
        }
        .details-table tr:last-child td {
            border-bottom: none;
        }
        .details-label {
            font-weight: 600;
            color: #666666;
            width: 35%;
        }
        .details-value {
            color: #111111;
        }
        .footer {
            background-color: #fafbfc;
            text-align: center;
            padding: 20px 40px;
            font-size: 12px;
            color: #888888;
            border-top: 1px solid #f1f3f5;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{{ \App\Models\Setting::get('site_name', 'HolidayKart') }}</h1>
        </div>
        <div class="content">
            <h2>{{ $isPaid ? 'Transfer Booking Confirmed' : 'Transfer Booking Received' }}</h2>
            
            <div class="badge badge-{{ $isPaid ? 'success' : 'warning' }}">
                {{ $booking->status }}
            </div>
            
            <p>Dear {{ $booking->customer_name }},</p>
            <p>Thank you for booking with {{ \App\Models\Setting::get('site_name', 'HolidayKart') }}! Your airport/hotel transfer {{ $isPaid ? 'is confirmed. Please find your booking details below. Your confirmation ticket PDF is attached to this email.' : 'booking has been received. It will be confirmed after payment. Please find your booking details below.' }}</p>
            
            <table class="details-table">
                <tr>
                    <td class="details-label">Booking Reference</td>
                    <td class="details-value" style="font-weight: bold;">{{ $booking->booking_ref }}</td>
                </tr>
                <tr>
                    <td class="details-label">Route</td>
                    <td class="details-value">{{ $booking->transferRoute?->title ?? 'Custom Route' }}</td>
                </tr>
                <tr>
                    <td class="details-label">Pickup Location</td>
                    <td class="details-value">{{ $booking->pickupLabel() }}</td>
                </tr>
                <tr>
                    <td class="details-label">Drop-off Location</td>
                    <td class="details-value">{{ $booking->dropoffLabel() }}</td>
                </tr>
                <tr>
                    <td class="details-label">Travel Date & Time</td>
                    <td class="details-value">{{ $booking->travel_date->format('d/m/Y') }} at {{ $booking->pickup_time }} HRS</td>
                </tr>
                <tr>
                    <td class="details-label">Passengers</td>
                    <td class="details-value">{{ $booking->passengersLabel() }}</td>
                </tr>
                <tr>
                    <td class="details-label">Vehicle Selected</td>
                    <td class="details-value">{{ $booking->vehiclesSelectionLabel() }}</td>
                </tr>
                @if($booking->flight_number)
                <tr>
                    <td class="details-label">Flight Number</td>
                    <td class="details-value">{{ $booking->flight_number }}</td>
                </tr>
                @endif
                <tr>
                    <td class="details-label">Amount Quoted</td>
                    <td class="details-value" style="font-weight: bold; color: #0b132b;">{{ \App\Support\CurrencyFormatter::formatForTransferBooking($booking, $booking->quoted_price) }}</td>
                </tr>
            </table>
            
            <p style="font-size: 13px; color: #666666; margin-top: 30px;">
                @if($isPaid) Our driver details will be assigned and shared with you shortly via WhatsApp and email. @endif If you have any questions, feel free to contact us.
            </p>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} {{ \App\Models\Setting::get('site_name', 'HolidayKart') }}. All rights reserved.
        </div>
    </div>
</body>
</html>
