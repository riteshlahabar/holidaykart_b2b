<?php

namespace Tests\Feature\BookingCore\Currency;

use App\Models\Setting;
use App\Models\TransferBooking;
use App\Support\CurrencyFormatter;
use App\Support\ExchangeRateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Modules\Shared\Currency\CurrencyConverter;
use Modules\Shared\Currency\ManualRates;
use Modules\Shared\Currency\OnlineRates;
use Modules\Shared\Currency\RateUnavailable;
use Tests\TestCase;

class ExchangeRatesTest extends TestCase
{
    use RefreshDatabase;

    private const RATES = ['rates' => ['USD' => 1, 'INR' => 80, 'THB' => 40, 'SGD' => 1.25]];

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Http::preventStrayRequests();
    }

    public function test_thb_sgd_and_inr_convert_with_the_online_rate(): void
    {
        Http::fake(['*' => Http::response(self::RATES)]);

        $this->assertSame(2000.0, $this->convert(1000, 'THB', 'INR'));
        $this->assertSame(6400.0, $this->convert(100, 'sgd', 'INR'));
        $this->assertSame(31.25, $this->convert(1000, 'THB', 'SGD'));
        $this->assertSame(1000.0, $this->convert(1000, 'INR', 'INR'));
        Http::assertSentCount(1);
    }

    public function test_the_rate_is_not_rounded_but_the_amount_is(): void
    {
        Http::fake(['*' => Http::response(['rates' => ['USD' => 1, 'INR' => 83.4567, 'THB' => 33.3333]])]);

        $this->assertEqualsWithDelta(2.503704, ExchangeRateService::rate('THB', 'INR'), 0.000001);
        $this->assertSame(25037.04, $this->convert(10000, 'THB', 'INR'));
    }

    public function test_last_good_rate_is_used_for_72_hours_only(): void
    {
        Http::fakeSequence()->push(self::RATES)->whenEmpty(Http::response('', 500));
        $this->convert(1, 'THB', 'INR');

        $this->travel(71)->hours();
        $this->assertSame(2000.0, $this->convert(1000, 'THB', 'INR'));

        $this->travel(2)->hours();
        $this->expectException(RateUnavailable::class);
        $this->convert(1000, 'THB', 'INR');
    }

    public function test_failure_without_a_last_good_rate_stops_and_is_retried_after_a_minute(): void
    {
        Http::fakeSequence()->push('', 500)->push(self::RATES);

        $this->assertNull($this->display('THB', 'INR'));
        $this->assertNull($this->display('THB', 'INR'));
        Http::assertSentCount(1);

        $this->travel(61)->seconds();
        $this->assertSame(2.0, $this->display('THB', 'INR'));
    }

    public function test_unreachable_service_is_a_failure_too(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->expectException(RateUnavailable::class);
        $this->convert(1000, 'THB', 'INR');
    }

    public function test_malformed_rates_are_ignored(): void
    {
        Http::fake(['*' => Http::response(['rates' => ['USD' => 1, 'INR' => 80, 'THB' => 0, 'SGD' => 'abc', 'EUR' => -1, 'GBP' => null, 'AUD' => '1.6']])]);

        foreach (['THB', 'SGD', 'EUR', 'GBP', 'XYZ'] as $code) {
            $this->assertNull($this->display($code, 'INR'), $code);
        }
        $this->assertSame(50.0, $this->display('AUD', 'INR'));
    }

    public function test_admin_rate_is_used_and_other_currencies_stay_online(): void
    {
        Http::fake(['*' => Http::response(self::RATES)]);
        $this->setManual(['THB' => '2.6500']);

        $this->assertSame(2650.0, $this->convert(1000, 'THB', 'INR'));
        $this->assertSame(6400.0, $this->convert(100, 'SGD', 'INR'));
        $this->assertSame(41.41, $this->convert(1000, 'THB', 'SGD'));
        $this->assertSame(1000.0, $this->convert(2650, 'INR', 'THB'));

        $this->setManual([]);
        $this->assertSame(2000.0, $this->convert(1000, 'THB', 'INR'));
    }

    public function test_admin_rate_works_when_the_online_service_is_down(): void
    {
        Http::fake(['*' => Http::response('', 500)]);
        $this->setManual(['THB' => '2.6500', 'SGD' => '64.2000']);

        $this->travel(30)->days();

        $this->assertSame(2650.0, $this->convert(1000, 'THB', 'INR'));
        $this->assertSame(round(1000 * 2.65 / 64.2, 2), $this->convert(1000, 'THB', 'SGD'));
        Http::assertNothingSent();
    }

    public function test_invalid_admin_rates_fall_back_to_online(): void
    {
        Http::fake(['*' => Http::response(self::RATES)]);

        foreach ([['THB' => 'abc'], ['THB' => '0'], ['THB' => '-2'], ['THB' => ''], ['THB' => null], ['THB' => ['2']], 'not json', '7'] as $value) {
            $this->setManual($value);
            $this->assertSame(2000.0, $this->convert(1000, 'THB', 'INR'));
        }
    }

    public function test_admin_form_gets_the_online_rate_and_its_time(): void
    {
        $this->freezeSecond();
        Http::fakeSequence()->push(self::RATES)->whenEmpty(Http::response('', 500));
        $this->setManual(['THB' => '2.6500']);

        $online = app(OnlineRates::class)->onlineInrRate('THB');
        $this->assertSame(2.0, $online['rate']);
        $this->assertTrue(now()->equalTo($online['fetched_at']));
        $this->assertNull(app(OnlineRates::class)->onlineInrRate('XYZ'));

        Cache::flush();
        $this->app->forgetScopedInstances();
        $this->assertNull(app(OnlineRates::class)->onlineInrRate('THB'));
    }

    public function test_screens_show_the_source_currency_when_no_rate_is_known(): void
    {
        Http::fake(['*' => Http::response('', 500)]);
        $booking = new TransferBooking(['source_currency_code' => 'THB', 'source_currency_symbol' => '฿', 'display_currency_code' => 'INR']);

        $this->assertSame('฿ 1,000', CurrencyFormatter::formatForTransferBooking($booking, 1000));
        $this->assertSame('THB 1,000', CurrencyFormatter::formatPdfForTransferBooking($booking, 1000));
        $this->assertSame(['INR' => 1.0], ExchangeRateService::ratesForBrowser());
    }

    private function setManual(array|string $rates): void
    {
        Setting::set(ManualRates::SETTING_KEY, $rates);
    }

    /** Each call stands for a new request. */
    private function convert(float $amount, string $from, string $to): float
    {
        $this->app->forgetScopedInstances();

        return app(CurrencyConverter::class)->convert($amount, $from, $to);
    }

    private function display(string $from, string $to): ?float
    {
        $this->app->forgetScopedInstances();

        return app(CurrencyConverter::class)->rateForDisplay($from, $to);
    }
}
