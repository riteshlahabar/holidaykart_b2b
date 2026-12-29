@php
    $length = mb_strlen($plan->title);
    $titleSize = $length <= 26 ? 46 : ($length <= 50 ? 37 : ($length <= 90 ? 29 : ($length <= 140 ? 23 : 17)));
    $nameSize = mb_strlen($voucher->client) <= 40 ? 26 : 18;
    $end = $voucher->end();
    $isLonger = $end !== null && $end->gt($voucher->start);
@endphp
<div class="cover {{ $voucher->photo ? '' : 'plain' }}">
    @if($voucher->photo)
        <img class="cover-photo" src="{{ $voucher->photo }}" alt="">
    @else
        @foreach([[150, -55, -25], [108, -34, -4], [66, -13, 17]] as [$size, $bottom, $right])
            <div class="sun" style="width: {{ $size }}mm; height: {{ $size }}mm; border-radius: {{ $size / 2 }}mm; bottom: {{ $bottom }}mm; right: {{ $right }}mm;"></div>
        @endforeach
    @endif
    <div class="cover-text wrap">
        <h1 style="font-size: {{ $titleSize }}pt;">{{ $plan->title }}</h1>
        <p>{{ implode(' · ', array_filter([Str::limit($plan->places, 120, '…', preserveWords: true), $plan->length->label])) }}</p>
    </div>
</div>
<div class="brand">
    @if($brand['logo_path'])
        <img src="{{ $brand['logo_path'] }}" alt="{{ $brand['name'] }}">
    @else
        <div class="title">{{ $brand['name'] }}</div>
    @endif
</div>
<div class="cover-space {{ $voucher->photo ? '' : 'plain' }}"></div>

<div class="client wrap">
    <div class="soft">Travel voucher for</div>
    <div class="title" style="font-size: {{ $nameSize }}pt;">{{ $voucher->client }}</div>
</div>
<table class="facts">
    <tr>
        <td>
            <p>{{ $isLonger ? 'Travel dates' : 'Travel date' }}</p>
            <strong>{{ $voucher->start->format('d/m/Y') }}{{ $isLonger ? ' to '.$end->format('d/m/Y') : '' }}</strong>
        </td>
        <td class="gap"></td>
        <td>
            <p>Guests</p>
            <strong>{{ $voucher->guests }}</strong>
        </td>
        <td class="gap"></td>
        <td>
            <p>Booking ID</p>
            <strong>{{ $voucher->reference }}</strong>
        </td>
    </tr>
</table>
