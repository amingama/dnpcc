<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterAgreementImplementation extends Model
{
    protected $table = 'master_agreement_implementations';

    protected $fillable = ['name', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
