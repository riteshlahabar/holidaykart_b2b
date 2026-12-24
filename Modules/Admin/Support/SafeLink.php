<?php

namespace Modules\Admin\Support;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Allows web, mail and phone links and paths on this site, so that no link can run a script. */
final class SafeLink implements ValidationRule
{
    public static function allows(?string $link): bool
    {
        $link = preg_replace('/[\x00-\x20]+/', '', (string) $link);

        return preg_match('/^(https?|mailto|tel):/i', $link) === 1
            || preg_match('/^[a-z][a-z0-9+.\-]*:/i', $link) !== 1;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::allows($value)) {
            $fail('Enter a web address or a page path.');
        }
    }
}
