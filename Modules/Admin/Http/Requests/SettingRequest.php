<?php

namespace Modules\Admin\Http\Requests;

use App\Models\Setting;
use Illuminate\Validation\Validator;
use Modules\Admin\Support\SafeLink;
use Modules\Admin\Support\SecretSettings;

class SettingRequest extends AdminRequest
{
    private const MAX_255 = [
        'site_name', 'contact_phone', 'contact_address', 'footer_text', 'site_logo', 'hero_bg', 'hero_video', 'hero_title', 'hero_tagline',
        'seo_title', 'seo_keywords', 'home_destinations_title', 'home_services_title', 'home_services_discount_text', 'home_packages_title',
        'home_offer_banner_tagline', 'home_offer_banner_title', 'home_offer_banner_btn_text', 'home_offer_banner_bg', 'home_offer_packages_title',
        'home_trip_title', 'home_blog_title', 'home_testimonials_title', 'home_faq_title', 'home_hotels_title', 'points_offer_bg',
        'transfer_time_label', 'transfer_cancel_policy_1', 'transfer_cancel_policy_2', 'transfer_sidebar_cancel_title',
        'transfer_sidebar_cancel_desc', 'transfer_sidebar_reserve_title', 'transfer_sidebar_reserve_desc', 'transfer_page_title',
        'transfer_options_title', 'transfer_details_title', 'transfer_default_gallery_1', 'transfer_default_gallery_2',
        'transfer_default_gallery_3', 'transfer_default_gallery_4', 'transfer_default_gallery_5', 'transfer_fallback_image_sedan',
        'transfer_fallback_image_muv', 'transfer_fallback_image_van', 'transfer_fallback_image_default', 'whatsapp_client_id',
        'whatsapp_api_key', 'razorpay_test_key', 'razorpay_test_secret', 'razorpay_live_key', 'razorpay_live_secret', 'cart_terms_label',
    ];

    private const MAX_500 = [
        'hero_subtitle', 'home_destinations_subtitle', 'home_packages_subtitle', 'home_offer_packages_subtitle', 'home_trip_subtitle',
        'home_blog_subtitle', 'home_testimonials_subtitle', 'home_faq_subtitle', 'home_hotels_subtitle', 'transfer_page_subtitle',
    ];

    private const WEB_ADDRESSES = [
        'facebook_url', 'twitter_url', 'instagram_url', 'youtube_url', 'social_facebook', 'social_twitter', 'social_instagram', 'social_youtube',
    ];

    private const LONG_TEXTS = ['about_us', 'seo_description', 'homepage_services_json', 'homepage_faqs_json', 'homepage_counters_json', 'points_offer_banner_text'];

    /** Browsers leave an unticked checkbox out of the form, so these are always saved as on or off. */
    public const SWITCHES = [
        'points_enabled', 'points_display_offer', 'whatsapp_enabled', 'razorpay_enabled', 'cart_terms_enabled',
        'home_featured_packages_only', 'transfer_advance_booking_restriction',
    ];

    /** Saved by HomepageSettings in their own form. */
    public const HOMEPAGE_FIELDS = [
        'homepage_services_json', 'homepage_faqs_json', 'homepage_counters_json', 'hero_banner_mode', 'hero_slides', 'testimonials',
        'featured_sections', 'home_section',
    ];

    /** The API answers on https only, and the path is added when a message is sent. */
    protected function prepareForValidation(): void
    {
        $url = $this->input('whatsapp_base_url');

        if (is_string($url) && trim($url) !== '') {
            $url = preg_replace('#/send-text$#i', '', rtrim(trim($url), '/'));
            $this->merge(['whatsapp_base_url' => preg_replace('#^http://#i', 'https://', $url)]);
        }
    }

