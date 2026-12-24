<?php

namespace Modules\Admin\Services;

use App\Models\TravelPackage;
use Modules\Admin\Support\HtmlCleaner;
use Modules\Admin\Support\JsonField;

/** Turns the rows posted by the package form builders into the stored JSON, without empty rows. */
class PackageContentNormalizer
{
    private const MAX_BOXES = 2;

    private const MAX_BOX_ITEMS = 6;

    public function __construct(private readonly HtmlCleaner $html) {}

    /** @return array{hotels: list<array>, transfers: list<array>, sightseeing: list<array>, meals: list<array>} */
    public function options(mixed $raw): array
    {
        $options = JsonField::decode($raw) ?? [];
        $hotels = array_map(
            fn (array $row) => $this->texts($row, ['location', 'hotel_name', 'room_category', 'meal_plan']),
            $this->rows($options['hotels'] ?? []),
        );

        return [
            'hotels' => array_values(array_filter($hotels, fn (array $hotel) => $hotel['hotel_name'] !== '' || $hotel['location'] !== '')),
            'transfers' => $this->titledRows($options['transfers'] ?? []),
            'sightseeing' => $this->titledRows($options['sightseeing'] ?? []),
            'meals' => $this->titledRows($options['meals'] ?? []),
        ];
    }

    /** @return list<array{pax_type: string, rate: string}> */
    public function rates(mixed $raw): array
    {
        $rates = array_map(fn (array $row) => $this->texts($row, ['pax_type', 'rate']), $this->rows(JsonField::decode($raw)));

        return array_values(array_filter($rates, fn (array $rate) => $rate['pax_type'] !== ''));
    }

    /** @return array<string, string> */
    public function infoSections(mixed $raw): array
    {
        $sections = [];

        foreach (array_keys(TravelPackage::packageInfoSectionDefinitions()) as $key) {
            $content = $this->html->clean($this->text(is_array($raw) ? ($raw[$key] ?? '') : ''));
            $visible = trim(html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            if ($visible !== '') {
                $sections[$key] = $content;
            }
        }

        return $sections;
    }

    /** @return list<array{title: string, items: list<string>}> */
    public function cardBoxes(mixed $raw): array
    {
        $boxes = [];

        foreach ($this->rows(JsonField::decode($raw)) as $row) {
            $items = $row['items'] ?? [];
            $items = is_string($items) ? preg_split('/[,|\n]+/', $items) : $items;
            $items = array_map($this->text(...), is_array($items) ? $items : []);
            $items = array_values(array_filter($items, fn (string $item) => $item !== ''));
            $title = $this->text($row['title'] ?? '');

            if ($title !== '' && $items !== []) {
                $boxes[] = ['title' => $title, 'items' => array_slice($items, 0, self::MAX_BOX_ITEMS)];
            }
        }

        return array_slice($boxes, 0, self::MAX_BOXES);
    }

    /** @return list<string> */
    public function timeSlots(?array $slots): array
    {
        $slots = array_unique(array_filter($slots ?? []));
        sort($slots);

        return $slots;
    }

    private function titledRows(mixed $rows): array
    {
        $rows = array_map(fn (array $row) => $this->texts($row, ['title', 'description']), $this->rows($rows));

        return array_values(array_filter($rows, fn (array $row) => $row['title'] !== ''));
    }

    /** @return list<array> */
    private function rows(mixed $rows): array
    {
        return is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [];
    }

    private function texts(array $row, array $keys): array
    {
        return array_combine($keys, array_map(fn (string $key) => $this->text($row[$key] ?? ''), $keys));
    }

    private function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
