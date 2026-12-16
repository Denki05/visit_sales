<?php

namespace App\Http\Controllers;

use App\Models\AoFastProspect;
use App\Models\FileDoctorHeader;
use App\Models\FileDoctorList;
use App\Models\VlCustomerGeo;
use App\Models\VlVisit;
use App\Models\VlVisitPlanItem;
use App\Services\CustomerGeoService;
use App\Support\TrustScorer;
use App\Services\CustomerDetailService;
use App\Support\VisitPhotoStorage;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;

class VisitController extends Controller
{
    private function resolvePlanItem($id)
    {
        if (!$id) {
            return null;
        }

        $item = VlVisitPlanItem::with('plan')->find($id);

        if (!$item || !$item->plan || $item->plan->username !== (string) session('username')) {
            return null;
        }

        return $item;
    }

    private function resolvePlan($id)
    {
        if (!$id) {
            return null;
        }

        return \App\Models\VlVisitPlan::where('username', (string) session('username'))->find($id);
    }

    private function evaluateTrust(array $data, bool $isManual, $planItem): array
    {
        $lat = isset($data['gps_latitude']) ? (float) $data['gps_latitude'] : null;
        $lng = isset($data['gps_longitude']) ? (float) $data['gps_longitude'] : null;
        $hasGps = $lat !== null && $lng !== null;

        $target = null;
        $hasMasterGeo = false;

        if (!$isManual) {
            $rows = app(CustomerGeoService::class)->mine((string) session('username'), $this->pic());

            foreach ($rows as $row) {
                if ($row['id'] === (string) $data['customer_id'] && $row['has_geo']) {
                    $target = $row;
                    $hasMasterGeo = $row['geo_source'] === 'master';
                    break;
                }
            }
        }

        $distance = ($hasGps && $target)
            ? (int) round(CustomerGeoService::distance($lat, $lng, $target['lat'], $target['lng']))
            : null;

        $samples = json_decode((string) ($data['gps_samples'] ?? ''), true);
        $photoMeta = json_decode((string) ($data['photo_meta'] ?? ''), true);

        $result = TrustScorer::evaluate([
            'lat' => $lat,
            'lng' => $lng,
            'accuracy' => isset($data['gps_accuracy']) ? (float) $data['gps_accuracy'] : null,
            'samples' => is_array($samples) ? $samples : [],
            'client_time_ms' => $data['client_time_ms'] ?? null,
            'photo_meta' => is_array($photoMeta) ? $photoMeta : [],
            'distance' => $distance,
            'username' => (string) session('username'),
            'customer_id' => $isManual ? null : $data['customer_id'],
        ]);

        $result['distance'] = $distance;
        $result['propose_geo'] = !$isManual
            && $hasGps
            && !$hasMasterGeo
            && !$target
            && (float) ($data['gps_accuracy'] ?? 9999) <= (float) config('visit_light.geotag_max_accuracy_m', 50)
            && $result['level'] !== TrustScorer::RED;

        return $result;
    }

    private function pic(): string
    {
        return strtolower((string) session('user_link'));
    }

    public function index(Request $request)
    {
        $status = $request->input('status', 'all');
        $q = trim((string) $request->input('q', ''));

        $builder = VlVisit::with(['photos', 'prospect'])->visible()->owned();

        if (in_array($status, ['existing', 'prospect', 'draft'], true)) {
            if ($status === 'draft') {
                $builder->where('customer_source', VlVisit::SOURCE_MANUAL);
            } elseif ($status === 'prospect') {
                $builder->where('customer_source', VlVisit::SOURCE_PROSPECT);
            } else {
                $builder->where('customer_source', VlVisit::SOURCE_EXISTING);
            }
        }

        if ($q !== '') {
            $builder->where(function ($w) use ($q) {
                $w->where('customer_name', 'like', "%{$q}%")
                    ->orWhere('note', 'like', "%{$q}%");
            });
        }

        $visits = $builder->orderByDesc('visit_date')->orderByDesc('id')->paginate(10);
        $visits->appends($request->except('page'));

        return view('visit.index', [
            'visits' => $visits,
            'status' => $status,
            'q' => $q,
        ]);
    }

