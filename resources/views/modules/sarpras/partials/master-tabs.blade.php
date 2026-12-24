@php
    $sarprasIsAdmin = $isAdmin ?? \App\Modules\Sarpras\Controllers\SarprasController::isAdmin(request());
    $activeImportType = 'inventaris';
    if (request()->routeIs('sarpras.ruang*')) $activeImportType = 'ruang';
    elseif (request()->routeIs('sarpras.kawasan*')) $activeImportType = 'kawasan';
    elseif (request()->routeIs('sarpras.master*')) $activeImportType = 'kategori';
@endphp

@if ($sarprasIsAdmin)
    <div style="display:flex;justify-content:flex-end;margin:-38px 0 14px;">
        <button type="button" onclick="openImportMasterModal('{{ $activeImportType }}')"
                style="height:36px;padding:0 15px;display:inline-flex;align-items:center;gap:7px;border-radius:10px;font-size:0.8rem;font-weight:600;background:#e6f6f2;color:#096781;border:1px solid #ccebe3;cursor:pointer;font-family:inherit;transition:all .15s;">
            <i class="fas fa-file-import"></i> Import Excel
        </button>
    </div>
@endif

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

@if ($sarprasIsAdmin)
{{-- Modal Pop-Up Import Master Data --}}
<div class="modal-overlay" id="modalImportMaster" onclick="if(event.target===this) this.classList.remove('active')">
    <div class="modal-content" style="max-width:460px;padding:0;overflow:hidden;border-radius:18px;box-shadow:0 24px 60px rgba(7,36,42,0.28);">
        <div class="modal-header" style="padding:15px 20px;background:linear-gradient(180deg,#008B5E 0%,#096781 100%);">
            <h4 class="modal-title" style="margin:0;font-size:0.95rem;">Import Excel</h4>
            <button type="button" class="btn-close-modal" onclick="document.getElementById('modalImportMaster').classList.remove('active')" style="color:#fff;">&times;</button>
        </div>
        <form method="POST" action="{{ route('sarpras.master.import') }}" enctype="multipart/form-data">
            @csrf
            <div class="modal-body" style="padding:20px;">
                <div style="margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;gap:12px;">
                    <label style="font-size:0.78rem;font-weight:600;color:#335452;margin:0;">Pilih File Excel</label>
                    <a href="{{ route('sarpras.master.template', 'all') }}"
                       style="font-size:0.76rem;font-weight:600;color:#008B5E;text-decoration:none;white-space:nowrap;">
                        <i class="fas fa-download"></i> Unduh Template
                    </a>
                </div>
                <input type="file" name="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required
                       style="width:100%;padding:8px 10px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.8rem;background:#fff;">
            </div>
            <div class="modal-footer" style="padding:12px 20px;display:flex;justify-content:flex-end;gap:8px;background:#f8fbfa;border-top:1px solid #e6f0ee;">
                <button type="button" class="btn-cancel" onclick="document.getElementById('modalImportMaster').classList.remove('active')" style="border-radius:10px;padding:0 16px;height:36px;">Batal</button>
                <button type="submit" class="btn-save" style="border-radius:10px;padding:0 18px;height:36px;">Import</button>
            </div>
        </form>
    </div>
</div>

<script>
const IMPORT_TPL_BASE = @json(url('/sarpras/master-data/template'));
function openImportMasterModal(defaultType) {
    const sel = document.getElementById('importMasterType');
    if (sel && defaultType) sel.value = defaultType;
    updateImportTemplateLink();
    document.getElementById('modalImportMaster').classList.add('active');
}
function updateImportTemplateLink() {
    const sel = document.getElementById('importMasterType');
    const link = document.getElementById('importTemplateLink');
    if (sel && link) {
        link.href = `${IMPORT_TPL_BASE}/${sel.value}`;
    }
}
</script>
@endif
