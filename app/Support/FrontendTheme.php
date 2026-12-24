<?php

namespace App\Support;

use App\Models\Setting;

class FrontendTheme
{
    public const MODERN = 'modern';

    public const CLASSIC = 'classic';

    public static function current(): string
    {
        $theme = Setting::get('frontend_theme', Setting::get('admin_theme', self::MODERN));

        return in_array($theme, [self::MODERN, self::CLASSIC], true) ? $theme : self::MODERN;
    }

    public static function isClassic(): bool
    {
        return self::current() === self::CLASSIC;
    }

    public static function homeView(): string
    {
        return self::isClassic() ? 'frontend.index-classic' : 'frontend.index';
    }
}
