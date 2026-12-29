<?php

namespace Modules\Booking\Support\Invoice;

use App\Support\CurrencyFormatter;
use Modules\Booking\Support\Panel\PackagePanelBooking;
use Modules\Booking\Support\Panel\PanelPrice;
use Modules\Booking\Support\Panel\PriceLines;

/** Price lines of an invoice, already in the currency it is shown in. They always add up to the total of the vendor panel. */
final readonly class InvoicePrice
{
    /**
     * @param  float  $bookedSubtotal  in the booking's own currency
     * @param  list<array{label: string, amount: float}>  $taxes
     * @param  float  $adjustment  what an old booking cost more than its saved price lines
     */
    private function __construct(
        private PanelPrice $price,
        private float $bookedSubtotal,
        public float $subtotal,
        public array $taxes,
        public float $points,
        public float $discount,
        public float $adjustment,
        public float $total,
    ) {}

    public static function of(PackagePanelBooking $booking, float $pointsValue): self
    {
        $price = $booking->price();
        [$subtotal, $taxes] = self::beforeDiscount($booking);

        // The coupon amount is not saved on the booking: it is what the points do not explain.
        // The vendor's own discount is not part of the saved total, so it can never end up here.
        $gap = round($subtotal + self::sum($taxes) - $booking->total(), 2);
        $points = min(max(0, (int) $booking->record()->points_redeemed) * $pointsValue, max(0.0, $gap));

        $shownTaxes = array_map(fn (array $tax): array => ['amount' => $price->of($tax['amount'])] + $tax, $taxes);
        $shownPoints = $price->of($points);
        $shownDiscount = $price->of(max(0.0, $gap - $points));
        $shownAdjustment = $price->of(max(0.0, -$gap));
        $shownTotal = $price->of($booking->total());

        return new self(
            price: $price,
            bookedSubtotal: $subtotal,
            // Every other line is rounded to a paisa, so the subtotal takes the difference, as in the panel.
            subtotal: round($shownTotal - self::sum($shownTaxes) + $shownPoints + $shownDiscount - $shownAdjustment, 2),
            taxes: $shownTaxes,
            points: $shownPoints,
            discount: $shownDiscount,
            adjustment: $shownAdjustment,
            total: $shownTotal,
        );
    }

    /**
     * Prices of the chosen items. When they make up the subtotal of the booking, they also do so after rounding.
     *
     * @param  list<float>  $amounts  in the booking's own currency
     * @return list<float>
     */
    public function items(array $amounts): array
    {
        $shown = array_map($this->price->of(...), $amounts);

        if ($shown !== [] && abs(array_sum($amounts) - $this->bookedSubtotal) < 0.005) {
            $largest = array_search(max($shown), $shown, true);
            $shown[$largest] = round($shown[$largest] + $this->subtotal - array_sum($shown), 2);
        }

        return $shown;
    }

    /** @param  float  $booked  in the booking's own currency */
    public function convert(float $booked): float
    {
        return $this->price->of($booked);
    }

    /** @param  float  $shown  an amount of this invoice. Written as "INR 22,500": not every PDF font has the rupee sign. */
    public function format(float $shown): string
    {
        return CurrencyFormatter::formatPdfForDisplay($shown, $this->price->code());
    }

    /** @return array{0: float, 1: list<array{label: string, amount: float}>} subtotal and taxes in the booking's own currency */
    private static function beforeDiscount(PackagePanelBooking $booking): array
    {
        $record = $booking->record();
        $meta = $record->activity_meta ?? [];

        // A custom package keeps its tax in activity_meta; its own columns hold the price with tax.
        if (! empty($meta['is_custom']) && isset($meta['subtotal'])) {
            $subtotal = (float) $meta['subtotal'];
            $tax = (float) ($meta['tax_amount'] ?? 0);
            $taxes = $tax > 0 ? [['label' => 'Tax', 'amount' => $tax]] : [];
        } else {
            $subtotal = (float) $record->subtotal_amount;
            $taxes = PriceLines::taxes($booking);
        }

        // Old bookings were saved before the price lines existed.
        return [$subtotal > 0 ? $subtotal : max(0.0, $booking->total() - self::sum($taxes)), $taxes];
    }

    /** @param  list<array{label: string, amount: float}>  $taxes */
    private static function sum(array $taxes): float
    {
        return (float) array_sum(array_column($taxes, 'amount'));
    }
}
