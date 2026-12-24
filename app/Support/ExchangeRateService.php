<?php

namespace App\Support;

use Modules\Shared\Currency\CurrencyConverter;
use Modules\Shared\Currency\RateUnavailable;

/** Static entry point for Blade views. New code injects Modules\Shared\Currency\CurrencyConverter. */
class ExchangeRateService
{
    private const SYMBOLS = [
        'INR' => '₹',
        'THB' => '฿',
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
        'AUD' => 'A$',
        'SGD' => 'S$',
        'JPY' => '¥',
        'CNY' => '¥',
        'MYR' => 'RM',
        'AED' => 'AED',
        'IDR' => 'IDR',
        'VND' => 'VND',
    ];

    /** @throws RateUnavailable */
    public static function rate(string $fromCode, string $toCode): float
    {
        return app(CurrencyConverter::class)->rate($fromCode, $toCode);
    }

    /** @throws RateUnavailable instead of returning an amount in the wrong currency */
    public static function convert(float $amount, string $fromCode, string $toCode): float
    {
        return app(CurrencyConverter::class)->convert($amount, $fromCode, $toCode);
    }

    /**
     * Units per 1 INR of every known currency, for the currency switcher in the browser.
     *
     * @return array<string, float>
     */
    public static function ratesForBrowser(): array
    {
        $rates = array_map(
            fn (string $code) => app(CurrencyConverter::class)->rateForDisplay('INR', $code),
            array_combine(array_keys(self::SYMBOLS), array_keys(self::SYMBOLS)),
        );

        return array_filter($rates);
    }

    public static function formatForDisplay(float $amount, string $fromCode, ?string $displayCode = null, int $decimals = 0): string
    {
        [$value, $code] = self::inDisplayCurrency($amount, $fromCode, $displayCode);

        return self::symbol($code).' '.number_format($value, $decimals);
    }

    /**
     * The amount with the currency it is really in: the source currency when no rate is known.
     *
     * @param  float|null  $storedRate  Rate saved on the booking, so a ticket keeps showing the amount that was charged.
     * @return array{0: float, 1: string}
     */
    public static function inDisplayCurrency(float $amount, string $fromCode, ?string $displayCode, ?float $storedRate = null): array
    {
        $fromCode = strtoupper(trim($fromCode));
        $displayCode = strtoupper(trim((string) ($displayCode ?: $fromCode)));

        if ($displayCode === $fromCode) {
            return [$amount, $fromCode];
        }

        $rate = $storedRate ?: app(CurrencyConverter::class)->rateForDisplay($fromCode, $displayCode);

        return $rate === null ? [$amount, $fromCode] : [round($amount * $rate, 2), $displayCode];
    }

    public static function symbol(string $code): string
    {
        $code = strtoupper(trim($code));

        return self::SYMBOLS[$code] ?? $code;
    }
}
