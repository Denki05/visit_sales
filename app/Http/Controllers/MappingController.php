<?php

namespace App\Http\Controllers;

use App\Models\VlUserPlace;
use App\Models\VlVisitPlan;
use App\Models\VlVisitPlanItem;
use App\Services\CustomerGeoService;
use App\Support\Http;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MappingController extends Controller
{
    private function username(): string
    {
        return (string) session('username');
    }

    private function pic(): string
    {
        return strtolower((string) session('user_link'));
    }

    private function customers(): array
    {
        return app(CustomerGeoService::class)->mine($this->username(), $this->pic());
    }

    private function placePoints(): array
    {
        $office = config('visit_light.office');
        $out = [
            'office' => ['label' => $office['label'], 'lat' => (float) $office['lat'], 'lng' => (float) $office['lng']],
            'home' => null,
        ];

        foreach (VlUserPlace::where('username', $this->username())->get() as $p) {
            $out[$p->kind] = ['label' => $p->label ?: ($p->kind === 'home' ? 'Rumah' : 'Kantor'), 'lat' => $p->latitude, 'lng' => $p->longitude];
        }

        return $out;
    }

    public function nearby()
    {
        $planId = request('plan');
        $fromNew = request('ref') === 'new';

        if ($planId) {
            $backUrl = route('plan.show', $planId);
            $backLabel = 'Kembali ke rute';
        } elseif ($fromNew) {
            $backUrl = route('plan.new');
            $backLabel = 'Kembali ke Buat Rute';
        } else {
            $backUrl = route('home');
            $backLabel = 'Kembali ke beranda';
        }

        return view('mapping.nearby', [
            'options' => config('visit_light.nearby_options_m'),
            'default' => config('visit_light.nearby_default_m'),
            'planId' => $planId,
            'backUrl' => $backUrl,
            'backLabel' => $backLabel,
        ]);
    }

    public function nearbyData(Request $request)
    {
        $data = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'radius' => 'nullable|integer|min:50|max:5000',
        ]);

        $rows = $this->customers();
        $service = app(CustomerGeoService::class);
        $radius = (int) ($data['radius'] ?? config('visit_light.nearby_default_m'));
        $max = (int) config('visit_light.nearby_max', 10);

        $list = $service->nearby($rows, (float) $data['lat'], (float) $data['lng'], $radius, $max);
        $widened = false;

        if ($list === [] && $radius < 2000) {
            $list = $service->nearby($rows, (float) $data['lat'], (float) $data['lng'], 2000, $max);
            $widened = $list !== [];
        }

        $noGeo = 0;
        $withGeo = 0;
        foreach ($rows as $r) {
            $r['has_geo'] ? $withGeo++ : $noGeo++;
        }

        return response()->json([
            'success' => true,
            'radius' => $widened ? 2000 : $radius,
            'widened' => $widened,
            'total' => count($rows),
            'with_geo' => $withGeo,
            'no_geo' => $noGeo,
            'customers' => $list,
        ]);
    }

    public function planNew(Request $request)
    {
        $activePlan = VlVisitPlan::with('items')
            ->where('username', $this->username())
            ->where('plan_date', Carbon::today('Asia/Jakarta')->toDateString())
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        $ref = $request->query('ref');
        $fromShow = $ref === 'show' ? $request->query('id') : null;

        if ($fromShow) {
            $backUrl = route('plan.show', $fromShow);
            $backLabel = 'Kembali ke rute';
        } elseif ($ref === 'plans') {
            $backUrl = route('plan.index');
            $backLabel = 'Kembali ke daftar rute';
        } else {
            $backUrl = route('home');
            $backLabel = 'Kembali ke beranda';
        }

        return view('mapping.plan_new', [
            'places' => $this->placePoints(),
            'activePlan' => $activePlan,
            'backUrl' => $backUrl,
            'backLabel' => $backLabel,
        ]);
    }

    public function planHistory(Request $request)
    {
        $plans = VlVisitPlan::with('items')
            ->where('username', $this->username())
            ->orderByDesc('plan_date')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $ref = $request->query('ref');
        $fromShow = $ref === 'show' ? $request->query('id') : null;

        if ($fromShow) {
            $backUrl = route('plan.show', $fromShow);
            $backLabel = 'Kembali ke rute';
        } elseif ($ref === 'visit') {
            $backUrl = route('visit.index');
            $backLabel = 'Kembali ke daftar kunjungan';
        } elseif ($ref === 'new') {
            $backUrl = route('plan.new');
            $backLabel = 'Kembali ke Buat Rute';
        } else {
            $backUrl = null;
            $backLabel = null;
        }

        return view('mapping.plan_index', [
            'plans' => $plans,
            'backUrl' => $backUrl,
            'backLabel' => $backLabel,
        ]);
    }

    public function planCustomers()
    {
        $rows = array_map(function ($r) {
            return [
                'id' => $r['id'],
                'name' => $r['name'],
                'city' => $r['city'],
                'address' => $r['address'],
                'lat' => $r['lat'],
                'lng' => $r['lng'],
                'has_geo' => $r['has_geo'],
            ];
        }, $this->customers());

        return response()->json(['success' => true, 'customers' => $rows]);
    }

    public function planStore(Request $request)
    {
        $data = $request->validate([
            'mode' => 'nullable|in:terarah,longgar',
            'allow_extra' => 'nullable|boolean',
            'start_kind' => 'required|in:office,home,current',
            'start_lat' => 'nullable|numeric|between:-90,90',
            'start_lng' => 'nullable|numeric|between:-180,180',
            'customers' => 'nullable|array|max:40',
            'customers.*' => 'required|string|max:50',
            'prospects' => 'nullable|array|max:5',
            'prospects.*.name' => 'required|string|max:255',
            'prospects.*.address' => 'nullable|string|max:255',
            'prospects.*.lat' => 'nullable|numeric|between:-90,90',
            'prospects.*.lng' => 'nullable|numeric|between:-180,180',
        ], [
            'prospects.*.name.required' => 'Nama toko baru wajib diisi.',
        ]);

        $mode = !empty($data['allow_extra']) ? VlVisitPlan::MODE_LONGGAR : ($data['mode'] ?? VlVisitPlan::MODE_TERARAH);
        $places = $this->placePoints();
        $kind = $data['start_kind'];

        if ($kind === 'current') {
            if (!isset($data['start_lat'], $data['start_lng'])) {
                return back()->withInput()->withErrors(['start_kind' => 'Lokasi Anda belum terbaca. Aktifkan izin lokasi atau pilih Kantor/Rumah.']);
            }
            $start = ['label' => 'Lokasi saya sekarang', 'lat' => (float) $data['start_lat'], 'lng' => (float) $data['start_lng']];
        } else {
            $start = $places[$kind] ?? null;

            if (!$start) {
                return back()->withInput()->withErrors(['start_kind' => 'Lokasi Rumah belum disimpan. Atur dulu di Pengaturan.']);
            }
        }

        $own = [];
        foreach ($this->customers() as $row) {
            $own[$row['id']] = $row;
        }

        $picked = [];
        foreach (array_unique($data['customers'] ?? []) as $id) {
            if (isset($own[$id])) {
                $picked[] = [
                    'id' => $own[$id]['id'],
                    'name' => $own[$id]['name'],
                    'address' => trim($own[$id]['address'] . ' ' . $own[$id]['city']),
                    'lat' => $own[$id]['lat'],
                    'lng' => $own[$id]['lng'],
                    'has_geo' => $own[$id]['has_geo'],
                    'source' => VlVisitPlanItem::SOURCE_EXISTING,
                ];
            }
        }

        foreach (($data['prospects'] ?? []) as $p) {
            $hasGeo = isset($p['lat'], $p['lng']);
            $picked[] = [
                'id' => '',
                'name' => trim($p['name']),
                'address' => trim((string) ($p['address'] ?? '')),
                'lat' => $hasGeo ? (float) $p['lat'] : null,
                'lng' => $hasGeo ? (float) $p['lng'] : null,
                'has_geo' => $hasGeo,
                'source' => VlVisitPlanItem::SOURCE_PROSPECT,
            ];
        }

        if ($picked === []) {
            return back()->withInput()->withErrors(['customers' => 'Pilih minimal satu toko, atau tambahkan toko baru ke rute.']);
        }

        $ordered = $this->orderNearest($picked, $start['lat'], $start['lng']);

        $plan = DB::transaction(function () use ($mode, $data, $start, $ordered) {
            VlVisitPlan::where('username', $this->username())
                ->where('plan_date', Carbon::today('Asia/Jakarta')->toDateString())
                ->where('status', 'active')
                ->update(['status' => 'done']);

            $plan = VlVisitPlan::create([
                'username' => $this->username(),
                'ao_pic' => $this->pic(),
                'plan_date' => Carbon::today('Asia/Jakarta')->toDateString(),
                'mode' => $mode,
                'start_kind' => $data['start_kind'],
                'start_label' => $start['label'],
                'start_lat' => $start['lat'],
                'start_lng' => $start['lng'],
                'status' => 'active',
            ]);

            foreach ($ordered as $i => $row) {
                VlVisitPlanItem::create([
                    'plan_id' => $plan->id,
                    'position' => $i + 1,
                    'customer_id' => $row['id'],
                    'customer_name' => $row['name'],
                    'source' => $row['source'],
                    'address' => $row['address'],
                    'latitude' => $row['lat'],
                    'longitude' => $row['lng'],
                ]);
            }

            return $plan;
        });

        return redirect()->route('plan.show', $plan->id);
    }

    public function planShow($id, Request $request)
    {
        $plan = VlVisitPlan::with('items')->where('username', $this->username())->findOrFail($id);
        $summary = app(\App\Services\RouteService::class)->summary($plan);

        $ref = $request->query('ref');

        if ($ref === 'visit') {
            $backUrl = route('visit.index');
            $backLabel = 'Kembali ke daftar kunjungan';
        } elseif ($ref === 'plans') {
            $backUrl = route('plan.index');
            $backLabel = 'Kembali ke daftar rute';
        } else {
            $backUrl = route('home');
            $backLabel = 'Kembali ke beranda';
        }

        return view('mapping.plan_show', [
            'plan' => $plan,
            'summary' => $summary,
            'backUrl' => $backUrl,
            'backLabel' => $backLabel,
        ]);
    }

    /**
     * Panel "Mampir di sekitar sini" saat sudah di jalan.
     */
    public function planNearby($id, Request $request)
    {
        $plan = VlVisitPlan::with('items')->where('username', $this->username())->findOrFail($id);
        $data = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);

        $rows = app(\App\Services\RouteService::class)->nearbyForPlan(
            $plan,
            $this->customers(),
            (float) $data['lat'],
            (float) $data['lng'],
            (int) config('visit_light.nearby_default_m', 500),
            (int) config('visit_light.nearby_max', 10)
        );

        return response()->json(['success' => true, 'customers' => $rows]);
    }

    /**
     * Sisipkan toko ke rute yang sedang berjalan (mampir).
     */
    public function planInsert($id, Request $request)
    {
        $plan = VlVisitPlan::with('items')->where('username', $this->username())->findOrFail($id);
        $data = $request->validate([
            'customer_id' => 'required|string|max:50',
        ]);

        $row = null;
        foreach ($this->customers() as $c) {
            if ($c['id'] === $data['customer_id']) {
                $row = $c;
                break;
            }
        }

        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Toko tidak ditemukan pada daftar Anda.'], 422);
        }

        foreach ($plan->items as $item) {
            if ($item->customer_id === $row['id'] && in_array($item->status, ['pending', 'visited'], true)) {
                return response()->json(['success' => false, 'message' => 'Toko ini sudah ada di rute.'], 422);
            }
        }

        $position = ((int) $plan->items->max('position')) + 1;

        $item = VlVisitPlanItem::create([
            'plan_id' => $plan->id,
            'position' => $position,
            'customer_id' => $row['id'],
            'customer_name' => $row['name'],
            'source' => VlVisitPlanItem::SOURCE_EXISTING,
            'address' => trim($row['address'] . ' ' . $row['city']),
            'latitude' => $row['lat'],
            'longitude' => $row['lng'],
        ]);

        return response()->json([
            'success' => true,
            'message' => $row['name'] . ' ditambahkan ke rute.',
            'item' => ['id' => $item->id, 'position' => $item->position, 'name' => $item->customer_name],
        ]);
    }

    public function planSkip($id, $itemId)
    {
        $plan = VlVisitPlan::where('username', $this->username())->findOrFail($id);
        $item = VlVisitPlanItem::where('plan_id', $plan->id)->where('status', 'pending')->findOrFail($itemId);
        $item->update(['status' => 'skipped']);

        return redirect()->route('plan.show', $plan->id);
    }

    public function planFinish($id)
    {
        $plan = VlVisitPlan::where('username', $this->username())->findOrFail($id);
        $plan->update(['status' => 'done']);

        return redirect()->route('home');
    }

    public function places()
    {
        return view('mapping.places', ['places' => $this->placePoints()]);
    }

    public function savePlace(Request $request)
    {
        $data = $request->validate([
            'kind' => 'required|in:home,office',
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);

        VlUserPlace::updateOrCreate(
            ['username' => $this->username(), 'kind' => $data['kind']],
            ['label' => $data['kind'] === 'home' ? 'Rumah' : 'Kantor', 'latitude' => $data['lat'], 'longitude' => $data['lng']]
        );

        return response()->json(['success' => true]);
    }

    public function searchAddress(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) < 4) {
            return response()->json(['success' => true, 'results' => []]);
        }

        $key = 'vl_nominatim:' . md5(mb_strtolower($q));

        $results = Cache::remember($key, now()->addDays(7), function () use ($q) {
            $wait = Cache::get('vl_nominatim_last');
            if ($wait && microtime(true) - $wait < 1.1) {
                usleep((int) (1100000 - (microtime(true) - $wait) * 1000000));
            }
            Cache::put('vl_nominatim_last', microtime(true), 60);

            $res = Http::getJson(
                'https://nominatim.openstreetmap.org/search',
                ['Accept' => 'application/json', 'User-Agent' => 'VisitLight/1.0 (visit.lsfragrance.id)', 'Referer' => 'https://visit.lsfragrance.id'],
                ['q' => $q, 'format' => 'jsonv2', 'limit' => 5, 'countrycodes' => 'id'],
                8,
                4
            );

            if (!is_array($res['json'])) {
                return null;
            }

            return array_map(function ($r) {
                return ['name' => $r['display_name'] ?? '', 'lat' => (float) $r['lat'], 'lng' => (float) $r['lon']];
            }, $res['json']);
        });

        if ($results === null) {
            Cache::forget($key);

            return response()->json(['success' => false, 'results' => [], 'message' => 'Pencarian alamat sedang tidak tersedia.']);
        }

        return response()->json(['success' => true, 'results' => $results]);
    }

    private function orderNearest(array $rows, float $lat, float $lng): array
    {
        $withGeo = array_values(array_filter($rows, function ($r) { return $r['has_geo']; }));
        $noGeo = array_values(array_filter($rows, function ($r) { return !$r['has_geo']; }));
        $out = [];

        while ($withGeo) {
            $bestKey = 0;
            $best = INF;

            foreach ($withGeo as $k => $r) {
                $d = CustomerGeoService::distance($lat, $lng, $r['lat'], $r['lng']);
                if ($d < $best) {
                    $best = $d;
                    $bestKey = $k;
                }
            }

            $next = $withGeo[$bestKey];
            array_splice($withGeo, $bestKey, 1);
            $out[] = $next;
            $lat = $next['lat'];
            $lng = $next['lng'];
        }

        return array_merge($out, $noGeo);
    }
}
