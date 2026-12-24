<?php

namespace Modules\Vendor\Support;

/** Accepts a page of this site to return to after login, and nothing that could lead to another site. */
final class LocalPath
{
    /** Browsers read "//host", "/\host" and "/<tab>/host" as another site, so those are refused. */
    public static function from(mixed $path): ?string
    {
        return is_string($path) && preg_match('#^/(?!/)[^\\\\\x00-\x1F\x7F]*$#D', $path) === 1 ? $path : null;
    }
}
