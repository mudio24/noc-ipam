<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'password', 'role', 'permissions', 'is_active', 'last_login_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_USER = 'user';

    /**
     * Granular permissions that can be customized per NOC user by an admin.
     */
    public const PERMISSION_LABELS = [
        'manage_subnets' => 'Kelola Subnet & VLAN (Tambah/Edit/Hapus)',
        'manage_hosts' => 'Kelola IP Host (Tambah/Edit/Hapus/Status)',
        'use_calculator' => 'Gunakan Subnet Calculator & VLSM Splitter',
        'import_export' => 'Export JSON/CSV & Import JSON',
        'reset_default' => 'Reset Data ke Topologi Default',
    ];

    public const DEFAULT_NOC_PERMISSIONS = [
        'manage_subnets',
        'manage_hosts',
        'use_calculator',
        'import_export',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function roleLabel(): string
    {
        return $this->isAdmin() ? 'Admin' : 'NOC (User)';
    }

    public function hasPermission(string $permission): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        return in_array($permission, $this->permissions ?? [], true);
    }

    /**
     * @return list<string>
     */
    public function resolvedPermissions(): array
    {
        if (! $this->is_active) {
            return [];
        }

        if ($this->isAdmin()) {
            return array_values(array_merge(array_keys(self::PERMISSION_LABELS), ['manage_users']));
        }

        $allowed = array_keys(self::PERMISSION_LABELS);

        return array_values(array_intersect($allowed, $this->permissions ?? []));
    }
}
