<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Municipio extends Model
{
    protected $fillable = ['name', 'code', 'latitude', 'longitude', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function postos(): HasMany
    {
        return $this->hasMany(Posto::class);
    }

    public function sucos(): HasManyThrough
    {
        return $this->hasManyThrough(Suco::class, Posto::class);
    }

    public function conflicts(): HasMany
    {
        return $this->hasMany(ConflictCase::class);
    }
}
