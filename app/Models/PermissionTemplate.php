<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PermissionTemplate extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'permissions',
        'access_scopes',
        'is_system',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'access_scopes' => 'array',
            'is_system' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
