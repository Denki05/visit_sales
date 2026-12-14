<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VlUserPlace extends Model
{
    protected $table = 'vl_user_places';

    protected $fillable = ['username', 'kind', 'label', 'latitude', 'longitude'];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
    ];
}
