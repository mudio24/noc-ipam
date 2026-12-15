<?php

namespace App\Models;

use App\Support\IpMatcher;
use App\Support\PermissionRegistry;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'username',
    'email',
    'password',
    'role',
    'permission_template_id',
    'permissions',
    'access_scopes',
    'allowed_ips',
    'is_active',
    'expires_at',
    'must_change_password',
    'last_login_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_USER = 'user';

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
            'access_scopes' => 'array',
            'allowed_ips' => 'array',
            'is_active' => 'boolean',
            'expires_at' => 'datetime',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function permissionTemplate(): BelongsTo
    {
        return $this->belongsTo(PermissionTemplate::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function roleLabel(): string
    {
        return $this->isAdmin() ? 'Admin' : 'NOC (User)';
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isUsable(): bool
    {
        return (bool) $this->is_active && ! $this->isExpired();
    }

    public function isIpAllowed(?string $ip): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $rules = $this->allowed_ips ?? [];
        if ($rules === []) {
            return true;
        }

        return IpMatcher::matchesAny($ip, $rules);
    }

    public function hasPermission(string $permission): bool
    {
        if (! $this->isUsable()) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        return in_array($permission, $this->resolvedPermissions(), true);
    }

    /**
     * @return list<string>
     */
    public function resolvedPermissions(): array
    {
        if (! $this->isUsable()) {
            return [];
        }

        if ($this->isAdmin()) {
            return array_values(array_merge(PermissionRegistry::allKeys(), ['manage_users']));
        }

        return PermissionRegistry::normalize($this->permissions ?? []);
    }

    /**
     * Normalized scope structure: ['categories' => [...], 'nodes' => [...], 'subnet_ids' => [...]] or null.
     *
     * @return array{categories: list<string>, nodes: list<string>, subnet_ids: list<int>}|null
     */
    public function normalizedScopes(): ?array
    {
        if ($this->isAdmin()) {
            return null;
        }

        $scopes = $this->access_scopes;
        if (! is_array($scopes)) {
            return null;
        }

        $categories = array_values(array_unique(array_filter(
            array_map('strval', $scopes['categories'] ?? []),
            fn (string $v): bool => trim($v) !== ''
        )));
        $nodes = array_values(array_unique(array_filter(
            array_map('strval', $scopes['nodes'] ?? []),
            fn (string $v): bool => trim($v) !== ''
        )));
        $subnetIds = array_values(array_unique(array_filter(
            array_map('intval', $scopes['subnet_ids'] ?? []),
            fn (int $v): bool => $v > 0
        )));

        if ($categories === [] && $nodes === [] && $subnetIds === []) {
            return null;
        }

        return [
            'categories' => $categories,
            'nodes' => $nodes,
            'subnet_ids' => $subnetIds,
        ];
    }

    public function hasRestrictedScope(): bool
    {
        return $this->normalizedScopes() !== null;
    }

    public function canAccessSubnet(Subnet $subnet): bool
    {
        $scopes = $this->normalizedScopes();
        if ($scopes === null) {
            return true;
        }

        if ($scopes['categories'] !== [] && in_array($subnet->category, $scopes['categories'], true)) {
            return true;
        }

        if ($scopes['nodes'] !== [] && in_array($subnet->node, $scopes['nodes'], true)) {
            return true;
        }

        if ($scopes['subnet_ids'] !== [] && in_array((int) $subnet->id, $scopes['subnet_ids'], true)) {
            return true;
        }

        return false;
    }

    public function canCreateSubnetWith(string $category, string $node): bool
    {
        $scopes = $this->normalizedScopes();
        if ($scopes === null) {
            return true;
        }

        if ($scopes['categories'] !== [] && in_array($category, $scopes['categories'], true)) {
            return true;
        }

        if ($scopes['nodes'] !== [] && in_array($node, $scopes['nodes'], true)) {
            return true;
        }

        // If restricted strictly by specific subnet_ids only, creating arbitrary new subnets is outside scope.
        return false;
    }

    /**
     * @param  Builder<Subnet>  $query
     * @return Builder<Subnet>
     */
    public function scopeSubnetsQuery(Builder $query): Builder
    {
        $scopes = $this->normalizedScopes();
        if ($scopes === null) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($scopes): void {
            if ($scopes['categories'] !== []) {
                $q->orWhereIn('category', $scopes['categories']);
            }
            if ($scopes['nodes'] !== []) {
                $q->orWhereIn('node', $scopes['nodes']);
            }
            if ($scopes['subnet_ids'] !== []) {
                $q->orWhereIn('id', $scopes['subnet_ids']);
            }
        });
    }
}
