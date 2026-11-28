<?php

namespace App\Console\Commands;

use App\Services\UserApiService;
use App\Support\BypassLogin;
use App\Support\OfficerIdentity;
use Illuminate\Console\Command;

class MakeBypassLoginLink extends Command
{
    protected $signature = 'visit:bypass-link
                            {username : Username akun (mis. nia)}
                            {--days=0 : Masa berlaku link dalam hari, 0 = berlaku selamanya}
                            {--url= : URL publik aplikasi, default dari APP_URL}';

    protected $description = 'Membuat URL bypass login (tanpa isi password) untuk owner/manajer';

    public function handle(UserApiService $users)
    {
        $username = strtolower(trim((string) $this->argument('username')));
        $days = max(0, (int) $this->option('days'));

        if (trim((string) config('services.bypass_login.key', '')) === '') {
            $this->error('BYPASS_LOGIN_KEY belum diisi di .env.');

            return 1;
        }

        if (!BypassLogin::isAllowed($username)) {
            $this->error("Username '{$username}' tidak ada di BYPASS_LOGIN_USERS. Tambahkan dulu di .env.");

            return 1;
        }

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

        $token = BypassLogin::sign([
            'username' => $username,
            'name' => (string) ($user['name'] ?? ''),
            'division' => $user['division'] ?? null,
            'sub' => (int) ($user['id'] ?? 0),
            'iat' => $now,
            'exp' => $days > 0 ? $now + ($days * 86400) : null,
        ]);

        if ($token === null) {
            $this->error('Token gagal dibuat.');

            return 1;
        }

        $base = rtrim((string) ($this->option('url') ?: config('app.url')), '/');
        $url = $base . '/akses?token=' . $token;

        $this->info('Akun      : ' . $username . ' (' . ($user['name'] ?? '-') . ')');
        $this->info('Officer   : ' . OfficerIdentity::link($username, $user['name'] ?? null));
        $this->info('Berlaku   : ' . ($days > 0 ? 'sampai ' . date('d-m-Y H:i', $now + ($days * 86400)) : 'selamanya (tanpa batas waktu)'));
        $this->line('');
        $this->line($url);

        return 0;
    }
}
