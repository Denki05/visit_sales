<?php

namespace Tests\Feature;

use App\Services\UserApiService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

/**
 * Login APM di Visit Light.
 *
 * Data uji ditulis ke database APM (koneksi "apm") di dalam transaksi dan
 * selalu di-rollback, sehingga data akun APM asli tidak berubah.
 */
class ApmLoginTest extends TestCase
{
    use DatabaseTransactions;

    /** @var array */
    protected $connectionsToTransact = ['apm'];

    private const EMAIL = 'apm.test.login@example.test';
    private const PASSWORD = 'rahasia-apm';

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeAoUsers([]);

        DB::connection('apm')->table('users')->insert([
            'name' => 'APM Test',
            'username' => 'apm-test',
            'email' => self::EMAIL,
            'password' => Hash::make(self::PASSWORD),
            'role' => 'spg',
            'area' => 'Malang',
            'provinsi_id' => 35,
            'kabupaten_id' => 3578,
            'vendor_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_akun_apm_bisa_login_dan_ditandai_apm()
    {
        $response = $this->post('/login', [
            'username' => self::EMAIL,
            'password' => self::PASSWORD,
        ]);

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('account_type', 'apm');
        $response->assertSessionHas('account_source', 'apm_db');
        $response->assertSessionHas('account_role', 'spg');
        $response->assertSessionHas('account_role_label', 'SPG');
        $response->assertSessionHas('username', 'apm-test');
        $response->assertSessionHas('user_link', 'apm:apm-test');

        $this->assertSame('APM', \App\Support\AccountType::label('apm'));
        $this->assertSame('AO', \App\Support\AccountType::label('ao'));
    }

    public function test_akun_apm_bisa_login_dengan_username()
    {
        $response = $this->post('/login', [
            'username' => 'apm-test',
            'password' => self::PASSWORD,
        ]);

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('account_type', 'apm');
        $response->assertSessionHas('username', 'apm-test');
    }

    public function test_akun_apm_belum_bisa_membuka_route_kunjungan_ao()
    {
        $this->post('/login', [
            'username' => self::EMAIL,
            'password' => self::PASSWORD,
        ]);

        $this->get('/visit')
            ->assertRedirect(route('home'))
            ->assertSessionHas('apm_notice');
    }

    public function test_password_apm_salah_ditolak()
    {
        $response = $this->from('/login')->post('/login', [
            'username' => self::EMAIL,
            'password' => 'password-salah',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('login');
    }

    public function test_login_ao_tetap_berjalan_dan_ditandai_ao()
    {
        $this->fakeAoUsers([[
            'id' => 501,
            'username' => 'ao-test',
            'name' => 'AO Test',
            'password' => Hash::make('rahasia-ao'),
            'division' => 'sales',
        ]]);

        $response = $this->post('/login', [
            'username' => 'ao-test',
            'password' => 'rahasia-ao',
        ]);

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('account_type', 'ao');
        $response->assertSessionHas('account_source', 'ao_api');
        $response->assertSessionHas('username', 'ao-test');
    }

    private function fakeAoUsers(array $users): void
    {
        $mock = Mockery::mock(UserApiService::class);
        $mock->shouldReceive('fetchSuperusers')->andReturn(['data' => $users]);

        $this->app->instance(UserApiService::class, $mock);
    }
}
