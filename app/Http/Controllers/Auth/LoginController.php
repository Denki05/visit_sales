<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\ApmUserService;
use App\Services\UserApiService;
use App\Support\AccountType;
use App\Support\OfficerIdentity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Login Visit Light.
 *
 * Dua sumber akun:
 * 1. AO  - username & password diverifikasi ke API superusers (perilaku lama).
 * 2. APM - username/email & password diverifikasi ke tabel users di
 *          database APM (koneksi "apm").
 *
 * Akun APM ditandai di session('account_type') = "apm" agar tampilan dan
 * pembatasan route bisa membedakannya dari AO.
 */
class LoginController extends Controller
{
    public function showLogin()
    {
        if (session()->has('username')) {
            return redirect()->route('home');
        }

        return view('auth.login');
    }

    public function login(Request $request, UserApiService $users, ApmUserService $apmUsers)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $login = trim((string) $request->username);
        $password = (string) $request->password;

        // 1. Coba akun AO lewat API superusers.
        $aoUser = null;
        $aoLookupFailed = false;

        try {
            $body = $users->fetchSuperusers();
            $list = collect($body['data'] ?? []);

            $aoUser = $list->firstWhere('username', $login);
        } catch (\Throwable $e) {
            $aoLookupFailed = true;
            Log::warning('Visit Light login: API user AO tidak dapat dihubungi', [
                'error' => $e->getMessage(),
            ]);
        }

        if ($aoUser && password_verify($password, (string) ($aoUser['password'] ?? ''))) {
            return $this->loginAsAo($request, $aoUser);
        }

        // 2. Coba akun APM lewat database APM.
        $apmUser = null;
        $apmLookupFailed = false;

        try {
            $apmUser = $apmUsers->findByLogin($login);

            if ($apmUser && $apmUsers->verifyPassword($apmUser, $password)) {
                return $this->loginAsApm($request, $apmUsers, $apmUser);
            }
        } catch (\Throwable $e) {
            $apmLookupFailed = true;
            Log::error('Visit Light login: database APM tidak dapat dihubungi', [
                'error' => $e->getMessage(),
            ]);
        }

        // 3. Pesan kesalahan yang tidak membocorkan sumber akun.
        if ($aoLookupFailed && $apmLookupFailed) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'login' => 'Gagal menghubungi server akun. Coba lagi beberapa saat lagi.',
                ]);
        }

        if ($aoLookupFailed && !$apmUser) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'login' => 'Server akun AO sedang tidak dapat dihubungi. '
                        . 'Bila Anda akun APM, periksa kembali email dan password Anda.',
                ]);
        }

        if (!$aoUser && !$apmUser) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'login' => 'Username/email tidak ditemukan. Gunakan akun AO atau APM Anda.',
                ]);
        }

        return back()
            ->withInput($request->only('username'))
            ->withErrors(['login' => 'Password salah.']);
    }

    private function loginAsAo(Request $request, array $user)
    {
        $username = (string) ($user['username'] ?? '');
        $userLink = OfficerIdentity::link($username, $user['name'] ?? null);

        $request->session()->regenerate();
        $request->session()->put([
            'user_id' => (int) ($user['id'] ?? 0),
            'user_link' => $userLink,
            'username' => $username,
            'name' => (string) ($user['name'] ?? ''),
            'division' => $user['division'] ?? null,
            'account_type' => AccountType::AO,
            'account_role' => $user['division'] ?? null,
            'account_source' => 'ao_api',
        ]);

        Log::info('Visit Light login AO', ['username' => $username]);

        return redirect()->route('home');
    }

    private function loginAsApm(Request $request, ApmUserService $apmUsers, object $user)
    {
        $identifier = $apmUsers->identifier($user);

        $request->session()->regenerate();
        $request->session()->put([
            'user_id' => (int) ($user->id ?? 0),
            'user_link' => $apmUsers->userLink($user),
            'username' => $identifier,
            'name' => $apmUsers->displayName($user),
            'division' => null,
            'account_type' => AccountType::APM,
            'account_role' => (string) ($user->role ?? ''),
            'account_role_label' => $apmUsers->roleLabel($user),
            'account_source' => 'apm_db',
        ]);

        Log::info('Visit Light login APM', [
            'user_id' => $user->id ?? null,
            'username' => $user->username ?? null,
            'email' => $user->email ?? null,
            'role' => $user->role ?? null,
        ]);

        return redirect()->route('home');
    }

    public function logout(Request $request)
    {
        $request->session()->flush();

        return redirect()->route('login');
    }
}
