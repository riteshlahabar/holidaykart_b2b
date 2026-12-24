<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Custom Package Inquiry</title>
    <style>
        body {
            font-family: 'Segoe UI', Helvetica, Arial, sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: antialiased;
        }
        .container {
            max-width: 640px;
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
            margin: 28px 0 12px;
            color: #012f63;
            font-size: 16px;
            font-weight: 600;
            border-bottom: 2px solid #FFF3E8;
            padding-bottom: 8px;
        }
        .content h2:first-of-type {
            margin-top: 0;
        }
        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0 0;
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
            width: 38%;
            font-weight: 600;
        }
        .item-list {
            margin: 0;
            padding: 0;
            list-style: none;
        }
        .item-list li {
            padding: 10px 14px;
            margin-bottom: 8px;
            background: #FFF3E8;
            border-left: 4px solid #F47B20;
            border-radius: 0 6px 6px 0;
            font-size: 14px;
        }
        .item-price {
            color: #F47B20;
            font-weight: 600;
        }
        .meta {
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid #eef2f5;
            font-size: 12px;
            color: #868e96;
        }
        .notes {
            background: #f8f9fa;
            padding: 14px 16px;
            border-radius: 8px;
            font-size: 14px;
            white-space: pre-wrap;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>New Custom Package Inquiry</h1>
        </div>
        <div class="content">
            <h2>Guest Details</h2>
            <table class="details-table">
                <tr>
                    <td class="details-label">Name</td>
                    <td>{{ $inquiryData['contact_name'] }}</td>
                </tr>
                <tr>
                    <td class="details-label">Email</td>
                    <td><a href="mailto:{{ $inquiryData['contact_email'] }}">{{ $inquiryData['contact_email'] }}</a></td>
                </tr>
                <tr>
                    <td class="details-label">Phone</td>
                    <td>
                        @if(!empty($inquiryData['contact_phone']))
                            <a href="tel:{{ $inquiryData['contact_phone'] }}">{{ $inquiryData['contact_phone'] }}</a>
                        @else
                            —
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="details-label">Travel date</td>
                    <td>{{ $inquiryData['travel_date'] }}</td>
                </tr>
                <tr>
                    <td class="details-label">Cities</td>
                    <td>{{ $inquiryData['cities_label'] }}</td>
                </tr>
                <tr>
                    <td class="details-label">Duration</td>
                    <td>{{ $inquiryData['days'] }} day{{ (int) $inquiryData['days'] !== 1 ? 's' : '' }}</td>
                </tr>
                <tr>
                    <td class="details-label">Passengers</td>
                    <td>{{ $inquiryData['passengers_label'] }}</td>
                </tr>
                <tr>
                    <td class="details-label">Estimated total</td>
                    <td>
                        <span class="item-price">
                            {{ $inquiryData['currency_symbol'] }}{{ number_format((float) $inquiryData['total_price'], 2) }}
                        </span>
                        ({{ $inquiryData['currency_code'] }})
                    </td>
                </tr>
            </table>

            <h2>Day-wise plan</h2>
            <ul class="item-list">
                @foreach($inquiryData['days_data'] as $day)
                    <li>
                        <strong>Day {{ $day['day'] }}@if(!empty($day['city'])) — {{ $day['city'] }}@endif @if(!empty($day['transfer_city'])) · Transfer: {{ $day['transfer_city'] }}@endif</strong>
                        <ul style="margin: 8px 0 0; padding-left: 18px;">
                            @foreach($day['items'] as $item)
                                <li style="background: none; border: none; padding: 2px 0; margin: 0; list-style: disc;">
                                    {{ ucfirst($item['type']) }}: {{ $item['title'] }}
                                    @if(($item['type'] ?? '') === 'transfer' && !empty($item['vehicle_label']))
                                        ({{ $item['vehicle_label'] }} × {{ $item['vehicle_qty'] ?? 1 }})
                                    @endif
                                    — {{ $item['currency_symbol'] ?? $inquiryData['currency_symbol'] }}{{ number_format((float) ($item['quote']['subtotal'] ?? 0), 2) }}
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ul>

            @if(!empty($inquiryData['notes']))
            <h2>Notes</h2>
            <div class="notes">{{ $inquiryData['notes'] }}</div>
            @endif

            <div class="meta">
                <p><strong>Submitted:</strong> {{ $meta['submitted_at']->timezone('Asia/Kolkata')->format('d/m/Y H:i') }}</p>
                <p><strong>Page URL:</strong> {{ $meta['page_url'] }}</p>
                <p><strong>IP Address:</strong> {{ $meta['ip'] }}</p>
            </div>
        </div>
    </div>
</body>
</html>
