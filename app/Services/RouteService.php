<?php

namespace App\Services;

use App\Models\VlVisitPlan;
use App\Models\VlVisitPlanItem;
use App\Services\CustomerGeoService;
use Carbon\Carbon;

/**
 * Satu sumber data untuk layar "Sedang Jalan" dan "Selesai".
 * Menjaga logika urutan, sisa rute, dan toko berikutnya tetap di satu tempat.
 */
class RouteService
{
    public function activePlan(string $username): ?VlVisitPlan
    {
        return VlVisitPlan::with('items')
            ->where('username', $username)
            ->where('plan_date', Carbon::today('Asia/Jakarta')->toDateString())
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();
    }

    public function planFor(string $username, $id): VlVisitPlan
    {
        return VlVisitPlan::with('items')->where('username', $username)->findOrFail($id);
    }

    /**
     * @return array{total:int,done:int,next:?VlVisitPlanItem,remaining:array,progress:int}
     */
    public function summary(VlVisitPlan $plan): array
    {
        $items = $plan->items;
        $total = $items->count();
        $done = $items->where('status', 'visited')->count();
        $next = $items->firstWhere('status', 'pending');

        return [
            'total' => $total,
            'done' => $done,
            'next' => $next,
            'remaining' => $items->whereIn('status', ['pending', 'visited'])->values()->all(),
            'progress' => $total ? (int) round($done / $total * 100) : 0,
        ];
    }

    /**
     * Jarak (meter) dari posisi sales ke titik toko, null bila toko belum punya titik.
     */
    public function distanceTo(?VlVisitPlanItem $item, $lat, $lng): ?int
    {
        if (!$item || !$item->hasGeo() || $lat === null || $lng === null) {
            return null;
        }

        return (int) round(CustomerGeoService::distance((float) $lat, (float) $lng, $item->latitude, $item->longitude));
    }

    /**
     * Toko terdekat dari posisi saat ini, untuk panel "Mampir di sekitar sini".
     * Toko yang sudah ada di rute tetap ditampilkan dengan penanda.
     */
    public function nearbyForPlan(VlVisitPlan $plan, array $customers, $lat, $lng, int $radius, int $limit): array
    {
        $inPlan = [];
        foreach ($plan->items as $item) {
            if ($item->customer_id) {
                $inPlan[$item->customer_id] = $item->status;
            }
        }

        $service = app(CustomerGeoService::class);
        $rows = $service->nearby($customers, (float) $lat, (float) $lng, $radius, $limit);

        foreach ($rows as &$row) {
            $row['in_plan'] = isset($inPlan[$row['id']]);
            $row['plan_status'] = $inPlan[$row['id']] ?? null;
        }
        unset($row);

        return $rows;
    }
}
