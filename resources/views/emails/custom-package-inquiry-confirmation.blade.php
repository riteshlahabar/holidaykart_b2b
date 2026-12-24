<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inquiry Received</title>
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
            background: linear-gradient(135deg, #012f63, #071525);
            color: #ffffff;
            padding: 30px 40px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 22px;
            font-weight: 600;
        }
        .content {
            padding: 36px 40px;
            color: #333333;
            line-height: 1.6;
        }
        .content h2 {
            margin: 0 0 12px;
            color: #012f63;
            font-size: 18px;
            font-weight: 600;
        }
        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background-color: #fafbfc;
            border-radius: 8px;
            overflow: hidden;
        }
        .details-table td {
            padding: 12px 16px;
            border-bottom: 1px solid #f1f3f5;
            font-size: 14px;
        }
        .details-table tr:last-child td {
            border-bottom: none;
        }
        .details-label {
            color: #6c757d;
            width: 40%;
            font-weight: 600;
        }
        .highlight {
            color: #F47B20;
            font-weight: 700;
        }
        .footer {
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid #eef2f5;
            font-size: 13px;
            color: #868e96;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Inquiry Received</h1>
        </div>
        <div class="content">
            <h2>Hi {{ $inquiryData['contact_name'] }},</h2>
            <p>
                Thank you for building a custom package with us. We have received your inquiry and our team will
                review your itinerary and get back to you shortly.
            </p>

            <table class="details-table">
                <tr>
                    <td class="details-label">Trip</td>
                    <td>{{ $inquiryData['title'] }}</td>
                </tr>
                <tr>
                    <td class="details-label">Travel date</td>
                    <td>{{ $inquiryData['travel_date'] }}</td>
                </tr>
                <tr>
                    <td class="details-label">Passengers</td>
                    <td>{{ $inquiryData['passengers_label'] }}</td>
                </tr>
                <tr>
                    <td class="details-label">Estimated total</td>
                    <td class="highlight">
                        {{ $inquiryData['currency_symbol'] }}{{ number_format((float) $inquiryData['total_price'], 2) }}
                        ({{ $inquiryData['currency_code'] }})
                    </td>
                </tr>
            </table>

            <p>
                This estimate is for inquiry purposes only and is not a confirmed booking. Our team may suggest
                adjustments based on availability.
            </p>

            <div class="footer">
                <p>If you have any questions, simply reply to this email.</p>
            </div>
        </div>
    </div>
</body>
</html>
