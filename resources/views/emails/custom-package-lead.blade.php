<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Custom Package Enquiry</title>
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
        .meta {
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid #eef2f5;
            font-size: 12px;
            color: #868e96;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>New Custom Package Enquiry</h1>
        </div>
        <div class="content">
            <p>This guest started a custom package enquiry on the website. They will add transfers and activities next.</p>

            <h2>Guest Details</h2>
            <table class="details-table">
                <tr>
                    <td class="details-label">Name</td>
                    <td>{{ $leadData['contact_name'] }}</td>
                </tr>
                <tr>
                    <td class="details-label">Email</td>
                    <td><a href="mailto:{{ $leadData['contact_email'] }}">{{ $leadData['contact_email'] }}</a></td>
                </tr>
                <tr>
                    <td class="details-label">Phone</td>
                    <td>
                        @if(!empty($leadData['contact_phone']))
                            <a href="tel:{{ $leadData['contact_phone'] }}">{{ $leadData['contact_phone'] }}</a>
                        @else
                            —
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="details-label">Travel date</td>
                    <td>{{ $leadData['travel_date'] }}</td>
                </tr>
                <tr>
                    <td class="details-label">Passengers</td>
                    <td>{{ $leadData['passengers_label'] }}</td>
                </tr>
            </table>

            <h2>Trip plan</h2>
            <ul class="item-list">
                @foreach(($leadData['cities'] ?? []) as $row)
                    <li>
                        <strong>{{ $row['city'] }}</strong>
                        — {{ (int) ($row['nights'] ?? 1) }} night{{ (int) ($row['nights'] ?? 1) !== 1 ? 's' : '' }}
                        @if(!empty($row['transfer_city']))
                            · Transfer city: {{ $row['transfer_city'] }}
                        @endif
                    </li>
                @endforeach
            </ul>

            <div class="meta">
                <p><strong>Submitted:</strong> {{ $meta['submitted_at']->timezone('Asia/Kolkata')->format('d/m/Y H:i') }}</p>
                <p><strong>Page URL:</strong> {{ $meta['page_url'] }}</p>
                <p><strong>IP Address:</strong> {{ $meta['ip'] }}</p>
            </div>
        </div>
    </div>
</body>
</html>
