<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Mobile Visit')</title>

    {{-- PWA --}}
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#0891b2">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Mobile Visit">
    <link rel="apple-touch-icon" href="/icons/icon-152.png">
    <link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root{
            --cyan:#0e7490; --cyan-dark:#155e75; --cyan-soft:#e0f2fe;
            --ink:#0f172a; --muted:#526276; --line:#dce5ed;
            --bg:#f1f5f9; --ok:#16a34a; --warn:#b45309;
            --radius:14px;
        }
        *{box-sizing:border-box}
        html,body{margin:0;padding:0}
        body{
            font-family:'Segoe UI',system-ui,-apple-system,Roboto,sans-serif;
            background:#e2e8f0; color:var(--ink); font-size:16px;
            -webkit-font-smoothing:antialiased;
        }
        a{text-decoration:none;color:var(--cyan)}
        .app{
            max-width:480px;margin:0 auto;min-height:100vh;background:var(--bg);
            position:relative;padding-bottom:82px;
        }
        .app.no-nav{padding-bottom:0}
        .page{padding:14px 16px 20px}
        .page.has-sticky{padding-bottom:96px}
        body.pwa-open .page{padding-bottom:104px}
        body.pwa-open .page.has-sticky{padding-bottom:170px}

        /* pilihan besar ala ATM */
        .ask{font-size:19px;font-weight:800;letter-spacing:-.4px;margin:6px 2px 4px}
        .asksub{font-size:12.5px;color:var(--muted);margin:0 2px 16px;line-height:1.5}
        .big{display:flex;align-items:center;gap:12px;width:100%;background:#fff;border:1.5px solid var(--line);
            border-radius:15px;padding:13px 14px;margin-bottom:9px;font-family:inherit;cursor:pointer;
            text-align:left;text-decoration:none;color:var(--ink)}
        .big .ic{width:44px;height:44px;border-radius:13px;flex:0 0 44px;background:var(--cyan-soft);
            color:var(--cyan-dark);display:flex;align-items:center;justify-content:center;font-size:21px}
        .big .t{display:block;font-size:16px;font-weight:800;letter-spacing:-.2px}
        .big .s{display:block;font-size:12px;color:var(--muted);margin-top:3px;line-height:1.4}
        .big .ch{margin-left:auto;color:#cbd5e1;font-size:16px}
        .big.primary{background:linear-gradient(145deg,#0891b2,#0e7490);border:0;
            box-shadow:0 12px 24px rgba(8,145,178,.3)}
        .big.primary .t{color:#fff}
        .big.primary .s{color:#bae6fd}
        .big.primary .ic{background:rgba(255,255,255,.18);color:#fff}
        .big.primary .ch{color:rgba(255,255,255,.7)}
        .big:active{transform:scale(.99)}

        /* top bar */
        .topbar{display:flex;align-items:center;gap:10px;padding:10px 16px}
        .topbar .back{width:44px;height:44px;border-radius:14px;display:flex;align-items:center;
            justify-content:center;background:#fff;border:1px solid var(--line);color:var(--ink);font-size:16px;flex:0 0 44px}
        .topbar h1{font-size:17px;font-weight:800;margin:0;letter-spacing:-.2px}
        .topbar .sub{font-size:12px;color:var(--muted);margin-top:2px}

        /* generic */
        .card{background:#fff;border:1px solid var(--line);border-radius:var(--radius);
            box-shadow:0 1px 2px rgba(15,23,42,.04)}
        .field{margin-bottom:14px}
        .field>label{display:block;font-size:12.5px;font-weight:700;color:#334155;margin-bottom:7px}
        .input,textarea.input,select.input{
            width:100%;background:#fff;border:1px solid var(--line);border-radius:13px;
            padding:13px 14px;font-size:15px;color:var(--ink);font-family:inherit;outline:none;
        }
        .input:focus,textarea.input:focus,select.input:focus{border-color:var(--cyan);
            box-shadow:0 0 0 3px rgba(8,145,178,.12)}
        .input::placeholder{color:#94a3b8}
        .btn{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;min-height:44px;
            border:0;border-radius:13px;padding:11px 14px;font-size:14px;font-weight:700;
            cursor:pointer;font-family:inherit}
        .btn-primary{background:var(--cyan);color:#fff;box-shadow:0 5px 12px rgba(14,116,144,.2)}
        .btn-primary:active{background:var(--cyan-dark)}
        .btn-ghost{background:#fff;color:var(--cyan);border:1.5px solid var(--cyan)}
        .btn-soft{background:var(--cyan-soft);color:var(--cyan-dark)}
        .btn-plain{background:transparent;color:var(--cyan-dark);box-shadow:none}
        .btn:disabled{opacity:.6}
        .muted{color:var(--muted)}
        .tiny{font-size:12px}
        .badge-soft{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:800;
            border-radius:999px;padding:4px 9px;letter-spacing:.2px;text-transform:uppercase}
        .b-ok{background:#dcfce7;color:#15803d}
        .b-draft{background:#fef3c7;color:var(--warn)}
        .b-info{background:var(--cyan-soft);color:#0369a1}
        .btn-danger-soft{background:#fef2f2;color:#b91c1c;border:1.5px solid #fecaca}

        /* shared bits */
        .pills{display:flex;gap:8px;margin-top:13px;flex-wrap:wrap}
        .pillx{border-radius:999px;padding:5px 10px;font-size:11.5px;font-weight:800;background:#f1f5f9;color:#475569}
        .pillx.ok{background:#dcfce7;color:#15803d}
        .pillx.warn{background:#fef3c7;color:#b45309}
        .pillx.bad{background:#fee2e2;color:#b91c1c}
        .pillx.info{background:#e0f2fe;color:#0369a1}
        .chip-row{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}
        .chip{display:inline-flex;align-items:center;gap:4px;font-size:12px;color:#475569;
            background:#f1f5f9;border-radius:999px;padding:4px 9px}
        .section-head{display:flex;align-items:center;justify-content:space-between;margin:16px 2px 8px}
        .section-head .t{font-size:13px;font-weight:800;color:#334155}
        .section-head .n{font-size:12px;color:var(--muted)}
        .section-head .n a{display:inline-flex;align-items:center;min-height:44px;padding:0 2px;font-weight:700}

        /* bottom nav */
        .bottomnav{position:fixed;left:50%;transform:translateX(-50%);bottom:0;width:100%;
            max-width:480px;height:72px;background:rgba(255,255,255,.97);
            border-top:1px solid var(--line);display:flex;z-index:40;
            padding-bottom:env(safe-area-inset-bottom)}
        .bottomnav .item{flex:1;display:flex;flex-direction:column;align-items:center;
            justify-content:center;gap:3px;font-size:11px;font-weight:700;color:#64748b;
            background:none;border:0;font-family:inherit;cursor:pointer}
        .bottomnav .item i{font-size:20px}
        .bottomnav .item.on{color:var(--cyan)}

        /* fab */
        .fab{position:fixed;bottom:88px;left:50%;margin-left:calc(240px - 78px);width:58px;height:58px;
            border-radius:20px;background:linear-gradient(145deg,#0891b2,#0e7490);color:#fff;
            display:flex;align-items:center;justify-content:center;font-size:24px;
            box-shadow:0 14px 28px rgba(8,145,178,.45);z-index:41;border:0}
        @media(max-width:480px){.fab{left:auto;right:18px;margin-left:0}}

        /* list */
        .list-item{display:flex;flex-direction:row;gap:12px;padding:12px;margin-bottom:10px;align-items:center}
        .thumb{width:54px;height:54px;border-radius:13px;flex:0 0 54px;overflow:hidden;position:relative;
            background:linear-gradient(145deg,#0e7490,#155e75);display:flex;align-items:center;
            justify-content:center;color:#fff;font-size:20px}
        .thumb .ph{position:absolute;inset:0;display:flex;align-items:center;justify-content:center}
        .thumb img{width:100%;height:100%;object-fit:cover;position:relative;z-index:1}
        .li-body{flex:1;min-width:0}
        .li-top{display:flex;align-items:flex-start;gap:8px}
        .li-title{font-size:14px;font-weight:800;line-height:1.3;overflow-wrap:anywhere;flex:1;min-width:0}
        .li-top .badge-soft{flex:0 0 auto;font-size:10px;padding:3px 7px;letter-spacing:.2px;margin-top:1px}
        .li-meta{font-size:12px;color:var(--muted);margin-top:4px;display:flex;gap:5px;align-items:center;flex-wrap:wrap}
        .li-meta .dot{width:3px;height:3px;border-radius:50%;background:#cbd5e1}
        .chev{width:30px;height:30px;border-radius:50%;border:1px solid var(--line);background:#fff;
            display:flex;align-items:center;justify-content:center;color:var(--cyan);flex:0 0 30px}

        /* search + segmented */
        .search{display:flex;align-items:center;gap:9px;background:#fff;border:1px solid var(--line);
            border-radius:14px;padding:12px 14px;font-size:14px;margin-bottom:12px}
        .search i{color:var(--muted)}
        .search input{border:0;outline:none;flex:1;min-width:0;min-height:26px;font-size:16px;font-family:inherit;background:transparent}
        .search:focus-within{border-color:var(--cyan);box-shadow:0 0 0 3px rgba(14,116,144,.15)}
        .search .clear{display:flex;align-items:center;justify-content:center;min-width:44px;min-height:44px;margin:-8px -8px -8px 0;color:var(--muted);font-size:18px}
        .seg{display:flex;gap:4px;background:#e2e8f0;padding:4px;border-radius:12px;margin-bottom:12px}
        .seg a,.seg button{flex:1;display:flex;align-items:center;justify-content:center;min-height:44px;border:0;background:transparent;padding:8px;border-radius:9px;
            font-size:12.5px;font-weight:700;color:#526276;font-family:inherit;text-align:center;cursor:pointer}
        .seg .on{background:#fff;color:var(--cyan);box-shadow:0 1px 3px rgba(15,23,42,.12)}

        /* alert */
        .alert-soft{border-radius:13px;padding:12px 14px;font-size:12.5px;line-height:1.55;margin-bottom:14px}
        .alert-err{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c}
        .alert-ok{background:#ecfdf5;border:1px solid #bbf7d0;color:#166534}
        .alert-info{background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8}

        /* photos */
        .photo-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
        .photo-slot{aspect-ratio:1;border-radius:13px;overflow:hidden;position:relative;
            background:#f1f5f9;border:1px solid var(--line);display:flex;align-items:center;
            justify-content:center;color:#94a3b8}
        .photo-slot .ph{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:22px}
        .photo-slot img{width:100%;height:100%;object-fit:cover;position:relative;z-index:1}
        .photo-del{position:absolute;top:0;right:0;z-index:2;width:44px;height:44px;border-radius:0 0 0 13px;
            background:rgba(0,0,0,.65);color:#fff;display:flex;align-items:center;justify-content:center;
            font-size:14px;border:0;cursor:pointer}
        .photo-add{aspect-ratio:1;border-radius:13px;border:1.5px dashed #94a3b8;background:#f8fafc;
            display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;
            color:#64748b;font-size:11.5px;font-weight:700;cursor:pointer}
        .photo-add i{font-size:22px;color:var(--cyan)}

        .gps{display:flex;align-items:center;gap:10px;padding:12px 14px;background:#ecfdf5;
            border:1px solid #bbf7d0;border-radius:13px}
        .gps.pending{background:#f8fafc;border-color:var(--line)}
        .gps i.ic{font-size:18px;color:var(--ok)}
        .gps .t{font-size:12px;font-weight:800;color:#166534}
        .gps .s{font-size:11.5px;color:#4d7c5f;margin-top:2px}
        .gps.pending .t{color:var(--muted)}
        .gps.pending .s{color:#94a3b8}
        .gps.pending i.ic{color:#94a3b8}

        .sticky-save{position:fixed;left:50%;transform:translateX(-50%);bottom:0;width:100%;
            max-width:480px;padding:12px 16px calc(16px + env(safe-area-inset-bottom));
            background:linear-gradient(to top,#fff 72%,rgba(255,255,255,0));z-index:39}
        .app.no-nav .sticky-save{bottom:0}

        .divider{height:1px;background:var(--line);margin:14px 0}
        .pagination-wrap{margin-top:8px}
        .vl-pager{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:14px}
        .vl-pager .pg-btn{display:inline-flex;align-items:center;gap:4px;min-height:44px;padding:0 14px;
            border:1px solid var(--line);border-radius:12px;background:#fff;color:var(--cyan-dark);
            font-size:12.5px;font-weight:800;text-decoration:none}
        .vl-pager .pg-btn.off{color:#cbd5e1;background:#f8fafc}
        .vl-pager .pg-info{font-size:12px;font-weight:700;color:var(--muted);text-align:center;flex:1}

        /* bottom sheet konfirmasi global */
        .vl-dim{position:fixed;inset:0;background:rgba(15,23,42,.45);z-index:128;display:none}
        .vl-dim.show{display:block}
        .vl-confirm{position:fixed;left:50%;transform:translateX(-50%) translateY(100%);bottom:0;width:100%;
            max-width:480px;background:#fff;border-radius:22px 22px 0 0;box-shadow:0 -12px 30px rgba(15,23,42,.18);
            padding:8px 16px calc(16px + env(safe-area-inset-bottom));z-index:129;visibility:hidden;
            transition:transform .22s ease,visibility .22s}
        .vl-confirm.show{transform:translateX(-50%) translateY(0);visibility:visible}
        .vl-grab{width:44px;height:5px;border-radius:99px;background:#cbd5e1;margin:4px auto 14px}
        .vl-confirm h3{font-size:16px;font-weight:800;margin:0 0 6px}
        .vl-confirm p{font-size:13px;color:var(--muted);line-height:1.55;margin:0 0 16px;white-space:pre-line}
        .vl-confirm .acts{display:grid;grid-template-columns:1fr 1fr;gap:10px}
        .vl-confirm .acts.single{grid-template-columns:1fr}
        .vl-confirm .btn-danger{background:#dc2626;color:#fff}

        .loading{text-align:center;padding:26px;color:var(--muted);font-size:13px}
        .empty{text-align:center;padding:32px 20px;color:var(--muted)}
        .empty i{font-size:38px;color:#cbd5e1;display:block;margin-bottom:10px}

        /* Overlay saat menyimpan: cegah user menekan kembali sebelum selesai */
        .saving-overlay{position:fixed;inset:0;z-index:100;display:none;align-items:center;
            justify-content:center;background:rgba(15,23,42,.55);padding:24px}
        .saving-overlay.show{display:flex}
        .saving-box{background:#fff;border-radius:18px;padding:24px 22px;width:100%;max-width:320px;
            text-align:center;box-shadow:0 18px 40px rgba(15,23,42,.25)}
        .saving-box .spin{width:46px;height:46px;margin:0 auto 14px;display:block}
        .saving-box .spin circle{fill:none;stroke:var(--cyan);stroke-width:5;stroke-linecap:round;
            stroke-dasharray:90 150;animation:vlspin 1s linear infinite;transform-origin:50% 50%}
        .saving-box .t{font-size:14px;font-weight:800;color:var(--ink)}
        .saving-box .s{font-size:11.5px;color:var(--muted);margin-top:5px;line-height:1.5}
        @keyframes vlspin{to{transform:rotate(360deg)}}

        /* PWA install banner: hanya di halaman ber-nav, diletakkan di atas bottom nav */
        .pwa-banner{position:fixed;left:50%;transform:translateX(-50%);
            bottom:calc(72px + env(safe-area-inset-bottom));width:100%;
            max-width:480px;padding:8px 14px 10px;
            z-index:60;display:none}
        .pwa-banner.show{display:block;animation:vlslide .28s ease}
        .pwa-inner{display:flex;align-items:center;gap:11px;background:#fff;border:1px solid var(--line);
            border-radius:16px;padding:11px 12px;box-shadow:0 10px 26px rgba(15,23,42,.16)}
        .pwa-inner img{width:40px;height:40px;border-radius:11px;flex:0 0 40px}
        .pwa-txt{flex:1;min-width:0}
        .pwa-txt .t{font-size:13px;font-weight:800;color:var(--ink);line-height:1.25}
        .pwa-txt .s{font-size:11.5px;color:var(--muted);margin-top:2px;line-height:1.35}
        .pwa-btn{border:0;border-radius:11px;background:var(--cyan);color:#fff;font-size:12px;
            font-weight:800;padding:9px 13px;font-family:inherit;cursor:pointer;white-space:nowrap}
        .pwa-btn:active{background:var(--cyan-dark)}
        .pwa-close{border:0;background:transparent;color:#94a3b8;font-size:16px;padding:4px;
            cursor:pointer;line-height:1;flex:0 0 auto}
        @keyframes vlslide{from{opacity:0;transform:translate(-50%,14px)}to{opacity:1;transform:translate(-50%,0)}}
        a:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible{outline:3px solid #0284c7;outline-offset:2px}
        .pwa-btn,.pwa-close,.vl-pager .pg-btn{min-height:44px}
        .pwa-close{min-width:44px}
        @media (prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important;scroll-behavior:auto!important}}
    </style>
    @stack('head')
</head>
<body>
@php
    $hideNav = !session()->has('username') || View::hasSection('hide-nav');
@endphp
<div class="app {{ $hideNav ? 'no-nav' : '' }}">
    @yield('content')
</div>

<div class="saving-overlay" id="savingOverlay" aria-hidden="true">
    <div class="saving-box" role="status" aria-live="polite">
        <svg class="spin" viewBox="0 0 50 50" aria-hidden="true">
            <circle cx="25" cy="25" r="20"></circle>
        </svg>
        <div class="t">Menyimpan kunjungan…</div>
        <div class="s">Mohon tunggu, jangan menekan tombol kembali sampai proses selesai.</div>
    </div>
</div>

@if(!$hideNav)
<nav class="bottomnav" aria-label="Navigasi utama">
    <a class="item {{ request()->routeIs('home') ? 'on' : '' }}" href="{{ route('home') }}" {{ request()->routeIs('home') ? 'aria-current=page' : '' }}>
        <i class="bi bi-house-door{{ request()->routeIs('home') ? '-fill' : '' }}"></i>Beranda
    </a>
    @if(!\App\Support\AccountType::isApm())
    <a class="item {{ request()->routeIs('visit.*') ? 'on' : '' }}" href="{{ route('visit.index') }}" {{ request()->routeIs('visit.*') ? 'aria-current=page' : '' }}>
        <i class="bi bi-geo-alt{{ request()->routeIs('visit.*') ? '-fill' : '' }}"></i>Kunjungan
    </a>
    <a class="item {{ request()->routeIs('plan.*') ? 'on' : '' }}" href="{{ route('plan.index') }}"
       {{ request()->routeIs('plan.*') ? 'aria-current=page' : '' }}>
        <i class="bi bi-signpost-split-fill"></i>Rute
    </a>
    @endif
</nav>
<form id="logoutForm" method="POST" action="{{ route('logout') }}" style="display:none">@csrf</form>
@endif

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

{{-- Bottom sheet konfirmasi non-blocking (pengganti confirm()) --}}
<div class="vl-dim" id="vlConfirmDim"></div>
<div class="vl-confirm" id="vlConfirmSheet" role="dialog" aria-modal="true" aria-labelledby="vlConfirmTitle" aria-hidden="true">
    <div class="vl-grab"></div>
    <h3 id="vlConfirmTitle" tabindex="-1">Konfirmasi</h3>
    <p id="vlConfirmMsg"></p>
    <div class="acts" id="vlConfirmActs">
        <button class="btn btn-ghost" type="button" id="vlConfirmNo">Batal</button>
        <button class="btn btn-primary" type="button" id="vlConfirmYes">Ya</button>
    </div>
</div>

{{-- Banner ajakan install PWA --}}
<div class="pwa-banner" id="pwaBanner" role="dialog" aria-label="Pasang aplikasi">
    <div class="pwa-inner">
        <img src="{{ asset('icons/icon-192.png') }}" alt="Mobile Visit">
        <div class="pwa-txt">
            <div class="t" id="pwaTitle">Pasang Mobile Visit</div>
            <div class="s" id="pwaSub">Buka lebih cepat langsung dari layar utama HP Anda.</div>
        </div>
        <button class="pwa-btn" type="button" id="pwaInstall">Pasang</button>
        <button class="pwa-close" type="button" id="pwaClose" aria-label="Tutup">&times;</button>
    </div>
</div>

<script>
(function () {
    var KEY_DISMISS = 'vl_pwa_dismiss_at';
    var KEY_SEEN = 'vl_pwa_seen_at';
    var KEY_INSTALLED = 'vl_pwa_installed';
    var COOLDOWN = 3 * 24 * 60 * 60 * 1000; // tampil lagi setelah 3 hari
    var SEEN_COOLDOWN = 24 * 60 * 60 * 1000; // jangan tampil tiap pindah halaman
    var deferredPrompt = null;
    var banner = document.getElementById('pwaBanner');
    var btnInstall = document.getElementById('pwaInstall');
    var btnClose = document.getElementById('pwaClose');
    var title = document.getElementById('pwaTitle');
    var sub = document.getElementById('pwaSub');

    function isStandalone() {
        return window.matchMedia('(display-mode: standalone)').matches
            || window.navigator.standalone === true;
    }

    function isIOS() {
        return /iphone|ipad|ipod/i.test(window.navigator.userAgent);
    }

    function isTaskScreen() {
        return !!document.querySelector('.app.no-nav');
    }

    function dismissedRecently() {
        var at = parseInt(localStorage.getItem(KEY_DISMISS) || '0', 10);
        return at > 0 && (Date.now() - at) < COOLDOWN;
    }

    function seenRecently() {
        var at = parseInt(localStorage.getItem(KEY_SEEN) || '0', 10);
        return at > 0 && (Date.now() - at) < SEEN_COOLDOWN;
    }

    function shouldShow() {
        return !!banner && !isTaskScreen() && !isStandalone()
            && localStorage.getItem(KEY_INSTALLED) !== '1'
            && !dismissedRecently() && !seenRecently();
    }

    function showBanner() {
        if (!shouldShow()) {
            return;
        }
        localStorage.setItem(KEY_SEEN, String(Date.now()));
        banner.classList.add('show');
        document.body.classList.add('pwa-open');
    }

    function hideBanner() {
        if (banner) {
            banner.classList.remove('show');
        }
        document.body.classList.remove('pwa-open');
    }

    // Daftarkan service worker
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {});
        });
    }

    // Chrome/Edge/Android: prompt install tersedia
    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferredPrompt = e;
        if (shouldShow()) {
            showBanner();
        }
    });

    // iOS tidak punya beforeinstallprompt -> tampilkan petunjuk manual
    if (isIOS() && shouldShow()) {
        title.textContent = 'Pasang Mobile Visit';
        sub.textContent = 'Ketuk tombol Bagikan lalu pilih "Tambah ke Layar Utama".';
        btnInstall.textContent = 'Cara';
        window.addEventListener('load', function () {
            setTimeout(showBanner, 1500);
        });
    }

    // Fallback: kalau browser tidak mengirim beforeinstallprompt (mis. Chrome desktop
    // yang menganggap aplikasi sudah "terpasang", atau prompt sudah dipakai),
    // tetap beri tahu user bahwa aplikasi bisa di-install.
    if (!isIOS() && shouldShow()) {
        window.addEventListener('load', function () {
            setTimeout(function () {
                if (!deferredPrompt) {
                    showBanner();
                }
            }, 2500);
        });
    }

    // Tombol install: pakai prompt bawaan kalau ada, kalau tidak tampilkan panduan
    if (btnInstall) {
        btnInstall.addEventListener('click', function () {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                deferredPrompt.userChoice.then(function (choice) {
                    if (choice && choice.outcome === 'accepted') {
                        localStorage.setItem(KEY_INSTALLED, '1');
                    }
                    deferredPrompt = null;
                    hideBanner();
                }).catch(function () {
                    hideBanner();
                });
                return;
            }

            showGuide();
        });
    }

    function showGuide() {
        var isSafari = /^((?!chrome|android|crios|fxios).)*safari/i.test(window.navigator.userAgent);
        var msg;

        if (isIOS()) {
            msg = 'Cara pasang di iPhone/iPad:\n\n1. Buka aplikasi ini di Safari\n2. Ketuk ikon Bagikan (kotak dengan panah ke atas)\n3. Pilih "Tambah ke Layar Utama"\n4. Ketuk "Tambah"';
        } else if (isSafari) {
            msg = 'Cara pasang di Safari:\n\n1. Buka menu File\n2. Pilih "Add to Dock"';
        } else {
            msg = 'Cara pasang di Chrome/Edge:\n\n1. Klik ikon pasang di kanan address bar (ikon monitor dengan panah), atau\n2. Buka menu browser (titik tiga) lalu pilih "Install Mobile Visit" / "Install app"\n\nCatatan: kalau opsi pasang tidak muncul, pastikan situs dibuka lewat HTTPS dan belum pernah di-uninstall permanen.';
        }

        if (typeof window.vlConfirm === 'function') {
            window.vlConfirm('Cara pasang', msg, { okLabel: 'Mengerti', cancelLabel: null });
        } else {
            alert(msg);
        }
    }

    if (btnClose) {
        btnClose.addEventListener('click', function () {
            localStorage.setItem(KEY_DISMISS, String(Date.now()));
            hideBanner();
        });
    }

    window.addEventListener('appinstalled', function () {
        localStorage.setItem(KEY_INSTALLED, '1');
        hideBanner();
    });
})();

// Bottom sheet konfirmasi non-blocking; mengembalikan Promise<boolean>.
window.vlConfirm = function (title, message, opts) {
    opts = opts || {};
    var sheet = document.getElementById('vlConfirmSheet');
    var dim = document.getElementById('vlConfirmDim');
    var titleEl = document.getElementById('vlConfirmTitle');
    var msgEl = document.getElementById('vlConfirmMsg');
    var acts = document.getElementById('vlConfirmActs');
    var yes = document.getElementById('vlConfirmYes');
    var no = document.getElementById('vlConfirmNo');
    if (!sheet || !dim) return Promise.resolve(window.confirm((title || '') + '\n\n' + (message || '')));

    return new Promise(function (resolve) {
        var lastFocus = document.activeElement;
        var single = opts.cancelLabel === null;

        titleEl.textContent = title || 'Konfirmasi';
        msgEl.textContent = message || '';
        yes.textContent = opts.okLabel || 'Ya';
        yes.className = 'btn ' + (opts.danger ? 'btn-danger' : 'btn-primary');
        no.textContent = opts.cancelLabel || 'Batal';
        no.style.display = single ? 'none' : '';
        acts.classList.toggle('single', single);

        function close(result) {
            sheet.classList.remove('show');
            dim.classList.remove('show');
            sheet.setAttribute('aria-hidden', 'true');
            yes.removeEventListener('click', onYes);
            no.removeEventListener('click', onNo);
            dim.removeEventListener('click', onNo);
            document.removeEventListener('keydown', onKey);
            if (lastFocus && lastFocus.focus) lastFocus.focus();
            resolve(result);
        }
        function onYes() { close(true); }
        function onNo() { close(false); }
        function onKey(e) {
            if (e.key === 'Escape') close(false);
            if (e.key !== 'Tab') return;
            var controls = sheet.querySelectorAll('button:not([disabled])');
            if (!controls.length) return;
            var visible = Array.prototype.filter.call(controls, function (c) { return c.style.display !== 'none'; });
            if (!visible.length) return;
            var first = visible[0];
            var last = visible[visible.length - 1];
            if (e.shiftKey && (document.activeElement === first || document.activeElement === titleEl)) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }

        yes.addEventListener('click', onYes);
        no.addEventListener('click', onNo);
        dim.addEventListener('click', onNo);
        document.addEventListener('keydown', onKey);

        sheet.classList.add('show');
        dim.classList.add('show');
        sheet.setAttribute('aria-hidden', 'false');
        (single ? yes : no).focus();
    });
};
</script>

@stack('scripts')
</body>
</html>
