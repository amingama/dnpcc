<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConflictPhoto extends Model
{
    protected $fillable = [
        'conflict_case_id',
        'title',
        'file_path',
        'caption',
        'uploaded_by',
    ];

    public function conflictCase(): BelongsTo
    {
        return $this->belongsTo(ConflictCase::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
