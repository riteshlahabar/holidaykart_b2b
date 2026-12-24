<?php

namespace Modules\Shared\Currency;

use App\Models\Setting;
use Modules\Shared\Currency\Contracts\ExchangeRates;

/** Uses the rates an admin has set, and the online rate for every other currency. */
final class ManualRates implements ExchangeRates
{
    /** JSON object of INR per 1 unit, e.g. {"THB":"2.6500"}. */
    public const SETTING_KEY = 'currency_manual_rates';

    /** @var array<string, float>|null Read once per request, so one checkout never mixes two rates. */
    private ?array $inrPerUnit = null;

    public function __construct(private readonly ExchangeRates $online) {}

    public function rate(string $from, string $to): float
    {
        $from = strtoupper(trim($from));
        $to = strtoupper(trim($to));

        return $from === $to ? 1.0 : $this->inInr($from) / $this->inInr($to);
    }

    private function inInr(string $currency): float
    {
        $this->inrPerUnit ??= RateTable::clean(Setting::get(self::SETTING_KEY));

        return $currency === 'INR' ? 1.0 : $this->inrPerUnit[$currency] ?? $this->online->rate($currency, 'INR');
    }
}
