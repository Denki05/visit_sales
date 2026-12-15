{{-- Layar selesai bersama: popup bottom sheet untuk form existing dan calon prospek --}}
<div class="done-screen" id="doneScreen" aria-hidden="true">
    <div class="done-sheet" role="dialog" aria-modal="true" aria-labelledby="doneTitle">
        <div class="done-grab"></div>
        <div class="done-check"><i class="bi bi-check-lg"></i></div>
        <div class="done-title" id="doneTitle">Kunjungan tersimpan</div>
        <div class="done-sub" id="doneSub">Kunjungan dan foto tersimpan.</div>

        <div class="done-next" id="doneNext" style="display:none">
            <div class="ic"><i class="bi bi-signpost-split"></i></div>
            <div style="flex:1;min-width:0">
                <div class="t" id="doneNextName"></div>
                <div class="p" id="doneNextProgress" style="display:none"></div>
            </div>
        </div>

        <div class="done-message" id="doneMessage" style="display:none"></div>
        <div class="done-route-progress" id="doneRouteProgress" style="display:none"></div>

        <a class="btn btn-primary" id="doneContinue" href="#" style="display:none">
            <i class="bi bi-arrow-right" id="doneContinueIcon"></i>
            <span id="doneContinueLabel">Lanjut ke toko berikutnya</span>
        </a>
        <a class="btn btn-plain done-detail" id="doneDetail" href="#">Lihat detail kunjungan</a>
        <a class="btn btn-plain done-stop" id="doneStop" href="{{ route('home') }}" style="display:none">
            Selesai untuk hari ini
        </a>
    </div>
</div>

@once
@push('head')
<style>
    .done-screen{position:fixed;inset:0;z-index:120;background:rgba(15,23,42,.45);display:none;
        align-items:flex-end;justify-content:center}
    .done-screen.show{display:flex}
    .done-sheet{width:100%;max-width:480px;background:#fff;border-radius:22px 22px 0 0;
        box-shadow:0 -12px 30px rgba(15,23,42,.18);text-align:center;
        padding:8px 20px calc(18px + env(safe-area-inset-bottom));
        transform:translateY(100%);transition:transform .22s ease}
    .done-screen.show .done-sheet{transform:translateY(0)}
    .done-grab{width:44px;height:5px;border-radius:99px;background:#cbd5e1;margin:4px auto 14px}
    .done-check{width:58px;height:58px;border-radius:50%;background:#dcfce7;color:#16a34a;
        margin:0 auto 12px;display:flex;align-items:center;justify-content:center;font-size:28px}
    .done-title{font-size:19px;font-weight:800;letter-spacing:-.3px}
    .done-sub{font-size:13px;color:var(--muted);margin-top:6px;line-height:1.55}
    .done-next{display:flex;gap:11px;align-items:center;background:#f8fafc;border:1px solid var(--line);
        border-radius:15px;padding:12px 13px;margin:14px 0 12px;text-align:left}
    .done-next .ic{width:38px;height:38px;border-radius:12px;flex:0 0 38px;background:var(--cyan-soft);
        color:var(--cyan-dark);display:flex;align-items:center;justify-content:center;font-size:17px}
    .done-next .t{font-size:13.5px;font-weight:800;line-height:1.35;overflow-wrap:anywhere}
    .done-next .p{font-size:12px;font-weight:700;color:var(--cyan-dark);margin-top:3px}
    .done-message{background:#ecfdf5;border:1px solid #bbf7d0;color:#166534;border-radius:14px;
        padding:12px 13px;margin:14px 0 6px;font-size:13px;font-weight:700;line-height:1.5}
    .done-route-progress{font-size:12px;font-weight:700;color:var(--muted);margin:0 0 12px}
    .done-sheet .btn{width:100%;margin-bottom:10px}
    .done-sheet .done-detail{margin-bottom:2px;font-size:13.5px}
    .done-sheet .done-stop{margin-bottom:0;min-height:40px;font-size:12.5px;color:var(--muted);font-weight:700}
</style>
@endpush

@push('scripts')
<script>
window.vlShowDone = function (next, detailUrl, visitName) {
    var screen = document.getElementById('doneScreen');
    if (!screen) { window.location.replace(detailUrl); return; }

    var homeUrl = @json(route('home'));
    var sub = document.getElementById('doneSub');
    var box = document.getElementById('doneNext');
    var name = document.getElementById('doneNextName');
    var prog = document.getElementById('doneNextProgress');
    var message = document.getElementById('doneMessage');
    var routeProg = document.getElementById('doneRouteProgress');
    var cont = document.getElementById('doneContinue');
    var contLabel = document.getElementById('doneContinueLabel');
    var contIcon = document.getElementById('doneContinueIcon');
    var stop = document.getElementById('doneStop');
    var detail = document.getElementById('doneDetail');

    var label = visitName || 'Kunjungan';
    sub.textContent = label + ' · kunjungan dan foto tersimpan.';

    var detailHref = detailUrl;
    if (next && next.plan_id) {
        detailHref += (detailHref.indexOf('?') === -1 ? '?' : '&') + 'from_plan=' + encodeURIComponent(next.plan_id);
    }
    detail.href = detailHref;

    box.style.display = 'none';
    message.style.display = 'none';
    routeProg.style.display = 'none';
    prog.style.display = 'none';
    cont.style.display = 'none';
    stop.style.display = 'none';

    function countText(next) {
        var text = next.done + ' dari ' + next.total + ' toko dikunjungi';
        if (next.skipped > 0) {
            text += ' · ' + next.skipped + ' dilewati';
        }
        return text;
    }

    if (next && next.next_name) {
        box.style.display = 'flex';
        name.textContent = 'Berikutnya: ' + next.next_name;
        if (next.from_plan) {
            prog.textContent = countText(next);
            prog.style.display = 'block';
        }
        contLabel.textContent = 'Lanjut ke ' + next.next_name;
        contIcon.className = 'bi bi-arrow-right';
        cont.href = next.next_url || next.plan_url || homeUrl;
        cont.style.display = 'flex';
        stop.style.display = 'flex';
    } else if (next && next.from_plan) {
        message.style.display = 'block';
        message.textContent = next.skipped > 0
            ? 'Tidak ada toko yang menunggu di rute ini.'
            : 'Semua toko di rute ini sudah dikunjungi.';
        routeProg.style.display = 'block';
        routeProg.textContent = countText(next);
        contLabel.textContent = 'Selesai';
        contIcon.className = 'bi bi-check-lg';
        cont.href = homeUrl;
        cont.style.display = 'flex';
    } else {
        contLabel.textContent = 'Selesai';
        contIcon.className = 'bi bi-check-lg';
        cont.href = homeUrl;
        cont.style.display = 'flex';
    }

    screen.classList.add('show');
    screen.setAttribute('aria-hidden', 'false');
    if (cont && cont.focus) cont.focus();
    window.scrollTo(0, 0);
};
</script>
@endpush
@endonce
