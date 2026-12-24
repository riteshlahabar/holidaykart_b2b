<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $save->title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #333; font-size: 13px; line-height: 1.5; }
        .wrap { padding: 24px; }
        .muted { color: #666; font-size: 12px; }
        .banner { background: #fff7e6; border: 1px solid #f5c16c; padding: 10px 12px; margin: 16px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f5f5f5; color: #012f63; }
        .right { text-align: right; }
        .totals { width: 280px; margin-left: auto; margin-top: 16px; }
    </style>
</head>
<body>
<div class="wrap">
    @include('pdf.partials.brand-header', ['label' => 'Estimate'])
    <p class="muted">Custom package estimate</p>
    <h2 style="margin: 16px 0 4px; font-size: 16px;">{{ $save->title }}</h2>
    <div class="banner">
        <strong>Valid for 7 days.</strong>
        This save expires on {{ $save->expires_at?->timezone('Asia/Kolkata')->format('d/m/Y') }}. After 7 days it is auto-deleted.
    </div>
    <p>
        Guest: {{ $save->contact_name }} · {{ $save->contact_email }} · {{ $save->contact_phone }}<br>
        Travel date: {{ $save->travel_date->format('d/m/Y') }} ·
        {{ $save->days }} day{{ $save->days > 1 ? 's' : '' }} ·
        {{ $save->adults }} adult{{ $save->adults !== 1 ? 's' : '' }}
        @if($save->children) · {{ $save->children }} child{{ $save->children !== 1 ? 'ren' : '' }} @endif
        @if($save->infants) · {{ $save->infants }} infant{{ $save->infants !== 1 ? 's' : '' }} @endif
    </p>

    <table>
        <thead>
            <tr>
                <th>Day</th>
                <th>Type</th>
                <th>Item</th>
                <th class="right">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach(($save->days_data ?? []) as $day)
                @foreach(($day['items'] ?? []) as $item)
                    <tr>
                        <td>Day {{ $day['day'] ?? '' }}@if(!empty($day['city'])) · {{ $day['city'] }}@endif</td>
                        <td>{{ ucfirst($item['type'] ?? '') }}</td>
                        <td>{{ $item['title'] ?? '' }}</td>
                        <td class="right">{{ $save->currency_symbol }}{{ number_format((float) ($item['quote']['subtotal'] ?? 0), 2) }}</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Subtotal</td>
            <td class="right">{{ $save->currency_symbol }}{{ number_format((float) $save->subtotal, 2) }}</td>
        </tr>
        <tr>
            <td>Tax</td>
            <td class="right">{{ $save->currency_symbol }}{{ number_format((float) $save->tax_amount, 2) }}</td>
        </tr>
        <tr>
            <th>Total</th>
            <th class="right">{{ $save->currency_symbol }}{{ number_format((float) $save->total_amount, 2) }} {{ $save->currency_code }}</th>
        </tr>
    </table>
</div>
</body>
</html>
