<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConflictClassification extends Model
{
    protected $fillable = [
        'conflict_case_id',
        'conflict_type',
        'conflict_type_other',
        'conflict_level',
        'root_cause',
        'root_cause_other',
        'consequence',
        'consequence_other',
        'conflict_nature',
        'involve_crime',
        'public_crime_type',
        'public_crime_other',
        'semi_public_crime_type',
        'semi_public_crime_other',
    ];

    public function conflictCase(): BelongsTo
    {
        return $this->belongsTo(ConflictCase::class);
    }
}
