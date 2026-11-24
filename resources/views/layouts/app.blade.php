<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Visit Light')</title>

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
    <a class="item {{ request()->routeIs('visit.*') ? 'on' : '' }}" href="{{ route('visit.index') }}">
        <i class="bi bi-geo-alt{{ request()->routeIs('visit.*') ? '-fill' : '' }}"></i>Visit
    </a>
    <button class="item" type="button" onclick="document.getElementById('logoutForm').submit()">
        <i class="bi bi-box-arrow-right"></i>Keluar
    </button>
</nav>
<form id="logoutForm" method="POST" action="{{ route('logout') }}" style="display:none">@csrf</form>
@endif

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
