<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'permissions'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /** Only a stored "no" locks an account, so nobody is locked out before the column is migrated. */
    public function isActive(): bool
    {
        return $this->is_active !== false;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'admin']);
    }

    public function isContentManager(): bool
    {
        return in_array($this->role, ['super_admin', 'admin', 'content_manager']);
    }

    public function isStaff(): bool
    {
        return $this->role === 'staff';
    }

    /**
     * Check if the user has a specific permission.
     * Super Admin and Admin have all permissions by default.
     */
    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin() || $this->role === 'admin') {
            return true;
        }

        if (! $this->permissions) {
            return false;
        }

        return in_array($permission, $this->permissions);
    }
}
