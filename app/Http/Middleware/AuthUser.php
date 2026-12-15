<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Middleware login Visit Light.
 *
 * Sesi diisi oleh Auth\LoginController (API user AO atau database APM),
 * Auth\ModuleSsoController (token portal), atau Auth\BypassLoginController.
 * Tidak ada guard Eloquent.
 */
class AuthUser
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->session()->has('username')) {
            return redirect()->route('login')->withErrors([
                'login' => 'Silakan login terlebih dahulu.',
            ]);
        }

        return $next($request);
    }
}
