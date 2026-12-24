<?php

namespace Modules\Admin\Services;

use App\Models\Setting;
use Modules\Admin\Repositories\TradingCountryRepository;
use Modules\Shared\Currency\ManualRates;
use Modules\Shared\Currency\OnlineRates;

/** Rows of the "Currency Rates" tab: the online rate next to the admin's own rate. */
class CurrencyRateTable
{
    public function __construct(
        private readonly TradingCountryRepository $countries,
        private readonly OnlineRates $online,
    ) {}

    /** @return list<array{currency: string, onlineRate: ?float, fetchedAt: ?string, ownRate: string}> */
    public function rows(): array
    {
        $own = $this->ownRates();

        return array_map(function (string $currency) use ($own): array {
            $online = $this->online->onlineInrRate($currency);

            return [
                'currency' => $currency,
                'onlineRate' => $online['rate'] ?? null,
                'fetchedAt' => ($online['fetched_at'] ?? null)?->timezone('Asia/Kolkata')->format('d/m/Y H:i'),
                'ownRate' => $own[$currency] ?? '',
            ];
        }, $this->countries->foreignCurrencies());
    }

    /** @return array<string, string> INR per 1 unit */
    public function ownRates(): array
    {
        $rates = Setting::get(ManualRates::SETTING_KEY, []);

        return is_array($rates) ? array_map('strval', $rates) : [];
    }
}
