<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Package Request Inquiry</title>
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
            <h1>New Package Request</h1>
        </div>
        <div class="content">
            <h2>Customer Details</h2>
            <table class="details-table">
                <tr>
                    <td class="details-label">Name</td>
                    <td>{{ $customerData['customer_name'] }}</td>
                </tr>
                <tr>
                    <td class="details-label">Email</td>
                    <td><a href="mailto:{{ $customerData['email'] }}">{{ $customerData['email'] }}</a></td>
                </tr>
                <tr>
                    <td class="details-label">Phone</td>
                    <td>{{ $customerData['phone'] }}</td>
                </tr>
                <tr>
                    <td class="details-label">Passengers</td>
                    <td>
                        @php
                            $adultsCount = (int) ($customerData['adults'] ?? 0);
                            $childrenCount = (int) ($customerData['children'] ?? 0);
                            $infantsCount = (int) ($customerData['infants'] ?? 0);
                            $passengerParts = [];
                            $passengerParts[] = $adultsCount . ' Adult' . ($adultsCount !== 1 ? 's' : '');
                            if ($childrenCount > 0) {
                                $passengerParts[] = $childrenCount . ' Child' . ($childrenCount !== 1 ? 'ren' : '');
                            }
                            if ($infantsCount > 0) {
                                $passengerParts[] = $infantsCount . ' Infant' . ($infantsCount !== 1 ? 's' : '');
                            }
                        @endphp
                        {{ $customerData['passengers'] }} total ({{ implode(', ', $passengerParts) }})
                    </td>
                </tr>
            </table>

            @if($activities->isNotEmpty())
            <h2>Selected Activities ({{ $activities->count() }})</h2>
            <ul class="item-list">
                @foreach($activities as $activity)
                <li>
                    <strong>{{ $activity->title }}</strong>
                    <span class="item-price">
                        — {{ $activity->currencySymbol() }}{{ number_format($activity->customerDisplayPrice(), 0) }}
                    </span>
                    @if($activity->location)
                        <br><small style="color:#6c757d;">{{ $activity->location }}</small>
                    @endif
                </li>
                @endforeach
            </ul>
            @endif

            @if($transfers->isNotEmpty())
            <h2>Selected Transfers ({{ $transfers->count() }})</h2>
            <ul class="item-list">
                @foreach($transfers as $transfer)
                @php $lowestPrice = $transfer->lowestVehiclePrice(); @endphp
                <li>
                    <strong>{{ $transfer->title }}</strong>
                    @if($lowestPrice)
                        <span class="item-price"> — from {{ $transfer->formattedPrice(\App\Support\PriceMarkup::apply($lowestPrice)) }}</span>
                    @endif
                </li>
                @endforeach
            </ul>
            @endif

            @if(!empty($customerData['notes']))
            <h2>Notes</h2>
            <div class="notes">{{ $customerData['notes'] }}</div>
            @endif

            <div class="meta">
                <p><strong>Submitted:</strong> {{ $meta['submitted_at']->timezone('Asia/Kolkata')->format('d/m/Y H:i') }}</p>
                <p><strong>Page URL:</strong> {{ $meta['page_url'] }}</p>
                <p><strong>IP Address:</strong> {{ $meta['ip'] }}</p>
                <p><strong>User Agent:</strong> {{ $meta['user_agent'] }}</p>
            </div>
        </div>
    </div>
</body>
</html>
