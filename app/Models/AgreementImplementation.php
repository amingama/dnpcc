<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgreementImplementation extends Model
{
    protected $fillable = [
        'conflict_case_id',
        'agreement_id',
        'implementation_status',
        'monitoring_date',
        'monitoring_notes',
        'verified_by',
    ];

    protected $casts = [
        'monitoring_date' => 'date',
    ];

    public function conflictCase(): BelongsTo
    {
        return $this->belongsTo(ConflictCase::class);
    }

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(Agreement::class);
    }
}
