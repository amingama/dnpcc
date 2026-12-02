<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MediationTeam extends Model
{
    protected $fillable = [
        'conflict_case_id',
        'team_summary',
        'selected_entities',
        'involves_dnpcc',
        'involves_community_leader',
        'involves_pntl',
        'involves_land_property',
        'involves_other',
        'other_team_details',
        'member_names',
    ];

    protected $casts = [
        'selected_entities' => 'array',
        'involves_dnpcc' => 'boolean',
        'involves_community_leader' => 'boolean',
        'involves_pntl' => 'boolean',
        'involves_land_property' => 'boolean',
        'involves_other' => 'boolean',
    ];

    public function getSelectedEntitiesListAttribute(): array
    {
        if (is_array($this->selected_entities) && !empty($this->selected_entities)) {
            return $this->selected_entities;
        }

        $list = [];
        if ($this->involves_dnpcc) $list[] = 'DNPCC';
        if ($this->involves_community_leader) $list[] = 'Lider Komunitáriu';
        if ($this->involves_pntl) $list[] = 'PNTL';
        if ($this->involves_land_property) $list[] = 'Terras e Propriedades';
        if ($this->involves_other) $list[] = 'Seluk';

        return $list;
    }

    public function getTeamMemberNamesAttribute(): ?string
    {
        return $this->member_names;
    }

    public function conflictCase(): BelongsTo
    {
        return $this->belongsTo(ConflictCase::class);
    }
}
