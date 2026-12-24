<?php

namespace Modules\Transfer\Support;

use App\Models\TransferSpot;

/** Every name a pickup or drop-off is known by, so a search can match a route that spells it differently. */
final class EndpointNames
{
    /** @param list<string> $names */
    private function __construct(private readonly array $names) {}

    public static function of(?TransferSpot $spot, ?string $label): self
    {
        $names = array_map(
            fn ($name) => mb_strtolower(trim((string) $name)),
            [$label, $spot?->name, $spot?->city],
        );

        return new self(array_values(array_unique(array_filter($names))));
    }

    public function isEmpty(): bool
    {
        return $this->names === [];
    }

    public function overlaps(self $other): bool
    {
        foreach ($this->names as $name) {
            foreach ($other->names as $otherName) {
                if (str_contains($name, $otherName) || str_contains($otherName, $name)) {
                    return true;
                }
            }
        }

        return false;
    }
}
