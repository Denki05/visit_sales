<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\AccountType;
use App\Support\BypassLogin;
use App\Support\OfficerIdentity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Bypass login lewat URL shortcut untuk owner/manajer.
 * Terpisah dari SSO portal (ModuleSsoController) yang tidak diubah.
 */
class BypassLoginController extends Controller
{
    public function login(Request $request)
    {
        $payload = BypassLogin::validate($request->query('token'));

        if (!$payload) {
            Log::warning('Bypass login ditolak', ['ip' => $request->ip()]);

            return redirect()->route('login')->withErrors([
                'login' => 'Link akses tidak valid atau sudah kadaluarsa. Silakan login manual.',
            ]);
        }

        $username = trim((string) ($payload['username'] ?? ''));
        $name = (string) ($payload['name'] ?? '');

        $request->session()->regenerate();
        $request->session()->put([
            'user_id' => (int) ($payload['sub'] ?? 0),
            'user_link' => OfficerIdentity::link($username, $name),
            'username' => $username,
            'name' => $name,
            'division' => ($payload['division'] ?? null) ?: null,
            'account_type' => AccountType::AO,
            'account_role' => ($payload['division'] ?? null) ?: null,
            'account_source' => 'bypass',
        ]);

        Log::info('Bypass login', ['username' => $username]);

        return redirect()->route('home');
    }
}
