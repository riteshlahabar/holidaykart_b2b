<?php

namespace App\Support;

use App\Models\Hotel;
use App\Models\Setting;
use App\Models\TravelPackage;
use Illuminate\Support\Collection;

class PageSettings
{
    public static function get(string $key, $default = null)
    {
        return Setting::get($key, $default);
    }

    public static function getFilled(string $key, $default = null)
    {
        $value = Setting::get($key, $default);
        if ($value === '' || $value === null) {
            return $default;
        }

        return $value;
    }

    /** Resolve theme/upload path or full URL; falls back if local file is missing. */
    public static function mediaUrl(?string $path, string $defaultRelative = 'assets/img/home1/home1-offer-banner-bg.jpg'): string
    {
        $path = trim((string) ($path ?? ''));
        if ($path === '') {
            $path = $defaultRelative;
        }

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        $relative = ltrim($path, '/');
        if (! is_file(public_path($relative))) {
            $relative = ltrim($defaultRelative, '/');
        }

        return asset($relative);
    }

    public static function json(string $key, array $default = []): array
    {
        $value = Setting::get($key, $default);

        return is_array($value) ? $value : $default;
    }

    public static function services(): array
    {
        return self::json('homepage_services', self::defaultServices());
    }

    public static function defaultServices(): array
    {
        return [
            [
                'title' => 'Expert Local Guidance',
                'text' => 'Thailand-based specialists help you choose the right transfers, activities, and packages for your trip.',
            ],
            [
                'title' => 'Airport & Hotel Transfers',
                'text' => 'Private and shared transfers with meet-and-greet, flight tracking, and reliable pickup times.',
            ],
            [
                'title' => 'Handpicked Activities',
                'text' => 'Curated tours and experiences with SIC and private options and clear upfront pricing.',
            ],
        ];
    }

    public static function faqs(): array
    {
        return self::json('homepage_faqs', [
            ['question' => 'What Services Does Your Travel Agency Provide?', 'answer' => 'A travel agency typically provides hotel booking, flight booking, visa assistance, and customized travel packages.'],
            ['question' => 'Do You Offer Customized Travel Packages?', 'answer' => 'Absolutely! We offer fully customized travel packages based on your interests, budget, and schedule.'],
            ['question' => 'Can I Book Flights, Hotels, and Tours Separately?', 'answer' => 'Yes — we provide the flexibility to book flights, hotels, and tours separately based on your needs.'],
            ['question' => 'Do You Provide Visa Assistance?', 'answer' => 'Our team offers complete visa assistance services to help you navigate the application process smoothly.'],
        ]);
    }

    public static function counters(): array
    {
        return self::json('homepage_counters', [
            ['value' => '50', 'suffix' => 'K+', 'label' => 'Happy Travelers'],
            ['value' => '120', 'suffix' => '+', 'label' => 'Tour Packages'],
            ['value' => '80', 'suffix' => '+', 'label' => 'Destinations'],
            ['value' => '15', 'suffix' => '+', 'label' => 'Years Experience'],
        ]);
    }

    public static function testimonials(): array
    {
        return self::json('homepage_testimonials', [
            ['name' => 'Sarah Johnson', 'text' => 'HolidayKart made our honeymoon unforgettable. Every detail was perfectly arranged.', 'rating' => 5],
            ['name' => 'Rajesh Kumar', 'text' => 'Great packages at competitive prices. The team was responsive and helpful throughout.', 'rating' => 5],
        ]);
    }

    public static function defaultSections(): array
    {
        return [
            'banner' => true,
            'filter' => true,
            'services' => false,
            'featured_blocks' => false,
            'transfers' => true,
            'activities' => true,
            'offer_banner' => true,
            'offer_packages' => false,
            'trip_slider' => false,
            'hotels' => false,
            'blog' => false,
            'testimonials' => true,
            'faq' => true,
            'counters' => false,
        ];
    }

    public static function sections(): array
    {
        $saved = self::json('homepage_sections', []);

        return array_merge(self::defaultSections(), is_array($saved) ? $saved : []);
    }

    public static function sectionEnabled(string $section): bool
    {
        $sections = self::sections();
        $defaults = self::defaultSections();

        return (bool) ($sections[$section] ?? $defaults[$section] ?? false);
    }

    /** @return 'static'|'slider' */
    public static function heroBannerMode(): string
    {
        $mode = (string) self::get('hero_banner_mode', 'static');

        return $mode === 'slider' ? 'slider' : 'static';
    }

    /** @return array<int, array{type: string, media: string}> */
    public static function heroSlidesRaw(): array
    {
        $items = self::json('homepage_hero_slides', []);

        return is_array($items) ? array_values($items) : [];
    }

