<?php

namespace Modules\Admin\Support;

use App\Models\Booking;
use App\Models\TransferBooking;
use Modules\Shared\Currency\CurrencyConverter;

/** Amounts of one booking for the admin detail pages: in its own currency, in rupees and in other currencies. */
final class BookingMoney
{
    public const RATE_NOT_AVAILABLE = 'Rate not available';

    /** B2C bookings made before the rate was saved with the booking. */
    private const OLD_INR_RATES = ['HK-E4FD96' => 2.866293, 'HK-51B104' => 2.866293, 'HK-E88BF7' => 2.866293, 'HK-BE7553' => 2.866293];

    private const CURRENCIES = [
        'INR' => ['name' => 'Indian Rupee', 'flag' => '🇮🇳'],
        'THB' => ['name' => 'Thai Baht', 'flag' => '🇹🇭'],
        'USD' => ['name' => 'US Dollar', 'flag' => '🇺🇸'],
        'EUR' => ['name' => 'Euro', 'flag' => '🇪🇺'],
        'GBP' => ['name' => 'British Pound', 'flag' => '🇬🇧'],
        'AUD' => ['name' => 'Australian Dollar', 'flag' => '🇦🇺'],
        'SGD' => ['name' => 'Singapore Dollar', 'flag' => '🇸🇬'],
        'AED' => ['name' => 'UAE Dirham', 'flag' => '🇦🇪'],
        'MYR' => ['name' => 'Malaysian Ringgit', 'flag' => '🇲🇾'],
        'JPY' => ['name' => 'Japanese Yen', 'flag' => '🇯🇵'],
    ];

    /** @var array<string, float> found rates; 0 means no rate */
    private array $rates = [];

    private function __construct(
        public readonly BookingCurrency $currency,
        public readonly float $total,
        public readonly float $subtotal,
        public readonly float $tax,
        public readonly float $unitPrice,
        private readonly ?float $savedInrRate,
    ) {}

    public static function ofPackage(Booking $booking): self
    {
        $currency = BookingCurrency::of($booking);
        $package = $booking->package;

        return new self(
            $currency,
            (float) $booking->total_amount,
            (float) $booking->subtotal_amount,
            (float) $booking->tax_amount,
            (float) (($booking->activity_meta['unit_price'] ?? null) ?: ($package->discount_price ?? $package->price ?? 0)),
            self::savedInrRate($booking, $booking->activity_meta['exchange_rate'] ?? null, $currency->code)
                ?? ($currency->code === 'INR' ? null : self::OLD_INR_RATES[$booking->booking_id] ?? null),
        );
    }

    public static function ofTransfer(TransferBooking $booking): self
    {
        $currency = BookingCurrency::of($booking);

        return new self(
            $currency,
            (float) ($booking->quoted_price ?? $booking->transferRoute->price ?? 0),
            (float) $booking->subtotal_amount,
            (float) $booking->tax_amount,
            0.0,
            self::savedInrRate($booking, $booking->exchange_rate, $currency->code),
        );
    }

    public function isInr(): bool
    {
        return $this->currency->code === 'INR';
    }

    public function usesSavedRate(): bool
    {
        return $this->savedInrRate !== null;
    }

    public function format(float|int|string|null $amount): string
    {
        return $this->currency->format($amount);
    }

    public function inr(float $amount): string
    {
        return $this->in('INR', $amount);
    }

    /** @return array<string, array{name: string, flag: string, total: string, subtotal: string, tax: string, unit: string}> */
    public function conversions(): array
    {
        $conversions = [];

        foreach (self::CURRENCIES as $code => $currency) {
            $conversions[$code] = $currency + [
                'total' => $this->in($code, $this->total),
                'subtotal' => $this->in($code, $this->subtotal),
                'tax' => $this->in($code, $this->tax),
                'unit' => $this->in($code, $this->unitPrice),
            ];
        }

        return $conversions;
    }

    /** Never shows an amount without a rate. */
    private function in(string $code, float $amount): string
    {
        $rate = $this->rates[$code] ??= $this->rateTo($code) ?? 0.0;

        return $rate > 0 ? BookingCurrency::fromCode($code)->format($amount * $rate) : self::RATE_NOT_AVAILABLE;
    }

    /** The rate saved with the booking wins; otherwise today's rate. */
    private function rateTo(string $code): ?float
    {
        return match (true) {
            $code === $this->currency->code => 1.0,
            $code === 'INR' && $this->savedInrRate !== null => $this->savedInrRate,
            default => app(CurrencyConverter::class)->rateForDisplay($this->currency->code, $code),
        };
    }

    /** The saved rate leads to the currency the customer paid in, so it is a rupee rate only for rupee customers. */
    private static function savedInrRate(Booking|TransferBooking $booking, mixed $rate, string $currency): ?float
    {
        $paidInInr = strtoupper((string) $booking->display_currency_code) === 'INR';

        return $paidInInr && $currency !== 'INR' && (float) $rate > 0 ? (float) $rate : null;
    }
}
