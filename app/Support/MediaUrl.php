<?php

namespace App\Support;

class MediaUrl
{
    /** @var array<string, string> Legacy / seeder paths → real public paths */
    private const ALIASES = [
        'assets/images/destination-1.jpg' => 'assets/img/home1/destination-img1.jpg',
        'assets/images/destination-2.jpg' => 'assets/img/home1/destination-img2.jpg',
        'assets/images/destination-3.jpg' => 'assets/img/home1/destination-img3.jpg',
        'assets/images/package-1.jpg' => 'assets/img/home1/tour-package-img1.jpg',
        'assets/images/package-2.jpg' => 'assets/img/home1/tour-package-img2.jpg',
        'assets/images/package-3.jpg' => 'assets/img/home1/tour-package-img3.jpg',
        'assets/images/hotel-1.jpg' => 'assets/img/home1/tour-package-img4.jpg',
        'assets/images/hotel-2.jpg' => 'assets/img/home1/tour-package-img5.jpg',
        'assets/images/hotel-3.jpg' => 'assets/img/home1/tour-package-img6.jpg',
        'assets/images/blog-1.jpg' => 'assets/img/home1/blog-img1.jpg',
        'assets/images/blog-2.jpg' => 'assets/img/home1/blog-img2.jpg',
    ];

    public static function publicUrl(?string $path, ?string $fallback = null): string
    {
        $fallback = $fallback ?? 'assets/img/home1/destination-img1.jpg';

        if ($path === null || trim($path) === '') {
            return self::assetIfExists($fallback, $fallback);
        }

        $path = trim($path);

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        $normalized = ltrim($path, '/');

        if (isset(self::ALIASES[$normalized])) {
            $normalized = self::ALIASES[$normalized];
        }

        if (is_file(public_path($normalized))) {
            return asset($normalized);
        }

        return self::assetIfExists($fallback, $fallback);
    }

    private static function assetIfExists(string $path, string $otherwise): string
    {
        $normalized = ltrim($path, '/');

        if (is_file(public_path($normalized))) {
            return asset($normalized);
        }

        $adminFallback = 'admin_assets/img/home1/destination-card-img1.jpg';
        if (is_file(public_path($adminFallback))) {
            return asset($adminFallback);
        }

        return asset($otherwise);
    }
}
