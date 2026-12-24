<?php

namespace Modules\Catalog\Models\Concerns;

/** Service modes (SIC, PVT, ticket only) and their routes. */
trait HasActivityRoutes
{
    public function isActivity(): bool
    {
        return $this->type === 'activity';
    }

    public function isPvtActivity(): bool
    {
        return $this->isActivity() && in_array($this->activity_mode, ['pvt', 'both'], true);
    }

    public function isSicActivity(): bool
    {
        return $this->isActivity() && in_array($this->activity_mode, ['sic', 'both'], true);
    }

    public function offersSic(): bool
    {
        return $this->isSicActivity();
    }

    public function offersPvt(): bool
    {
        return $this->isPvtActivity();
    }

    public function offersBothServices(): bool
    {
        return $this->isActivity() && $this->activity_mode === 'both';
    }

    public function offersTicketOnlyBooking(): bool
    {
        return $this->isActivity()
            && (bool) $this->offers_ticket_only
            && (float) $this->ticket_price > 0;
    }

    public function sicRoutes(): array
    {
        return $this->sic_routes ?? [];
    }

    public function pvtRoutes(): array
    {
        return $this->pvt_routes ?? [];
    }

    /** Routes for the given service mode (sic or pvt). */
    public function activityRoutes(?string $serviceMode = null): array
    {
        if (! $this->isActivity()) {
            return [];
        }

        $mode = $serviceMode ?? ($this->offersPvt() && ! $this->offersSic() ? 'pvt' : 'sic');

        return $mode === 'pvt' ? $this->pvtRoutes() : $this->sicRoutes();
    }

    public function hasSicRoutes(): bool
    {
        return $this->isActivity() && ! empty($this->sic_routes);
    }

    public function hasPvtRoutes(): bool
    {
        return $this->isActivity() && ! empty($this->pvt_routes);
    }

    public function hasActivityRoutes(?string $serviceMode = null): bool
    {
        if (! $this->isActivity()) {
            return false;
        }

        if ($serviceMode === 'sic') {
            return $this->hasSicRoutes();
        }

        if ($serviceMode === 'pvt') {
            return $this->hasPvtRoutes();
        }

        if ($this->offersSic() && $this->hasSicRoutes()) {
            return true;
        }

        return $this->offersPvt() && $this->hasPvtRoutes();
    }

    public function routeCountLabel(): string
    {
        $parts = [];
        if ($this->offersSic() && $this->hasSicRoutes()) {
            $parts[] = count($this->sicRoutes()).' SIC';
        }
        if ($this->offersPvt() && $this->hasPvtRoutes()) {
            $parts[] = count($this->pvtRoutes()).' PVT';
        }

        return $parts ? implode(' - ', $parts).' route(s)' : '0 routes';
    }
}
