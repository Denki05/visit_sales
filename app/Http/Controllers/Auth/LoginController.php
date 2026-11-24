<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\UserApiService;
use App\Support\OfficerIdentity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Login Visit Light — perilakunya sama dengan login modul AO:
 * username & password diverifikasi ke API user, bukan tabel lokal.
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

    public function login(Request $request, UserApiService $users)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        try {
            $body = $users->fetchSuperusers();
            $list = collect($body['data'] ?? []);

            $user = $list->firstWhere('username', $request->username);

            if (!$user) {
                return back()
                    ->withInput($request->only('username'))
                    ->withErrors(['login' => 'Username tidak ditemukan. Gunakan akun AO Anda.']);
            }

            if (!password_verify($request->password, (string) ($user['password'] ?? ''))) {
                return back()
                    ->withInput($request->only('username'))
                    ->withErrors(['login' => 'Password salah.']);
            }

            $userLink = OfficerIdentity::link($user['username'] ?? null, $user['name'] ?? null);

            $request->session()->regenerate();
            $request->session()->put([
                'user_id' => (int) ($user['id'] ?? 0),
                'user_link' => $userLink,
                'username' => (string) ($user['username'] ?? ''),
                'name' => (string) ($user['name'] ?? ''),
                'division' => $user['division'] ?? null,
            ]);

            Log::info('Visit Light login', ['username' => $user['username'] ?? null]);

            return redirect()->route('home');
        } catch (\Throwable $e) {
            Log::error('Visit Light login gagal', ['error' => $e->getMessage()]);

            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'login' => 'Gagal menghubungi server user. Coba lagi beberapa saat lagi.',
                ]);
        }
    }

    public function logout(Request $request)
    {
        $request->session()->flush();

        return redirect()->route('login');
    }
}
