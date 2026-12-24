<?php

namespace Modules\Booking\Services\CustomPackage;

final class Travellers
{
    public function __construct(
        public readonly int $adults,
        public readonly int $children,
        public readonly int $infants,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self((int) $data['adults'], (int) ($data['children'] ?? 0), (int) ($data['infants'] ?? 0));
    }

    public function total(): int
    {
        return max(1, $this->adults + $this->children + $this->infants);
    }

    public function label(): string
    {
        $parts = [$this->adults.' Adult'.($this->adults !== 1 ? 's' : '')];
        if ($this->children > 0) {
            $parts[] = $this->children.' Child'.($this->children !== 1 ? 'ren' : '');
        }
        if ($this->infants > 0) {
            $parts[] = $this->infants.' Infant'.($this->infants !== 1 ? 's' : '');
        }

        return $this->total().' total ('.implode(', ', $parts).')';
    }

    /** @return array{persons: int, adults: int, children: int, infants: int} */
    public function toArray(): array
    {
        return [
            'persons' => $this->total(),
            'adults' => $this->adults,
            'children' => $this->children,
            'infants' => $this->infants,
        ];
    }
}
