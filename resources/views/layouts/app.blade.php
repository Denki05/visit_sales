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
            --cyan:#0891b2; --cyan-dark:#0e7490; --cyan-soft:#e0f2fe;
            --ink:#0f172a; --muted:#64748b; --line:#e2e8f0;
            --bg:#f1f5f9; --ok:#16a34a; --warn:#b45309;
            --radius:16px;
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
        .big{display:flex;align-items:center;gap:14px;width:100%;background:#fff;border:1.5px solid var(--line);
            border-radius:18px;padding:18px 16px;margin-bottom:12px;font-family:inherit;cursor:pointer;
            text-align:left;text-decoration:none;color:var(--ink)}
        .big .ic{width:50px;height:50px;border-radius:16px;flex:0 0 50px;background:var(--cyan-soft);
            color:var(--cyan-dark);display:flex;align-items:center;justify-content:center;font-size:23px}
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
        .topbar{display:flex;align-items:center;gap:10px;padding:14px 16px 10px}
        .topbar .back{width:38px;height:38px;border-radius:50%;display:flex;align-items:center;
            justify-content:center;background:#fff;border:1px solid var(--line);color:var(--ink);font-size:16px;flex:0 0 38px}
        .topbar h1{font-size:17px;font-weight:800;margin:0;letter-spacing:-.2px}
        .topbar .sub{font-size:11.5px;color:var(--muted);margin-top:2px}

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
        .btn{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;
            border:0;border-radius:14px;padding:15px;font-size:15px;font-weight:700;
            cursor:pointer;font-family:inherit}
        .btn-primary{background:var(--cyan);color:#fff;box-shadow:0 8px 18px rgba(8,145,178,.28)}
        .btn-primary:active{background:var(--cyan-dark)}
        .btn-ghost{background:#fff;color:var(--cyan);border:1.5px solid var(--cyan)}
        .btn-soft{background:var(--cyan-soft);color:var(--cyan-dark)}
        .btn:disabled{opacity:.6}
        .muted{color:var(--muted)}
        .tiny{font-size:11.5px}
        .badge-soft{display:inline-flex;align-items:center;gap:4px;font-size:10px;font-weight:800;
            border-radius:999px;padding:4px 9px;letter-spacing:.2px;text-transform:uppercase}
        .b-ok{background:#dcfce7;color:#15803d}
        .b-draft{background:#fef3c7;color:var(--warn)}
        .b-info{background:var(--cyan-soft);color:#0369a1}

        /* bottom nav */
        .bottomnav{position:fixed;left:50%;transform:translateX(-50%);bottom:0;width:100%;
            max-width:480px;height:72px;background:rgba(255,255,255,.97);
            border-top:1px solid var(--line);display:flex;z-index:40;
            padding-bottom:env(safe-area-inset-bottom)}
        .bottomnav .item{flex:1;display:flex;flex-direction:column;align-items:center;
            justify-content:center;gap:3px;font-size:10px;font-weight:700;color:#94a3b8;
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
        .list-item{display:flex;gap:12px;padding:12px;margin-bottom:10px;align-items:center}
        .thumb{width:54px;height:54px;border-radius:13px;flex:0 0 54px;overflow:hidden;position:relative;
            background:linear-gradient(145deg,#0e7490,#155e75);display:flex;align-items:center;
            justify-content:center;color:#fff;font-size:20px}
        .thumb .ph{position:absolute;inset:0;display:flex;align-items:center;justify-content:center}
        .thumb img{width:100%;height:100%;object-fit:cover;position:relative;z-index:1}
        .li-body{flex:1;min-width:0}
        .li-title{font-size:14px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .li-meta{font-size:11.5px;color:var(--muted);margin-top:3px;display:flex;gap:5px;align-items:center;flex-wrap:wrap}
        .chev{width:30px;height:30px;border-radius:50%;border:1px solid var(--line);background:#fff;
            display:flex;align-items:center;justify-content:center;color:var(--cyan);flex:0 0 30px}

        /* search + segmented */
        .search{display:flex;align-items:center;gap:9px;background:#fff;border:1px solid var(--line);
            border-radius:14px;padding:12px 14px;font-size:14px;margin-bottom:12px}
        .search i{color:var(--muted)}
        .search input{border:0;outline:none;flex:1;font-size:15px;font-family:inherit;background:transparent}
        .seg{display:flex;gap:4px;background:#e2e8f0;padding:4px;border-radius:12px;margin-bottom:14px}
        .seg a,.seg button{flex:1;border:0;background:transparent;padding:10px;border-radius:9px;
            font-size:12.5px;font-weight:700;color:#64748b;font-family:inherit;text-align:center;cursor:pointer}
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
        .photo-del{position:absolute;top:5px;right:5px;width:24px;height:24px;border-radius:50%;
            background:rgba(0,0,0,.6);color:#fff;display:flex;align-items:center;justify-content:center;
            font-size:11px;border:0;cursor:pointer}
        .photo-add{aspect-ratio:1;border-radius:13px;border:1.5px dashed #94a3b8;background:#f8fafc;
            display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;
            color:#64748b;font-size:10.5px;font-weight:700;cursor:pointer}
        .photo-add i{font-size:22px;color:var(--cyan)}

        .gps{display:flex;align-items:center;gap:10px;padding:12px 14px;background:#ecfdf5;
            border:1px solid #bbf7d0;border-radius:13px}
        .gps.pending{background:#f8fafc;border-color:var(--line)}
        .gps i.ic{font-size:18px;color:var(--ok)}
        .gps .t{font-size:12px;font-weight:800;color:#166534}
        .gps .s{font-size:10.5px;color:#4d7c5f;margin-top:2px}
        .gps.pending .t{color:var(--muted)}
        .gps.pending .s{color:#94a3b8}
        .gps.pending i.ic{color:#94a3b8}

        .sticky-save{position:fixed;left:50%;transform:translateX(-50%);bottom:0;width:100%;
            max-width:480px;padding:12px 16px calc(16px + env(safe-area-inset-bottom));
            background:linear-gradient(to top,#fff 72%,rgba(255,255,255,0));z-index:39}
        .app.no-nav .sticky-save{bottom:0}

        .divider{height:1px;background:var(--line);margin:14px 0}
        .pagination-wrap{margin-top:8px}
        .pagination-wrap .pagination{display:flex;gap:6px;justify-content:center;flex-wrap:wrap}
        .pagination-wrap .page-link{border:1px solid var(--line);border-radius:9px;color:var(--cyan);
            font-size:12px;padding:7px 11px;background:#fff}
        .pagination-wrap .active .page-link{background:var(--cyan);color:#fff;border-color:var(--cyan)}
        .pagination-wrap .disabled .page-link{color:#cbd5e1}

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

        /* PWA install banner */
        .pwa-banner{position:fixed;left:50%;transform:translateX(-50%);bottom:0;width:100%;
            max-width:480px;padding:10px 14px calc(12px + env(safe-area-inset-bottom));
            z-index:60;display:none}
        .pwa-banner.show{display:block;animation:vlslide .28s ease}
        .pwa-inner{display:flex;align-items:center;gap:11px;background:#fff;border:1px solid var(--line);
            border-radius:16px;padding:11px 12px;box-shadow:0 10px 26px rgba(15,23,42,.16)}
        .pwa-inner img{width:40px;height:40px;border-radius:11px;flex:0 0 40px}
        .pwa-txt{flex:1;min-width:0}
        .pwa-txt .t{font-size:13px;font-weight:800;color:var(--ink);line-height:1.25}
        .pwa-txt .s{font-size:10.5px;color:var(--muted);margin-top:2px;line-height:1.35}
        .pwa-btn{border:0;border-radius:11px;background:var(--cyan);color:#fff;font-size:12px;
            font-weight:800;padding:9px 13px;font-family:inherit;cursor:pointer;white-space:nowrap}
        .pwa-btn:active{background:var(--cyan-dark)}
        .pwa-close{border:0;background:transparent;color:#94a3b8;font-size:16px;padding:4px;
            cursor:pointer;line-height:1;flex:0 0 auto}
        @keyframes vlslide{from{opacity:0;transform:translate(-50%,14px)}to{opacity:1;transform:translate(-50%,0)}}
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
        <div class="t">Menyimpan visit…</div>
        <div class="s">Mohon tunggu, jangan menekan tombol kembali sampai proses selesai.</div>
    </div>
</div>

@if(!$hideNav)
<nav class="bottomnav">
    <a class="item {{ request()->routeIs('home') ? 'on' : '' }}" href="{{ route('home') }}">
        <i class="bi bi-house-door{{ request()->routeIs('home') ? '-fill' : '' }}"></i>Beranda
    </a>
    @if(!\App\Support\AccountType::isApm())
    <a class="item {{ request()->routeIs('visit.*') ? 'on' : '' }}" href="{{ route('visit.index') }}">
        <i class="bi bi-geo-alt{{ request()->routeIs('visit.*') ? '-fill' : '' }}"></i>Visit
    </a>
    <a class="item {{ request()->routeIs('place.*') ? 'on' : '' }}" href="{{ route('place.index') }}">
        <i class="bi bi-gear{{ request()->routeIs('place.*') ? '-fill' : '' }}"></i>Pengaturan
    </a>
    @endif
</nav>
<form id="logoutForm" method="POST" action="{{ route('logout') }}" style="display:none">@csrf</form>
@endif

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

{{-- Banner ajakan install PWA --}}
<div class="pwa-banner" id="pwaBanner" role="dialog" aria-label="Install aplikasi">
    <div class="pwa-inner">
        <img src="/icons/icon-192.png" alt="Mobile Visit">
        <div class="pwa-txt">
            <div class="t" id="pwaTitle">Install Mobile Visit</div>
            <div class="s" id="pwaSub">Akses lebih cepat dari layar utama HP Anda.</div>
        </div>
        <button class="pwa-btn" type="button" id="pwaInstall">Install</button>
        <button class="pwa-close" type="button" id="pwaClose" aria-label="Tutup">&times;</button>
    </div>
</div>

<script>
(function () {
    var KEY_DISMISS = 'vl_pwa_dismiss_at';
    var KEY_INSTALLED = 'vl_pwa_installed';
    var COOLDOWN = 3 * 24 * 60 * 60 * 1000; // tampil lagi setelah 3 hari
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

    function dismissedRecently() {
        var at = parseInt(localStorage.getItem(KEY_DISMISS) || '0', 10);
        return at > 0 && (Date.now() - at) < COOLDOWN;
    }

    function showBanner() {
        if (!banner || isStandalone() || localStorage.getItem(KEY_INSTALLED) === '1') {
            return;
        }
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
        if (!dismissedRecently()) {
            showBanner();
        }
    });

    // iOS tidak punya beforeinstallprompt -> tampilkan petunjuk manual
    if (isIOS() && !isStandalone() && !dismissedRecently()) {
        title.textContent = 'Install Mobile Visit';
        sub.textContent = 'Ketuk tombol Bagikan lalu pilih "Tambah ke Layar Utama".';
        btnInstall.textContent = 'Cara';
        window.addEventListener('load', function () {
            setTimeout(showBanner, 1500);
        });
    }

    // Fallback: kalau browser tidak mengirim beforeinstallprompt (mis. Chrome desktop
    // yang menganggap aplikasi sudah "terpasang", atau prompt sudah dipakai),
    // tetap beri tahu user bahwa aplikasi bisa di-install.
    if (!isIOS() && !isStandalone() && !dismissedRecently()) {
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

        if (isIOS()) {
            alert('Cara install di iPhone/iPad:\n\n1. Buka aplikasi ini di Safari\n2. Ketuk ikon Bagikan (kotak dengan panah ke atas)\n3. Pilih "Tambah ke Layar Utama"\n4. Ketuk "Tambah"');
        } else if (isSafari) {
            alert('Cara install di Safari:\n\n1. Buka menu File\n2. Pilih "Add to Dock"');
        } else {
            alert('Cara install di Chrome/Edge:\n\n1. Klik ikon install di kanan address bar (ikon monitor dengan panah), atau\n2. Buka menu browser (titik tiga) lalu pilih "Install Mobile Visit" / "Install app"\n\nCatatan: kalau opsi install tidak muncul, pastikan situs dibuka lewat HTTPS dan belum pernah di-uninstall permanen.');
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
</script>

@stack('scripts')
</body>
</html>
