<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IpHost extends Model
{
    public const STATUSES = [
        'Active',
        'Reserved',
        'Free',
    ];

    protected $fillable = [
        'subnet_id',
        'ip',
        'device',
        'iface',
        'status',
        'note',
        'created_by',
        'updated_by',
    ];

    public function subnet(): BelongsTo
    {
        return $this->belongsTo(Subnet::class);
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
