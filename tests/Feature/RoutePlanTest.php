<?php

namespace Tests\Feature;

use App\Models\VlVisitPlan;
use App\Models\VlVisitPlanItem;
use App\Services\CustomerGeoService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Mockery;
use Tests\TestCase;
use Tests\UsesAgendaDatabase;

/**
 * Fitur rute (rencana kunjungan): daftar, detail, simpan, lewati, mampir,
 * selesai, toko sekitar, dan navigasi kembali. Data uji ditulis di dalam
 * transaksi database lokal dan selalu di-rollback.
 */
class RoutePlanTest extends TestCase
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

    private function makePlan(array $overrides = []): VlVisitPlan
    {
        return VlVisitPlan::create(array_merge([
            'username' => self::USER,
            'ao_pic' => self::LINK,
            'plan_date' => Carbon::today('Asia/Jakarta')->toDateString(),
            'mode' => VlVisitPlan::MODE_TERARAH,
            'start_kind' => 'office',
            'start_label' => 'Kantor',
            'start_lat' => -7.9,
            'start_lng' => 112.6,
            'status' => 'active',
        ], $overrides));
    }

    private function makeItem(VlVisitPlan $plan, array $overrides = []): VlVisitPlanItem
    {
        return VlVisitPlanItem::create(array_merge([
            'plan_id' => $plan->id,
            'position' => 1,
            'customer_id' => 'C-TEST',
            'customer_name' => 'Toko Uji',
            'source' => VlVisitPlanItem::SOURCE_EXISTING,
            'address' => 'Jl Uji',
            'latitude' => -7.9001,
            'longitude' => 112.6001,
            'status' => 'pending',
        ], $overrides));
    }

    private function fakeGeo(array $rows)
    {
        $mock = Mockery::mock(CustomerGeoService::class)->makePartial();
        $mock->shouldReceive('mine')->andReturn($rows);

        $this->app->instance(CustomerGeoService::class, $mock);

        return $mock;
    }

    private function geoRow(string $id, string $name, float $lat, float $lng, array $overrides = []): array
    {
        return array_merge([
            'id' => $id,
            'name' => $name,
            'address' => 'Jl '.$name,
            'city' => 'Kota Uji',
            'lat' => $lat,
            'lng' => $lng,
            'has_geo' => true,
            'geo_source' => 'master',
        ], $overrides);
    }

    public function test_daftar_rute_hanya_milik_sendiri_dan_bukan_halaman_berpanah_kembali()
    {
        $plan = $this->makePlan(['start_label' => 'Mulai Milik Saya']);
        $this->makeItem($plan, ['position' => 1, 'status' => 'visited']);
        $this->makeItem($plan, ['position' => 2, 'customer_id' => 'C-2', 'status' => 'pending']);

        $this->makePlan([
            'username' => 'user-lain',
            'ao_pic' => 'user-lain',
            'start_label' => 'Lokasi Orang Lain',
        ]);

        $this->withSession($this->aoSession())->get('/rencana')
            ->assertOk()
            ->assertSee($plan->plan_date_label)
            ->assertSee('Mulai Milik Saya')
            ->assertSee('1 dari 2 toko dikunjungi')
            ->assertSee('Buat Rute')
            ->assertDontSee('Lokasi Orang Lain')
            ->assertDontSee('class="back"', false);

        $this->withSession($this->aoSession())
            ->get('/rencana?ref=show&id='.$plan->id)
            ->assertOk()
            ->assertSee('href="'.route('plan.show', $plan->id).'"', false);
    }

    public function test_detail_rute_milik_user_lain_tidak_ditemukan()
    {
        $plan = $this->makePlan([
            'username' => 'user-lain',
            'ao_pic' => 'user-lain',
        ]);

        $this->withSession($this->aoSession())->get('/rencana/'.$plan->id)->assertNotFound();
        $this->withSession($this->aoSession())->post('/rencana/'.$plan->id.'/selesai')->assertNotFound();
    }

    public function test_detail_dan_buat_rute_mengikuti_konteks_kembali()
    {
        $plan = $this->makePlan();
        $this->makeItem($plan);
        $session = $this->aoSession();

        $this->withSession($session)->get('/rencana/'.$plan->id)
            ->assertOk()
            ->assertSee('Toko di rute ini')
            ->assertSee('href="'.route('home').'"', false);

        $this->withSession($session)->get('/rencana/'.$plan->id.'?ref=visit')
            ->assertOk()
            ->assertSee('href="'.route('visit.index').'"', false);

        $this->withSession($session)->get('/rencana/'.$plan->id.'?ref=plans')
            ->assertOk()
            ->assertSee('href="'.route('plan.index').'"', false);

        $this->withSession($session)->get('/rencana/baru')
            ->assertOk()
            ->assertSee('href="'.route('home').'"', false);

        $this->withSession($session)->get('/rencana/baru?ref=plans')
            ->assertOk()
            ->assertSee('href="'.route('plan.index').'"', false);

        $this->withSession($session)->get('/rencana/baru?ref=show&id='.$plan->id)
            ->assertOk()
            ->assertSee('href="'.route('plan.show', $plan->id).'"', false);
    }

    public function test_simpan_rute_menutup_rute_aktif_lama_dan_mengurutkan_toko_terdekat()
    {
        $this->fakeGeo([
            $this->geoRow('C-JAUH', 'Toko Jauh', -7.9500, 112.6500),
            $this->geoRow('C-DEKAT', 'Toko Dekat', -7.9005, 112.6000),
        ]);

        $old = $this->makePlan(['start_label' => 'Rute Lama']);

        $response = $this->withSession($this->aoSession())->post('/rencana', [
            'mode' => VlVisitPlan::MODE_TERARAH,
            'start_kind' => 'current',
            'start_lat' => -7.9000,
            'start_lng' => 112.6000,
            'customers' => ['C-JAUH', 'C-DEKAT'],
        ]);

        $plan = VlVisitPlan::where('username', self::USER)
            ->orderByDesc('id')
            ->with('items')
            ->first();

        $response->assertRedirect(route('plan.show', $plan->id));

        $this->assertSame('active', $plan->status);
        $this->assertSame('Lokasi saya sekarang', $plan->start_label);
        $this->assertSame(2, $plan->items->count());
        $this->assertSame('C-DEKAT', $plan->items[0]->customer_id);
        $this->assertSame(1, (int) $plan->items[0]->position);
        $this->assertSame('C-JAUH', $plan->items[1]->customer_id);
        $this->assertSame(2, (int) $plan->items[1]->position);
        $this->assertSame(VlVisitPlanItem::SOURCE_EXISTING, $plan->items[0]->source);

        $this->assertSame('done', $old->fresh()->status);
    }

    public function test_simpan_rute_dengan_toko_baru_dan_validasi_pilihan_kosong()
    {
        $this->fakeGeo([]);
        $session = $this->aoSession();

        $response = $this->withSession($session)->post('/rencana', [
            'mode' => VlVisitPlan::MODE_TERARAH,
            'start_kind' => 'office',
            'prospects' => [[
                'name' => 'Toko Baru Uji',
                'address' => 'Jl Baru',
            ]],
        ]);

        $plan = VlVisitPlan::where('username', self::USER)
            ->orderByDesc('id')
            ->with('items')
            ->first();

        $response->assertRedirect(route('plan.show', $plan->id));
        $this->assertSame(1, $plan->items->count());
        $this->assertSame('Toko Baru Uji', $plan->items[0]->customer_name);
        $this->assertSame(VlVisitPlanItem::SOURCE_PROSPECT, $plan->items[0]->source);
        $this->assertSame('', $plan->items[0]->customer_id);

        $this->withSession($session)->post('/rencana', [
            'start_kind' => 'office',
        ])->assertSessionHasErrors([
            'customers' => 'Pilih minimal satu toko, atau tambahkan toko baru ke rute.',
        ]);

        $this->withSession($session)->post('/rencana', [
            'start_kind' => 'office',
            'prospects' => [['address' => 'Tanpa Nama']],
        ])->assertSessionHasErrors([
            'prospects.0.name' => 'Nama toko baru wajib diisi.',
        ]);
    }

    public function test_simpan_rute_mengabaikan_customer_yang_bukan_milik_user()
    {
        $this->fakeGeo([]);

        $this->withSession($this->aoSession())->post('/rencana', [
            'start_kind' => 'office',
            'customers' => ['C-BUKAN-MILIK'],
        ])->assertSessionHasErrors('customers');

        $this->assertSame(0, VlVisitPlan::where('username', self::USER)->count());
    }

    public function test_lewati_toko_hanya_berlaku_untuk_status_pending()
    {
        $plan = $this->makePlan();
        $pending = $this->makeItem($plan, ['position' => 1, 'status' => 'pending']);
        $visited = $this->makeItem($plan, ['position' => 2, 'customer_id' => 'C-2', 'status' => 'visited']);
        $session = $this->aoSession();

        $this->withSession($session)
            ->post('/rencana/'.$plan->id.'/lewati/'.$pending->id)
            ->assertRedirect(route('plan.show', $plan->id));

        $this->assertSame('skipped', $pending->fresh()->status);

        $this->withSession($session)
            ->post('/rencana/'.$plan->id.'/lewati/'.$visited->id)
            ->assertNotFound();

        $this->assertSame('visited', $visited->fresh()->status);
    }

    public function test_selesaikan_rute_menandai_selesai()
    {
        $plan = $this->makePlan();

        $this->withSession($this->aoSession())
            ->post('/rencana/'.$plan->id.'/selesai')
            ->assertRedirect(route('home'));

        $this->assertSame('done', $plan->fresh()->status);
    }

    public function test_mampir_menambah_toko_di_akhir_dan_menolak_duplikat()
    {
        $plan = $this->makePlan();
        $this->makeItem($plan, ['position' => 1, 'customer_id' => 'C-ADA', 'customer_name' => 'Toko Ada']);

        $this->fakeGeo([
            $this->geoRow('C-ADA', 'Toko Ada', -7.9001, 112.6001),
            $this->geoRow('C-BARU', 'Toko Mampir', -7.9002, 112.6002),
        ]);

        $session = $this->aoSession();

        $this->withSession($session)
            ->postJson('/rencana/'.$plan->id.'/mampir', ['customer_id' => 'C-BARU'])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Toko Mampir ditambahkan ke rute.',
                'item' => ['position' => 2, 'name' => 'Toko Mampir'],
            ]);

        $this->assertSame(2, VlVisitPlanItem::where('plan_id', $plan->id)->count());

        $this->withSession($session)
            ->postJson('/rencana/'.$plan->id.'/mampir', ['customer_id' => 'C-BARU'])
            ->assertStatus(422)
            ->assertJson(['success' => false, 'message' => 'Toko ini sudah ada di rute.']);

        $this->withSession($session)
            ->postJson('/rencana/'.$plan->id.'/mampir', ['customer_id' => 'C-TIDAK-ADA'])
            ->assertStatus(422)
            ->assertJson(['success' => false, 'message' => 'Toko tidak ditemukan pada daftar Anda.']);
    }

    public function test_toko_sekitar_rute_menandai_toko_yang_sudah_di_rute()
    {
        $plan = $this->makePlan();
        $this->makeItem($plan, ['position' => 1, 'customer_id' => 'C-ADA', 'customer_name' => 'Toko Ada']);

        $this->fakeGeo([
            $this->geoRow('C-ADA', 'Toko Ada', -7.9001, 112.6001),
            $this->geoRow('C-DEKAT', 'Toko Dekat', -7.9005, 112.6005),
        ]);

        $this->withSession($this->aoSession())
            ->get('/rencana/'.$plan->id.'/sekitar?lat=-7.9&lng=112.6')
            ->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonFragment(['id' => 'C-ADA', 'in_plan' => true])
            ->assertJsonFragment(['id' => 'C-DEKAT', 'in_plan' => false]);
    }

    public function test_daftar_customer_untuk_rute_memuat_titik_toko()
    {
        $this->fakeGeo([
            $this->geoRow('C-ADA', 'Toko Ada', -7.9001, 112.6001),
        ]);

        $this->withSession($this->aoSession())
            ->get('/rencana/customers')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'customers' => [[
                    'id' => 'C-ADA',
                    'name' => 'Toko Ada',
                    'lat' => -7.9001,
                    'lng' => 112.6001,
                    'has_geo' => true,
                ]],
            ]);
    }

    public function test_akun_apm_ditolak_di_route_rute()
    {
        $this->withSession($this->aoSession([
            'username' => 'apm-test',
            'user_link' => 'apm:apm-test',
            'account_type' => 'apm',
            'account_role' => 'spg',
            'account_source' => 'apm_db',
        ]))->get('/rencana')
            ->assertRedirect(route('home'))
            ->assertSessionHas('apm_notice');
    }
}
