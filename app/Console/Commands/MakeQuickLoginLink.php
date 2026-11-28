<?php

namespace App\Console\Commands;

use App\Services\UserApiService;
use App\Support\OfficerIdentity;
use App\Support\QuickLogin;
use Illuminate\Console\Command;

class MakeQuickLoginLink extends Command
{
    protected $signature = 'visit:quick-login
                            {username : Username akun (mis. nia)}
                            {--days=30 : Masa berlaku link dalam hari}
                            {--url= : URL publik aplikasi, default dari APP_URL}';

    protected $description = 'Membuat URL login cepat (tanpa isi password) untuk akun tertentu';

    public function handle(UserApiService $users)
    {
        $username = trim((string) $this->argument('username'));
        $days = max(1, (int) $this->option('days'));

        try {
            $body = $users->fetchSuperusers();
        } catch (\Throwable $e) {
            $this->error('Gagal menghubungi server user: ' . $e->getMessage());

            return 1;
        }

        $user = collect($body['data'] ?? [])->firstWhere('username', $username);

        if (!$user) {
            $this->error("Username '{$username}' tidak ditemukan di server user.");

            return 1;
        }

        $now = time();
        $exp = $now + ($days * 86400);

        $token = QuickLogin::sign([
            'module' => strtoupper((string) config('services.module_sso.module', 'VST')),
            'username' => $username,
            'name' => (string) ($user['name'] ?? ''),
            'division' => $user['division'] ?? null,
            'sub' => (int) ($user['id'] ?? 0),
            'iat' => $now,
            'exp' => $exp,
        ]);

        if ($token === null) {
            $this->error('MODULE_SSO_KEY belum diisi di .env, token tidak bisa dibuat.');

            return 1;
        }

        $base = rtrim((string) ($this->option('url') ?: config('app.url')), '/');
        $url = $base . '/module-sso?sso_token=' . $token;

        $this->info('Akun      : ' . $username . ' (' . ($user['name'] ?? '-') . ')');
        $this->info('Officer   : ' . OfficerIdentity::link($username, $user['name'] ?? null));
        $this->info('Berlaku   : sampai ' . date('d-m-Y H:i', $exp));
        $this->line('');
        $this->line($url);

        return 0;
    }
}
