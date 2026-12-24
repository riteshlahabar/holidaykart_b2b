<?php

namespace Modules\Booking\Support\Panel;

use App\Support\ExchangeRateService;

/** Turns amounts of one booking into what the vendor panel shows: rupees, or its own currency when no rate is known. */
final readonly class PanelPrice
{
    /** @param  float|null  $inrRate  rupees per unit of the booking's own currency */
    public function __construct(private string $currency, private ?float $inrRate) {}

    public function code(): string
    {
        return $this->inrRate === null ? $this->currency : 'INR';
    }

    /** Rounded like InrConverter::forBooking(), so it equals what "Pay now" charges. */
    public function of(float|string|null $amount): float
    {
        return round((float) $amount * ($this->inrRate ?? 1.0), 2);
    }

    /** @param  float  $shown  an amount that of() returned */
    public function format(float $shown): string
    {
        return ExchangeRateService::symbol($this->code()).' '.number_format($shown, 2);
    }
}
