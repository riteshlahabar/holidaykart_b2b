<?php

namespace Modules\Vendor\Actions;

use Illuminate\Support\Facades\Password;
use Modules\Vendor\Models\B2bVendor;

final class ResetVendorPassword
{
    public function __construct(private readonly ChangeVendorPassword $changePassword) {}

    /**
     * @param  array{email: string, token: string, password: string}  $credentials
     * @return bool false when the link is wrong, used or expired
     */
    public function handle(array $credentials): bool
    {
        $result = Password::broker('agents')->reset(
            $credentials,
            fn (B2bVendor $vendor, string $password) => $this->changePassword->handle($vendor, $password),
        );

        return $result === Password::PASSWORD_RESET;
    }
}
