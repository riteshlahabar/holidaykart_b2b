<?php

namespace Modules\Admin\Actions;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Modules\Admin\Services\CurrencyRateTable;
use Modules\Shared\Currency\ManualRates;
use Modules\Shared\Currency\OnlineRates;

class UpdateCurrencyRates
{
    private const WARN_ABOVE_PERCENT = 10;

    public function __construct(
        private readonly CurrencyRateTable $table,
        private readonly OnlineRates $online,
    ) {}

    /**
     * @param  array<string, string>  $rates  INR per 1 unit; a currency that is left out uses the online rate
     * @return list<string> warnings about rates that look like a typing mistake
     */
    public function handle(array $rates, User $admin): array
    {
        $old = $this->table->ownRates();

        Setting::set(ManualRates::SETTING_KEY, $rates);

        foreach (array_keys($old + $rates) as $currency) {
            if (($old[$currency] ?? null) !== ($rates[$currency] ?? null)) {
                Log::info('Currency rate changed.', [
                    'user_id' => $admin->id,
                    'currency' => $currency,
                    'from' => $old[$currency] ?? 'online',
                    'to' => $rates[$currency] ?? 'online',
                ]);
            }
        }

        return $this->warnings($rates);
    }

    /** @return list<string> */
    private function warnings(array $rates): array
    {
        $warnings = [];

        foreach ($rates as $currency => $rate) {
            $online = $this->online->onlineInrRate($currency)['rate'] ?? null;
            $difference = $online === null ? 0.0 : abs((float) $rate - $online) / $online * 100;

            if ($difference > self::WARN_ABOVE_PERCENT) {
                $warnings[] = sprintf(
                    'Your %s rate (₹ %s) is %s%% away from the online rate (₹ %s). Please check it, because all %1$s prices use it.',
                    $currency, $rate, number_format($difference, 1), number_format($online, 4),
                );
            }
        }

        return $warnings;
    }
}
