<?php

namespace Modules\Booking\Services\Pricing;

/** Guests on one booking. Infants travel free on activities. */
final class GuestCount
{
    private function __construct(
        public readonly int $persons,
        public readonly int $adults,
        public readonly int $children,
        public readonly int $infants,
    ) {}

    /** @param array<string, mixed> $data */
    public static function from(array $data): self
    {
        $persons = (int) ($data['persons'] ?? 1);

        return new self(
            $persons,
            (int) ($data['adults'] ?? $persons),
            (int) ($data['children'] ?? 0),
            (int) ($data['infants'] ?? 0),
        );
    }

    public function billable(bool $isActivity): int
    {
        return $isActivity && $this->infants > 0 ? max(1, $this->persons - $this->infants) : $this->persons;
    }
}
