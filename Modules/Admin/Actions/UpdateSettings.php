<?php

namespace Modules\Admin\Actions;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Modules\Admin\Services\HomepageSettings;
use Modules\Admin\Support\HtmlCleaner;
use Modules\Admin\Support\SecretSettings;

class UpdateSettings
{
    private const DEFAULT_OFFER_BACKGROUND = 'assets/img/home1/home1-offer-banner-bg.jpg';

    /** Shown as HTML on the website. */
    private const RICH_TEXTS = ['cart_terms_text', 'points_offer_banner_text'];

    public function __construct(
        private readonly HomepageSettings $homepage,
        private readonly SecretSettings $secrets,
        private readonly HtmlCleaner $html,
    ) {}

    /**
     * @param  array<string, mixed>  $plain
     * @param  array<string, bool>  $switches
     * @param  array<string, mixed>  $homepage
     */
    public function handle(array $plain, array $switches, array $homepage): void
    {
        $plain = $this->secrets->withoutEmpty($plain);

        foreach (self::RICH_TEXTS as $key) {
            if (isset($plain[$key])) {
                $plain[$key] = $this->html->clean($plain[$key]);
            }
        }

        if (array_key_exists('home_offer_banner_bg', $plain)) {
            $plain['home_offer_banner_bg'] = $plain['home_offer_banner_bg'] ?: self::DEFAULT_OFFER_BACKGROUND;
        }

        if (empty($plain['frontend_theme'])) {
            unset($plain['frontend_theme']);
        }

        $plain['home_featured_packages_limit'] = $plain['home_featured_packages_limit'] ?? 4;

        DB::transaction(function () use ($plain, $switches, $homepage): void {
            foreach ($plain + $switches as $key => $value) {
                Setting::set($key, $value ?? '');
            }

            $this->homepage->save($homepage);
        });
    }
}
