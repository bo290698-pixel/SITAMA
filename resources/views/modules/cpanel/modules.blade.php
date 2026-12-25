@extends('layouts.sdm-theme', ['judul' => 'Control Panel'])

@section('title', 'Daftar Modul — Control Panel')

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
    .cp-switch input:disabled + .cp-slider {
        opacity: 0.6;
        cursor: not-allowed;
    }
</style>
@endpush

@section('content')
    <h2 class="page-title">Daftar Modul</h2>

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
                        <th>Modul</th>
                        <th>Path</th>
                        <th>Akses</th>
                        <th class="text-right">Aktivitas</th>
                        <th style="text-align:center;">Status</th>
                        <th style="width:100px;text-align:center;">Aktifkan</th>
                        <th style="width:72px;text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($modules as $slug => $mod)
                        @php
                            $isEnabled = (bool) ($mod['enabled'] ?? false);
                            $isLocked = $slug === 'cpanel';
                        @endphp
                        <tr>
                            <td>
                                <div style="font-weight:600;color:var(--primary-dark);">{{ $mod['name'] }}</div>
                                <div style="font-size:0.74rem;color:var(--text-muted);">{{ $mod['description'] ?? '-' }}</div>
                            </td>
                            <td style="font-family:monospace;font-size:0.78rem;color:var(--primary-dark);white-space:nowrap;">
                                {{ $mod['entry'] ?? '/' }}
                            </td>
                            <td style="font-size:0.76rem;color:var(--text-muted);white-space:nowrap;">
                                {{ ($mod['guard'] ?? 'internal') === 'internal' ? 'Internal' : ucfirst($mod['guard']) }}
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
                                    <label class="cp-switch" title="{{ $isLocked ? 'Control Panel wajib aktif' : ($isEnabled ? 'Non-aktifkan modul' : 'Aktifkan modul') }}">
                                        <input type="checkbox" name="enabled" value="1"
                                               @checked($isEnabled)
                                               @disabled($isLocked)
                                               onchange="this.form.submit()">
                                        <span class="cp-slider"></span>
                                    </label>
                                </form>
                            </td>
                            <td style="text-align:center;">
                                <button type="button" class="action-btn btn-edit" title="Edit Modul"
                                        onclick='openEditModuleModal(@json($slug), @json($mod["name"] ?? $slug), @json($mod["description"] ?? ""))'>
                                    <i class="fas fa-pen"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Edit Judul & Deskripsi Modul --}}
    <div id="editModuleModal" class="modal-overlay" style="display:none;" onclick="if(event.target===this) closeEditModuleModal()">
        <div class="modal-content" style="max-width:480px;padding:0;overflow:hidden;">
            <div class="modal-header" style="padding:15px 20px;display:flex;justify-content:space-between;align-items:center;">
                <h4 class="modal-title" style="margin:0;font-size:0.95rem;">Edit Modul</h4>
                <button type="button" onclick="closeEditModuleModal()" style="background:none;border:none;color:#fff;font-size:1.3rem;cursor:pointer;line-height:1;">&times;</button>
            </div>
            <form id="editModuleForm" method="POST" action="">
                @csrf
                @method('PUT')
                <div style="padding:18px 20px;">
                    <div style="margin-bottom:14px;">
                        <label for="editModuleName" style="display:block;font-size:0.78rem;font-weight:600;color:#5b7371;margin-bottom:6px;">Judul Modul</label>
                        <input type="text" id="editModuleName" name="name" required maxlength="100"
                               style="width:100%;height:38px;padding:0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.84rem;background:#fbfdfd;">
                    </div>
                    <div>
                        <label for="editModuleDesc" style="display:block;font-size:0.78rem;font-weight:600;color:#5b7371;margin-bottom:6px;">Deskripsi</label>
                        <textarea id="editModuleDesc" name="description" rows="3" maxlength="255"
                                  style="width:100%;padding:10px 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.84rem;background:#fbfdfd;font-family:inherit;resize:vertical;"></textarea>
                    </div>
                </div>
                <div class="modal-footer" style="padding:12px 20px;display:flex;justify-content:flex-end;gap:8px;">
                    <button type="button" class="btn-cancel" onclick="closeEditModuleModal()" style="height:36px;padding:0 14px;cursor:pointer;">Batal</button>
                    <button type="submit" class="btn-save" style="height:36px;padding:0 18px;cursor:pointer;">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openEditModuleModal(slug, name, desc) {
        const form = document.getElementById('editModuleForm');
        form.action = '/cpanel/modules/' + encodeURIComponent(slug);
        document.getElementById('editModuleName').value = name || '';
        document.getElementById('editModuleDesc').value = desc || '';
        document.getElementById('editModuleModal').style.display = 'flex';
    }
    function closeEditModuleModal() {
        document.getElementById('editModuleModal').style.display = 'none';
    }
</script>
@endpush