    public function rules(): array
    {
        return array_fill_keys(self::MAX_255, 'nullable|string|max:255')
            + array_fill_keys(self::MAX_500, 'nullable|string|max:500')
            + array_fill_keys(self::WEB_ADDRESSES, 'nullable|url:http,https|max:255')
            + array_fill_keys(self::LONG_TEXTS, 'nullable|string')
            + array_fill_keys(self::SWITCHES, 'nullable|boolean')
            + [
                'contact_email' => 'nullable|email|max:255',
                'frontend_theme' => 'nullable|in:modern,classic',
                'home_services_discount_link' => ['nullable', 'string', 'max:255', new SafeLink],
                'home_offer_banner_btn_link' => ['nullable', 'string', 'max:255', new SafeLink],
                'home_featured_packages_limit' => 'nullable|integer|min:1|max:12',
                'hero_banner_mode' => 'nullable|in:static,slider',
                'hero_slides' => 'nullable|array',
                'hero_slides.*.type' => 'nullable|in:image,video',
                'hero_slides.*.media' => 'nullable|string|max:500',
                'testimonials' => 'nullable|array',
                'testimonials.*.name' => 'nullable|string|max:255',
                'testimonials.*.role' => 'nullable|string|max:255',
                'testimonials.*.headline' => 'nullable|string|max:255',
                'testimonials.*.text' => 'nullable|string|max:2000',
                'testimonials.*.rating' => 'nullable|integer|min:1|max:5',
                'testimonials.*.image' => 'nullable|string|max:500',
                'featured_sections' => 'nullable|array',
                'featured_sections.*.enabled' => 'nullable|boolean',
                'featured_sections.*.type' => 'nullable|in:package,hotel',
                'featured_sections.*.title' => 'nullable|string|max:255',
                'featured_sections.*.subtitle' => 'nullable|string|max:500',
                'featured_sections.*.ids' => 'nullable',
                'featured_sections.*.show_hot_badge' => 'nullable|boolean',
                'featured_sections.*.cta_text' => 'nullable|string|max:255',
                'featured_sections.*.cta_link' => ['nullable', 'string', 'max:255', new SafeLink],
                'points_signup_bonus' => 'nullable|integer|min:0',
                'points_value' => 'nullable|numeric|min:0',
                'points_earn_packages_type' => 'nullable|in:flat,percent',
                'points_earn_packages_val' => 'nullable|numeric|min:0',
                'points_earn_transfers_type' => 'nullable|in:flat,percent',
                'points_earn_transfers_val' => 'nullable|numeric|min:0',
                'transfer_price_markup_percent' => 'nullable|integer|min:0|max:100',
                'whatsapp_base_url' => 'nullable|url:https|max:255',
                'razorpay_mode' => 'nullable|in:test,live',
                'cart_terms_text' => 'nullable|string|max:50000',
            ];
    }

    public function after(): array
    {
        return [$this->checkRazorpay(...), $this->checkWhatsappKey(...)];
    }

    /** Plain settings, ready to save one by one. */
    public function plainSettings(): array
    {
        $settings = array_diff_key($this->validated(), array_flip([...self::SWITCHES, ...self::HOMEPAGE_FIELDS]));

        return $this->withoutPaymentFields($settings);
    }

    /** @return array<string, bool> */
    public function switches(): array
    {
        return $this->withoutPaymentFields(
            array_combine(self::SWITCHES, array_map(fn (string $key) => $this->boolean($key), self::SWITCHES))
        );
    }

    /** Whoever sets the Razorpay keys decides where the money goes, so only an admin may. */
    private function withoutPaymentFields(array $settings): array
    {
        return $this->user('web')->isAdmin()
            ? $settings
            : array_filter($settings, fn (string $key) => ! str_starts_with($key, 'razorpay_'), ARRAY_FILTER_USE_KEY);
    }

    private function checkRazorpay(Validator $validator): void
    {
        if (! $this->user('web')->isAdmin() || ! $this->boolean('razorpay_enabled')) {
            return;
        }

        $mode = $this->input('razorpay_mode') === 'live' ? 'live' : 'test';
        $secretName = "razorpay_{$mode}_secret";
        $hasSecret = $this->filled($secretName) || app(SecretSettings::class)->isSaved($secretName);

        if (! $this->filled("razorpay_{$mode}_key") || ! $hasSecret) {
            $validator->errors()->add(
                'razorpay_enabled',
                'Razorpay Key ID and Secret are required for the selected mode when enabling the gateway.'
            );
        }
    }

    /** Without this, pointing the address to another server would hand it the saved key. */
    private function checkWhatsappKey(Validator $validator): void
    {
        $oldHost = parse_url((string) Setting::get('whatsapp_base_url', ''), PHP_URL_HOST);
        $newHost = parse_url((string) $this->input('whatsapp_base_url'), PHP_URL_HOST);

        if ($oldHost && $newHost && strcasecmp($oldHost, $newHost) !== 0
            && ! $this->filled('whatsapp_api_key') && app(SecretSettings::class)->isSaved('whatsapp_api_key')) {
            $validator->errors()->add('whatsapp_api_key', 'Enter the API key again when you change the WhatsApp API address.');
        }
    }
}
