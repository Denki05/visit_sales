<?php

namespace Tests\Feature;

use App\Models\AoFastProspect;
use App\Models\FileDoctorHeader;
use App\Models\FileDoctorList;
use App\Models\VlVisit;
use App\Models\VlVisitPhoto;
use App\Models\VlVisitPlan;
use App\Models\VlVisitPlanItem;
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
 * Alur simpan kunjungan: foto + watermark, File Doctor, draft prospek,
 * pembaruan item rute, dan ringkasan toko berikutnya. Data uji di-rollback;
 * file foto uji dihapus di tearDown.
 */
class VisitStoreFlowTest extends TestCase
{
    use DatabaseTransactions;
    use UsesAgendaDatabase;

    private const USER = 'ao-test';
    private const LINK = 'ao-test';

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

        parent::tearDown();
    }

    private function aoSession(array $overrides = []): array
    {
        return array_merge([
            'username' => self::USER,
            'user_link' => self::LINK,
            'user_id' => 9001,
            'division' => 'sales',
            'account_type' => 'ao',
            'account_role' => 'ao',
            'account_source' => 'ao_api',
        ], $overrides);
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

    private function makePlan(): VlVisitPlan
    {
        return VlVisitPlan::create([
            'username' => self::USER,
            'ao_pic' => self::LINK,
            'plan_date' => Carbon::today('Asia/Jakarta')->toDateString(),
            'mode' => VlVisitPlan::MODE_TERARAH,
            'start_kind' => 'office',
            'start_label' => 'Kantor',
            'start_lat' => -7.9,
            'start_lng' => 112.6,
            'status' => 'active',
        ]);
    }

    private function makeItem(VlVisitPlan $plan, array $overrides = []): VlVisitPlanItem
    {
        return VlVisitPlanItem::create(array_merge([
            'plan_id' => $plan->id,
            'position' => 1,
            'customer_id' => 'C-UJI-1',
            'customer_name' => 'Toko Uji Satu',
            'source' => VlVisitPlanItem::SOURCE_EXISTING,
            'address' => 'Jl Uji',
            'latitude' => -7.9001,
            'longitude' => 112.6001,
            'status' => 'pending',
        ], $overrides));
    }

    public function test_simpan_kunjungan_customer_terdaftar_menulis_foto_file_doctor_dan_item_rute()
    {
        $this->fakeGeo([[
            'id' => 'C-UJI-1',
            'name' => 'Toko Uji Satu',
            'address' => 'Jl Uji',
            'city' => 'Kota Uji',
            'lat' => -7.9001,
            'lng' => 112.6001,
            'has_geo' => true,
            'geo_source' => 'master',
        ]]);
        $this->fakeDetail([
            'id' => 'C-UJI-1',
            'name' => 'Toko Uji Satu',
            'city' => 'Kota Uji',
            'kategori_id' => 7,
            'kategori' => 'Parfum',
            'pic' => self::LINK,
            'phone' => '081200000001',
            'address' => 'Jl Detail Uji',
        ]);

        $plan = $this->makePlan();
        $item = $this->makeItem($plan, ['position' => 1, 'customer_id' => 'C-UJI-1']);
        $next = $this->makeItem($plan, [
            'position' => 2,
            'customer_id' => 'C-UJI-2',
            'customer_name' => 'Toko Uji Dua',
        ]);

        $photo = UploadedFile::fake()->image('toko.jpg', 480, 360);

        $response = $this->withSession($this->aoSession())->post('/visit', [
            'mode' => 'customer',
            'customer_id' => 'C-UJI-1',
            'customer_name' => 'Toko Uji Satu',
            'customer_source' => 'existing',
            'note' => 'Catatan uji simpan',
            'gps_latitude' => -7.9001,
            'gps_longitude' => 112.6001,
            'gps_accuracy' => 10,
            'plan_item_id' => $item->id,
            'plan_id' => $plan->id,
            'visit_mode' => 'terarah',
            'ref' => 'visits',
            'photos' => [$photo],
        ], ['Accept' => 'application/json']);

        $response->assertOk()->assertJson([
            'success' => true,
            'message' => 'Kunjungan tersimpan.',
            'visit_name' => 'Toko Uji Satu',
        ]);

        $visit = VlVisit::where('username', self::USER)
            ->where('customer_name', 'Toko Uji Satu')
            ->first();

        $this->assertNotNull($visit);
        $this->assertSame(VlVisit::SOURCE_EXISTING, $visit->customer_source);
        $this->assertSame(VlVisit::STATUS_SYNCED, $visit->status);
        $this->assertSame(self::LINK, $visit->ao_pic);
        $this->assertSame(Carbon::today('Asia/Jakarta')->toDateString(), $visit->visit_date->toDateString());
        $this->assertSame($item->id, (int) $visit->plan_item_id);
        $this->assertSame('terarah', $visit->visit_mode);
        $this->assertNotNull($visit->trust_level);
        $this->assertNotNull($visit->distance_to_customer);

        $json = $response->json();
        $this->assertSame(route('visit.show', ['id' => $visit->id, 'ref' => 'visits']), $json['redirect']);
        $this->assertSame($plan->id, $json['next']['plan_id']);
        $this->assertTrue($json['next']['from_plan']);
        $this->assertSame(1, $json['next']['done']);
        $this->assertSame(2, $json['next']['total']);
        $this->assertSame('Toko Uji Dua', $json['next']['next_name']);
        $this->assertSame('Toko berikutnya', $json['next']['next_label']);
        $this->assertStringContainsString('customer_id=C-UJI-2', $json['next']['next_url']);
        $this->assertStringContainsString('plan_item_id='.$next->id, $json['next']['next_url']);

        $this->assertSame('visited', $item->fresh()->status);
        $this->assertSame($visit->id, (int) $item->fresh()->visit_id);
        $this->assertSame('pending', $next->fresh()->status);

        $savedPhoto = VlVisitPhoto::where('visit_id', $visit->id)->first();
        $this->assertNotNull($savedPhoto);
        $this->assertStringStartsWith('uploads/visit-light/', $savedPhoto->file);
        $this->assertFileExists(VisitPhotoStorage::absolute($savedPhoto->file));

        $header = FileDoctorHeader::where('customer_id', 'C-UJI-1')->first();
        $this->assertNotNull($header);
        $this->assertSame('Toko Uji Satu', $header->customer_name);
        $this->assertSame('Parfum', $header->kategori_name);
        $this->assertSame(self::LINK, $header->pic_customer);
        $this->assertSame('Jl Detail Uji', $header->address_customer);

        $doctorList = FileDoctorList::where('doctor_id', $header->id)->latest('id')->first();
        $this->assertNotNull($doctorList);
        $this->assertSame('Visit', $doctorList->kegiatan);
        $this->assertSame('Catatan uji simpan', $doctorList->kegiatan_text);
        $this->assertSame(Carbon::today('Asia/Jakarta')->toDateString(), $doctorList->tanggal);
        $this->assertSame(
            ['vl:'.Carbon::today('Asia/Jakarta')->format('Y/m/d').'/'.basename($savedPhoto->file)],
            json_decode($doctorList->path_dir, true)
        );
    }

    public function test_simpan_kunjungan_customer_baru_membuat_draft_prospek_tanpa_file_doctor()
    {
        $this->fakeGeo([]);
        $this->fakeDetail(null);

        $photo = UploadedFile::fake()->image('toko-baru.jpg', 480, 360);

        $response = $this->withSession($this->aoSession())->post('/visit', [
            'mode' => 'manual',
            'nama' => 'PIC Uji Baru',
            'perusahaan' => 'Toko Baru Uji Store',
            'phone' => '0812-3456-7890',
            'kota' => 'Kota Uji',
            'provinsi' => 'Jawa Timur',
            'alamat' => 'Jl Baru No. 1',
            'kecamatan' => 'Kec Uji',
            'kelurahan' => 'Kel Uji',
            'note' => 'Prospek uji',
            'gps_latitude' => -7.9050,
            'gps_longitude' => 112.6050,
            'gps_accuracy' => 12,
            'photos' => [$photo],
        ], ['Accept' => 'application/json']);

        $response->assertOk()->assertJson([
            'success' => true,
            'message' => 'Kunjungan tersimpan.',
            'visit_name' => 'Toko Baru Uji Store',
        ]);

        $visit = VlVisit::where('username', self::USER)
            ->where('customer_name', 'Toko Baru Uji Store')
            ->first();

        $this->assertNotNull($visit);
        $this->assertSame(VlVisit::SOURCE_MANUAL, $visit->customer_source);
        $this->assertSame(VlVisit::STATUS_DRAFT, $visit->status);
        $this->assertNull($visit->customer_id);
        $this->assertNotNull($visit->ao_fast_prospect_id);
        $this->assertNotNull($visit->submitted_to_ao_at);
        $this->assertStringContainsString('Kunjungan tersimpan', $response->json('message'));

        $prospect = AoFastProspect::find($visit->ao_fast_prospect_id);
        $this->assertNotNull($prospect);
        $this->assertSame(AoFastProspect::STATUS_DRAFT, $prospect->status);
        $this->assertSame('visit_light', $prospect->source);
        $this->assertSame($visit->id, (int) $prospect->visit_id);
        $this->assertSame('PIC Uji Baru', $prospect->nama);
        $this->assertSame('6281234567890', $prospect->phone_norm);
        $this->assertSame('Kota Uji', $prospect->kota);
        $this->assertSame('Jawa Timur', $prospect->provinsi);
        $this->assertSame(self::USER, $prospect->ao_pic);

        $savedPhoto = VlVisitPhoto::where('visit_id', $visit->id)->first();
        $this->assertNotNull($savedPhoto);
        $this->assertFileExists(VisitPhotoStorage::absolute($savedPhoto->file));

        $this->assertSame(0, FileDoctorList::where('path_dir', 'like', '%'.$savedPhoto->file.'%')->count());
        $this->assertSame(0, FileDoctorHeader::where('customer_id', '')->count());
    }

    public function test_ringkasan_toko_berikutnya_dan_kunjungan_tambahan_di_luar_urutan()
    {
        $this->fakeGeo([[
            'id' => 'C-UJI-1',
            'name' => 'Toko Uji Satu',
            'address' => 'Jl Uji',
            'city' => 'Kota Uji',
            'lat' => -7.9001,
            'lng' => 112.6001,
            'has_geo' => true,
            'geo_source' => 'master',
        ]]);
        $this->fakeDetail([
            'id' => 'C-UJI-1',
            'name' => 'Toko Uji Satu',
            'city' => 'Kota Uji',
            'kategori_id' => null,
            'kategori' => '',
            'pic' => self::LINK,
            'phone' => '',
            'address' => '',
        ]);

        $plan = $this->makePlan();
        $item = $this->makeItem($plan, ['customer_id' => 'C-UJI-1', 'status' => 'pending']);

        $session = $this->aoSession();

        $first = $this->withSession($session)->post('/visit', [
            'mode' => 'customer',
            'customer_id' => 'C-UJI-1',
            'customer_name' => 'Toko Uji Satu',
            'customer_source' => 'existing',
            'plan_item_id' => $item->id,
            'plan_id' => $plan->id,
            'photos' => [UploadedFile::fake()->image('a.jpg', 320, 240)],
        ], ['Accept' => 'application/json']);

        $first->assertOk();
        $next = $first->json('next');
        $this->assertSame(1, $next['done']);
        $this->assertSame(1, $next['total']);
        $this->assertNull($next['next_name']);
        $this->assertNull($next['next_url']);
        $this->assertTrue($next['from_plan']);

        // Kunjungan tambahan (tanpa plan_item_id) tetap memakai plan_id sebagai cadangan.
        $second = $this->withSession($session)->post('/visit', [
            'mode' => 'customer',
            'customer_id' => 'C-UJI-1',
            'customer_name' => 'Toko Uji Satu',
            'customer_source' => 'existing',
            'plan_id' => $plan->id,
            'is_extra' => 1,
            'photos' => [UploadedFile::fake()->image('b.jpg', 320, 240)],
        ], ['Accept' => 'application/json']);

        $second->assertOk();
        $extra = $second->json('next');
        $this->assertSame($plan->id, $extra['plan_id']);
        $this->assertFalse($extra['from_plan']);
        $this->assertSame(1, $extra['done']);
        $this->assertSame(1, $extra['total']);
        $this->assertNull($extra['next_name']);
    }

    public function test_simpan_kunjungan_menolak_lebih_dari_tiga_foto_dan_jalur_non_json_redirect_dengan_ref()
    {
        $this->fakeGeo([]);
        $this->fakeDetail(null);

        $tooMany = $this->withSession($this->aoSession())->post('/visit', [
            'mode' => 'manual',
            'nama' => 'PIC',
            'perusahaan' => 'Toko Foto Empat',
            'phone' => '081234567890',
            'kota' => 'Kota',
            'provinsi' => 'Jawa Timur',
            'photos' => [
                UploadedFile::fake()->image('1.jpg', 200, 200),
                UploadedFile::fake()->image('2.jpg', 200, 200),
                UploadedFile::fake()->image('3.jpg', 200, 200),
                UploadedFile::fake()->image('4.jpg', 200, 200),
            ],
        ]);

        $tooMany->assertSessionHasErrors([
            'photos' => 'Maksimal 3 foto per kunjungan.',
        ]);

        $this->assertSame(0, VlVisit::where('username', self::USER)->count());

        $response = $this->withSession($this->aoSession())->post('/visit', [
            'mode' => 'manual',
            'nama' => 'PIC',
            'perusahaan' => 'Toko Redirect Uji',
            'phone' => '081234567890',
            'kota' => 'Kota',
            'provinsi' => 'Jawa Timur',
            'ref' => 'home',
            'photos' => [UploadedFile::fake()->image('ok.jpg', 320, 240)],
        ]);

        $visit = VlVisit::where('username', self::USER)
            ->where('customer_name', 'Toko Redirect Uji')
            ->first();

        $this->assertNotNull($visit);
        $response->assertRedirect(route('visit.show', ['id' => $visit->id, 'ref' => 'home']));
        $response->assertSessionHas('saved', true);
    }
}
