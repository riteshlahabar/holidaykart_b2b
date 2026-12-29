<?php

namespace Modules\Booking\Support\Voucher;

use App\Models\Booking;
use Carbon\CarbonImmutable;

/** Everything printed on one voucher. It has no field for an amount, so no price can reach the page. */
final class Voucher
{
    /** Lines the checkout adds to the client's own note: the guests, a pickup time left empty and the coupon discount. */
    private const CHECKOUT_LINES = [
        '/^Adults: \d+, Children: \d+, Infants: \d+\h*$/m',
        '/^Pickup\/Start time:\h*$/m',
        '/^Coupon .+: -\D*[\d,]+\.\d{2}\h*$/mu',
    ];

    private function __construct(
        public readonly string $reference,
        public readonly string $client,
        public readonly string $guests,
        public readonly string $notes,
        public readonly CarbonImmutable $start,
        public readonly TripPlan $plan,
        public readonly ?string $photo,
    ) {}

    public static function of(Booking $booking, TripPlan $plan, ?string $photo): self
    {
        return new self(
            reference: $booking->booking_id,
            client: VoucherText::line($booking->customer_name),
            guests: self::guestsOf($booking),
            notes: VoucherText::text(preg_replace(
                self::CHECKOUT_LINES, '', str_replace("\r\n", "\n", mb_scrub((string) $booking->notes, 'UTF-8')),
            )),
            start: CarbonImmutable::instance($booking->travel_date),
            plan: $plan,
            photo: $photo,
        );
    }

    /** Null when the number of days is not known. */
    public function end(): ?CarbonImmutable
    {
        return $this->plan->length->days > 0 ? $this->dateOf($this->plan->length->days) : null;
    }

    public function dateOf(int $day): CarbonImmutable
    {
        return $this->start->addDays($day - 1);
    }

    /** @return list<list<array<string, mixed>>> */
    public function weeks(): array
    {
        return TripCalendar::weeks($this->start, $this->plan->length->days, $this->plan->days);
    }

    /** Whether the services, the notes and the contact details fit on one page together. */
    public function hasShortEnding(): bool
    {
        $services = [...$this->plan->included, ...$this->plan->excluded];

        return max(count($this->plan->included), count($this->plan->excluded)) <= 10
            && mb_strlen(implode('', $services)) <= 1500
            && mb_strlen($this->notes) + 90 * substr_count($this->notes, "\n") <= 700;
    }

    private static function guestsOf(Booking $booking): string
    {
        $meta = $booking->activity_meta ?? [];
        $groups = [];

        foreach (['adults' => ['adult', 'adults'], 'children' => ['child', 'children'], 'infants' => ['infant', 'infants']] as $key => [$one, $many]) {
            $count = (int) ($meta[$key] ?? 0);
            $groups[] = $count > 0 ? $count.' '.($count === 1 ? $one : $many) : '';
        }

        $persons = max(1, (int) $booking->persons);

        return implode(', ', array_filter($groups)) ?: $persons.($persons === 1 ? ' guest' : ' guests');
    }
}
