<?php

namespace Modules\Booking\Support\Invoice;

use App\Models\Booking;

/** The chosen transfers and activities of a custom package: a row for each, with its day, date and price. */
final class InvoicePlan
{
    /** Longer than any trip. A higher day number is a mistake and gets no date. */
    private const LAST_DAY = 366;

    /** @return list<array{day: string, city: string, date: ?string, type: string, title: string, details: list<string>, amount: string}> */
    public static function of(Booking $booking, InvoicePrice $price): array
    {
        $chosen = self::chosen($booking);
        $amounts = $price->items(array_map(fn (array $row): float => self::amount($row['item']), $chosen));

        return array_map(fn (array $row, float $amount): array => [
            'day' => trim('Day '.InvoiceText::of($row['day']['day'] ?? '')),
            'city' => InvoiceText::of($row['day']['city'] ?? ''),
            'date' => self::date($booking, $row['day']),
            'type' => ucfirst(InvoiceText::of($row['item']['type'] ?? '')),
            'title' => InvoiceText::of($row['item']['title'] ?? ''),
            'details' => self::details($row['item']),
            'amount' => $price->format($amount),
        ], $chosen, $amounts);
    }

    /** @return list<array{day: array<string, mixed>, item: array<string, mixed>}> */
    private static function chosen(Booking $booking): array
    {
        $rows = [];

        foreach (self::arrays($booking->activity_meta['custom_data'] ?? null) as $day) {
            foreach (self::arrays($day['items'] ?? null) as $item) {
                $rows[] = ['day' => $day, 'item' => $item];
            }
        }

        return $rows;
    }

    /** @return list<array<string, mixed>> */
    private static function arrays(mixed $value): array
    {
        return array_values(array_filter(is_array($value) ? $value : [], 'is_array'));
    }

    private static function date(Booking $booking, array $day): ?string
    {
        $number = (int) InvoiceText::of($day['day'] ?? '');

        return $number >= 1 && $number <= self::LAST_DAY ? $booking->travel_date->copy()->addDays($number - 1)->format('d/m/Y') : null;
    }

    private static function amount(array $item): float
    {
        return (float) InvoiceText::of($item['quote']['subtotal'] ?? 0);
    }

    /** @return list<string> */
    private static function details(array $item): array
    {
        $vehicle = InvoiceText::of($item['vehicle_label'] ?? '');
        $mode = InvoiceText::of($item['activity_service_mode'] ?? '');
        $spots = InvoiceText::list($item['activity_spots'] ?? []);

        return array_values(array_filter([
            $vehicle === '' ? '' : "Vehicle: $vehicle x ".(InvoiceText::of($item['vehicle_qty'] ?? '') ?: 1),
            $mode === '' ? '' : 'Service: '.($mode === 'pvt' ? 'PVT Private' : 'SIC Shared'),
            $spots === '' ? '' : "Add-ons: $spots",
        ]));
    }
}
