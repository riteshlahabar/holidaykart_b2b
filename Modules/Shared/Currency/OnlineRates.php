<?php

namespace Modules\Shared\Currency;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\Shared\Currency\Contracts\ExchangeRates;

/** Daily rates from a public service. When it is down, the last good rates are used for up to 72 hours. */
final class OnlineRates implements ExchangeRates
{
    private const API_URL = 'https://open.er-api.com/v6/latest/USD';

    private const CACHE_KEY = 'hk_exchange_rates_usd';

    private const LAST_GOOD_KEY = 'hk_exchange_rates_last_good';

    /** Stops every page from waiting for a broken service. */
    private const FAILED_KEY = 'hk_exchange_rates_failed';

    private const MAX_AGE_HOURS = 72;

    /** @var array<string, float>|null Units per US dollar, kept for the request so one checkout never mixes two rates. */
    private ?array $perUsd = null;

    public function __construct(private readonly Repository $cache) {}

    public function rate(string $from, string $to): float
    {
        $this->perUsd ??= $this->load();

        if (! isset($this->perUsd[$from], $this->perUsd[$to])) {
            throw RateUnavailable::between($from, $to);
        }

        return $this->perUsd[$to] / $this->perUsd[$from];
    }

    /**
     * For the admin form, which shows the online rate next to the admin's own. Null when no rate is available.
     *
     * @return array{rate: float, fetched_at: ?CarbonImmutable}|null INR per unit; the time is UTC
     */
    public function onlineInrRate(string $currency): ?array
    {
        try {
            $rate = $this->rate(strtoupper(trim($currency)), 'INR');
        } catch (RateUnavailable) {
            return null;
        }

        $fetchedAt = $this->cache->get(self::LAST_GOOD_KEY)['fetched_at'] ?? null;

        return ['rate' => $rate, 'fetched_at' => $fetchedAt ? CarbonImmutable::createFromTimestampUTC($fetchedAt) : null];
    }

    /** @return array<string, float> */
    private function load(): array
    {
        $cached = RateTable::clean($this->cache->get(self::CACHE_KEY));

        if ($cached !== []) {
            return $cached;
        }

        $fetched = $this->cache->has(self::FAILED_KEY) ? [] : $this->fetch();

        return $fetched !== [] ? $fetched : $this->lastGood();
    }

    /** @return array<string, float> */
    private function fetch(): array
    {
        $rates = [];

        try {
            $response = Http::timeout(5)->get(self::API_URL);
            $rates = $response->successful() ? RateTable::clean($response->json('rates')) : [];
        } catch (ConnectionException) {
            // Handled below like any other failed fetch.
        }

        if ($rates === []) {
            Log::warning('Exchange rates could not be fetched.');
            $this->cache->put(self::FAILED_KEY, true, now()->addMinute());

            return [];
        }

        $this->cache->put(self::CACHE_KEY, $rates, now()->addDay());
        $this->cache->forever(self::LAST_GOOD_KEY, ['rates' => $rates, 'fetched_at' => now()->getTimestamp()]);

        return $rates;
    }

    /** @return array<string, float> */
    private function lastGood(): array
    {
        $saved = $this->cache->get(self::LAST_GOOD_KEY);
        $oldest = now()->subHours(self::MAX_AGE_HOURS)->getTimestamp();

        return is_array($saved) && ($saved['fetched_at'] ?? 0) >= $oldest ? RateTable::clean($saved['rates'] ?? null) : [];
    }
}
