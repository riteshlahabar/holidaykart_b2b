<?php

namespace Modules\Booking\Services\CustomPackage;

use App\Models\CustomPackageSave;

/** Shapes a saved trip for the trip builder script. */
final class DraftPresenter
{
    private const ZONE = 'Asia/Kolkata';

    /** @return array<string, mixed> */
    public function saved(CustomPackageSave $draft): array
    {
        return [
            'success' => true,
            'message' => 'Saved to your account. Valid for 7 days.',
            'save_id' => $draft->id,
            'continue_url' => route('packages', ['tab' => 'customize', 'save' => $draft->id]),
        ] + $this->validity($draft);
    }

    /** @return array<string, mixed> */
    public function forBuilder(CustomPackageSave $draft): array
    {
        return [
            'id' => $draft->id,
            'title' => $draft->title,
            'travel_date' => $draft->travel_date->toDateString(),
            'days' => (int) $draft->days,
            'adults' => (int) $draft->adults,
            'children' => (int) $draft->children,
            'infants' => (int) $draft->infants,
            'contact_name' => $draft->contact_name,
            'contact_email' => $draft->contact_email,
            'contact_phone' => $draft->contact_phone,
            'cities' => $draft->cities,
            'builder_state' => $draft->builder_state,
        ] + $this->validity($draft);
    }

    /** @return array{expires_at: string, valid_until: string, pdf_url: string} */
    private function validity(CustomPackageSave $draft): array
    {
        return [
            'expires_at' => $draft->expires_at->toIso8601String(),
            'valid_until' => $draft->expires_at->copy()->setTimezone(self::ZONE)->format('d/m/Y'),
            'pdf_url' => route('packages.custom.save.pdf', $draft->id),
        ];
    }
}
