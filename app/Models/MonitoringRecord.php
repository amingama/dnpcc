<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitoringRecord extends Model
{
    protected $fillable = [
        'conflict_case_id',
        'visit_date',
        'monitoring_status',
        'field_findings',
        'agreement_compliance',
        'violation_notes',
        'unresolved_reasons',
        'documentation_file',
        'monitored_by',
    ];

    protected $casts = [
        'visit_date' => 'date',
    ];

    public function conflictCase(): BelongsTo
    {
        return $this->belongsTo(ConflictCase::class);
    }

    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'monitored_by');
    }
}
