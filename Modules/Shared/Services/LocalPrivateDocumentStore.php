<?php

namespace Modules\Shared\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Modules\Shared\Contracts\PrivateDocumentStore;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class LocalPrivateDocumentStore implements PrivateDocumentStore
{
    private const ROOT = 'documents/';

    /** Real content type (not the client's claim) => extension. */
    private const ALLOWED = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(private readonly Filesystem $disk) {}

    public function put(UploadedFile $file, string $folder): string
    {
        $extension = self::ALLOWED[$file->getMimeType()] ?? null;

        if ($extension === null || ! preg_match('/^[a-z0-9-]+$/', $folder)) {
            throw new InvalidArgumentException('This file type or folder is not allowed.');
        }

        return $this->disk->putFileAs(self::ROOT.$folder, $file, bin2hex(random_bytes(20)).'.'.$extension);
    }

    public function exists(?string $path): bool
    {
        return $this->isOwnPath($path) && $this->disk->exists($path);
    }

    public function absolutePath(?string $path): ?string
    {
        return $this->exists($path) ? $this->disk->path($path) : null;
    }

    public function response(string $path, ?string $downloadName = null): StreamedResponse
    {
        abort_unless($this->exists($path), 404);

        return $this->disk->response($path, $downloadName, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function delete(?string $path): void
    {
        if ($this->exists($path)) {
            $this->disk->delete($path);
        }
    }

    private function isOwnPath(?string $path): bool
    {
        return $path !== null && str_starts_with($path, self::ROOT) && ! str_contains($path, '..');
    }
}
