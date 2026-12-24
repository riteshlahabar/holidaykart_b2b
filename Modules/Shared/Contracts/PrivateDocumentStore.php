<?php

namespace Modules\Shared\Contracts;

use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Stores passports, PAN cards, tickets and KYC files outside the public web folder. */
interface PrivateDocumentStore
{
    /** Returns the stored path to save in the database. */
    public function put(UploadedFile $file, string $folder): string;

    public function exists(?string $path): bool;

    /** Absolute path, for mail attachments and PDF images. Null when the file is missing. */
    public function absolutePath(?string $path): ?string;

    /** The caller must authorise access first. */
    public function response(string $path, ?string $downloadName = null): StreamedResponse;

    public function delete(?string $path): void;
}
