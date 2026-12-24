<?php

namespace Modules\Notification\Services\Whatsapp;

use App\Models\Setting;
use Illuminate\Support\Str;

/** WhatsApp provider settings saved by the admin. */
final class WhatsappSettings
{
    private const DEFAULT_URL = 'https://otp.turnkeyinfotech.live';

    private const PATHS_PASTED_BY_MISTAKE = ['/send-text', '/send-pdf', '/send-message', '/send-otp', '/admin'];

    public function enabled(): bool
    {
        return filter_var(Setting::get('whatsapp_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    public function clientId(): string
    {
        return trim((string) Setting::get('whatsapp_client_id'));
    }

    public function apiKey(): string
    {
        return trim((string) Setting::get('whatsapp_api_key'));
    }

    public function isConfigured(): bool
    {
        return $this->clientId() !== '' && $this->apiKey() !== '';
    }

    public function countryCode(): string
    {
        return (string) Setting::get('whatsapp_default_country_code', '91');
    }

    public function baseUrl(): string
    {
        $url = trim((string) Setting::get('whatsapp_base_url', self::DEFAULT_URL)) ?: self::DEFAULT_URL;

        // The provider's server answers plain HTTP with an error page.
        $url = rtrim((string) preg_replace('#^http://#i', 'https://', $url), '/');

        foreach (self::PATHS_PASTED_BY_MISTAKE as $path) {
            if (Str::endsWith(strtolower($url), $path)) {
                $url = rtrim(substr($url, 0, -strlen($path)), '/');
            }
        }

        return $url;
    }
}
