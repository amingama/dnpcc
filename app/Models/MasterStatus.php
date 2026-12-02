<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterStatus extends Model
{
    protected $fillable = ['name', 'badge_class', 'marker_color', 'is_active', 'description'];
}
