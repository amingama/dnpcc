<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MediationSession extends Model
{
    protected $fillable = [
        'conflict_case_id',
        'had_previous_mediation',
        'previous_mediation_other',
        'profile_submission_date',
        'dnpcc_decision',
        'decision_date',
        'archive_reason',
        'archive_reason_other',
        'final_archive_date',
        'crime_participation',
        'crime_participation_date',
        'total_sessions_count',
        'session_number',
        'session_date',
        'mediator_names',
        'session_result',
        'chronology',
    ];

    protected $casts = [
        'profile_submission_date' => 'date',
        'decision_date' => 'date',
        'final_archive_date' => 'date',
        'crime_participation_date' => 'date',
        'session_date' => 'date',
    ];

    public function conflictCase(): BelongsTo
    {
        return $this->belongsTo(ConflictCase::class);
    }
}
