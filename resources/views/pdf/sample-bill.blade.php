<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Sample bill</title>
    <style>body { font-family: DejaVu Sans, sans-serif; color: #333; } h1 { color: #012f63; } td { padding: 6px 12px 6px 0; }</style>
</head>
<body>
    <h1>{{ $brand['name'] }}</h1>
    <p>This is a sample bill to test WhatsApp. It is not a real booking.</p>
    <table>
        <tr><td>Booking:</td><td>TRF-TEST</td></tr>
        <tr><td>Customer:</td><td>Sample Customer</td></tr>
        <tr><td>Date:</td><td>{{ now('Asia/Kolkata')->format('d/m/Y') }}</td></tr>
    </table>
</body>
</html>
