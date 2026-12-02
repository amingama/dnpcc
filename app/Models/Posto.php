<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Posto extends Model
{
    protected $fillable = ['municipio_id', 'name', 'label', 'filter_provinsi', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function municipio(): BelongsTo
    {
        return $this->belongsTo(Municipio::class);
    }

    public function sucos(): HasMany
    {
        return $this->hasMany(Suco::class);
    }

    public function conflicts(): HasMany
    {
        return $this->hasMany(ConflictCase::class);
    }
}
