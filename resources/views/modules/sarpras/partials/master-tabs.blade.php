@php
    $sarprasIsAdmin = $isAdmin ?? \App\Modules\Sarpras\Controllers\SarprasController::isAdmin(request());
@endphp
<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:18px;background:#ffffff;padding:8px;border-radius:14px;border:1px solid #dfece9;box-shadow:0 4px 14px rgba(9, 103, 129, 0.04);">
    <a href="{{ route('sarpras.index') }}"
       style="padding:8px 16px;border-radius:10px;font-size:0.82rem;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:7px;transition:all .15s;{{ request()->routeIs('sarpras.index') ? 'background:linear-gradient(180deg, #008B5E 0%, #096781 100%);color:#ffffff;box-shadow:0 4px 12px rgba(9, 103, 129, 0.22);' : 'color:var(--text-muted);background:transparent;' }}">
        <i class="fas fa-boxes-stacked"></i> Data Inventaris
    </a>
    @if ($sarprasIsAdmin)
        <a href="{{ route('sarpras.ruang') }}"
           style="padding:8px 16px;border-radius:10px;font-size:0.82rem;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:7px;transition:all .15s;{{ request()->routeIs('sarpras.ruang*') ? 'background:linear-gradient(180deg, #008B5E 0%, #096781 100%);color:#ffffff;box-shadow:0 4px 12px rgba(9, 103, 129, 0.22);' : 'color:var(--text-muted);background:transparent;' }}">
            <i class="fas fa-door-open"></i> Data Ruang
        </a>
        <a href="{{ route('sarpras.kawasan') }}"
           style="padding:8px 16px;border-radius:10px;font-size:0.82rem;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:7px;transition:all .15s;{{ request()->routeIs('sarpras.kawasan*') ? 'background:linear-gradient(180deg, #008B5E 0%, #096781 100%);color:#ffffff;box-shadow:0 4px 12px rgba(9, 103, 129, 0.22);' : 'color:var(--text-muted);background:transparent;' }}">
            <i class="fas fa-map-location-dot"></i> Data Kawasan
        </a>
        <a href="{{ route('sarpras.master') }}"
           style="padding:8px 16px;border-radius:10px;font-size:0.82rem;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:7px;transition:all .15s;{{ request()->routeIs('sarpras.master*') ? 'background:linear-gradient(180deg, #008B5E 0%, #096781 100%);color:#ffffff;box-shadow:0 4px 12px rgba(9, 103, 129, 0.22);' : 'color:var(--text-muted);background:transparent;' }}">
            <i class="fas fa-sliders"></i> Kode &amp; Kategori
        </a>
    @endif
</div>
