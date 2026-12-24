<?php

namespace Modules\Payment\Support;

/** What a vendor pays: the customer's price minus the vendor's discount percentage. Amounts are in one currency. */
final readonly class VendorCharge
{
    private function __construct(
        public float $price,
        public float $percent,
        public float $payable,
    ) {}

    public static function of(float $price, float|string|null $percent): self
    {
        // Whole paise and hundredths of a percent, so no fraction of a paisa is lost on the way.
        $paise = (int) round($price * 100);
        $hundredths = (int) round((float) $percent * 100);

        return new self($price, $hundredths / 100, round($paise * (10000 - $hundredths) / 10000) / 100);
    }

    public function discount(): float
    {
        return round($this->price - $this->payable, 2);
    }

    /** @return array{price_inr: float, discount_percent: float} kept with the payment session */
    public function toPayload(): array
    {
        return ['price_inr' => $this->price, 'discount_percent' => $this->percent];
    }
}
