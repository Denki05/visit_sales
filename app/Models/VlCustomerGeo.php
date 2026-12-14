<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VlCustomerGeo extends Model
{
    protected $table = 'vl_customer_geo';

    protected $fillable = [
        'customer_id', 'customer_name', 'latitude', 'longitude', 'accuracy',
        'status', 'trust_score', 'visit_id', 'proposed_by', 'synced_at',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'accuracy' => 'float',
        'synced_at' => 'datetime',
    ];
}
