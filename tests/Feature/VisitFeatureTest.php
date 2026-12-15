<?php

namespace Tests\Feature;

use App\Models\AoFastProspect;
use App\Models\VlVisit;
use App\Services\CustomerGeoService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Mockery;
use Tests\TestCase;
use Tests\UsesAgendaDatabase;

/**
 * Fitur kunjungan Visit Light: daftar, detail, navigasi kembali, validasi
 * simpan, pembatalan, dan jarak check-in. Data uji ditulis di dalam transaksi
 * database lokal dan selalu di-rollback.
 */
class VisitFeatureTest extends TestCase
{
    use DatabaseTransactions;
    use UsesAgendaDatabase;

    private const USER = 'ao-test';
    private const LINK = 'ao-test';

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

    private function makeVisit(array $overrides = []): VlVisit
    {
        return VlVisit::create(array_merge([
            'customer_id' => 'C-TEST',
            'customer_name' => 'Toko Uji',
            'customer_source' => VlVisit::SOURCE_EXISTING,
            'ao_pic' => self::LINK,
            'user_id' => 9001,
            'username' => self::USER,
            'visit_date' => Carbon::today('Asia/Jakarta')->toDateString(),
            'status' => VlVisit::STATUS_SYNCED,
        ], $overrides));
    }

    private function makeProspect(array $overrides = []): AoFastProspect
    {
        return AoFastProspect::create(array_merge([
            'nama' => 'PIC Uji',
            'perusahaan' => 'Toko Prospek Uji',
            'phone' => '081234567890',
            'phone_norm' => '6281234567890',
            'kota' => 'Kota Uji',
            'provinsi' => 'Jawa Timur',
            'ao_pic' => self::USER,
            'status' => AoFastProspect::STATUS_DRAFT,
            'source' => 'visit_light',
        ], $overrides));
    }

    private function fakeGeo(array $rows)
    {
        $mock = Mockery::mock(CustomerGeoService::class)->makePartial();
        $mock->shouldReceive('mine')->andReturn($rows);

        $this->app->instance(CustomerGeoService::class, $mock);

        return $mock;
    }

    public function test_tamu_diarahkan_ke_halaman_login()
    {
        $this->get('/visit')->assertRedirect(route('login'));
        $this->get('/visit/create')->assertRedirect(route('login'));
        $this->get('/rencana')->assertRedirect(route('login'));
    }

    public function test_daftar_kunjungan_hanya_menampilkan_milik_sendiri_dan_filter_tab()
    {
        $this->makeVisit(['customer_name' => 'Toko Terdaftar Saya']);
        $this->makeVisit([
            'customer_name' => 'Prospek Saya',
            'customer_id' => null,
            'customer_source' => VlVisit::SOURCE_PROSPECT,
        ]);
        $this->makeVisit([
            'customer_name' => 'Calon Prospek Saya',
            'customer_id' => null,
            'customer_source' => VlVisit::SOURCE_MANUAL,
            'status' => VlVisit::STATUS_DRAFT,
        ]);
        $this->makeVisit([
            'customer_name' => 'Toko Batal Saya',
            'status' => VlVisit::STATUS_CANCELLED,
        ]);
        $this->makeVisit([
            'customer_name' => 'Toko Milik Orang Lain',
            'ao_pic' => 'user-lain',
            'username' => 'user-lain',
            'user_id' => 9002,
        ]);

        $session = $this->aoSession();

        $this->withSession($session)->get('/visit')
            ->assertOk()
            ->assertSee('Toko Terdaftar Saya')
            ->assertSee('Prospek Saya')
            ->assertSee('Calon Prospek Saya')
            ->assertDontSee('Toko Milik Orang Lain')
            ->assertDontSee('Toko Batal Saya')
            ->assertSee('Terdaftar');

        $this->withSession($session)->get('/visit?status=existing')
            ->assertOk()
            ->assertSee('Toko Terdaftar Saya')
            ->assertDontSee('Calon Prospek Saya')
            ->assertDontSee('Prospek Saya');

        $this->withSession($session)->get('/visit?status=prospect')
            ->assertOk()
            ->assertSee('Prospek Saya')
            ->assertDontSee('Toko Terdaftar Saya');

        $this->withSession($session)->get('/visit?status=draft&q=Calon')
            ->assertOk()
            ->assertSee('Calon Prospek Saya')
            ->assertDontSee('Toko Terdaftar Saya');
    }

