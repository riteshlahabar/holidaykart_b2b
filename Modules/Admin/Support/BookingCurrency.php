<?php

namespace Modules\Admin\Support;

use App\Models\Booking;
use App\Models\TransferBooking;
use App\Support\CurrencyFormatter;
use App\Support\ExchangeRateService;

/** The currency a booking was sold in. */
final readonly class BookingCurrency
{
    private function __construct(public string $code) {}

    public static function of(Booking|TransferBooking $booking): self
    {
        if ($booking instanceof TransferBooking) {
            return new self($booking->currencyCode());
        }

        return new self(strtoupper(CurrencyFormatter::codeForBooking($booking)));
    }

    public static function fromCode(string $code): self
    {
        return new self(strtoupper($code));
    }

    public function symbol(): string
    {
        return ExchangeRateService::symbol($this->code);
    }

    public function format(float|int|string|null $amount, int $decimals = 0): string
    {
        $symbol = $this->symbol();
        $gap = preg_match('/[A-Z]{2,}$/', $symbol) ? ' ' : '';

        return $symbol.$gap.number_format((float) $amount, $decimals);
    }
}
