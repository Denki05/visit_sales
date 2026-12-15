<?php

namespace App\Http\Middleware;

use App\Support\AccountType;
use Closure;
use Illuminate\Http\Request;

/**
 * Membatasi route yang masih khusus AO.
 *
 * Akun APM sudah bisa login dan melihat beranda, tetapi alur kunjungan
 * (pencarian customer AO, form visit, File Doctor, rencana rute) belum
 * tersedia untuk APM sampai kontrak data APM diputuskan. Route tersebut
 * dijaga middleware ini agar data AO tidak tercampur.
 */
class AoOnly
{
    public function handle(Request $request, Closure $next)
    {
        if (AccountType::isApm()) {
            return redirect()->route('home')->with('apm_notice',
                'Akun APM sudah aktif, tetapi pencatatan kunjungan APM belum tersedia. '
                . 'Fitur ini menunggu keputusan alur data APM.'
            );
        }

        return $next($request);
    }
}
