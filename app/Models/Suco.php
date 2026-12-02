<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Suco extends Model
{
    protected $fillable = ['posto_id', 'name', 'label', 'filter_kabupatenkota', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function posto(): BelongsTo
    {
        return $this->belongsTo(Posto::class);
    }

    public function aldeias(): HasMany
    {
        return $this->hasMany(Aldeia::class);
    }

    public function conflicts(): HasMany
    {
        return $this->hasMany(ConflictCase::class);
    }
}
