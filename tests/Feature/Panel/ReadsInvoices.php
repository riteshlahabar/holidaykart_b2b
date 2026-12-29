<?php

namespace Tests\Feature\Panel;

use App\Models\Booking;
use App\Models\TradingCountry;
use Modules\Booking\Actions\CustomPackage\BookTrip;
use Modules\Booking\Services\TicketPdf;

/** Makes paid bookings and reads what their invoice shows. */
trait ReadsInvoices
{
    private const PAID = ['payment_status' => 'Paid', 'booking_status' => 'Confirmed'];

    protected function invoiceHtml(Booking $booking): string
    {
        return app(TicketPdf::class)->package($booking->fresh())->getDomPDF()->outputHtml();
    }

    protected function invoiceText(Booking $booking): string
    {
        $body = preg_replace('~^.*<body[^>]*>~s', '', $this->invoiceHtml($booking));

        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $body)))));
    }

    /** @return array<string, float> label => amount of the lines below the table, a discount is negative */
    protected function priceLines(Booking $booking, string $currency = 'INR'): array
    {
        preg_match_all('~<td>([^<]+):</td>\s*<td class="amount">(-?)'.preg_quote($currency, '~').' ([\d,.]+)</td>~u', $this->invoiceHtml($booking), $found);

        return array_combine($found[1], array_map(
            fn (string $sign, string $amount): float => (float) ($sign.str_replace(',', '', $amount)), $found[2], $found[3],
        ));
    }

    /** @return list<float> amounts of the day plan */
    protected function planAmounts(Booking $booking): array
    {
        preg_match_all('~</td>\s*<td class="right">INR ([\d,.]+)</td>\s*</tr>~u', $this->invoiceHtml($booking), $found);

        return array_map(fn (string $amount): float => (float) str_replace(',', '', $amount), $found[1]);
    }

    protected function invoicePages(Booking $booking): int
    {
        $pdf = app(TicketPdf::class)->package($booking->fresh());
        $pdf->output();

        return $pdf->getDomPDF()->getCanvas()->get_page_count();
    }

    protected function thailand(): TradingCountry
    {
        return TradingCountry::firstOrCreate(['currency_code' => 'THB'], ['name' => 'Thailand', 'code' => 'TH', 'currency_symbol' => '฿', 'is_active' => true]);
    }

    /** Booked the way the Customize page does: a transfer of 800 on day 1, activities of 2,000 and 2,600 on day 2, in baht. */
    protected function customTrip(string $travelDate = '2027-01-30'): Booking
    {
        $thailand = $this->thailand();
        $route = $this->transferRoute();
        $route->update(['trading_country_id' => $thailand->id]);
        $activity = $this->activity(['trading_country_id' => $thailand->id]);
        $tour = ['type' => 'activity', 'package_id' => $activity->id, 'activity_service_mode' => 'sic', 'activity_route_index' => 0];

        return app(BookTrip::class)->handle($this->vendor, [
            'travel_date' => $travelDate, 'days' => 2, 'adults' => 2, 'children' => 0, 'infants' => 0, 'cities' => [['city' => 'Pattaya', 'days' => 2]],
            'contact_name' => 'Asha Patil', 'contact_email' => 'asha@example.test', 'contact_phone' => '9811111111', 'notes' => 'Window seat',
            'days_data' => [
                ['day' => 1, 'city' => 'Pattaya', 'items' => [['type' => 'transfer', 'transfer_route_id' => $route->id, 'vehicle_type' => 'sedan', 'vehicle_qty' => 1]]],
                ['day' => 2, 'city' => 'Bangkok', 'items' => [$tour, $tour + ['activity_spots' => ['Parasailing']]]],
            ],
        ]);
    }
}