    /** Normalized slides with valid type and media path. */
    public static function heroSlides(): array
    {
        $slides = [];
        foreach (self::heroSlidesRaw() as $item) {
            if (! is_array($item)) {
                continue;
            }
            $media = trim((string) ($item['media'] ?? ''));
            if ($media === '') {
                continue;
            }
            $type = ($item['type'] ?? 'image') === 'video' ? 'video' : 'image';
            $slides[] = ['type' => $type, 'media' => $media];
        }

        if ($slides !== []) {
            return $slides;
        }

        return self::legacyHeroSlides();
    }

    /** @return array<int, array{type: string, media: string}> */
    private static function legacyHeroSlides(): array
    {
        $video = trim((string) self::get('hero_video', 'assets/video/home1-banner-video.mp4'));
        $image = trim((string) self::get('hero_bg', ''));

        if ($video !== '') {
            return [['type' => 'video', 'media' => $video]];
        }
        if ($image !== '') {
            return [['type' => 'image', 'media' => $image]];
        }

        return [['type' => 'video', 'media' => 'assets/video/home1-banner-video.mp4']];
    }

    public static function heroSlideMediaUrl(string $path): string
    {
        return self::mediaUrl($path, 'assets/video/home1-banner-video.mp4');
    }

    /** Slides shown on the homepage (static = first slide only). */
    public static function heroSlidesForDisplay(): array
    {
        $slides = self::heroSlides();
        if (self::heroBannerMode() === 'slider' && count($slides) > 1) {
            return $slides;
        }

        return $slides !== [] ? [$slides[0]] : [];
    }

    public static function heroBannerIsSlider(): bool
    {
        return self::heroBannerMode() === 'slider' && count(self::heroSlides()) > 1;
    }

    public static function featuredPackagesLimit(): int
    {
        return max(1, min(12, (int) self::get('home_featured_packages_limit', 3)));
    }

    public static function featuredPackagesOnly(): bool
    {
        return filter_var(self::get('home_featured_packages_only', false), FILTER_VALIDATE_BOOLEAN);
    }

    public static function homeTransfersLimit(): int
    {
        return max(1, min(12, (int) self::get('home_transfers_limit', 3)));
    }

    public static function homeActivitiesLimit(): int
    {
        return max(1, min(12, (int) self::get('home_activities_limit', 3)));
    }

    /** @return array<int, array<string, mixed>> */
    public static function featuredSectionsRaw(): array
    {
        $items = self::json('homepage_featured_sections', []);

        return is_array($items) ? array_values($items) : [];
    }

    /** Enabled sections with title and at least one item id. */
    public static function featuredSections(): array
    {
        return array_values(array_filter(self::featuredSectionsRaw(), function ($section) {
            if (empty($section['enabled'])) {
                return false;
            }
            $ids = $section['ids'] ?? [];

            return ! empty($section['title']) && is_array($ids) && count(array_filter($ids)) > 0;
        }));
    }

    public static function resolveSectionItems(array $section): Collection
    {
        $ids = array_values(array_filter(array_map('intval', $section['ids'] ?? [])));
        if ($ids === []) {
            return collect();
        }

        $type = ($section['type'] ?? 'package') === 'hotel' ? 'hotel' : 'package';

        if ($type === 'hotel') {
            $rows = Hotel::whereIn('id', $ids)->where('status', 'published')->get()->keyBy('id');

            return collect($ids)->map(fn ($id) => $rows->get($id))->filter();
        }

        $rows = TravelPackage::whereIn('id', $ids)->where('status', 'published')->get()->keyBy('id');

        return collect($ids)->map(fn ($id) => $rows->get($id))->filter();
    }

    public static function featuredSectionsForHome(): Collection
    {
        return collect(self::featuredSections())->map(function ($section) {
            $section['items'] = self::resolveSectionItems($section);
            $section['type'] = ($section['type'] ?? 'package') === 'hotel' ? 'hotel' : 'package';
            $section['show_hot_badge'] = ! empty($section['show_hot_badge']);
            $section['cta_text'] = trim($section['cta_text'] ?? '');
            $section['cta_link'] = trim($section['cta_link'] ?? '');
            if ($section['cta_link'] === '') {
                $section['cta_link'] = $section['type'] === 'hotel' ? route('hotels') : route('packages');
            }
            if ($section['cta_text'] === '') {
                $section['cta_text'] = $section['type'] === 'hotel' ? 'View All Hotels' : 'View All Packages';
            }

            return $section;
        })->filter(fn ($section) => $section['items']->isNotEmpty());
    }
}
