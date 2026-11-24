<?php

namespace App\Http\Controllers;

use App\Models\AoFastProspect;
use App\Models\FileDoctorHeader;
use App\Models\FileDoctorList;
use App\Models\VlVisit;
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
    private function pic(): string
    {
        return strtolower((string) session('user_link'));
    }

    public function index(Request $request)
    {
        $status = $request->input('status', 'all');
        $q = trim((string) $request->input('q', ''));

        $builder = VlVisit::with(['photos', 'prospect'])->visible()->owned();

        if (in_array($status, ['tersimpan', 'draft'], true)) {
            if ($status === 'draft') {
                $builder->where('customer_source', VlVisit::SOURCE_MANUAL);
            } else {
                $builder->where('customer_source', '!=', VlVisit::SOURCE_MANUAL);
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

    public function create()
    {
        return view('visit.picker');
    }

    public function form(Request $request)
    {
        $data = $request->validate([
            'customer_id' => 'required|string|max:50',
            'customer_name' => 'required|string|max:255',
            'source' => 'required|in:existing,prospect',
        ]);

        return view('visit.form', [
            'customerId' => $data['customer_id'],
            'customerName' => $data['customer_name'],
            'source' => $data['source'],
        ]);
    }

    public function manual()
    {
        return view('visit.manual');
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

        try {
            $visit = DB::transaction(function () use ($request, $data, $isManual, $pic, $detail) {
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
                ]);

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

                $photoPaths = $this->storePhotos($visit, $request->file('photos'), $data);

                if (!$isManual) {
                    $this->pushToFileDoctor($visit, $detail, $data, $photoPaths);
                }

                return $visit;
            });
        } catch (\Throwable $e) {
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
        if ($request->expectsJson()) {
            $request->session()->flash('saved', true);

            return response()->json([
                'success' => true,
                'message' => 'Visit tersimpan.',
                'redirect' => route('visit.show', $visit->id),
            ]);
        }

        return redirect()->route('visit.show', $visit->id)->with('saved', true);
    }

    private function storePhotos(VlVisit $visit, array $files, array $data): array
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

    /**
     * Tulis kunjungan customer existing ke File Doctor AO.
     *
     * path_dir memakai penanda "vl:" + path relatif (bukan URL absolut) agar
     * tetap muat di kolom varchar(225) bersama beberapa foto. AO membentuk URL
     * lengkap dari VISIT_LIGHT_URL saat menampilkan media.
     */
    private function pushToFileDoctor(VlVisit $visit, ?array $detail, array $data, array $photoPaths): void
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
        $fontPath = public_path('fonts/ARIALBD.TTF');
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

    public function show($id)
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

        return view('visit.show', [
            'visit' => $visit,
            'saved' => session('saved', false),
            'canCancel' => $canCancel,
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
            return back()->withErrors(['cancel' => 'Kunjungan customer existing tidak bisa dibatalkan dari sini.']);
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
                'cancel' => 'Prospek sudah diajukan ke MIS. Pembatalan harus lewat modul AO/MIS.',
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