    public function test_detail_kunjungan_mengikuti_konteks_kembali()
    {
        $visit = $this->makeVisit(['customer_name' => 'Toko Detail']);
        $plan = \App\Models\VlVisitPlan::create([
            'username' => self::USER,
            'ao_pic' => self::LINK,
            'plan_date' => Carbon::today('Asia/Jakarta')->toDateString(),
            'mode' => 'terarah',
            'start_kind' => 'office',
            'start_label' => 'Kantor',
            'start_lat' => -7.9,
            'start_lng' => 112.6,
            'status' => 'active',
        ]);
        $planLain = \App\Models\VlVisitPlan::create([
            'username' => 'user-lain',
            'ao_pic' => 'user-lain',
            'plan_date' => Carbon::today('Asia/Jakarta')->toDateString(),
            'mode' => 'terarah',
            'start_kind' => 'office',
            'start_label' => 'Kantor Lain',
            'start_lat' => -7.9,
            'start_lng' => 112.6,
            'status' => 'active',
        ]);

        $session = $this->aoSession();

        $this->withSession($session)->get('/visit/'.$visit->id)
            ->assertOk()
            ->assertSee('Toko Detail')
            ->assertSee('href="'.route('visit.index').'"', false)
            ->assertDontSee('Catat Kunjungan Lagi')
            ->assertDontSee('Lihat Daftar Kunjungan');

        $this->withSession($session)->get('/visit/'.$visit->id.'?ref=home')
            ->assertOk()
            ->assertSee('href="'.route('home').'"', false);

        $this->withSession($session)->get('/visit/'.$visit->id.'?from_plan='.$plan->id)
            ->assertOk()
            ->assertSee('href="'.route('plan.show', $plan->id).'"', false);

        $this->withSession($session)->get('/visit/'.$visit->id.'?from_plan='.$planLain->id)
            ->assertOk()
            ->assertSee('href="'.route('visit.index').'"', false);
    }

    public function test_detail_kunjungan_milik_user_lain_tidak_ditemukan()
    {
        $visit = $this->makeVisit([
            'ao_pic' => 'user-lain',
            'username' => 'user-lain',
            'user_id' => 9002,
        ]);

        $this->withSession($this->aoSession())->get('/visit/'.$visit->id)->assertNotFound();
        $this->withSession($this->aoSession())->delete('/visit/'.$visit->id)->assertNotFound();
    }

    public function test_batalkan_kunjungan_manual_menghapus_draft_prospek()
    {
        $prospect = $this->makeProspect();
        $visit = $this->makeVisit([
            'customer_id' => null,
            'customer_name' => 'Toko Prospek Uji',
            'customer_source' => VlVisit::SOURCE_MANUAL,
            'status' => VlVisit::STATUS_DRAFT,
            'ao_fast_prospect_id' => $prospect->id,
        ]);

        $response = $this->withSession($this->aoSession())->delete('/visit/'.$visit->id);

        $response->assertRedirect(route('visit.index'));
        $response->assertSessionHas('cancelled', 'Kunjungan dan draft prospek dibatalkan.');

        $this->assertSame(VlVisit::STATUS_CANCELLED, $visit->fresh()->status);
        $this->assertNotNull(AoFastProspect::withTrashed()->find($prospect->id)->deleted_at);

        $this->withSession($this->aoSession())->get('/visit/'.$visit->id)
            ->assertOk()
            ->assertSee('Dibatalkan');

        $this->withSession($this->aoSession())->get('/visit')
            ->assertOk()
            ->assertDontSee('Toko Prospek Uji');
    }

