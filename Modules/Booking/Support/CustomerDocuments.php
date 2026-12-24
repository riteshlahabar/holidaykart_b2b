<?php

namespace Modules\Booking\Support;

use Illuminate\Http\UploadedFile;
use Modules\Shared\Contracts\PrivateDocumentStore;

/** Passports, PAN cards, air tickets and hotel vouchers of the end customer. */
final class CustomerDocuments
{
    public function __construct(private readonly PrivateDocumentStore $store) {}

    public function store(UploadedFile $file, string $folder = 'customer-documents'): string
    {
        return $this->store->put($file, $folder);
    }

    /**
     * Absolute path for an authorised controller, mail or PDF. Null when the file is missing.
     * Bookings copied from the B2C site still hold paths in its public folder; nothing new is written there.
     */
    public function path(?string $storedPath): ?string
    {
        return $this->store->absolutePath($storedPath) ?? $this->oldPublicPath($storedPath);
    }

    public function exists(?string $storedPath): bool
    {
        return $this->path($storedPath) !== null;
    }

    private function oldPublicPath(?string $storedPath): ?string
    {
        $relative = preg_replace('#^storage/#', '', ltrim((string) $storedPath, '/'));

        if ($relative === '' || ! preg_match('/\.(pdf|jpe?g|png|webp|gif)$/i', $relative)) {
            return null;
        }

        $candidates = [
            public_path('uploads') => public_path($relative),
            storage_path('app/public') => storage_path('app/public/'.$relative),
        ];

        foreach ($candidates as $root => $candidate) {
            $path = realpath($candidate);

            // realpath resolves "..", so a tampered path cannot leave the upload folder.
            if ($path && is_file($path) && str_starts_with($path, realpath($root).DIRECTORY_SEPARATOR)) {
                return $path;
            }
        }

        return null;
    }
}
