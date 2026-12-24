<?php

namespace Modules\Booking\Http\Requests\Panel;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Booking\Repositories\AgentBookingRepository;
use Modules\Booking\Support\Panel\PanelBooking;

/** Any request on one booking. Finding it inside the vendor's own bookings is the authorisation: 404 otherwise. */
class AgentBookingRequest extends FormRequest
{
    private ?PanelBooking $booking = null;

    public function authorize(AgentBookingRepository $bookings): bool
    {
        $this->booking = $bookings->findOrFail(
            (int) $this->user('agent')->getKey(),
            (string) $this->route('type'),
            (int) $this->route('id'),
        );

        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }

    public function booking(): PanelBooking
    {
        return $this->booking;
    }
}
