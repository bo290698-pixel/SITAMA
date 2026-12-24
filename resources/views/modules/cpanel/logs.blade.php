@extends('layouts.sdm-theme', ['judul' => 'Control Panel'])

@section('title', 'Log Aktivitas — Control Panel')

@section('sidebar')
    @include('modules.cpanel.sidebar')
@endsection

@section('content')
    <h2 class="page-title">Log Aktivitas</h2>

    <div class="card">
        {{-- Filter Bar di Dalam Card --}}
        <form method="GET" action="{{ route('cpanel.logs') }}"
              style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:18px;padding-bottom:16px;border-bottom:1px solid #eef3f2;">
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;flex:1;">
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari aksi, pengguna, atau IP..."
                       style="height:38px;padding:0 14px;border:1.5px solid #dbe6e4;border-radius:10px;min-width:220px;flex:1;max-width:280px;font-size:0.82rem;background:#fbfdfd;">
                <select name="module" onchange="this.form.submit()" aria-label="Filter Modul"
                        style="height:38px;padding:0 28px 0 12px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;color:#143836;cursor:pointer;">
                    <option value="">Semua Modul</option>
                    @foreach ($moduleOptions as $m)
                        <option value="{{ $m }}" @selected(($filters['module'] ?? '') === $m)>{{ strtoupper($m) }}</option>
                    @endforeach
                </select>
                <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" onchange="this.form.submit()"
                       title="Tanggal mulai" style="height:38px;padding:0 10px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;">
                <span style="font-size:0.78rem;color:var(--text-muted);">s/d</span>
                <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" onchange="this.form.submit()"
                       title="Tanggal akhir" style="height:38px;padding:0 10px;border:1.5px solid #dbe6e4;border-radius:10px;font-size:0.82rem;background:#fbfdfd;">
                <input type="hidden" name="per_page" value="{{ $perPage }}">
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
                <button type="submit" class="btn-save" style="height:38px;padding:0 16px;border-radius:10px;font-size:0.82rem;cursor:pointer;">
                    <i class="fas fa-search"></i> Cari
                </button>
                @if (!empty(array_filter(Arr::except($filters, ['per_page']))))
                    <a href="{{ route('cpanel.logs') }}" class="btn-cancel"
                       style="height:38px;padding:0 14px;display:inline-flex;align-items:center;text-decoration:none;border-radius:10px;font-size:0.82rem;">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        {{-- Tabel Log Aktivitas --}}
        <div class="table-container">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pengguna</th>
                        <th>Modul</th>
                        <th>Aksi</th>
                        <th>Subjek</th>
                        <th>IP Address</th>
                        <th style="width:110px;text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td style="white-space:nowrap;font-size:0.76rem;color:var(--text-muted);">
                                {{ $log->created_at?->format('d/m/Y H:i:s') }}
                            </td>
                            <td>
                                <div style="font-weight:600;color:var(--primary-dark);">{{ $log->user?->name ?? 'Sistem' }}</div>
                                @if ($log->user?->email)
                                    <div style="font-size:0.7rem;color:var(--text-muted);">{{ $log->user->email }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge" style="font-size:0.65rem;padding:3px 9px;">{{ strtoupper($log->module_slug) }}</span>
                            </td>
                            <td style="font-family:monospace;font-size:0.76rem;color:{{ $log->action === 'access.denied' ? '#a32929' : 'var(--primary-dark)' }};font-weight:600;">
                                {{ $log->action }}
                            </td>
                            <td style="font-size:0.76rem;color:var(--text-muted);">
                                @if ($log->subject_type)
                                    {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}
                                @else
                                    -
                                @endif
                            </td>
                            <td style="font-size:0.75rem;color:var(--text-muted);white-space:nowrap;font-family:monospace;">
                                {{ $log->ip_address ?? '-' }}
                            </td>
                            <td style="text-align:center;white-space:nowrap;">
                                @if (!empty($log->properties))
                                    <button type="button" class="action-btn btn-view"
                                            onclick='showLogDetail(@json($log->action), @json($log->created_at?->format("d/m/Y H:i:s")), @json($log->properties), @json($log->user_agent))'
                                            title="Lihat Detail">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                @endif
                                @if (!empty($log->ip_address) && $log->ip_address !== request()->ip())
                                    <form method="POST" action="{{ route('cpanel.blacklist.store') }}" style="display:inline;"
                                          data-confirm="Blokir alamat IP {{ $log->ip_address }}?" data-confirm-title="Blokir IP" data-confirm-ok="Ya, Blokir" data-confirm-danger="1">
                                        @csrf
                                        <input type="hidden" name="ip_address" value="{{ $log->ip_address }}">
                                        <input type="hidden" name="reason" value="Diblokir dari Log Aktivitas ({{ $log->action }})">
                                        <button type="submit" class="action-btn btn-delete" title="Blokir IP">
                                            <i class="fas fa-ban"></i>
                                        </button>
                                    </form>
                                @endif
                                @if ($log->user && $log->user->is_active && (int) $log->user->id !== (int) auth()->id() && ! $log->user->isSuperadmin())
                                    <form method="POST" action="{{ route('cpanel.users.deactivate', $log->user) }}" style="display:inline;"
                                          data-confirm="Non-aktifkan akun {{ $log->user->name }}?" data-confirm-title="Non-Aktifkan User" data-confirm-ok="Ya, Non-Aktifkan" data-confirm-danger="1">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="action-btn btn-delete" title="Non-Aktifkan User">
                                            <i class="fas fa-user-slash"></i>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:24px;color:var(--text-muted);">
                                Belum ada log aktivitas sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Bar Bawah: Dropdown Jumlah Data + Info + Pagination --}}
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-top:16px;padding-top:12px;border-top:1px solid #eef3f2;font-size:0.8rem;color:var(--text-muted);">
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <form method="GET" action="{{ route('cpanel.logs') }}" style="margin:0;">
                    @foreach (Arr::except($filters, ['per_page']) as $k => $v)
                        @if ($v !== null && $v !== '')
                            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                        @endif
                    @endforeach
                    <select name="per_page" onchange="this.form.submit()" aria-label="Jumlah Data"
                            style="height:32px;padding:0 26px 0 10px;border:1.5px solid #dbe6e4;border-radius:8px;font-size:0.78rem;background:#fbfdfd;color:#143836;cursor:pointer;">
                        <option value="10" @selected($perPage === 10)>10 data</option>
                        <option value="25" @selected($perPage === 25)>25 data</option>
                        <option value="50" @selected($perPage === 50)>50 data</option>
                        <option value="100" @selected($perPage === 100)>100 data</option>
                    </select>
                </form>
                <span>Menampilkan {{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }} dari {{ $logs->total() }} log</span>
            </div>
            <div>{{ $logs->links() }}</div>
        </div>
    </div>

    {{-- Modal Detail Properti Log --}}
    <div id="logDetailModal" class="modal-overlay" style="display:none;" onclick="if(event.target===this) closeLogDetail()">
        <div class="modal-content" style="max-width:540px;padding:0;overflow:hidden;">
            <div class="modal-header" style="padding:15px 20px;display:flex;justify-content:space-between;align-items:center;">
                <h4 id="logDetailTitle" class="modal-title" style="margin:0;font-size:0.95rem;">Detail Aktivitas</h4>
                <button type="button" onclick="closeLogDetail()" style="background:none;border:none;color:#fff;font-size:1.3rem;cursor:pointer;line-height:1;">&times;</button>
            </div>
            <div style="padding:18px 20px;">
                <div id="logDetailMeta" style="font-size:0.76rem;color:var(--text-muted);margin-bottom:10px;"></div>
                <pre id="logDetailJson" style="background:#f6faf9;border:1px solid #e2ebe9;border-radius:10px;padding:12px;font-size:0.76rem;max-height:300px;overflow:auto;margin:0;color:#143836;"></pre>
            </div>
            <div class="modal-footer" style="padding:12px 20px;display:flex;justify-content:flex-end;">
                <button type="button" class="btn-cancel" onclick="closeLogDetail()" style="padding:7px 16px;cursor:pointer;">Tutup</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function showLogDetail(action, time, props, ua) {
        document.getElementById('logDetailTitle').textContent = 'Detail: ' + action;
        document.getElementById('logDetailMeta').textContent = time + (ua ? ' · ' + ua : '');
        document.getElementById('logDetailJson').textContent = JSON.stringify(props, null, 2);
        document.getElementById('logDetailModal').style.display = 'flex';
    }
    function closeLogDetail() {
        document.getElementById('logDetailModal').style.display = 'none';
    }
</script>
@endpush
