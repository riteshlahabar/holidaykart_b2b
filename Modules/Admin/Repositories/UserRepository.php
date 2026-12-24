<?php

namespace Modules\Admin\Repositories;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class UserRepository extends MasterRepository
{
    protected function model(): string
    {
        return User::class;
    }

    public function staff(int $perPage = 20): LengthAwarePaginator
    {
        return $this->query()->where('role', 'staff')->latest()->paginate($perPage);
    }

    /** The model hashes the password. A new remember token ends "remember me" logins on other devices. */
    public function changePassword(User $user, string $password): void
    {
        $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
    }
}
