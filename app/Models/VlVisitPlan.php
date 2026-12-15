<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VlVisitPlan extends Model
{
    protected $table = 'vl_visit_plans';

    protected $fillable = [
        'username', 'ao_pic', 'plan_date', 'mode', 'start_kind',
        'start_label', 'start_lat', 'start_lng', 'status',
    ];

    protected $casts = [
        'plan_date' => 'date',
        'start_lat' => 'float',
        'start_lng' => 'float',
    ];

    const MODE_TERARAH = 'terarah';
    const MODE_LONGGAR = 'longgar';

    public function items()
    {
        return $this->hasMany(VlVisitPlanItem::class, 'plan_id')->orderBy('position');
    }

    public function nextItem()
    {
        return $this->items->firstWhere('status', 'pending');
    }

    public function getPlanDateLabelAttribute(): string
    {
        $months = [
            1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
        ];

        if (!$this->plan_date) {
            return '-';
        }

        return $this->plan_date->format('d') . ' ' . $months[(int) $this->plan_date->format('n')] . ' ' . $this->plan_date->format('Y');
    }
}
