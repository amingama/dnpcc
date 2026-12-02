<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Disputante extends Model
{
    protected $fillable = [
        'conflict_case_id',
        'party_type',
        'full_name',
        'gender',
        'municipio_id',
        'posto_id',
        'suco_id',
        'aldeia_id',
        'municipio_name',
        'posto_name',
        'suco_name',
        'aldeia_name',
        'occupation',
        'occupation_other',
        'disputant_type',
        'group_name',
        'vulnerability_1',
        'vulnerability_1_other',
        'vulnerability_2',
        'vulnerability_2_other',
        'referral_type',
        'referral_type_other',
        'phone',
        'notes',
    ];

    public function conflictCase(): BelongsTo
    {
        return $this->belongsTo(ConflictCase::class);
    }

    public function municipio(): BelongsTo
    {
        return $this->belongsTo(Municipio::class);
    }

    public function posto(): BelongsTo
    {
        return $this->belongsTo(Posto::class);
    }

    public function suco(): BelongsTo
    {
        return $this->belongsTo(Suco::class);
    }

    public function aldeia(): BelongsTo
    {
        return $this->belongsTo(Aldeia::class);
    }
}
