<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterConflictLevel extends Model
{
    protected $fillable = ['name', 'badge_class', 'is_active'];
}
