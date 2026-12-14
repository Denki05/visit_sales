<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VlVisitPlanItem extends Model
{
    protected $table = 'vl_visit_plan_items';

    protected $fillable = [
        'plan_id', 'position', 'customer_id', 'customer_name', 'source', 'address',
        'latitude', 'longitude', 'status', 'visit_id',
    ];

    const SOURCE_EXISTING = 'existing';
    const SOURCE_PROSPECT = 'prospect';

    public function isProspect(): bool
    {
        return $this->source === self::SOURCE_PROSPECT;
    }

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function plan()
    {
        return $this->belongsTo(VlVisitPlan::class, 'plan_id');
    }

    public function hasGeo(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }
}
