<?php

namespace Modules\Vendor\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Shared\Contracts\PrivateDocumentStore;
use Modules\Shared\Contracts\PublicImageStore;
use Modules\Shared\Exceptions\UnreadableImage;
use Modules\Vendor\Enums\DocumentType;
use Modules\Vendor\Models\B2bVendor;
use Modules\Vendor\Support\VendorSubmission;
use Throwable;

/** Saves the public logo and the private KYC documents of a vendor, replacing the earlier copy of each. */
final class VendorFiles
{
    private const LOGO_FOLDER = 'vendor-logos';

    private const DOCUMENT_FOLDER = 'vendor-documents';

    public function __construct(
        private readonly PrivateDocumentStore $documents,
        private readonly PublicImageStore $images,
    ) {}

    /** Call inside a transaction. Old files go only after it commits. */
    public function save(B2bVendor $vendor, VendorSubmission $submission): void
    {
        $logo = null;
        $written = [];

        try {
            if ($submission->logo) {
                $logo = $this->putLogo($submission->logo);
                $this->discardLogoLater($vendor->logo_path);
                $vendor->logo_path = $logo;
                $vendor->save();
            }

            foreach ($submission->documents as $type => $file) {
                $written[] = $this->saveDocument($vendor, DocumentType::from($type), $file);
            }
        } catch (Throwable $e) {
            $this->images->delete($logo);
            array_map($this->documents->delete(...), $written);

            throw $e;
        }
    }

    public function deleteAllOf(B2bVendor $vendor): void
    {
        $this->discardLogoLater($vendor->logo_path);
        $this->discardLater($vendor->documents()->pluck('path')->all());
    }

    private function putLogo(UploadedFile $logo): string
    {
        try {
            return $this->images->put($logo, self::LOGO_FOLDER);
        } catch (UnreadableImage) {
            throw ValidationException::withMessages(['logo' => 'This photo is damaged. Please choose another PNG or JPEG photo.']);
        }
    }

    private function saveDocument(B2bVendor $vendor, DocumentType $type, UploadedFile $file): string
    {
        $path = $this->documents->put($file, self::DOCUMENT_FOLDER);
        $current = $vendor->documents()->where('type', $type)->first();
        $this->discardLater([$current?->path]);

        $vendor->documents()->updateOrCreate(['type' => $type], [
            'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), -200),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);

        return $path;
    }

    /** @param array<int, ?string> $paths */
    private function discardLater(array $paths): void
    {
        DB::afterCommit(fn () => array_map($this->documents->delete(...), $paths));
    }

    private function discardLogoLater(?string $path): void
    {
        DB::afterCommit(fn () => $this->images->delete($path));
    }
}