    public function test_batalkan_ditolak_bila_prospek_sudah_diajukan()
    {
        $prospect = $this->makeProspect(['status' => AoFastProspect::STATUS_DIAJUKAN]);
        $visit = $this->makeVisit([
            'customer_id' => null,
            'customer_name' => 'Toko Prospek Diajukan',
            'customer_source' => VlVisit::SOURCE_MANUAL,
            'status' => VlVisit::STATUS_DRAFT,
            'ao_fast_prospect_id' => $prospect->id,
        ]);

        $response = $this->withSession($this->aoSession())
            ->from('/visit/'.$visit->id)
            ->delete('/visit/'.$visit->id);

        $response->assertRedirect('/visit/'.$visit->id);
        $response->assertSessionHasErrors('cancel');

        $this->assertSame(VlVisit::STATUS_DRAFT, $visit->fresh()->status);
        $this->assertNull(AoFastProspect::withTrashed()->find($prospect->id)->deleted_at);
    }

    public function test_batalkan_ditolak_untuk_kunjungan_customer_terdaftar()
    {
        $visit = $this->makeVisit(['customer_name' => 'Toko Terdaftar']);

        $response = $this->withSession($this->aoSession())
            ->from('/visit/'.$visit->id)
            ->delete('/visit/'.$visit->id);

        $response->assertRedirect('/visit/'.$visit->id);
        $response->assertSessionHasErrors('cancel');

        $this->assertSame(VlVisit::STATUS_SYNCED, $visit->fresh()->status);
    }

    public function test_validasi_simpan_kunjungan_wajib_foto_dan_isian_manual()
    {
        $session = $this->aoSession();

        $response = $this->withSession($session)->post('/visit', [
            'mode' => 'customer',
            'customer_id' => 'C-TEST',
            'customer_name' => 'Toko Uji',
            'customer_source' => 'existing',
        ]);

        $response->assertSessionHasErrors([
            'photos' => 'Minimal satu foto kunjungan wajib diambil.',
        ]);

        $response = $this->withSession($session)->post('/visit', [
            'mode' => 'manual',
        ]);

        $response->assertSessionHasErrors([
            'photos' => 'Minimal satu foto kunjungan wajib diambil.',
            'nama' => 'Nama PIC wajib diisi.',
            'perusahaan' => 'Nama toko/perusahaan wajib diisi.',
            'phone' => 'No. HP wajib diisi.',
            'kota' => 'Kota wajib diisi.',
            'provinsi' => 'Provinsi wajib dipilih.',
        ]);
    }

    public function test_konfirmasi_lokasi_dan_pilih_toko_meneruskan_ref()
    {
        $this->fakeGeo([]);
        $session = $this->aoSession();

        $this->withSession($session)->get('/visit/create?ref=visits')
            ->assertOk()
            ->assertSee('href="'.route('visit.index').'"', false);

        $this->withSession($session)->get('/visit/create')
            ->assertOk()
            ->assertSee('href="'.route('home').'"', false);

        $this->withSession($session)->get('/visit/form?'.http_build_query([
            'customer_id' => 'C-TEST',
            'customer_name' => 'Toko Uji',
            'source' => 'existing',
            'ref' => 'visits',
        ]))
            ->assertOk()
            ->assertSee('href="'.route('visit.create', ['ref' => 'visits']).'"', false);
    }

    public function test_jarak_checkin_dihitung_dari_titik_customer()
    {
        $this->fakeGeo([[
            'id' => 'C-TEST',
            'name' => 'Toko Uji',
            'address' => 'Jl Uji',
            'city' => 'Kota Uji',
            'lat' => -7.9000,
            'lng' => 112.6000,
            'has_geo' => true,
            'geo_source' => 'master',
        ]]);

        $response = $this->withSession($this->aoSession())
            ->get('/visit/checkin/jarak?'.http_build_query([
                'customer_id' => 'C-TEST',
                'lat' => -7.9005,
                'lng' => 112.6000,
            ]));

        $expected = (int) round(CustomerGeoService::distance(-7.9005, 112.6000, -7.9000, 112.6000));

        $response->assertOk()->assertJson([
            'success' => true,
            'has_geo' => true,
            'distance' => $expected,
            'level' => 'green',
        ]);

        $this->withSession($this->aoSession())
            ->get('/visit/checkin/jarak?customer_id=TIDAK-ADA&lat=-7.9&lng=112.6')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'has_geo' => false,
                'distance' => null,
            ]);
    }
}
