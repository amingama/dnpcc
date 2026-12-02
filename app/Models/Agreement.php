<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agreement extends Model
{
    protected $fillable = [
        'conflict_case_id',
        'has_agreement',
        'agreement_sign_date',
        'evaluation_monitoring_reason',
        'agreement_content',
        'document_path',
        'mediation_entity',
        'mediation_entity_other',
    ];

    protected $casts = [
        'agreement_sign_date' => 'date',
    ];

    public function conflictCase(): BelongsTo
    {
        return $this->belongsTo(ConflictCase::class);
    }

    public function implementations(): HasMany
    {
        return $this->hasMany(AgreementImplementation::class);
    }
}
