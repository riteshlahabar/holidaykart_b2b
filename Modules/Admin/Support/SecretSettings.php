<?php

namespace Modules\Admin\Support;

use App\Models\Setting;

/** Settings that are never shown again once saved. An empty field keeps the saved value. */
final class SecretSettings
{
    public const KEYS = ['whatsapp_api_key', 'razorpay_test_secret', 'razorpay_live_secret'];

    public function isSaved(string $key): bool
    {
        return trim((string) Setting::get($key, '')) !== '';
    }

    /** @return array<string, bool> */
    public function saved(): array
    {
        return array_combine(self::KEYS, array_map($this->isSaved(...), self::KEYS));
    }

    public function withoutEmpty(array $settings): array
    {
        return array_filter(
            $settings,
            fn ($value, $key) => ! in_array($key, self::KEYS, true) || trim((string) $value) !== '',
            ARRAY_FILTER_USE_BOTH,
        );
    }
}
