<?php

namespace Modules\Catalog\Models\Concerns;

/** Text blocks of a package page: card boxes, inclusions, rates and information sections. */
trait HasPackageContent
{
    /**
     * Info boxes shown on package listing cards (Package Theme, etc.).
     *
     * @return array<int, array{title: string, items: array<int, string>}>
     */
    public function cardBoxes(): array
    {
        $boxes = is_array($this->card_boxes) ? $this->card_boxes : [];
        $out = [];

        foreach ($boxes as $box) {
            if (! is_array($box)) {
                continue;
            }
            $title = trim((string) ($box['title'] ?? ''));
            $items = $box['items'] ?? [];
            if (is_string($items)) {
                $items = preg_split('/[,|]+/', $items) ?: [];
            }
            $items = array_values(array_filter(array_map(
                fn ($item) => trim((string) $item),
                is_array($items) ? $items : []
            ), fn ($item) => $item !== ''));

            if ($title === '' || empty($items)) {
                continue;
            }

            $out[] = [
                'title' => $title,
                'items' => array_slice($items, 0, 6),
            ];

            if (count($out) >= 2) {
                break;
            }
        }

        // Fallback: seo_keywords as "Package Theme"
        if (empty($out) && ! empty($this->seo_keywords)) {
            $themes = array_values(array_filter(array_map('trim', preg_split('/[,|]+/', (string) $this->seo_keywords) ?: [])));
            if ($themes) {
                $out[] = [
                    'title' => 'Package Theme',
                    'items' => array_slice($themes, 0, 4),
                ];
            }
        }

        return $out;
    }

    /**
     * Structured package inclusions shown under Package Details tabs.
     *
     * @return array{hotels: array<int, array>, transfers: array<int, array>, sightseeing: array<int, array>, meals: array<int, array>}
     */
    public function packageOptions(): array
    {
        $options = is_array($this->package_options) ? $this->package_options : [];

        return [
            'hotels' => array_values(array_filter($options['hotels'] ?? [], fn ($row) => is_array($row) && trim((string) ($row['hotel_name'] ?? $row['location'] ?? '')) !== '')),
            'transfers' => array_values(array_filter($options['transfers'] ?? [], fn ($row) => is_array($row) && trim((string) ($row['title'] ?? '')) !== '')),
            'sightseeing' => array_values(array_filter($options['sightseeing'] ?? [], fn ($row) => is_array($row) && trim((string) ($row['title'] ?? '')) !== '')),
            'meals' => array_values(array_filter($options['meals'] ?? [], fn ($row) => is_array($row) && trim((string) ($row['title'] ?? '')) !== '')),
        ];
    }

    public function hasPackageOption(string $key): bool
    {
        $options = $this->packageOptions();

        return ! empty($options[$key] ?? []);
    }

    public function hasAnyPackageOptions(): bool
    {
        foreach ($this->packageOptions() as $items) {
            if (! empty($items)) {
                return true;
            }
        }

        return false;
    }

    public function packageRates(): array
    {
        return array_values(array_filter(is_array($this->package_rates) ? $this->package_rates : [], fn ($row) => is_array($row) && trim((string) ($row['pax_type'] ?? '')) !== ''));
    }

    /**
     * @return array<string, string>
     */
    public static function packageInfoSectionDefinitions(): array
    {
        return [
            'about_us' => 'Child and Infant Policy',
            'terms_conditions' => 'Terms & Conditions',
            'cancellation_policy' => 'Cancellation Policy',
            'privacy_policy' => 'Privacy Policy',
        ];
    }

    /**
     * @return list<array{key: string, label: string, content: string}>
     */
    public function activePackageInfoSections(): array
    {
        $stored = is_array($this->package_info_sections) ? $this->package_info_sections : [];
        $sections = [];

        foreach (self::packageInfoSectionDefinitions() as $key => $label) {
            $content = trim((string) ($stored[$key] ?? ''));
            $plain = trim(html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($plain === '') {
                continue;
            }

            $sections[] = [
                'key' => $key,
                'label' => $label,
                'content' => $content,
            ];
        }

        return $sections;
    }

    public function hasPackageInfoSections(): bool
    {
        return count($this->activePackageInfoSections()) > 0;
    }
}
