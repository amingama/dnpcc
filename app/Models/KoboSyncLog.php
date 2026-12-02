<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KoboSyncLog extends Model
{
    protected $fillable = [
        'sync_started_at',
        'sync_ended_at',
        'status',
        'total_fetched',
        'new_records',
        'updated_records',
        'error_details',
        'synced_by',
    ];

    protected $casts = [
        'sync_started_at' => 'datetime',
        'sync_ended_at' => 'datetime',
    ];

    public function syncer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'synced_by');
    }
}
