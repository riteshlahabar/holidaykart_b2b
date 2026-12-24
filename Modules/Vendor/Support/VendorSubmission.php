<?php

namespace Modules\Vendor\Support;

use Illuminate\Http\UploadedFile;

/** Validated details and files from any of the vendor forms. */
final readonly class VendorSubmission
{
    /**
     * @param  array<string, ?string>  $details
     * @param  array<string, UploadedFile>  $documents  keyed by DocumentType value
     */
    public function __construct(
        public array $details,
        public ?UploadedFile $logo = null,
        public array $documents = [],
    ) {}
}
