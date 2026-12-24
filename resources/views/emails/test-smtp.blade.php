<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMTP Connection Test</title>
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
        }
        .badge-success {
            background-color: #d3f9d8;
            color: #2b8a3e;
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
            <h1>{{ $websiteName }}</h1>
        </div>
        <div class="content">
            <h2>SMTP Connection Test</h2>
            
            <div class="badge badge-success">
                Active & Connected
            </div>
            
            <p>{{ $successMessage }}</p>
            
            <table class="details-table">
                <tr>
                    <td class="details-label">Website Name</td>
                    <td class="details-value">{{ $websiteName }}</td>
                </tr>
                <tr>
                    <td class="details-label">Date & Time</td>
                    <td class="details-value">{{ $dateTime }}</td>
                </tr>
                <tr>
                    <td class="details-label">Connection Status</td>
                    <td class="details-value" style="color: #2b8a3e; font-weight: bold;">
                        {{ $status }}
                    </td>
                </tr>
            </table>
            
            <p style="font-size: 13px; color: #666666; margin-top: 30px;">
                This email was sent automatically to verify the SMTP mail settings configured in your website's admin panel. If you did not initiate this test, please review your security settings.
            </p>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} {{ $websiteName }}. All rights reserved.
        </div>
    </div>
</body>
</html>
