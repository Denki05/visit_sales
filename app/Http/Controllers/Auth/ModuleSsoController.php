<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\AccountType;
use App\Support\ModuleSso;
use App\Support\OfficerIdentity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Penerima token SSO portal ppi-dist (kode modul VST).
 * Aktif otomatis begitu portal mengirim token; login manual tetap tersedia.
 */
class ModuleSsoController extends Controller
{
    public function login(Request $request)
    {
        $payload = ModuleSso::validate($request->query('sso_token'));

        if (!$payload) {
            Log::warning('SSO Visit Light ditolak: token tidak valid', ['ip' => $request->ip()]);

            return redirect()->route('login')->withErrors([
                'login' => 'Token SSO tidak valid atau sudah kadaluarsa. Silakan login manual.',
            ]);
        }

        $username = trim((string) ($payload['username'] ?? ''));

        if ($username === '') {
            return redirect()->route('login')->withErrors([
                'login' => 'Data akun pada token SSO tidak lengkap.',
            ]);
        }

        $userLink = OfficerIdentity::link($username, $payload['name'] ?? null);

        $request->session()->regenerate();
        $request->session()->put([
            'user_id' => (int) ($payload['sub'] ?? 0),
            'user_link' => $userLink,
            'username' => $username,
            'name' => (string) ($payload['name'] ?? ''),
            'division' => ($payload['division'] ?? null) ?: null,
            'account_type' => AccountType::AO,
            'account_role' => ($payload['division'] ?? null) ?: null,
            'account_source' => 'sso',
        ]);

        Log::info('SSO Visit Light login', ['username' => $username]);

        return redirect()->route('home');
    }
}
