<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subnet extends Model
{
    public const CATEGORIES = [
        'Management',
        'PTP Transport',
        'PPPoE',
        'Local/Lab',
    ];

    protected $fillable = [
        'vlan',
        'cidr',
        'category',
        'node',
        'description',
        'sort_order',
        'created_by',
        'updated_by',
    ];

    public function hosts(): HasMany
    {
        return $this->hasMany(IpHost::class)->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
