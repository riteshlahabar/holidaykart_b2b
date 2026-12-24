<?php

namespace App\Support;

use App\Models\Setting;

class IndianStates
{
    public const SELLER_STATE = 'Rajasthan';

    /**
     * @return list<string>
     */
    public static function list(): array
    {
        return [
            'Andaman and Nicobar Islands',
            'Andhra Pradesh',
            'Arunachal Pradesh',
            'Assam',
            'Bihar',
            'Chandigarh',
            'Chhattisgarh',
            'Dadra and Nagar Haveli and Daman and Diu',
            'Delhi',
            'Goa',
            'Gujarat',
            'Haryana',
            'Himachal Pradesh',
            'Jammu and Kashmir',
            'Jharkhand',
            'Karnataka',
            'Kerala',
            'Ladakh',
            'Lakshadweep',
            'Madhya Pradesh',
            'Maharashtra',
            'Manipur',
            'Meghalaya',
            'Mizoram',
            'Nagaland',
            'Odisha',
            'Puducherry',
            'Punjab',
            'Rajasthan',
            'Sikkim',
            'Tamil Nadu',
            'Telangana',
            'Tripura',
            'Uttar Pradesh',
            'Uttarakhand',
            'West Bengal',
        ];
    }

    public static function normalize(?string $state): ?string
    {
        if ($state === null || trim($state) === '') {
            return null;
        }

        $trimmed = trim($state);

        foreach (self::list() as $listed) {
            if (strcasecmp($listed, $trimmed) === 0) {
                return $listed;
            }
        }

        if (preg_match('/^rajasthan$/i', $trimmed) || strcasecmp($trimmed, 'RJ') === 0) {
            return self::SELLER_STATE;
        }

        return $trimmed;
    }

    public static function isValid(?string $state): bool
    {
        $normalized = self::normalize($state);

        return $normalized !== null && in_array($normalized, self::list(), true);
    }

    public static function isRajasthan(?string $state): bool
    {
        $normalized = self::normalize($state);

        return $normalized !== null && strcasecmp($normalized, self::SELLER_STATE) === 0;
    }

    public static function sellerState(): string
    {
        $configured = Setting::get('company_state', self::SELLER_STATE);

        return self::normalize($configured) ?? self::SELLER_STATE;
    }
}
