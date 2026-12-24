<?php

namespace Modules\Admin\Services;

use App\Models\Setting;
use App\Support\PageSettings;
use Modules\Admin\Support\HtmlCleaner;
use Modules\Admin\Support\JsonField;

/** Saves the homepage blocks that are stored as lists. */
class HomepageSettings
{
    private const JSON_FIELDS = [
        'homepage_services_json' => 'homepage_services',
        'homepage_faqs_json' => 'homepage_faqs',
        'homepage_counters_json' => 'homepage_counters',
    ];

    public function __construct(private readonly HtmlCleaner $html) {}

    /** @param  array<string, mixed>  $input  validated settings form, plus "home_section" => [name => bool] */
    public function save(array $input): void
    {
        foreach (self::JSON_FIELDS as $field => $key) {
            if (array_key_exists($field, $input)) {
                $this->saveJson($key, $input[$field]);
            }
        }

        Setting::set('hero_banner_mode', ($input['hero_banner_mode'] ?? null) === 'slider' ? 'slider' : 'static');
        $this->saveHeroSlides($input['hero_slides'] ?? []);
        Setting::set('homepage_testimonials', $this->testimonials($input['testimonials'] ?? []));
        Setting::set('homepage_featured_sections', $this->featuredSections($input['featured_sections'] ?? []));
        Setting::set('homepage_sections', array_map(
            fn (string $section) => (bool) ($input['home_section'][$section] ?? false),
            array_combine(array_keys(PageSettings::defaultSections()), array_keys(PageSettings::defaultSections())),
        ));
    }

    /** Text that is not valid JSON is ignored and the saved list stays. */
    private function saveJson(string $key, ?string $raw): void
    {
        $rows = trim((string) $raw) === '' ? [] : JsonField::decode($raw);

        if ($rows === null) {
            return;
        }

        if ($key === 'homepage_faqs') {
            $rows = array_map(fn ($faq) => is_array($faq) && is_string($faq['answer'] ?? null)
                ? ['answer' => $this->html->clean($faq['answer'])] + $faq
                : $faq, $rows);
        }

        Setting::set($key, $rows);
    }

    /** Older pages read hero_bg and hero_video, so the first slide is copied there. */
    private function saveHeroSlides(array $rows): void
    {
        $slides = [];

        foreach ($rows as $row) {
            $media = trim((string) ($row['media'] ?? ''));

            if ($media !== '') {
                $slides[] = ['type' => ($row['type'] ?? null) === 'video' ? 'video' : 'image', 'media' => $media];
            }
        }

        Setting::set('homepage_hero_slides', $slides);

        if ($slides !== []) {
            $isVideo = $slides[0]['type'] === 'video';
            Setting::set('hero_video', $isVideo ? $slides[0]['media'] : '');
            Setting::set('hero_bg', $isVideo ? '' : $slides[0]['media']);
        }
    }

    private function testimonials(array $rows): array
    {
        $testimonials = [];

        foreach ($rows as $row) {
            $text = fn (string $key): string => trim((string) ($row[$key] ?? ''));

            if ($text('name') !== '' && $text('text') !== '') {
                $testimonials[] = ['name' => $text('name'), 'text' => $text('text'), 'rating' => (int) ($row['rating'] ?? 5)]
                    + array_filter(['role' => $text('role'), 'headline' => $text('headline'), 'image' => $text('image')]);
            }
        }

        return $testimonials;
    }

    private function featuredSections(array $rows): array
    {
        return array_values(array_map(function (array $row): array {
            $ids = is_array($row['ids'] ?? []) ? ($row['ids'] ?? []) : explode(',', (string) $row['ids']);

            return [
                'enabled' => (bool) ($row['enabled'] ?? false),
                'type' => ($row['type'] ?? null) === 'hotel' ? 'hotel' : 'package',
                'title' => trim($row['title'] ?? ''),
                'subtitle' => trim($row['subtitle'] ?? ''),
                'ids' => array_values(array_unique(array_filter(array_map('intval', $ids)))),
                'show_hot_badge' => (bool) ($row['show_hot_badge'] ?? false),
                'cta_text' => trim($row['cta_text'] ?? ''),
                'cta_link' => trim($row['cta_link'] ?? ''),
            ];
        }, array_filter($rows, 'is_array')));
    }
}
