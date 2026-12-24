<?php

namespace Modules\Admin\Masters;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\Admin\Http\Requests\StaffRequest;
use Modules\Shared\MasterData\Column;

/** Only staff accounts: an admin account can never be reached from here. Passwords are never exported or imported. */
final class StaffMaster extends AdminMaster
{
    public function path(): string
    {
        return 'staff';
    }

    /** The staff routes are open to admins only. */
    public function permission(): null
    {
        return null;
    }

    public function model(): string
    {
        return User::class;
    }

    public function query(): Builder
    {
        return parent::query()->where('role', 'staff');
    }

    public function formRequest(bool $editing): string
    {
        return StaffRequest::class;
    }

    public function routeParameter(): string
    {
        return 'staff';
    }

    public function columns(): array
    {
        return [
            Column::text('name', 'Name'),
            Column::text('email', 'Email'),
            Column::wordList('permissions', 'Permissions'),
            Column::info('created_at', 'Joined'),
            Column::active(),
        ];
    }

    public function save(array $data, ?Model $record): void
    {
        if ($record === null) {
            // Nobody knows this password; the admin sets a real one on the edit page.
            $data += ['role' => 'staff', 'password' => Str::random(40)];
        }

        parent::save($data, $record);
    }
}
