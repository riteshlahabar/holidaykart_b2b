<?php

namespace Modules\Shared\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Modules\Shared\Contracts\PublicImageStore;
use Modules\Shared\Exceptions\UnreadableImage;
use RuntimeException;

/** Saves under public/uploads/<folder>, so no storage link is needed on shared hosting. */
final class LocalPublicImageStore implements PublicImageStore
{
    private const FOLDERS = ['vendor-logos'];

    /** Real content type (not the client's claim) => extension. */
    private const EXTENSIONS = ['image/png' => 'png', 'image/jpeg' => 'jpg'];

    /** Opening a picture needs about 5 bytes per pixel, whatever its file size is. */
    private const MAX_PIXELS = 9_000_000;

    public function __construct(private readonly string $publicRoot) {}

    public function put(UploadedFile $file, string $folder): string
    {
        if (! in_array($folder, self::FOLDERS, true)) {
            throw new InvalidArgumentException('This image folder is not allowed.');
        }

        $extension = self::EXTENSIONS[$file->getMimeType()] ?? throw new UnreadableImage('Only PNG and JPEG are allowed.');
        $bytes = $this->encode($this->open($file), $extension);
        $path = "uploads/$folder/".bin2hex(random_bytes(20)).'.'.$extension;
        $target = $this->publicRoot.'/'.$path;

        if (! is_dir(dirname($target)) && ! mkdir(dirname($target), 0755, true) && ! is_dir(dirname($target))) {
            throw new RuntimeException('The image folder could not be created.');
        }

        if (file_put_contents($target, $bytes) !== strlen($bytes)) {
            throw new RuntimeException('The image could not be saved.');
        }

        return $path;
    }

    public function url(?string $path): ?string
    {
        return $this->absolutePath($path) === null ? null : asset($path);
    }

    public function absolutePath(?string $path): ?string
    {
        $file = $this->publicRoot.'/'.$path;

        return $this->isOwnPath($path) && is_file($file) ? $file : null;
    }

    public function delete(?string $path): void
    {
        $file = $this->absolutePath($path);

        if ($file !== null) {
            unlink($file);
        }
    }

    private function open(UploadedFile $file): GdImage
    {
        $size = @getimagesize($file->getRealPath());

        if ($size === false || $size[0] * $size[1] > self::MAX_PIXELS) {
            throw new UnreadableImage('The image is damaged or too large.');
        }

        return @imagecreatefromstring($file->getContent()) ?: throw new UnreadableImage('The image is damaged.');
    }

    /** Writing the picture again drops anything hidden in the upload, such as a script or the GPS position. */
    private function encode(GdImage $image, string $extension): string
    {
        ob_start();

        if ($extension === 'png') {
            imagepalettetotruecolor($image);
            imagealphablending($image, false);
            imagesavealpha($image, true);
            imagepng($image);
        } else {
            imagejpeg($image, null, 90);
        }

        return (string) ob_get_clean();
    }

    /** Exactly the names made by put(), so a changed database value cannot reach another file. */
    private function isOwnPath(?string $path): bool
    {
        $folders = implode('|', array_map(preg_quote(...), self::FOLDERS));

        return $path !== null && preg_match("#^uploads/($folders)/[a-f0-9]{40}\.(png|jpg)$#D", $path) === 1;
    }
}
