<?php

namespace Tests\Feature;

use App\Http\Controllers\VisitController;
use App\Models\FileDoctorHeader;
use App\Models\FileDoctorList;
use App\Models\VlVisit;
use App\Models\VlVisitPhoto;
use App\Services\CustomerDetailService;
use App\Services\CustomerGeoService;
use App\Support\VisitPhotoStorage;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Mockery;
use Tests\TestCase;
use Tests\UsesAgendaDatabase;

/**
 * Batas foto, watermark, zona waktu, dan pembersihan file yatim pada alur
 * simpan kunjungan. Data uji di-rollback; file foto uji dihapus di tearDown.
 */
class VisitPhotoTest extends TestCase
{
    use DatabaseTransactions;
    use UsesAgendaDatabase;

    private const USER = 'ao-test';
    private const LINK = 'ao-test';

    private $tempFiles = [];

    protected function tearDown(): void
    {
        $files = VlVisitPhoto::whereIn('visit_id', function ($q) {
            $q->select('id')->from('vl_visits')->where('username', self::USER);
        })->pluck('file');

        foreach ($files as $file) {
            $abs = VisitPhotoStorage::absolute($file);
            if (is_file($abs)) {
                @unlink($abs);
            }
        }

        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        parent::tearDown();
    }

    private function aoSession(): array
    {
        return [
            'username' => self::USER,
            'user_link' => self::LINK,
            'user_id' => 9001,
            'division' => 'sales',
            'account_type' => 'ao',
            'account_role' => 'ao',
            'account_source' => 'ao_api',
        ];
    }

    private function fakeGeo(array $rows): void
    {
        $mock = Mockery::mock(CustomerGeoService::class)->makePartial();
        $mock->shouldReceive('mine')->andReturn($rows);

        $this->app->instance(CustomerGeoService::class, $mock);
    }

    private function fakeDetail(?array $detail): void
    {
        $mock = Mockery::mock(CustomerDetailService::class);
        $mock->shouldReceive('find')->andReturn($detail);

        $this->app->instance(CustomerDetailService::class, $mock);
    }

    private function manualPayload(array $overrides = []): array
    {
        return array_merge([
            'mode' => 'manual',
            'nama' => 'PIC Foto',
            'perusahaan' => 'Toko Foto Uji',
            'phone' => '081234567890',
            'kota' => 'Kota Uji',
            'provinsi' => 'Jawa Timur',
        ], $overrides);
    }

    private function customerPayload(array $overrides = []): array
    {
        return array_merge([
            'mode' => 'customer',
            'customer_id' => 'C-FOTO-1',
            'customer_name' => 'Toko Foto Uji',
            'customer_source' => 'existing',
        ], $overrides);
    }

    /**
     * Buat PNG putih solid dengan ukuran tertentu (untuk menguji watermark
     * dan resize tanpa bergantung pada gambar contoh).
     */
    private function solidPng(int $width, int $height): string
    {
        $path = tempnam(sys_get_temp_dir(), 'vlpng');
        $path = $path . '.png';

        $image = imagecreatetruecolor($width, $height);
        imagefilledrectangle($image, 0, 0, $width, $height, imagecolorallocate($image, 255, 255, 255));
        imagepng($image, $path);
        imagedestroy($image);

        $this->tempFiles[] = $path;

        return $path;
    }

    private function uploadFrom(string $path, string $name = 'foto.png'): UploadedFile
    {
        return new UploadedFile($path, $name, 'image/png', filesize($path), UPLOAD_ERR_OK, true);
    }

    private function todayPhotoDir(): string
    {
        return VisitPhotoStorage::absolute(
            VisitPhotoStorage::RELATIVE_DIR . '/' . Carbon::now('Asia/Jakarta')->format('Y/m/d')
        );
    }

    private function filesInTodayDir(): array
    {
        $dir = $this->todayPhotoDir();

        if (!is_dir($dir)) {
            return [];
        }

        $files = glob($dir . '/*') ?: [];
        sort($files);

        return $files;
    }

    private function rgb($image, int $x, int $y): array
    {
        $color = imagecolorat($image, $x, $y);

        return [($color >> 16) & 255, ($color >> 8) & 255, $color & 255];
    }

