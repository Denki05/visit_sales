<?php

namespace Tests\Feature;

use App\Models\VlVisitPlan;
use App\Models\VlVisitPlanItem;
use App\Models\VlVisit;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use Tests\UsesAgendaDatabase;

/**
 * Batas akses lintas akun dan lintas user: akun APM, tamu, rute/visi milik
 * user lain, serta item rute yang bukan milik rute yang dituju.
 */
class VisitAccessTest extends TestCase
{
    use DatabaseTransactions;
    use UsesAgendaDatabase;

    private const USER = 'ao-test';
    private const LINK = 'ao-test';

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

    private function apmSession(): array
    {
        return [
            'username' => 'apm-test',
            'user_link' => 'apm:apm-test',
            'user_id' => 9002,
            'division' => '',
            'account_type' => 'apm',
            'account_role' => 'spg',
            'account_source' => 'apm_db',
        ];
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
            'customer_id' => 'C-AKSES-1',
            'customer_name' => 'Toko Akses',
            'source' => VlVisitPlanItem::SOURCE_EXISTING,
            'address' => 'Jl Akses',
            'latitude' => -7.9001,
            'longitude' => 112.6001,
            'status' => 'pending',
        ], $overrides));
    }

    public function test_akun_apm_ditolak_di_semua_route_ao()
    {
        $session = $this->apmSession();

        foreach (['/visit', '/visit/create', '/titik', '/rencana/baru', '/visit/1'] as $url) {
            $this->withSession($session)->get($url)
                ->assertRedirect(route('home'))
                ->assertSessionHas('apm_notice');
        }
    }

    public function test_tamu_diarahkan_ke_login_untuk_route_kunjungan_dan_rute()
    {
        foreach ([
            '/visit',
            '/visit/1',
            '/visit/create',
            '/titik',
            '/rencana',
            '/rencana/baru',
            '/rencana/1',
        ] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $this->post('/rencana/1/lewati/1')->assertRedirect(route('login'));
        $this->post('/rencana/1/selesai')->assertRedirect(route('login'));
    }

    public function test_rute_milik_user_lain_menolak_lewati_selesai_sekitar_dan_mampir()
    {
        $other = $this->makePlan([
            'username' => 'user-lain',
            'ao_pic' => 'user-lain',
        ]);
        $otherItem = $this->makeItem($other);

        $session = $this->aoSession();

        $this->withSession($session)->get('/rencana/' . $other->id)->assertNotFound();
        $this->withSession($session)->get('/rencana/' . $other->id . '/sekitar?lat=-7.9&lng=112.6')->assertNotFound();
        $this->withSession($session)
            ->post('/rencana/' . $other->id . '/lewati/' . $otherItem->id)
            ->assertNotFound();
        $this->withSession($session)
            ->post('/rencana/' . $other->id . '/mampir', ['customer_id' => 'C-AKSES-1'])
            ->assertNotFound();
        $this->withSession($session)->post('/rencana/' . $other->id . '/selesai')->assertNotFound();

        $this->assertSame('pending', $otherItem->fresh()->status);
        $this->assertSame('active', $other->fresh()->status);
    }

    public function test_item_rute_dari_plan_lain_tidak_bisa_dilewati()
    {
        $mine = $this->makePlan();
        $other = $this->makePlan(['start_label' => 'Rute Lain']);
        $otherItem = $this->makeItem($other);

        $this->withSession($this->aoSession())
            ->post('/rencana/' . $mine->id . '/lewati/' . $otherItem->id)
            ->assertNotFound();

        $this->assertSame('pending', $otherItem->fresh()->status);
    }

    public function test_lewati_hanya_untuk_item_pending()
    {
        $plan = $this->makePlan();
        $item = $this->makeItem($plan, ['status' => 'visited']);

        $this->withSession($this->aoSession())
            ->post('/rencana/' . $plan->id . '/lewati/' . $item->id)
            ->assertNotFound();

        $this->assertSame('visited', $item->fresh()->status);
    }

    public function test_kunjungan_milik_user_lain_tidak_bisa_dilihat_atau_dibatalkan()
    {
        $visit = VlVisit::create([
            'customer_id' => 'C-AKSES-1',
            'customer_name' => 'Toko Milik Lain',
            'customer_source' => VlVisit::SOURCE_EXISTING,
            'ao_pic' => 'user-lain',
            'user_id' => 9003,
            'username' => 'user-lain',
            'visit_date' => Carbon::today('Asia/Jakarta')->toDateString(),
            'status' => VlVisit::STATUS_SYNCED,
        ]);

        $this->withSession($this->aoSession())->get('/visit/' . $visit->id)->assertNotFound();
        $this->withSession($this->aoSession())->delete('/visit/' . $visit->id)->assertNotFound();

        $this->assertSame(VlVisit::STATUS_SYNCED, $visit->fresh()->status);
    }
}
