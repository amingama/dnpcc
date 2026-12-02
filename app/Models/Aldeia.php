<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Aldeia extends Model
{
    protected $fillable = ['suco_id', 'name', 'label', 'filter_kecamatan', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function suco(): BelongsTo
    {
        return $this->belongsTo(Suco::class);
    }

    public function conflicts(): HasMany
    {
        return $this->hasMany(ConflictCase::class);
    }
}
