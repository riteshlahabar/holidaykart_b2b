<?php

namespace Modules\Admin\Services;

use App\Models\TradingCountry;
use Modules\Admin\Support\JsonField;

/** Builds the travel_packages columns from a validated package or activity form. */
class PackageAttributes
{
    public function __construct(
        private readonly ListPriceCalculator $prices,
        private readonly PackageContentNormalizer $content,
    ) {}

    public function build(array $input, string $type): array
    {
        $country = TradingCountry::findOrFail($input['trading_country_id']);
        $isActivity = $type === 'activity';
        $sicRoutes = $isActivity ? JsonField::decode($input['sic_routes'] ?? null) : null;
        $pvtRoutes = $isActivity ? JsonField::decode($input['pvt_routes'] ?? null) : null;
        $mode = $isActivity ? $this->serviceMode($input) : null;

        return [
            'title' => $input['title'],
            'short_description' => null,
            'description' => $input['overview'] ?? null,
            'package_details' => $input['package_details'] ?? null,
            'package_options' => $this->content->options($input['package_options'] ?? null),
            'package_rates' => $this->content->rates($input['package_rates'] ?? null),
            'policies' => $input['policies'] ?? null,
            'package_info_sections' => $this->content->infoSections($input['package_info_sections'] ?? null),
            'person_pricing' => JsonField::decode($input['person_pricing'] ?? null) ?? [],
            'duration' => $input['duration'],
            'location' => $input['location'],
            'country' => $country->name,
            'trading_country_id' => $country->id,
            'featured_image' => $input['featured_image'] ?? null,
            'gallery_images' => JsonField::decode($input['gallery'] ?? null) ?? [],
            'included_services' => JsonField::decode($input['inclusions'] ?? null) ?? [],
            'excluded_services' => JsonField::decode($input['exclusions'] ?? null) ?? [],
            'itinerary' => JsonField::decode($input['itinerary'] ?? null) ?? [],
            'map_embed' => null,
            'seo_title' => $input['seo_title'] ?? null,
            'seo_description' => $input['seo_description'] ?? null,
            'seo_keywords' => $input['seo_keywords'] ?? null,
            'card_boxes' => $this->content->cardBoxes($input['card_boxes'] ?? null),
            'inquiry_only' => (bool) ($input['inquiry_only'] ?? false),
            'status' => $input['status'],
            'featured' => array_key_exists('featured', $input),
            'type' => $type,
            'activity_mode' => $mode,
            'sic_routes' => $sicRoutes,
            'pvt_routes' => $pvtRoutes,
        ] + $this->prices->calculate($input, $mode, $sicRoutes, $pvtRoutes)
            + ($isActivity ? $this->activityFields($input) : $this->emptyActivityFields());
    }

    private function serviceMode(array $input): string
    {
        $sic = (bool) ($input['offer_sic'] ?? false);
        $pvt = (bool) ($input['offer_pvt'] ?? false);

        return $sic && $pvt ? 'both' : ($pvt ? 'pvt' : 'sic');
    }

    private function activityFields(array $input): array
    {
        $ticketOnly = (bool) ($input['offers_ticket_only'] ?? false);

        return [
            'offers_ticket_only' => $ticketOnly,
            'ticket_price' => $ticketOnly ? $input['ticket_price'] : null,
            'ticket_apply_tax' => $ticketOnly ? (bool) ($input['ticket_apply_tax'] ?? false) : true,
            'weekday_off' => array_map('intval', $input['weekday_off'] ?? []),
            'time_slots' => $this->content->timeSlots($input['time_slots'] ?? []),
            'sort_order' => (int) ($input['sort_order'] ?? 0),
        ];
    }

    private function emptyActivityFields(): array
    {
        return [
            'offers_ticket_only' => false,
            'ticket_price' => null,
            'ticket_apply_tax' => true,
            'weekday_off' => null,
            'time_slots' => null,
        ];
    }
}
