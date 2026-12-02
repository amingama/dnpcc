<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ConflictCase extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'case_number',
        'status',
        'case_resolution_info',
        'municipio_id',
        'posto_id',
        'suco_id',
        'aldeia_id',
        'municipio_name',
        'posto_name',
        'suco_name',
        'aldeia_name',
        'location_name',
        'latitude',
        'longitude',
        'altitude',
        'precision_meters',
        'registration_date',
        'annual',
        'mensal',
        'semanal',
        'source_information',
        'source_information_other',
        'human_rights_violation',
        'human_rights_violation_other',
        'agreement_from_observation',
        'agreement_observation_date',
        'chronology',
        'report_document_path',
        'report_document_url',
        'evidence_photo_path',
        'evidence_photo_url',
        'coordinator_signature_path',
        'coordinator_signature_url',
        'coordinator_photo_path',
        'coordinator_photo_url',
        'notification_status',
        'sent_to_dnpkk_server_at',
        'kobo_id',
        'kobo_uuid',
        'kobo_submission_time',
        'kobo_validation_status',
        'kobo_status',
        'kobo_submitted_by',
        'kobo_version',
        'meta_root_uuid',
        'kobo_index',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'registration_date' => 'date',
        'agreement_observation_date' => 'date',
        'sent_to_dnpkk_server_at' => 'datetime',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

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

    public function classification(): HasOne
    {
        return $this->hasOne(ConflictClassification::class);
    }

    public function disputantes(): HasMany
    {
        return $this->hasMany(Disputante::class);
    }

    public function disputantA(): HasOne
    {
        return $this->hasOne(Disputante::class)->where('party_type', 'A');
    }

    public function disputantB(): HasOne
    {
        return $this->hasOne(Disputante::class)->where('party_type', 'B');
    }

    public function mediationSessions(): HasMany
    {
        return $this->hasMany(MediationSession::class)->orderBy('session_number');
    }

    public function latestMediationSession(): HasOne
    {
        return $this->hasOne(MediationSession::class)->latestOfMany();
    }

    public function mediationTeam(): HasOne
    {
        return $this->hasOne(MediationTeam::class);
    }

    public function agreement(): HasOne
    {
        return $this->hasOne(Agreement::class);
    }

    public function implementations(): HasMany
    {
        return $this->hasMany(AgreementImplementation::class);
    }

    public function latestImplementation(): HasOne
    {
        return $this->hasOne(AgreementImplementation::class)->latestOfMany();
    }

    public function monitoringRecords(): HasMany
    {
        return $this->hasMany(MonitoringRecord::class)->orderByDesc('visit_date');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ConflictDocument::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ConflictPhoto::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getStatusBadgeAttribute(): string
    {
        return match(strtolower($this->status ?? '')) {
            'ativu' => 'badge-danger',
            'iha prosesu', 'iha mediasaun' => 'badge-warning',
            'rezolvidu' => 'badge-success',
            'arkivadu' => 'badge-secondary',
            'pending' => 'badge-info',
            default => 'badge-primary',
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match(strtolower($this->status ?? '')) {
            'ativu' => '#dc3545', // Vermelho
            'iha prosesu', 'iha mediasaun' => '#ffc107', // Amarelo
            'rezolvidu' => '#28a745', // Verde
            'arkivadu' => '#6c757d', // Cinzento
            'pending' => '#17a2b8', // Azul-claro
            default => '#007bff',
        };
    }
}
