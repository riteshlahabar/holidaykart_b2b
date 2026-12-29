{{-- Tour voucher for the client. Needs $voucher (Modules\Booking\Support\Voucher\Voucher) and $brand. Never print an amount here. --}}
@php
    $plan = $voucher->plan;
    $weeks = $voucher->weeks();
    $marked = fn (string $mark, array $services): array => array_map(fn (string $text): array => ['mark' => $mark, 'text' => $text], $services);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $plan->title }} - {{ $voucher->client }}</title>
    @include('pdf.voucher.styles')
</head>
<body>
    <div class="footer"><strong>{{ $brand['name'] }}</strong>&nbsp;&nbsp; {{ $brand['phone'] }}</div>

    @include('pdf.voucher.cover')
    @includeWhen($weeks !== [], 'pdf.voucher.calendar')
    @if($plan->days !== [])<div class="new-page"></div>@endif

    @include('pdf.voucher.lists', ['lists' => [['heading' => 'Trip highlights', 'cells' => $plan->highlights]]])
    @includeWhen($plan->days !== [], 'pdf.voucher.days')
    @includeWhen($plan->stays !== [], 'pdf.voucher.stays')
    @include('pdf.voucher.lists', ['lists' => [
        ['heading' => 'Transfers', 'cells' => $plan->transfers],
        ['heading' => 'Meals', 'cells' => $plan->meals],
    ]])

    {{-- Kept together when short, so the contact details never stand alone on the last page. --}}
    <div class="{{ $voucher->hasShortEnding() ? 'keep' : '' }}">
        @include('pdf.voucher.lists', ['lists' => [
            ['heading' => 'Included', 'cells' => $marked('yes', $plan->included)],
            ['heading' => 'Not included', 'cells' => $marked('no', $plan->excluded)],
        ]])
        @includeWhen($voucher->notes !== '', 'pdf.voucher.notes')
        @include('pdf.voucher.contact')
    </div>
</body>
</html>
