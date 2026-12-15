@php
    $firstPhoto = $visit->photos->first();
    $badgeClass = $visit->status_label === 'Draft AO' ? 'b-draft' : 'b-ok';
@endphp
<a class="card list-item" href="{{ route('visit.show', $visit->id) }}">
    <div class="thumb">
        <span class="ph"><i class="bi bi-shop"></i></span>
        @if($firstPhoto)
            <img src="{{ $firstPhoto->url }}" alt="{{ $visit->customer_name }}" loading="lazy"
                 onerror="this.style.display='none'">
        @endif
    </div>
    <div class="li-body">
        <div class="li-top">
            <div class="li-title">{{ $visit->customer_name }}</div>
            <span class="badge-soft {{ $badgeClass }}">{{ $visit->status_label }}</span>
        </div>
        <div class="li-meta">
            <i class="bi bi-calendar3"></i> {{ $visit->visit_date_label }}
            <span class="dot"></span> {{ $visit->source_label }}
        </div>
    </div>
    <span class="chev"><i class="bi bi-chevron-right" style="font-size:13px"></i></span>
</a>