    public function create(Request $request)
    {
        $fromVisits = $request->query('ref') === 'visits';

        return view('visit.picker', [
            'backUrl' => $fromVisits ? route('visit.index') : route('home'),
            'backLabel' => $fromVisits ? 'Kembali ke daftar kunjungan' : 'Kembali ke beranda',
            'ref' => $fromVisits ? 'visits' : 'home',
        ]);
    }

    public function form(Request $request)
    {
        $data = $request->validate([
            'customer_id' => 'required|string|max:50',
            'customer_name' => 'required|string|max:255',
            'source' => 'required|in:existing,prospect',
            'plan_item_id' => 'nullable|integer',
            'plan_id' => 'nullable|integer',
            'visit_mode' => 'nullable|in:bebas,terarah,longgar,cepat',
            'is_extra' => 'nullable|boolean',
            'gps_latitude' => 'nullable|numeric|between:-90,90',
            'gps_longitude' => 'nullable|numeric|between:-180,180',
            'gps_accuracy' => 'nullable|numeric|min:0',
            'ref' => 'nullable|in:home,visits',
        ]);

        $view = $request->query('step') === 'form' ? 'visit.form' : 'visit.checkin';
        $plan = $this->resolvePlan($data['plan_id'] ?? null);
        $checkin = $this->checkinContext($data['plan_item_id'] ?? null, $data['customer_id'], $plan);

        return view($view, [
            'customerId' => $data['customer_id'],
            'customerName' => $data['customer_name'],
            'source' => $data['source'],
            'planId' => $checkin['plan'] ? $checkin['plan']->id : null,
            'planItemId' => $data['plan_item_id'] ?? null,
            'visitMode' => $data['visit_mode'] ?? 'cepat',
            'isExtra' => !empty($data['is_extra']),
            'checkin' => $checkin,
            'visitRef' => $data['ref'] ?? null,
            'gpsPrefill' => [
                'lat' => $data['gps_latitude'] ?? '',
                'lng' => $data['gps_longitude'] ?? '',
                'acc' => $data['gps_accuracy'] ?? '',
            ],
        ]);
    }

    /**
     * Data untuk layar konfirmasi toko: jarak ke titik toko dan status rute.
     */
    private function checkinContext($planItemId, $customerId, $fallbackPlan = null): array
    {
        $ctx = ['distance' => null, 'plan' => null, 'item' => null, 'step' => 1, 'total' => 1, 'address' => ''];

        $item = $planItemId ? VlVisitPlanItem::with('plan')->find($planItemId) : null;

        if ($item && $item->plan && $item->plan->username === (string) session('username')) {
            $ctx['plan'] = $item->plan;
            $ctx['item'] = $item;
            $ctx['step'] = $item->position;
            $ctx['total'] = $item->plan->items()->count();
            $ctx['address'] = (string) $item->address;
        } elseif ($fallbackPlan) {
            $ctx['plan'] = $fallbackPlan;
            $ctx['total'] = $fallbackPlan->items()->count();
        }

        $target = null;
        foreach (app(CustomerGeoService::class)->mine((string) session('username'), $this->pic()) as $row) {
            if ($row['id'] === (string) $customerId && $row['has_geo']) {
                $target = $row;
                break;
            }
        }

        $ctx['target'] = $target;

        if ($ctx['address'] === '' && $target) {
            $ctx['address'] = trim(($target['address'] ?? '') . ' ' . ($target['city'] ?? ''));
        }

        return $ctx;
    }

