@php
    /** @var float|int $amount */
    $amount = (float) ($amount ?? 0);
    $decimals = isset($decimals) ? (int) $decimals : 0;
    $tag = $tag ?? 'span';
    $class = trim($class ?? '');
    $id = $id ?? null;
    $prefix = $prefix ?? '';
    $suffix = $suffix ?? '';
    $role = $role ?? null;

    if (isset($package) && $package instanceof \App\Models\TravelPackage) {
        $currencyCode = $package->currencyCode();
        $symbol = $package->currencySymbol();
    } else {
        $currencyCode = strtoupper($currencyCode ?? 'INR');
        $symbol = $symbol ?? '₹';
    }

    $display = trim($prefix . $symbol . ' ' . number_format($amount, $decimals) . $suffix);
    $noConvert = !empty($noConvert);
@endphp
<{{ $tag }}
    @if($id) id="{{ $id }}" @endif
    @if($role) data-role="{{ $role }}" @endif
    class="hk-price{{ $class ? ' ' . $class : '' }}"
    data-hk-price="{{ $amount }}"
    data-hk-currency="{{ $currencyCode }}"
    data-hk-original-display="{{ $display }}"
    data-hk-decimals="{{ $decimals }}"
    @if($noConvert) data-hk-no-convert="1" @endif
>{{ $display }}</{{ $tag }}>
