<?php

namespace App\Services;

use App\Support\AccountType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Sumber akun APM untuk login Visit Light.
 *
 * Data diambil dari database aplikasi APM (koneksi "apm", tabel users).
 * Hanya baca: Visit Light tidak pernah menulis atau mengubah data APM.
 *
 * Beberapa akun APM tidak memiliki kolom username (NULL), sehingga
 * login menerima username ATAU email. Kunci identitas yang dipakai:
 * username bila ada, jika tidak email.
 */
class ApmUserService
{
    /**
     * Cari akun APM berdasarkan username atau email.
     *
     * @return object|null baris users (id, name, username, email, password, role, ...)
     */
    public function findByLogin(string $login): ?object
    {
        $login = trim($login);

        if ($login === '') {
            return null;
        }

        return DB::connection('apm')
            ->table('users')
            ->where(function ($q) use ($login) {
                $q->where('username', $login)
                    ->orWhere('email', $login);
            })
            ->first();
    }

    /**
     * Kunci unik akun APM. Dipakai untuk session username dan user_link.
     * Username bisa NULL pada data APM, jadi email menjadi cadangan.
     */
    public function identifier(object $user): string
    {
        $username = trim((string) ($user->username ?? ''));
        $email = trim((string) ($user->email ?? ''));

        return $username !== '' ? $username : $email;
    }

    /**
     * Nama tampilan akun APM.
     */
    public function displayName(object $user): string
    {
        $name = trim((string) ($user->name ?? ''));
        $identifier = $this->identifier($user);

        return $name !== '' ? $name : $identifier;
    }

    /**
     * Kunci kepemilikan data untuk akun APM.
     *
     * Diberi awalan "apm:" supaya tidak bertabrakan dengan user_link AO
     * yang berupa nama orang. Saat ini APM belum punya alur kunjungan,
     * tetapi kunci ini menjaga data tetap terpisah bila nanti ditambah.
     */
    public function userLink(object $user): string
    {
        return AccountType::APM . ':' . strtolower($this->identifier($user));
    }

    /**
     * Label peran untuk ditampilkan di antarmuka.
     */
    public function roleLabel(object $user): string
    {
        $role = strtolower(trim((string) ($user->role ?? '')));

        return [
            'spg' => 'SPG',
            'admin' => 'Admin APM',
            'dev' => 'Developer',
        ][$role] ?? ($role !== '' ? ucfirst($role) : 'APM');
    }

    /**
     * Verifikasi password akun APM.
     */
    public function verifyPassword(object $user, string $password): bool
    {
        $hash = (string) ($user->password ?? '');

        if ($hash === '') {
            return false;
        }

        $ok = password_verify($password, $hash);

        if (!$ok) {
            Log::notice('Login APM ditolak: password tidak cocok', [
                'user_id' => $user->id ?? null,
                'username' => $user->username ?? null,
            ]);
        }

        return $ok;
    }
}