    /**
     * Jarak posisi sales ke titik toko (dipakai layar konfirmasi via AJAX).
     */
    public function checkinDistance(Request $request)
    {
        $data = $request->validate([
            'customer_id' => 'required|string|max:50',
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);

        $target = null;
        foreach (app(CustomerGeoService::class)->mine((string) session('username'), $this->pic()) as $row) {
            if ($row['id'] === (string) $data['customer_id'] && $row['has_geo']) {
                $target = $row;
                break;
            }
        }

        if (!$target) {
            return response()->json(['success' => true, 'has_geo' => false, 'distance' => null]);
        }

        $distance = (int) round(CustomerGeoService::distance(
            (float) $data['lat'],
            (float) $data['lng'],
            $target['lat'],
            $target['lng']
        ));

        return response()->json([
            'success' => true,
            'has_geo' => true,
            'distance' => $distance,
            'level' => $distance <= (int) config('visit_light.checkin_green_m', 100)
                ? 'green'
                : ($distance <= (int) config('visit_light.checkin_yellow_m', 300) ? 'yellow' : 'red'),
        ]);
    }

    public function manual(Request $request)
    {
        $plan = $this->resolvePlan($request->query('plan_id'));

        return view('visit.manual', [
            'prefillName' => (string) $request->query('nama', ''),
            'prefillAddress' => (string) $request->query('alamat', ''),
            'planId' => $plan ? $plan->id : null,
            'planItemId' => (int) $request->query('plan_item_id', 0),
            'visitMode' => (string) $request->query('visit_mode', 'cepat'),
            'isExtra' => (bool) $request->query('is_extra', false),
            'visitRef' => in_array($request->query('ref'), ['home', 'visits'], true) ? $request->query('ref') : null,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'mode' => 'required|in:customer,manual',
            'customer_id' => 'required_if:mode,customer|nullable|string|max:50',
            'customer_name' => 'required_if:mode,customer|nullable|string|max:255',
            'customer_source' => 'required_if:mode,customer|nullable|in:existing,prospect',
            'note' => 'nullable|string|max:500',
            'gps_latitude' => 'nullable|numeric|between:-90,90',
            'gps_longitude' => 'nullable|numeric|between:-180,180',
            'gps_accuracy' => 'nullable|numeric|min:0',
            'gps_samples' => 'nullable|string|max:4000',
            'client_time_ms' => 'nullable|numeric',
            'photo_meta' => 'nullable|string|max:2000',
            'plan_item_id' => 'nullable|integer',
            'plan_id' => 'nullable|integer',
            'visit_mode' => 'nullable|in:bebas,terarah,longgar,cepat',
            'is_extra' => 'nullable|boolean',
            'ref' => 'nullable|in:home,visits',
            'photos' => 'required|array|min:1|max:3',
            'photos.*' => 'required|image|mimes:jpeg,jpg,png,webp|max:2048',
            // Customer baru
            'nama' => 'required_if:mode,manual|nullable|string|max:255',
            'perusahaan' => 'required_if:mode,manual|nullable|string|max:255',
            'phone' => 'required_if:mode,manual|nullable|string|min:9|max:20',
            'kota' => 'required_if:mode,manual|nullable|string|max:100',
            'provinsi' => 'required_if:mode,manual|nullable|string|max:100',
            'alamat' => 'nullable|string|max:255',
            'kecamatan' => 'nullable|string|max:100',
            'kelurahan' => 'nullable|string|max:100',
        ], [
            'photos.required' => 'Minimal satu foto kunjungan wajib diambil.',
            'photos.max' => 'Maksimal 3 foto per kunjungan.',
            'photos.*.max' => 'Ukuran foto maksimal 2 MB.',
            'nama.required_if' => 'Nama PIC wajib diisi.',
            'perusahaan.required_if' => 'Nama toko/perusahaan wajib diisi.',
            'phone.required_if' => 'No. HP wajib diisi.',
            'kota.required_if' => 'Kota wajib diisi.',
            'provinsi.required_if' => 'Provinsi wajib dipilih.',
        ]);

        $isManual = $data['mode'] === 'manual';
        $pic = $this->pic();

        // Detail customer diambil sebelum transaksi supaya koneksi DB tidak
        // menggantung saat API lambat. Gagal API -> pakai data dari form.
        $detail = $isManual ? null : app(CustomerDetailService::class)->find($data['customer_id'], $pic);

        $planItem = $this->resolvePlanItem($data['plan_item_id'] ?? null);
        $trust = $this->evaluateTrust($data, $isManual, $planItem);

        // Foto ditulis ke disk di dalam transaksi. Bila transaksi gagal,
        // file yang sudah tertulis harus dihapus agar tidak menjadi yatim.
        $writtenPhotos = [];

        try {
            $visit = DB::transaction(function () use ($request, $data, $isManual, $pic, $detail, $planItem, $trust, &$writtenPhotos) {
                $visit = VlVisit::create([
                    'customer_id' => $isManual ? null : $data['customer_id'],
                    'customer_name' => $isManual ? $data['perusahaan'] : $data['customer_name'],
                    'customer_source' => $isManual ? VlVisit::SOURCE_MANUAL : $data['customer_source'],
                    'ao_pic' => $pic,
                    'user_id' => (int) session('user_id'),
                    'username' => (string) session('username'),
                    'visit_date' => Carbon::today('Asia/Jakarta')->toDateString(),
                    'note' => $data['note'] ?? null,
                    'gps_latitude' => $data['gps_latitude'] ?? null,
                    'gps_longitude' => $data['gps_longitude'] ?? null,
                    'gps_accuracy' => $data['gps_accuracy'] ?? null,
                    'status' => $isManual ? VlVisit::STATUS_DRAFT : VlVisit::STATUS_SYNCED,
                    'plan_item_id' => $planItem ? $planItem->id : null,
                    'visit_mode' => $data['visit_mode'] ?? 'cepat',
                    'is_extra' => !empty($data['is_extra']),
                    'trust_score' => $trust['score'],
                    'trust_level' => $trust['level'],
                    'trust_flags' => $trust['flags'] ? json_encode($trust['flags'], JSON_UNESCAPED_UNICODE) : null,
                    'distance_to_customer' => $trust['distance'],
                    'gps_samples' => $data['gps_samples'] ?? null,
                ]);

                if ($planItem) {
                    $planItem->update(['status' => 'visited', 'visit_id' => $visit->id]);
                }

                if (!$isManual && $trust['propose_geo']) {
                    VlCustomerGeo::create([
                        'customer_id' => $data['customer_id'],
                        'customer_name' => $data['customer_name'],
                        'latitude' => $data['gps_latitude'],
                        'longitude' => $data['gps_longitude'],
                        'accuracy' => $data['gps_accuracy'] ?? null,
                        'status' => 'pending',
                        'trust_score' => $trust['score'],
                        'visit_id' => $visit->id,
                        'proposed_by' => (string) session('username'),
                    ]);
                }

                if ($isManual) {
                    $prospect = AoFastProspect::create([
                        'nama' => $data['nama'],
                        'perusahaan' => $data['perusahaan'],
                        'phone' => $data['phone'],
                        'phone_norm' => AoFastProspect::normalizePhone($data['phone']),
                        'kota' => $data['kota'],
                        'provinsi' => $data['provinsi'] ?? null,
                        'alamat' => $data['alamat'] ?? null,
                        'kecamatan' => $data['kecamatan'] ?? null,
                        'kelurahan' => $data['kelurahan'] ?? null,
                        'ao_pic' => (string) session('username'),
                        'status' => AoFastProspect::STATUS_DRAFT,
                        'source' => 'visit_light',
                        'visit_id' => $visit->id,
                    ]);

                    $visit->update([
                        'ao_fast_prospect_id' => $prospect->id,
                        'submitted_to_ao_at' => now(),
                    ]);
                }

                $photoPaths = $this->storePhotos($visit, $request->file('photos'), $data, $writtenPhotos);

                if (!$isManual) {
                    $this->pushToFileDoctor($visit, $detail, $data, $photoPaths);
                }

                return $visit;
            });
        } catch (\Throwable $e) {
            $this->removeStoredPhotos($writtenPhotos);
            Log::error('Visit Light gagal menyimpan kunjungan', ['error' => $e->getMessage()]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyimpan kunjungan: ' . $e->getMessage(),
                ], 500);
            }

            return back()
                ->withInput()
                ->withErrors(['save' => 'Gagal menyimpan kunjungan: ' . $e->getMessage()]);
        }

