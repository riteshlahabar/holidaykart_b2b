<?php

namespace Modules\Admin\Services;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Modules\Admin\Actions\DeleteRecord;

/** Catalog photos and the homepage banner videos. These are public, so they stay in public/uploads. */
class MediaService
{
    /** Real content type (not the browser's claim) => stored extension. */
    public const PHOTOS = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

    /** Only for the homepage hero banner. */
    public const VIDEOS = ['video/mp4' => 'mp4', 'video/webm' => 'webm'];

    /** Plain folder names without dots, so a path can never leave public/uploads. */
    public const FOLDER_PATTERN = '#^/?(?:[A-Za-z0-9_ -]+(?:/[A-Za-z0-9_ -]+)*)?$#D';

    public function __construct(private readonly DeleteRecord $deleteRecord) {}

    /** @param array<string, string> $allowedTypes PHOTOS or VIDEOS */
    public function upload(UploadedFile $file, ?string $folder, array $allowedTypes = self::PHOTOS): Media
    {
        $mimeType = (string) $file->getMimeType();
        $extension = $allowedTypes[$mimeType] ?? null;
        $folder = '/'.trim((string) $folder, '/');

        if ($extension === null || ! preg_match(self::FOLDER_PATTERN, $folder)) {
            throw new InvalidArgumentException('This file type or folder is not allowed.');
        }

        $size = $file->getSize() ?: 0;
        $directory = 'uploads'.rtrim($folder, '/');
        $name = bin2hex(random_bytes(16)).'.'.$extension;
        $file->move(public_path($directory), $name);

        return Media::create([
            'filename' => mb_substr($file->getClientOriginalName(), 0, 255),
            'filepath' => $directory.'/'.$name,
            'mime_type' => $mimeType,
            'size' => $size,
            'folder' => $folder,
        ]);
    }

    public function delete(Media $media): void
    {
        $path = realpath(public_path((string) $media->filepath));
        $root = realpath(public_path('uploads'));

        $this->deleteRecord->handle($media);

        if ($path !== false && $root !== false && is_file($path) && str_starts_with($path, $root.DIRECTORY_SEPARATOR)) {
            unlink($path);
        }
    }
}
