<?php

namespace Modules\Vendor\Support;

/**
 * Links for emails are built from APP_URL, never from the request, so a forged
 * Host header cannot send a password link to another site.
 */
final class PublicUrl
{
    /** @param array<string, mixed> $parameters */
    public static function route(string $name, array $parameters = []): string
    {
        return rtrim((string) config('app.url'), '/').route($name, $parameters, false);
    }
}