        // Form mengirim lewat fetch agar overlay loading bertahan selama
        // proses simpan; balas JSON + tujuan redirect.
        $next = $this->nextAfterSave($visit, $this->resolvePlan($data['plan_id'] ?? null));

        $showParams = ['id' => $visit->id];
        if (!empty($data['ref'])) {
            $showParams['ref'] = $data['ref'];
        }

        if ($request->expectsJson()) {
            $request->session()->flash('saved', true);

            return response()->json([
                'success' => true,
                'message' => 'Kunjungan tersimpan.',
                'redirect' => route('visit.show', $showParams),
                'visit_name' => $visit->customer_name,
                'next' => $next,
            ]);
        }

        return redirect()->route('visit.show', $showParams)->with('saved', true);
    }

    /**
     * Info toko berikutnya setelah kunjungan tersimpan, untuk layar "Selesai".
     */
    private function nextAfterSave(VlVisit $visit, $fallbackPlan = null): ?array
    {
        $plan = null;

        if ($visit->plan_item_id) {
            $item = VlVisitPlanItem::with('plan')->find($visit->plan_item_id);

            if ($item && $item->plan) {
                $plan = $item->plan;
            }
        }

        if (!$plan) {
            $plan = $fallbackPlan;
        }

        if (!$plan) {
            return null;
        }

        $items = $plan->items()->orderBy('position')->get();
        $next = $items->firstWhere('status', 'pending');
        $done = $items->where('status', 'visited')->count();
        $nextUrl = null;

        if ($next) {
            $nextUrl = $next->isProspect()
                ? route('visit.manual', [
                    'nama' => $next->customer_name,
                    'alamat' => $next->address,
                    'plan_item_id' => $next->id,
                    'plan_id' => $plan->id,
                    'visit_mode' => $plan->mode,
                    'is_extra' => 0,
                ])
                : route('visit.form', [
                    'customer_id' => $next->customer_id,
                    'customer_name' => $next->customer_name,
                    'source' => 'existing',
                    'plan_item_id' => $next->id,
                    'plan_id' => $plan->id,
                    'visit_mode' => $plan->mode,
                    'is_extra' => 0,
                ]);
        }

        return [
            'plan_id' => $plan->id,
            'plan_url' => route('plan.show', $plan->id),
            'from_plan' => $visit->plan_item_id !== null,
            'done' => $done,
            'total' => $items->count(),
            'skipped' => $items->where('status', 'skipped')->count(),
            'next_name' => $next ? $next->customer_name : null,
            'next_url' => $nextUrl,
            'next_label' => $next ? ($next->isProspect() ? 'Toko baru' : 'Toko berikutnya') : null,
        ];
    }

    private function storePhotos(VlVisit $visit, array $files, array $data, array &$written = []): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $relDir = $now->format('Y/m/d');
        $dir = VisitPhotoStorage::RELATIVE_DIR . '/' . $relDir;
        $absolute = VisitPhotoStorage::absolute($dir);

        if (!is_dir($absolute) && !mkdir($absolute, 0755, true) && !is_dir($absolute)) {
            throw new \RuntimeException('Folder foto tidak bisa dibuat: ' . $absolute . '. Periksa izin tulis folder uploads.');
        }

        $saved = [];

        foreach ($files as $file) {
            $name = Str::random(32) . '.jpg';
            $path = $dir . '/' . $name;

            $image = Image::make($file->getRealPath());

            if (method_exists($image, 'orientate')) {
                $image->orientate();
            }

            // Batasi sisi terpanjang 1600 px, kualitas 80 agar hemat kuota.
            $image->resize(1600, 1600, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            });

            $this->watermark($image, $visit, $now, $data);

            $savedOk = $image->encode('jpg', 80)->save(VisitPhotoStorage::absolute($path));

            // Jangan biarkan baris foto tersimpan tanpa file di disk (foto
            // tidak akan muncul di detail). Gagalkan transaksi dengan jelas.
            if (!$savedOk || !is_file(VisitPhotoStorage::absolute($path))) {
                throw new \RuntimeException('Foto gagal ditulis ke disk: ' . VisitPhotoStorage::absolute($path) . '. Periksa izin tulis folder uploads.');
            }

            // Catat file yang sudah tertulis agar bisa dibersihkan bila
            // transaksi (atau penulisan File Doctor) gagal setelah ini.
            $written[] = VisitPhotoStorage::absolute($path);

            $visit->photos()->create([
                'file' => $path,
                'gps_latitude' => $data['gps_latitude'] ?? null,
                'gps_longitude' => $data['gps_longitude'] ?? null,
                'taken_at' => now(),
            ]);

            $saved[] = $relDir . '/' . $name;
        }

        return $saved;
    }

    private function removeStoredPhotos(array $absolutePaths): void
    {
        foreach (array_unique($absolutePaths) as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    /**
     * Tulis kunjungan customer existing ke File Doctor AO.
     *
     * path_dir memakai penanda "vl:" + path relatif (bukan URL absolut) agar
     * tetap muat di kolom varchar(225) bersama beberapa foto. AO membentuk URL
     * lengkap dari VISIT_LIGHT_URL saat menampilkan media.
     */
    protected function pushToFileDoctor(VlVisit $visit, ?array $detail, array $data, array $photoPaths): void
    {
        if (!$photoPaths) {
            return;
        }

        $customerId = (string) $visit->customer_id;
        $pic = strtolower(trim((string) ($detail['pic'] ?? ''))) ?: $visit->ao_pic;

        $header = FileDoctorHeader::query()->firstOrNew(['customer_id' => $customerId]);
        $header->pic_customer = $pic;

        if ($detail) {
            if ($detail['name'] !== '') {
                $header->customer_name = $detail['name'];
            }
            if ($detail['kategori_id'] !== null) {
                $header->kategori_id = $detail['kategori_id'];
            }
            if ($detail['kategori'] !== '') {
                $header->kategori_name = $detail['kategori'];
            }
            if ($detail['address'] !== '') {
                $header->address_customer = $detail['address'];
            }
            if ($detail['phone'] !== '') {
                $header->phone = $detail['phone'];
            }
        }

        if (!$header->customer_name) {
            $header->customer_name = $visit->customer_name;
        }

        $header->save();

        $note = trim((string) ($data['note'] ?? ''));
        $files = array_map(function ($path) {
            return 'vl:' . $path;
        }, $photoPaths);

        FileDoctorList::create([
            'doctor_id' => $header->id,
            'tanggal' => $visit->visit_date instanceof Carbon
                ? $visit->visit_date->toDateString()
                : (string) $visit->visit_date,
            'kegiatan' => 'Visit',
            'kegiatan_text' => $note !== '' ? $note : 'Kunjungan dari Visit Light',
            'keterangan' => $note !== '' ? $note : 'Kunjungan dari Visit Light',
            'path_dir' => json_encode($files),
            'status' => 1,
            'status_proses' => 0,
        ]);
    }

    /**
     * Watermark pita bawah: nama customer + waktu WIB + koordinat GPS.
     * Ditulis server-side agar tetap ada meski foto diunduh ulang.
     */
    private function watermark($image, VlVisit $visit, Carbon $now, array $data): void
    {
        $width = $image->width();
        $height = $image->height();
        $fontPath = (string) (config('visit_light.watermark_font') ?: public_path('fonts/ARIALBD.TTF'));
        $hasFont = is_file($fontPath) && is_readable($fontPath);

        if (!$hasFont) {
            // Jangan gagalkan penyimpanan hanya karena font belum terupload.
            Log::warning('Font watermark belum tersedia; memakai font internal GD.', ['path' => $fontPath]);
        }

        $fontSize = max(12, (int) round($width / 58));
        $pad = max(8, (int) round($fontSize * 0.7));
        $lineHeight = $hasFont ? (int) round($fontSize * 1.35) : 16;
        $band = ($lineHeight * 2) + ($pad * 2);

        $image->rectangle(0, $height - $band, $width - 1, $height - 1, function ($draw) {
            $draw->background('rgba(15, 23, 42, 0.62)');
        });

        $customer = trim((string) $visit->customer_name);
        if (mb_strlen($customer) > 42) {
            $customer = mb_substr($customer, 0, 40) . '…';
        }

        $gps = '';
        if (!empty($data['gps_latitude']) && !empty($data['gps_longitude'])) {
            $gps = ' · ' . number_format((float) $data['gps_latitude'], 6, '.', '')
                . ', ' . number_format((float) $data['gps_longitude'], 6, '.', '');
        }

        $lines = [
            $customer !== '' ? $customer : 'Kunjungan',
            'Visit Light · ' . $now->format('d/m/Y H:i') . ' WIB' . $gps,
        ];

        $y = $height - $band + $pad;

        foreach ($lines as $line) {
            try {
                if ($hasFont) {
                    $image->text($line, $pad, $y, function ($font) use ($fontPath, $fontSize) {
                        $font->file($fontPath);
                        $font->size($fontSize);
                        $font->color('#ffffff');
                        $font->align('left');
                        $font->valign('top');
                    });
                } else {
                    // Font internal GD hanya mendukung ukuran 1-5 (tanpa TTF).
                    $image->text($line, $pad, $y, function ($font) {
                        $font->file(5);
                        $font->size(5);
                        $font->color('#ffffff');
                    });
                }
            } catch (\Throwable $e) {
                Log::warning('Watermark gagal ditulis', ['error' => $e->getMessage()]);
                break;
            }

            $y += $lineHeight;
        }
    }

    public function show($id, Request $request)
    {
        $visit = VlVisit::with('photos')->owned()->findOrFail($id);

        $visit->load(['prospect' => function ($q) {
            $q->withTrashed();
        }]);

        $canCancel = $visit->customer_source === VlVisit::SOURCE_MANUAL
            && !$visit->is_cancelled
            && $visit->prospect
            && !$visit->prospect->trashed()
            && $visit->prospect->status === AoFastProspect::STATUS_DRAFT;

        $fromPlan = $this->resolvePlan($request->query('from_plan'));
        $fromHome = $request->query('ref') === 'home';

        return view('visit.show', [
            'visit' => $visit,
            'saved' => session('saved', false),
            'canCancel' => $canCancel,
            'backUrl' => $fromPlan
                ? route('plan.show', $fromPlan->id)
                : ($fromHome ? route('home') : route('visit.index')),
            'backLabel' => $fromPlan
                ? 'Kembali ke rute'
                : ($fromHome ? 'Kembali ke beranda' : 'Kembali ke daftar kunjungan'),
        ]);
    }

    /**
     * Batalkan kunjungan customer baru milik sendiri. Hanya boleh selama
     * draft prospek di AO belum diajukan; prospek ikut di-soft-delete agar
     * hilang dari AO tanpa menghapus foto/GPS.
     */
    public function cancel($id)
    {
        $visit = VlVisit::with(['prospect' => function ($q) {
            $q->withTrashed();
        }])->owned()->findOrFail($id);

        if ($visit->customer_source !== VlVisit::SOURCE_MANUAL) {
            return back()->withErrors(['cancel' => 'Kunjungan customer terdaftar tidak bisa dibatalkan dari sini.']);
        }

        if ($visit->is_cancelled) {
            return redirect()->route('visit.show', $visit->id);
        }

        $prospect = $visit->prospect;

        if (!$prospect) {
            $visit->update(['status' => VlVisit::STATUS_CANCELLED]);

            return redirect()->route('visit.index')->with('cancelled', 'Kunjungan dibatalkan.');
        }

        if ($prospect->trashed()) {
            $visit->update(['status' => VlVisit::STATUS_CANCELLED]);

            return redirect()->route('visit.index')->with('cancelled', 'Kunjungan sudah dibatalkan di AO.');
        }

        if ($prospect->status !== AoFastProspect::STATUS_DRAFT) {
            return back()->withErrors([
                'cancel' => 'Data calon prospek sudah diajukan, jadi kunjungan ini tidak bisa dibatalkan dari sini. Hubungi tim AO.',
            ]);
        }

        DB::transaction(function () use ($visit, $prospect) {
            $prospect->delete();
            $visit->update(['status' => VlVisit::STATUS_CANCELLED]);
        });

        return redirect()->route('visit.index')
            ->with('cancelled', 'Kunjungan dan draft prospek dibatalkan.');
    }
}
