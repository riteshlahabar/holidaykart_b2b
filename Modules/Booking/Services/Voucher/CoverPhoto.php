<?php

namespace Modules\Booking\Services\Voucher;

use GdImage;

/**
 * Prepares a photo from the public folder for the voucher cover: cut to shape, made small and darker at the
 * bottom for the title. Null when there is no usable photo; the cover then has a plain colour.
 */
final class CoverPhoto
{
    /** Same shape as the cover in voucher/styles.blade.php: 210 x 112 mm. */
    private const WIDTH = 1500;

    private const HEIGHT = 800;

    private const QUALITY = 82;

    /** Share of the height, from the bottom, that gets darker. */
    private const SHADE = 0.72;

    private const SHADE_COLOUR = [6, 38, 43];

    /** Photos from a camera can have 45 million pixels, and an open picture needs about 5 bytes for each. */
    private const BYTES_PER_PIXEL = 5;

    private const MAX_MEMORY = 640 * 1024 * 1024;

    public function dataUri(?string $path): ?string
    {
        $file = $this->localFile((string) $path);
        $size = $file === null ? false : @getimagesize($file);

        if ($size === false || $size[0] < 1 || $size[1] < 1) {
            return null;
        }

        $limit = ini_get('memory_limit');

        try {
            return $this->allowMemory($size[0] * $size[1] * self::BYTES_PER_PIXEL) ? $this->prepare($file) : null;
        } finally {
            @ini_set('memory_limit', $limit);
        }
    }

    /** Only files inside the public folder. The path comes from the database, so it is not trusted. */
    private function localFile(string $path): ?string
    {
        if (trim($path) === '' || str_contains($path, "\0") || preg_match('#^[a-z][a-z0-9+.-]*:#i', $path) === 1) {
            return null;
        }

        $root = realpath(public_path());
        $file = realpath(public_path(ltrim(trim($path), '/\\')));

        return $root !== false && $file !== false && is_file($file) && str_starts_with($file, $root.DIRECTORY_SEPARATOR) ? $file : null;
    }

    private function allowMemory(int $bytes): bool
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));
        $needed = memory_get_usage(true) + $bytes + 32 * 1024 * 1024;

        return $limit <= 0
            || $needed <= $limit
            || ($needed <= self::MAX_MEMORY && @ini_set('memory_limit', (string) $needed) !== false);
    }

    private function prepare(string $file): ?string
    {
        $photo = @imagecreatefromstring((string) file_get_contents($file));

        if ($photo === false) {
            return null;
        }

        $cover = $this->cut($photo);
        unset($photo);
        $this->shade($cover);

        ob_start();
        imagejpeg($cover, null, self::QUALITY);

        return 'data:image/jpeg;base64,'.base64_encode((string) ob_get_clean());
    }

    /** Fills the cover and cuts off what is left over, a little more from the bottom than from the top. */
    private function cut(GdImage $photo): GdImage
    {
        [$width, $height] = [imagesx($photo), imagesy($photo)];
        $scale = min($width / self::WIDTH, $height / self::HEIGHT);
        [$cutWidth, $cutHeight] = [(int) round(self::WIDTH * $scale), (int) round(self::HEIGHT * $scale)];

        $cover = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagefill($cover, 0, 0, imagecolorallocate($cover, 255, 255, 255));
        imagecopyresampled(
            $cover, $photo, 0, 0,
            intdiv($width - $cutWidth, 2), (int) round(($height - $cutHeight) * 0.42),
            self::WIDTH, self::HEIGHT, max(1, $cutWidth), max(1, $cutHeight),
        );

        return $cover;
    }

    private function shade(GdImage $cover): void
    {
        $rows = (int) round(self::HEIGHT * self::SHADE);

        for ($row = 0; $row < $rows; $row++) {
            // 127 is clear and 0 is solid in GD.
            $strength = 0.88 * (($row / $rows) ** 1.25);
            $colour = imagecolorallocatealpha($cover, ...[...self::SHADE_COLOUR, (int) round(127 * (1 - $strength))]);
            $y = self::HEIGHT - $rows + $row;
            imageline($cover, 0, $y, self::WIDTH - 1, $y, $colour);
        }
    }
}
