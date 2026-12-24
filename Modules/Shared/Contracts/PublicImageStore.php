<?php

namespace Modules\Shared\Contracts;

use Illuminate\Http\UploadedFile;
use Modules\Shared\Exceptions\UnreadableImage;

/** Images anyone may see, such as vendor logos. Identity papers belong in PrivateDocumentStore. */
interface PublicImageStore
{
    /**
     * Returns the path to save in the database.
     *
     * @throws UnreadableImage when the file is not a PNG or JPEG that can be opened
     */
    public function put(UploadedFile $file, string $folder): string;

    /** Null when the file is missing. */
    public function url(?string $path): ?string;

    /** For PDF images. Null when the file is missing. */
    public function absolutePath(?string $path): ?string;

    public function delete(?string $path): void;
}