    public function test_foto_lebih_dari_dua_mb_ditolak_server()
    {
        $this->fakeGeo([]);
        $this->fakeDetail(null);

        $response = $this->withSession($this->aoSession())->post('/visit', $this->manualPayload([
            'photos' => [UploadedFile::fake()->image('besar.jpg', 800, 600)->size(2100)],
        ]));

        $response->assertSessionHasErrors([
            'photos.0' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $this->assertSame(0, VlVisit::where('username', self::USER)->count());
    }

    public function test_file_yang_bukan_foto_ditolak()
    {
        $this->fakeGeo([]);
        $this->fakeDetail(null);

        $response = $this->withSession($this->aoSession())->post('/visit', $this->manualPayload([
            'photos' => [UploadedFile::fake()->create('dokumen.pdf', 120, 'application/pdf')],
        ]));

        $response->assertSessionHasErrors(['photos.0']);

        $this->assertSame(0, VlVisit::where('username', self::USER)->count());
    }

    public function test_foto_dibatasi_1600_px_dan_diberi_watermark()
    {
        $this->fakeGeo([]);
        $this->fakeDetail(null);

        $source = $this->solidPng(2000, 1000);

        $response = $this->withSession($this->aoSession())->post('/visit', $this->customerPayload([
            'photos' => [$this->uploadFrom($source)],
        ]), ['Accept' => 'application/json']);

        $response->assertOk()->assertJson(['success' => true]);

        $visit = VlVisit::where('username', self::USER)->where('customer_name', 'Toko Foto Uji')->first();
        $this->assertNotNull($visit);

        $photo = VlVisitPhoto::where('visit_id', $visit->id)->first();
        $this->assertNotNull($photo);

        $absolute = VisitPhotoStorage::absolute($photo->file);
        $this->assertFileExists($absolute);

        $size = getimagesize($absolute);
        $this->assertSame(1600, $size[0]);
        $this->assertSame(800, $size[1]);

        $image = imagecreatefromjpeg($absolute);
        $this->assertNotFalse($image);

        $top = $this->rgb($image, 10, 10);
        $bottom = $this->rgb($image, 10, (int) $size[1] - 5);
        imagedestroy($image);

        // Bagian atas tetap putih; pita watermark bawah jauh lebih gelap.
        $this->assertGreaterThan(200, $top[0]);
        $this->assertGreaterThan(200, $top[1]);
        $this->assertGreaterThan(200, $top[2]);
        $this->assertLessThan(200, $bottom[0]);
        $this->assertLessThan(200, $bottom[1]);
        $this->assertLessThan(200, $bottom[2]);
    }

    public function test_font_watermark_hilang_tidak_menggagalkan_penyimpanan()
    {
        $this->fakeGeo([]);
        $this->fakeDetail(null);

        config(['visit_light.watermark_font' => base_path('fonts/font-tidak-ada.ttf')]);

        $response = $this->withSession($this->aoSession())->post('/visit', $this->manualPayload([
            'photos' => [UploadedFile::fake()->image('fallback.jpg', 640, 480)],
        ]), ['Accept' => 'application/json']);

        $response->assertOk()->assertJson(['success' => true]);

        $visit = VlVisit::where('username', self::USER)->where('customer_name', 'Toko Foto Uji')->first();
        $this->assertNotNull($visit);

        $photo = VlVisitPhoto::where('visit_id', $visit->id)->first();
        $this->assertNotNull($photo);
        $this->assertFileExists(VisitPhotoStorage::absolute($photo->file));
    }

    public function test_tanggal_kunjungan_file_dan_folder_memakai_wib_saat_utc_masih_kemarin()
    {
        // 15-12-2026 17:30 UTC = 16-12-2026 00:30 WIB.
        Carbon::setTestNow(Carbon::parse('2026-12-15 17:30:00', 'UTC'));

        try {
            $this->fakeGeo([]);
            $this->fakeDetail([
                'id' => 'C-FOTO-1',
                'name' => 'Toko Foto Uji',
                'city' => 'Kota Uji',
                'kategori_id' => null,
                'kategori' => '',
                'pic' => self::LINK,
                'phone' => '',
                'address' => '',
            ]);

            $response = $this->withSession($this->aoSession())->post('/visit', $this->customerPayload([
                'photos' => [UploadedFile::fake()->image('wib.jpg', 320, 240)],
            ]), ['Accept' => 'application/json']);

            $response->assertOk()->assertJson(['success' => true]);

            $visit = VlVisit::where('username', self::USER)->where('customer_name', 'Toko Foto Uji')->first();
            $this->assertNotNull($visit);
            $this->assertSame('2026-12-16', $visit->visit_date->toDateString());
            $this->assertSame('2026-12-15 17:30', $visit->created_at->format('Y-m-d H:i'));

            $photo = VlVisitPhoto::where('visit_id', $visit->id)->first();
            $this->assertStringStartsWith(
                'uploads/visit-light/2026/12/16/',
                $photo->file
            );

            $header = FileDoctorHeader::where('customer_id', 'C-FOTO-1')->first();
            $this->assertNotNull($header);

            $doctorList = FileDoctorList::where('doctor_id', $header->id)->latest('id')->first();
            $this->assertNotNull($doctorList);
            $this->assertSame('2026-12-16', $doctorList->tanggal);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_transaksi_gagal_tidak_meninggalkan_file_foto_yatim()
    {
        $this->fakeGeo([]);
        $this->fakeDetail(null);

        // Gagalkan penulisan File Doctor setelah foto ditulis ke disk.
        $this->app->instance(VisitController::class, new class extends VisitController {
            protected function pushToFileDoctor(VlVisit $visit, ?array $detail, array $data, array $photoPaths): void
            {
                throw new \RuntimeException('Gagal uji setelah foto ditulis.');
            }
        });

        $before = $this->filesInTodayDir();

        $response = $this->withSession($this->aoSession())->post('/visit', $this->customerPayload([
            'photos' => [
                UploadedFile::fake()->image('a.jpg', 320, 240),
                UploadedFile::fake()->image('b.jpg', 320, 240),
            ],
        ]), ['Accept' => 'application/json']);

        $response->assertStatus(500)->assertJson(['success' => false]);

        $this->assertSame(0, VlVisit::where('username', self::USER)->count());
        $this->assertSame(0, VlVisitPhoto::whereIn('visit_id', function ($q) {
            $q->select('id')->from('vl_visits')->where('username', self::USER);
        })->count());
        $this->assertSame($before, $this->filesInTodayDir());
    }
}
