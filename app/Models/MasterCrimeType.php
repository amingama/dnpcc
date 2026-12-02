<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterCrimeType extends Model
{
    protected $fillable = ['category', 'name', 'is_active'];
}
