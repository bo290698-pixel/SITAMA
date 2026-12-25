@extends('layouts.sdm-theme', ['judul' => 'Control Panel'])

@section('title', 'Daftar Portal — Control Panel')

@section('sidebar')
    @include('modules.cpanel.sidebar')
@endsection

@push('styles')
<style>
    .cp-switch {
        position: relative;
        display: inline-block;
        width: 44px;
        height: 24px;
        vertical-align: middle;
    }
    .cp-switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }
    .cp-slider {
        position: absolute;
        cursor: pointer;
        inset: 0;
        background-color: #cbd5d3;
        border-radius: 999px;
        transition: background-color .2s ease;
    }
    .cp-slider::before {
        content: "";
        position: absolute;
        height: 18px;
        width: 18px;
        left: 3px;
        bottom: 3px;
        background-color: #ffffff;
        border-radius: 50%;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.18);
        transition: transform .2s ease;
    }
    .cp-switch input:checked + .cp-slider {
        background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
    }
    .cp-switch input:checked + .cp-slider::before {
        transform: translateX(20px);
    }
</style>
@endpush

@section('content')
    <h2 class="page-title">Daftar Portal</h2>

    @if ($errors->any())
        <div style="background:#fdecec;color:#a32929;border:1px solid #f5cfcf;border-radius:10px;padding:12px 16px;font-size:0.82rem;margin-bottom:14px;">
            <i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}
        </div>
    @endif

    <div class="card">
        <div class="table-container">
            <table class="custom-table table-to-cards">
                <thead>
                    <tr>
                        <th>Portal Publik</th>
                        <th>URL</th>
                        <th>Modul Terhubung</th>
                        <th class="text-right">Aktivitas</th>
                        <th style="text-align:center;">Status</th>
                        <th style="width:100px;text-align:center;">Aktifkan</th>
                        <th style="width:110px;text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($portals as $slug => $portal)
                        @php
                            $isEnabled = (bool) ($portal['enabled'] ?? false);
                        @endphp
                        <tr>
                            <td>
                                <div style="font-weight:600;color:var(--primary-dark);">{{ $portal['name'] }}</div>
                                <div style="font-size:0.74rem;color:var(--text-muted);">{{ $portal['description'] ?? '-' }}</div>
                            </td>
                            <td style="font-family:monospace;font-size:0.78rem;color:var(--primary-dark);white-space:nowrap;">
                                {{ $portal['entry'] ?? '/' }}
                            </td>
                            <td style="white-space:nowrap;">
                                @php
                                    $connSlug = $portal['connected_module'] ?? '';
                                    $connMod = $connSlug !== '' ? ($internalModules[$connSlug] ?? null) : null;
                                @endphp
                                @if ($connMod)
                                    <a href="{{ $connMod['entry'] ?? '#' }}" class="badge" style="text-decoration:none;font-size:0.68rem;padding:4px 10px;">
                                        <i class="fas fa-link" style="margin-right:4px;font-size:0.62rem;"></i>{{ $connMod['name'] }}
                                    </a>
                                @else
                                    <span style="font-size:0.74rem;color:var(--text-muted);">-</span>
                                @endif
                            </td>
                            <td class="text-right" style="font-weight:600;color:var(--primary);">
                                {{ $activityCounts[$slug] ?? 0 }}
                            </td>
                            <td style="text-align:center;">
                                @if ($isEnabled)
                                    <span class="badge bg-green" style="font-size:0.66rem;padding:3px 10px;">Aktif</span>
                                @else
                                    <span class="badge bg-red" style="font-size:0.66rem;padding:3px 10px;">Non-Aktif</span>
                                @endif
                            </td>
                            <td style="text-align:center;">
                                <form method="POST" action="{{ route('cpanel.modules.toggle', $slug) }}" style="margin:0;display:inline-block;">
                                    @csrf
                                    <input type="hidden" name="enabled" value="0">
                                    <label class="cp-switch" title="{{ $isEnabled ? 'Non-aktifkan portal' : 'Aktifkan portal' }}">
                                        <input type="checkbox" name="enabled" value="1"
                                               @checked($isEnabled)
                                               onchange="this.form.submit()">
                                        <span class="cp-slider"></span>
                                    </label>
                                </form>
                            </td>
                            <td style="text-align:center;white-space:nowrap;">
                                @if ($isEnabled && !empty($portal['entry']))
                                    <a href="{{ $portal['entry'] }}" target="_blank" rel="noopener" class="action-btn btn-view"
                                       style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center;margin-right:4px;" title="Buka Portal">
                                        <i class="fas fa-arrow-up-right-from-square"></i>
                                    </a>
                                @endif
                                <button type="button" class="action-btn btn-edit" title="Edit Portal"
                                        onclick='openEditPortalModal(@json($slug), @json($portal["name"] ?? $slug), @json($portal["description"] ?? ""), @json($portal["connected_module"] ?? ""))'>
                                    <i class="fas fa-pen"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:24px;color:var(--text-muted);">
                                Belum ada portal publik terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Edit Judul & Deskripsi Portal --}}
    <div id="editPortalModal" class="modal-overlay" style="display:none;" onclick="if(event.target===this) closeEditPortalModal()">
        <div class="modal-content" style="max-width:480px;padding:0;overflow:hidden;">
            <div class="modal-header" style="padding:15px 20px;display:flex;justify-content:space-between;align-items:center;">
                <h4 class="modal-title" style="margin:0;font-size:0.95rem;">Edit Portal</h4>
                <button type="button" onclick="closeEditPortalModal()" style="background:none;border:none;color:#fff;font-size:1.3rem;cursor:pointer;line-height:1;">&times;</button>
            </div>
            <form id="editPortalForm" method="POST" action="">
                @csrf
                @method('PUT')
                <div style="padding:18px 20px;">
                    <div style="margin-bottom:14px;">
                        <label for="editPortalName" style="display:block;font-size:0.78rem;font-weight:600;color:#5b7371;margin-bottom:6px;">Judul Portal</label>
                        <input type="text" id="editPortalName" name="name" required maxlength="100"
                               style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.84rem;background:#fbfdfd;">
                    </div>
                    <div style="margin-bottom:14px;">
                        <label for="editPortalDesc" style="display:block;font-size:0.78rem;font-weight:600;color:#5b7371;margin-bottom:6px;">Deskripsi</label>
                        <textarea id="editPortalDesc" name="description" rows="3" maxlength="255"
                                  style="width:100%;padding:10px 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.84rem;background:#fbfdfd;font-family:inherit;resize:vertical;"></textarea>
                    </div>
                    <div>
                        <label for="editPortalConnected" style="display:block;font-size:0.78rem;font-weight:600;color:#5b7371;margin-bottom:6px;">Modul Terhubung</label>
                        <select id="editPortalConnected" name="connected_module"
                                style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.84rem;background:#fbfdfd;color:#143836;cursor:pointer;">
                            <option value="">Tidak terhubung</option>
                            @foreach ($internalModules as $mSlug => $m)
                                <option value="{{ $mSlug }}">{{ $m['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer" style="padding:12px 20px;display:flex;justify-content:flex-end;gap:8px;">
                    <button type="button" class="btn-cancel" onclick="closeEditPortalModal()" style="height:36px;padding:0 14px;cursor:pointer;">Batal</button>
                    <button type="submit" class="btn-save" style="height:36px;padding:0 18px;cursor:pointer;">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openEditPortalModal(slug, name, desc, connected) {
        const form = document.getElementById('editPortalForm');
        form.action = '/cpanel/modules/' + encodeURIComponent(slug);
        document.getElementById('editPortalName').value = name || '';
        document.getElementById('editPortalDesc').value = desc || '';
        document.getElementById('editPortalConnected').value = connected || '';
        document.getElementById('editPortalModal').style.display = 'flex';
    }
    function closeEditPortalModal() {
        document.getElementById('editPortalModal').style.display = 'none';
    }
</script>
@endpush
