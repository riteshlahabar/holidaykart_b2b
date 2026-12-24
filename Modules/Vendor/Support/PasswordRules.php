<?php

namespace Modules\Vendor\Support;

use Illuminate\Validation\Rules\Password;

final class PasswordRules
{
    /** bcrypt ignores everything after 72 bytes, so longer passwords are refused. */
    public static function new(): array
    {
        return ['required', 'string', 'confirmed', 'max:72', Password::min(8)->letters()->numbers()];
    }
}
