<?php

namespace App\Services;

use App\Models\TransferRoute;
use App\Models\TravelPackage;
use App\Support\IndianStates;
use Illuminate\Support\Collection;

class TaxCalculator
{
    public static function forPackage(TravelPackage $package, float $subtotal, bool $applyTax = true, ?string $customerState = null): array
    {
        if (! $applyTax) {
            return self::calculate(collect(), $subtotal, $customerState);
        }

        $package->loadMissing('taxes');

        $taxes = $package->taxes->filter(fn ($tax) => $tax->is_active);

        return self::calculate($taxes, $subtotal, $customerState);
    }

    public static function forTransferRoute(TransferRoute $route, float $subtotal, ?string $customerState = null): array
    {
        $route->loadMissing('taxes');

        $taxes = $route->taxes->filter(fn ($tax) => $tax->is_active);

        return self::calculate($taxes, $subtotal, $customerState);
    }

    public static function calculate(Collection $taxes, float $subtotal, ?string $customerState = null): array
    {
        $customerState = IndianStates::normalize($customerState);
        $sellerState = IndianStates::sellerState();
        $taxes = self::prepareTaxesForCalculation($taxes);
        $breakdown = [];
        $taxAmount = 0.0;

        $hasComponentTaxes = $taxes->contains(fn ($tax) => self::isComponentTax($tax->name));

        foreach ($taxes as $tax) {
            if ($customerState !== null && self::isCombinedGstTax($tax->name) && ! $hasComponentTaxes) {
                foreach (self::splitCombinedGstTax($tax, $subtotal, $customerState, $sellerState) as $line) {
                    $taxAmount += $line['amount'];
                    $breakdown[] = $line;
                }

                continue;
            }

            if ($customerState !== null && $hasComponentTaxes && self::shouldSkipComponentTax($tax->name, $customerState, $sellerState)) {
                continue;
            }

            $amount = round($subtotal * ((float) $tax->percentage / 100), 2);
            $taxAmount += $amount;
            $breakdown[] = [
                'tax_id' => $tax->id,
                'name' => $tax->name,
                'percentage' => (float) $tax->percentage,
                'amount' => $amount,
            ];
        }

        return [
            'subtotal' => round($subtotal, 2),
            'tax_amount' => round($taxAmount, 2),
            'breakdown' => $breakdown,
            'total' => round($subtotal + $taxAmount, 2),
        ];
    }

    /**
     * @return list<array{tax_id: int|null, name: string, percentage: float, amount: float}>
     */
    private static function splitCombinedGstTax(object $tax, float $subtotal, string $customerState, string $sellerState): array
    {
        $totalPct = (float) $tax->percentage;
        $totalAmount = round($subtotal * ($totalPct / 100), 2);
        $intraState = strcasecmp($customerState, $sellerState) === 0;

        if ($intraState) {
            $halfPct = round($totalPct / 2, 2);
            $cgstAmount = round($totalAmount / 2, 2);
            $sgstAmount = round($totalAmount - $cgstAmount, 2);

            return [
                [
                    'tax_id' => $tax->id,
                    'name' => 'CGST',
                    'percentage' => $halfPct,
                    'amount' => $cgstAmount,
                ],
                [
                    'tax_id' => $tax->id,
                    'name' => 'SGST',
                    'percentage' => $halfPct,
                    'amount' => $sgstAmount,
                ],
            ];
        }

        return [
            [
                'tax_id' => $tax->id,
                'name' => 'IGST',
                'percentage' => $totalPct,
                'amount' => $totalAmount,
            ],
        ];
    }

    /**
     * When admin links generic GST plus CGST/SGST/IGST rows, only the generic GST
     * rate should apply — components are alternatives, not additive.
     */
    private static function prepareTaxesForCalculation(Collection $taxes): Collection
    {
        $hasCombinedGst = $taxes->contains(fn ($tax) => self::isCombinedGstTax($tax->name));

        if (! $hasCombinedGst) {
            return $taxes;
        }

        return $taxes->reject(fn ($tax) => self::isComponentTax($tax->name))->values();
    }

    private static function isCombinedGstTax(?string $name): bool
    {
        $label = trim((string) $name);

        if ($label === '' || ! preg_match('/gst/i', $label)) {
            return false;
        }

        return ! self::isComponentTax($label);
    }

    private static function isComponentTax(?string $name): bool
    {
        $label = trim((string) $name);

        return ! str_contains($label, '/')
            && (bool) preg_match('/^(cgst|sgst|igst)\b/i', $label);
    }

    private static function shouldSkipComponentTax(?string $name, string $customerState, string $sellerState): bool
    {
        $upper = strtoupper(trim((string) $name));
        $intraState = strcasecmp($customerState, $sellerState) === 0;

        if ($intraState && str_starts_with($upper, 'IGST')) {
            return true;
        }

        if (! $intraState && (str_starts_with($upper, 'CGST') || str_starts_with($upper, 'SGST'))) {
            return true;
        }

        return false;
    }
}
