<?php

namespace Modules\Notification\Services\Whatsapp;

/** A phone number in the form the WhatsApp provider accepts: country code and digits only. */
final class WhatsappPhone
{
    private const FALLBACK_COUNTRY_CODE = '91';

    private function __construct(public readonly string $number) {}

    /** Null when the input cannot be a phone number. */
    public static function parse(string $input, string $countryCode = self::FALLBACK_COUNTRY_CODE): ?self
    {
        $digits = self::withoutTrunkZero(self::digits($input));
        $length = strlen($digits);

        if ($length >= 11) {
            return new self($digits);
        }

        if ($length < 8) {
            return null;
        }

        $countryCode = self::digits($countryCode);
        $isMobile = preg_match('/^([1-9]\d{9}|[6-9]\d{8})$/', $digits) === 1;

        if ($countryCode === '' && $isMobile) {
            $countryCode = self::FALLBACK_COUNTRY_CODE;
        }

        return new self($countryCode.$digits);
    }

    /** For log lines, which must not hold a customer's full number. */
    public function masked(): string
    {
        return str_repeat('*', strlen($this->number) - 4).substr($this->number, -4);
    }

    /** Local numbers are often typed with a leading zero, for example 0708334543. */
    private static function withoutTrunkZero(string $digits): string
    {
        $trimmed = ltrim($digits, '0');

        return $trimmed !== $digits && in_array(strlen($trimmed), [9, 10], true) ? $trimmed : $digits;
    }

    private static function digits(string $value): string
    {
        return (string) preg_replace('/\D/', '', $value);
    }
}
