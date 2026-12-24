<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $isPaid ? 'Booking Confirmation' : 'Booking Received' }}</title>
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
            <h2>{{ $isPaid ? 'Booking Confirmation' : 'Booking Received' }}</h2>
            
            <div class="badge badge-{{ $isPaid ? 'success' : 'warning' }}">
                {{ $booking->booking_status }}
            </div>
            
            <p>Dear {{ $booking->customer_name }},</p>
            <p>Thank you for choosing {{ \App\Models\Setting::get('site_name', 'HolidayKart') }}! Your booking for the package **{{ $booking->package->title ?? 'N/A' }}** {{ $isPaid ? 'is confirmed. Please find your details below. Your confirmation ticket PDF is attached to this email.' : 'has been received. It will be confirmed after payment. Please find your details below.' }}</p>
            
            <table class="details-table">
                <tr>
                    <td class="details-label">Booking ID</td>
                    <td class="details-value" style="font-weight: bold;">#{{ $booking->booking_id }}</td>
                </tr>
                <tr>
                    <td class="details-label">Package Name</td>
                    <td class="details-value">{{ $booking->package->title ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td class="details-label">Location</td>
                    <td class="details-value">{{ $booking->package->location ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td class="details-label">Travel Date</td>
                    <td class="details-value">{{ $booking->travel_date->format('d/m/Y') }}</td>
                </tr>
                <tr>
                    <td class="details-label">Guests</td>
                    <td class="details-value">{{ $booking->persons }} adults/children</td>
                </tr>
                <tr>
                    <td class="details-label">{{ $isPaid ? 'Amount Paid' : 'Total Amount' }}</td>
                    <td class="details-value" style="font-weight: bold; color: #0b132b;">{{ \App\Support\CurrencyFormatter::formatForBooking($booking, $booking->total_amount) }}</td>
                </tr>
            </table>
            
            <p style="font-size: 13px; color: #666666; margin-top: 30px;">
                We wish you an amazing journey!
            </p>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} {{ \App\Models\Setting::get('site_name', 'HolidayKart') }}. All rights reserved.
        </div>
    </div>
</body>
</html>
