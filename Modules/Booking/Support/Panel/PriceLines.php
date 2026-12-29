<?php

namespace Modules\Booking\Support\Panel;

/** Subtotal and taxes above the total on the booking page. */
final class PriceLines
{
    /** @return list<array{label: string, amount: string}> */
    public static function of(PanelBooking $booking): array
    {
        $price = $booking->price();
        $subtotal = (float) $booking->record()->subtotal_amount;
        $taxes = self::taxes($booking);
        $shownTaxes = array_map(fn (array $tax): float => $price->of($tax['amount']), $taxes);

        // Each amount is rounded to a paisa, so the subtotal takes the difference and the lines add up to the total.
        // With a coupon they never do: the total is then lower than subtotal plus tax.
        $addsUp = self::paise($subtotal + array_sum(array_column($taxes, 'amount'))) === self::paise($booking->total());
        $shownSubtotal = $addsUp ? round($price->of($booking->total()) - array_sum($shownTaxes), 2) : $price->of($subtotal);

        $lines = $subtotal > 0 ? [['label' => 'Subtotal', 'amount' => $price->format($shownSubtotal)]] : [];
        foreach ($taxes as $index => $tax) {
            $lines[] = ['label' => $tax['label'], 'amount' => $price->format($shownTaxes[$index])];
        }

        return $lines;
    }

    /** @return list<array{label: string, amount: float}> in the booking's own currency; the invoice uses them too */
    public static function taxes(PanelBooking $booking): array
    {
        $record = $booking->record();

        if (empty($record->tax_breakdown)) {
            return $record->tax_amount > 0 ? [['label' => 'Tax', 'amount' => (float) $record->tax_amount]] : [];
        }

        return array_map(fn (array $line): array => [
            'label' => ($line['name'] ?? 'Tax').' ('.number_format((float) ($line['percentage'] ?? 0), 2).'%)',
            'amount' => (float) ($line['amount'] ?? 0),
        ], array_values(array_filter((array) $record->tax_breakdown, 'is_array')));
    }

    private static function paise(float $amount): int
    {
        return (int) round($amount * 100);
    }
}
