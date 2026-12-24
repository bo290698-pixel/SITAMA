<?php

namespace App\Modules\Sarpras\Controllers;

use App\Core\Audit\Audit;
use App\Core\Authorization\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Sarpras\Models\Aset;
use App\Modules\Sarpras\Models\Kategori;
use App\Modules\Sarpras\Models\Kawasan;
use App\Modules\Sarpras\Models\KodeSetting;
use App\Modules\Sarpras\Models\Ruang;
use App\Modules\Sdm\Compat\LegacyDb;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SarprasController extends Controller
{
    public static function isAdmin(Request $request): bool
    {
        $user = $request->user();
        if (! $user) {
            return false;
        }
        if (session('module_role_sarpras') === 'user') {
            return false;
        }

        return $user->isSuperadmin() || $user->hasRole('sarpras.admin');
    }

    private function requireAdmin(Request $request): void
    {
        if (! self::isAdmin($request)) {
            Audit::log('access.denied', subject: null, properties: [
                'module' => 'sarpras',
                'path' => $request->path(),
            ], moduleSlug: 'sarpras');

            abort(403, 'Hanya Admin Sarpras yang dapat mengakses halaman ini.');
        }
    }

    // ---------- 1. Dashboard ----------

    public function dashboard(Request $request)
    {
        $isAdmin = self::isAdmin($request);

        $stats = [
            'total_aset' => Aset::count(),
            'baik' => Aset::where('kondisi', 'baik')->count(),
            'perbaikan' => Aset::whereIn('kondisi', ['rusak_ringan', 'rusak_berat'])->count(),
            'total_ruang' => Ruang::where('is_active', true)->count(),
            'total_kawasan' => Kawasan::where('is_active', true)->count(),
        ];

        $byKategori = Aset::query()
            ->selectRaw('kategori, COUNT(*) as total')
            ->groupBy('kategori')
            ->orderByDesc('total')
            ->get();

        $recentAsets = Aset::orderByDesc('updated_at')->limit(6)->get();

        return view('modules.sarpras.dashboard', [
            'isAdmin' => $isAdmin,
            'stats' => $stats,
            'byKategori' => $byKategori,
            'recentAsets' => $recentAsets,
            'kondisi' => Aset::KONDISI,
            'status' => Aset::STATUS,
        ]);
    }

    // ---------- 2. Data Ruang ----------

    public function ruang(Request $request)
    {
        $this->requireAdmin($request);

        $items = Ruang::query()
            ->with('kawasan:id,nama')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('kode', 'like', "%{$s}%")
                ->orWhere('nama', 'like', "%{$s}%")))
            ->when($request->kawasan_id, fn ($q, $k) => $q->where('kawasan_id', $k))
            ->orderBy('kode')
            ->paginate(10)
            ->withQueryString();

        return view('modules.sarpras.ruang', [
            'isAdmin' => true,
            'items' => $items,
            'kawasanList' => Kawasan::where('is_active', true)->orderBy('nama')->get(['id', 'nama']),
            'kondisi' => Aset::KONDISI,
            'filters' => $request->only(['q', 'kawasan_id']),
            'editing' => $request->filled('edit') ? Ruang::findOrFail((int) $request->edit) : null,
        ]);
    }

    public function storeRuang(Request $request): RedirectResponse
    {
        $this->requireAdmin($request);

        $data = $request->validate([
            'kode' => ['required', 'string', 'max:32', 'unique:sarpras_ruang,kode'],
            'nama' => ['required', 'string', 'max:120'],
            'kawasan_id' => ['nullable', 'integer', 'exists:sarpras_kawasan,id'],
            'kapasitas' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'kondisi' => ['required', Rule::in(array_keys(Aset::KONDISI))],
            'penanggung_jawab' => ['nullable', 'string', 'max:120'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $ruang = Ruang::create($data + ['is_active' => true]);
        Audit::log('sarpras.ruang.create', subject: $ruang, properties: ['data' => $data], moduleSlug: 'sarpras');

        return redirect()->route('sarpras.ruang')->with('ok', "Ruang {$ruang->nama} berhasil ditambahkan.");
    }

    public function updateRuang(Request $request, Ruang $ruang): RedirectResponse
    {
        $this->requireAdmin($request);

        $data = $request->validate([
            'kode' => ['required', 'string', 'max:32', Rule::unique('sarpras_ruang', 'kode')->ignore($ruang->id)],
            'nama' => ['required', 'string', 'max:120'],
            'kawasan_id' => ['nullable', 'integer', 'exists:sarpras_kawasan,id'],
            'kapasitas' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'kondisi' => ['required', Rule::in(array_keys(Aset::KONDISI))],
            'penanggung_jawab' => ['nullable', 'string', 'max:120'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $ruang->update($data);
        Audit::log('sarpras.ruang.update', subject: $ruang, properties: ['data' => $data], moduleSlug: 'sarpras');

        return redirect()->route('sarpras.ruang')->with('ok', "Ruang {$ruang->nama} berhasil diperbarui.");
    }

    public function destroyRuang(Request $request, Ruang $ruang): RedirectResponse
    {
        $this->requireAdmin($request);

        $ruang->update(['is_active' => false]);
        Audit::log('sarpras.ruang.deactivate', subject: $ruang, moduleSlug: 'sarpras');

        return redirect()->route('sarpras.ruang')->with('ok', "Ruang {$ruang->nama} dinonaktifkan.");
    }

    // ---------- 3. Data Kawasan ----------

    public function kawasan(Request $request)
    {
        $this->requireAdmin($request);

        $items = Kawasan::query()
            ->withCount('ruangs')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('kode', 'like', "%{$s}%")
                ->orWhere('nama', 'like', "%{$s}%")))
            ->orderBy('kode')
            ->paginate(10)
            ->withQueryString();

        return view('modules.sarpras.kawasan', [
            'isAdmin' => true,
            'items' => $items,
            'filters' => $request->only(['q']),
            'editing' => $request->filled('edit') ? Kawasan::findOrFail((int) $request->edit) : null,
        ]);
    }

    public function storeKawasan(Request $request): RedirectResponse
    {
        $this->requireAdmin($request);

        $data = $request->validate([
            'kode' => ['required', 'string', 'max:32', 'unique:sarpras_kawasan,kode'],
            'nama' => ['required', 'string', 'max:120'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'luas' => ['nullable', 'string', 'max:64'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'dokumen_files' => ['nullable', 'array', 'max:5'],
            'dokumen_files.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:4096'],
        ]);

        $fotoPath = $this->storeKawasanFoto($request);
        $docs = $this->storeKawasanDocuments($request);
        unset($data['dokumen_files'], $data['foto']);

        $kawasan = Kawasan::create($data + ['foto' => $fotoPath, 'dokumen' => $docs, 'is_active' => true]);
        Audit::log('sarpras.kawasan.create', subject: $kawasan, properties: ['data' => $data, 'docs' => count($docs)], moduleSlug: 'sarpras');

        return redirect()->route('sarpras.kawasan')->with('ok', "Kawasan {$kawasan->nama} berhasil ditambahkan.");
    }

    public function updateKawasan(Request $request, Kawasan $kawasan): RedirectResponse
    {
        $this->requireAdmin($request);

        $data = $request->validate([
            'kode' => ['required', 'string', 'max:32', Rule::unique('sarpras_kawasan', 'kode')->ignore($kawasan->id)],
            'nama' => ['required', 'string', 'max:120'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'luas' => ['nullable', 'string', 'max:64'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'dokumen_files' => ['nullable', 'array', 'max:5'],
            'dokumen_files.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:4096'],
        ]);

        $newFoto = $this->storeKawasanFoto($request);
        $newDocs = $this->storeKawasanDocuments($request);
        unset($data['dokumen_files'], $data['foto']);

        if ($newFoto !== null) {
            if ($kawasan->foto && Storage::disk('local')->exists($kawasan->foto)) {
                Storage::disk('local')->delete($kawasan->foto);
            }
            $data['foto'] = $newFoto;
        }

        $existingDocs = is_array($kawasan->dokumen) ? $kawasan->dokumen : [];
        $data['dokumen'] = array_merge($existingDocs, $newDocs);

        $kawasan->update($data);
        Audit::log('sarpras.kawasan.update', subject: $kawasan, properties: ['data' => $data], moduleSlug: 'sarpras');

        return redirect()->route('sarpras.kawasan')->with('ok', "Kawasan {$kawasan->nama} berhasil diperbarui.");
    }

    public function showKawasanFoto(Request $request, Kawasan $kawasan)
    {
        abort_unless($kawasan->foto && Storage::disk('local')->exists($kawasan->foto), 404);

        return Storage::disk('local')->response($kawasan->foto);
    }

    private function storeKawasanFoto(Request $request): ?string
    {
        $file = $request->file('foto');
        if (! $file || ! $file->isValid()) {
            return null;
        }
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');

        return $file->storeAs('private/sarpras/kawasan/foto', Str::uuid()->toString() . '.' . $ext, 'local');
    }

    public function downloadKawasanDokumen(Request $request, Kawasan $kawasan, int $index)
    {
        $this->requireAdmin($request);

        $docs = is_array($kawasan->dokumen) ? $kawasan->dokumen : [];
        $doc = $docs[$index] ?? null;
        abort_unless($doc && ! empty($doc['path']) && Storage::disk('local')->exists($doc['path']), 404);

        return Storage::disk('local')->download($doc['path'], $doc['name'] ?? basename($doc['path']));
    }

    private function storeKawasanDocuments(Request $request): array
    {
        $saved = [];
        foreach ($request->file('dokumen_files', []) as $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }
            $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
            $filename = Str::uuid()->toString() . '.' . $ext;
            $path = $file->storeAs('private/sarpras/kawasan', $filename, 'local');
            $saved[] = [
                'name' => Str::limit($file->getClientOriginalName(), 120),
                'path' => $path,
                'size' => $file->getSize(),
            ];
        }

        return $saved;
    }

    public function destroyKawasan(Request $request, Kawasan $kawasan): RedirectResponse
    {
        $this->requireAdmin($request);

        $kawasan->update(['is_active' => false]);
        Audit::log('sarpras.kawasan.deactivate', subject: $kawasan, moduleSlug: 'sarpras');

        return redirect()->route('sarpras.kawasan')->with('ok', "Kawasan {$kawasan->nama} dinonaktifkan.");
    }

    // ---------- 4. Master Data (Kode Inventaris & Kategori Barang) ----------

    public function masterData(Request $request)
    {
        $this->requireAdmin($request);

        return view('modules.sarpras.master', [
            'isAdmin' => true,
            'kodeSetting' => KodeSetting::current(),
            'kategoris' => Kategori::orderBy('kode')->get(),
            'editingKat' => $request->filled('edit_kat') ? Kategori::findOrFail((int) $request->edit_kat) : null,
        ]);
    }

    public function updateKodeSetting(Request $request): RedirectResponse
    {
        $this->requireAdmin($request);

        $data = $request->validate([
            'prefix' => ['required', 'string', 'max:24', 'regex:/^[A-Za-z0-9]+$/'],
            'separator' => ['required', 'string', 'max:8'],
            'digit_length' => ['required', 'integer', 'min:2', 'max:8'],
            'include_year' => ['nullable', 'boolean'],
        ]);

        $setting = KodeSetting::first();
        $payload = [
            'prefix' => strtoupper($data['prefix']),
            'separator' => $data['separator'],
            'digit_length' => (int) $data['digit_length'],
            'include_year' => $request->boolean('include_year'),
        ];

        if ($setting) {
            $setting->update($payload);
        } else {
            $setting = KodeSetting::create($payload);
        }

        Audit::log('sarpras.kode_setting.update', subject: $setting, properties: $payload, moduleSlug: 'sarpras');

        return redirect()->route('sarpras.master')->with('ok', 'Pengaturan kode inventaris berhasil disimpan.');
    }

    public function storeKategori(Request $request): RedirectResponse
    {
        $this->requireAdmin($request);

        $data = $request->validate([
            'kode' => ['required', 'string', 'max:32', 'unique:sarpras_kategori,kode'],
            'nama' => ['required', 'string', 'max:100'],
        ]);

        $kat = Kategori::create([
            'kode' => strtoupper($data['kode']),
            'nama' => $data['nama'],
            'is_active' => true,
        ]);

        Audit::log('sarpras.kategori.create', subject: $kat, properties: $data, moduleSlug: 'sarpras');

        return redirect()->route('sarpras.master')->with('ok', "Kategori {$kat->nama} berhasil ditambahkan.");
    }

    public function updateKategori(Request $request, Kategori $kategori): RedirectResponse
    {
        $this->requireAdmin($request);

        $data = $request->validate([
            'kode' => ['required', 'string', 'max:32', Rule::unique('sarpras_kategori', 'kode')->ignore($kategori->id)],
            'nama' => ['required', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
        ]);

        $kategori->update([
            'kode' => strtoupper($data['kode']),
            'nama' => $data['nama'],
            'is_active' => (bool) $data['is_active'],
        ]);

        Audit::log('sarpras.kategori.update', subject: $kategori, properties: $data, moduleSlug: 'sarpras');

        return redirect()->route('sarpras.master')->with('ok', "Kategori {$kategori->nama} berhasil diperbarui.");
    }

    public function destroyKategori(Request $request, Kategori $kategori): RedirectResponse
    {
        $this->requireAdmin($request);

        $kategori->update(['is_active' => false]);
        Audit::log('sarpras.kategori.deactivate', subject: $kategori, moduleSlug: 'sarpras');

        return redirect()->route('sarpras.master')->with('ok', "Kategori {$kategori->nama} dinonaktifkan.");
    }

    // ---------- 5. Data Akun Sarpras (Ambil dari SDM) ----------

    public function akun(Request $request)
    {
        $this->requireAdmin($request);

        $sarprasRoles = Role::where('module_slug', 'sarpras')->orderBy('name')->get(['id', 'slug', 'name']);

        $accounts = User::query()
            ->select(['users.id', 'users.name', 'users.email', 'users.is_active', 'users.last_login_at'])
            ->whereHas('roles', fn ($q) => $q->where('module_slug', 'sarpras'))
            ->with(['roles' => fn ($q) => $q->where('module_slug', 'sarpras')])
            ->orderBy('users.name')
            ->paginate(10)
            ->withQueryString();

        // Ambil daftar pegawai aktif dari database SDM
        $sdmPegawai = [];
        try {
            $pdo = LegacyDb::pdo();
            $stmt = $pdo->query(
                "SELECT p.id, p.nip, p.nama_lengkap, COALESCE(u.email, p.email_institusi) AS email
                 FROM sdm_pegawai p
                 LEFT JOIN sdm_users u ON u.id_pegawai = p.id
                 WHERE p.is_active = 1
                 ORDER BY p.nama_lengkap"
            );
            $sdmPegawai = $stmt->fetchAll();
        } catch (\Throwable $e) {
            report($e);
        }

        return view('modules.sarpras.akun', [
            'isAdmin' => true,
            'accounts' => $accounts,
            'sarprasRoles' => $sarprasRoles,
            'sdmPegawai' => $sdmPegawai,
        ]);
    }

    public function storeAkun(Request $request): RedirectResponse
    {
        $this->requireAdmin($request);

        $validated = $request->validate([
            'sdm_pegawai_id' => ['required', 'integer'],
            'role_slug' => ['required', Rule::in(['sarpras.admin', 'sarpras.staff'])],
        ]);

        $pdo = LegacyDb::pdo();
        $stmt = $pdo->prepare(
            "SELECT p.id, p.nip, p.nama_lengkap, COALESCE(u.email, p.email_institusi) AS email
             FROM sdm_pegawai p
             LEFT JOIN sdm_users u ON u.id_pegawai = p.id
             WHERE p.id = ? LIMIT 1"
        );
        $stmt->execute([$validated['sdm_pegawai_id']]);
        $pegawai = $stmt->fetch();

        if (! $pegawai || empty($pegawai['email'])) {
            return back()->withErrors(['sdm_pegawai_id' => 'Pegawai SDM tidak ditemukan atau belum memiliki email.']);
        }

        $role = Role::firstOrCreate(
            ['slug' => $validated['role_slug']],
            [
                'name' => $validated['role_slug'] === 'sarpras.admin' ? 'Admin Sarpras' : 'Pegawai Sarpras',
                'module_slug' => 'sarpras',
            ],
        );

        $user = User::firstOrCreate(
            ['email' => $pegawai['email']],
            [
                'name' => $pegawai['nama_lengkap'],
                'password' => Hash::make(Str::random(16)),
                'is_active' => true,
            ],
        );

        // Ganti role sarpras lama jika ada, lalu pasang role baru
        $sarprasRoleIds = Role::where('module_slug', 'sarpras')->pluck('id')->all();
        $user->roles()->detach($sarprasRoleIds);
        $user->roles()->syncWithoutDetaching([$role->id]);

        Audit::log('sarpras.akun.assign', subject: $user, properties: [
            'sdm_pegawai_id' => $pegawai['id'],
            'role' => $role->slug,
        ], moduleSlug: 'sarpras');

        return redirect()->route('sarpras.akun')->with('ok', "Akun {$user->name} berhasil didaftarkan sebagai {$role->name}.");
    }

    public function revokeAkun(Request $request, User $user): RedirectResponse
    {
        $this->requireAdmin($request);

        $sarprasRoleIds = Role::where('module_slug', 'sarpras')->pluck('id')->all();
        $user->roles()->detach($sarprasRoleIds);

        Audit::log('sarpras.akun.revoke', subject: $user, moduleSlug: 'sarpras');

        return redirect()->route('sarpras.akun')->with('ok', "Akses Sarpras untuk {$user->name} dicabut.");
    }

    // ==================== DAFTAR ADUAN ====================

    public function aduanIndex(Request $request)
    {
        $this->requireAdmin($request);

        $aduans = \App\Modules\Sarpras\Models\Aduan::latest()->get();

        return view('modules.sarpras.aduan', [
            'judul' => 'Sarpras',
            'aduans' => $aduans,
            'isAdmin' => true,
        ]);
    }

    public function aduanUpdate(Request $request, \App\Modules\Sarpras\Models\Aduan $aduan): RedirectResponse
    {
        $this->requireAdmin($request);

        $action = $request->input('workflow_action');

        $loggedInName = $request->user()?->name ?? 'Admin Sarpras';

        if ($action === 'terima') {
            $data = $request->validate([
                'petugas' => 'nullable|string|max:120',
                'catatan_verifikasi' => 'nullable|string|max:1000',
            ]);
            $aduan->update([
                'status' => 'Tindakan Lapangan',
                'petugas' => trim((string) ($data['petugas'] ?? '')) ?: $loggedInName,
                'catatan_verifikasi' => $data['catatan_verifikasi'] ?? null,
                'alasan_tolak' => null,
                'verified_at' => now(),
            ]);
            Audit::log('sarpras.aduan.verify_accept', subject: $aduan, properties: ['kode_tiket' => $aduan->kode_tiket], moduleSlug: 'sarpras');

            return redirect()->route('sarpras.aduan.index')->with('ok', "Aduan {$aduan->kode_tiket} diterima dan masuk tahap Tindakan Lapangan.");
        }

        if ($action === 'tolak') {
            $data = $request->validate([
                'catatan_verifikasi' => 'required|string|max:1000',
            ]);
            $aduan->update([
                'status' => 'Ditolak',
                'petugas' => $loggedInName,
                'alasan_tolak' => $data['catatan_verifikasi'],
                'verified_at' => now(),
            ]);
            Audit::log('sarpras.aduan.verify_reject', subject: $aduan, properties: ['kode_tiket' => $aduan->kode_tiket], moduleSlug: 'sarpras');

            return redirect()->route('sarpras.aduan.index')->with('ok', "Aduan {$aduan->kode_tiket} ditolak.");
        }

        if ($action === 'selesai') {
            $data = $request->validate([
                'petugas' => 'nullable|string|max:120',
                'catatan_admin' => 'required|string|max:1000',
                'foto_selesai' => 'nullable|image|max:2048',
            ]);

            $fotoSelesaiPath = $aduan->foto_selesai_path;
            if ($request->hasFile('foto_selesai')) {
                if ($fotoSelesaiPath && \Illuminate\Support\Facades\Storage::disk('local')->exists($fotoSelesaiPath)) {
                    \Illuminate\Support\Facades\Storage::disk('local')->delete($fotoSelesaiPath);
                }
                $fotoSelesaiPath = $request->file('foto_selesai')->store('sarpras/aduan/selesai', 'local');
            }

            $aduan->update([
                'status' => 'Konfirmasi Selesai',
                'petugas' => trim((string) ($data['petugas'] ?? '')) ?: $loggedInName,
                'catatan_admin' => $data['catatan_admin'],
                'foto_selesai_path' => $fotoSelesaiPath,
                'completed_at' => now(),
            ]);
            Audit::log('sarpras.aduan.complete', subject: $aduan, properties: ['kode_tiket' => $aduan->kode_tiket], moduleSlug: 'sarpras');

            return redirect()->route('sarpras.aduan.index')->with('ok', "Aduan {$aduan->kode_tiket} telah diselesaikan.");
        }

        return redirect()->route('sarpras.aduan.index');
    }

    public function aduanBulkDestroy(Request $request): RedirectResponse
    {
        $this->requireAdmin($request);

        $ids = array_filter(array_map('intval', (array) $request->input('ids', [])));
        if ($ids !== []) {
            $items = \App\Modules\Sarpras\Models\Aduan::whereIn('id', $ids)->get();
            foreach ($items as $item) {
                if ($item->foto_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($item->foto_path)) {
                    \Illuminate\Support\Facades\Storage::disk('local')->delete($item->foto_path);
                }
                if ($item->foto_selesai_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($item->foto_selesai_path)) {
                    \Illuminate\Support\Facades\Storage::disk('local')->delete($item->foto_selesai_path);
                }
                $item->delete();
            }
            Audit::log('sarpras.aduan.bulk_delete', properties: ['count' => count($ids)], moduleSlug: 'sarpras');
        }

        return redirect()->route('sarpras.aduan.index')->with('ok', 'Aduan terpilih berhasil dihapus.');
    }

    public function aduanFoto(Request $request, \App\Modules\Sarpras\Models\Aduan $aduan)
    {
        $this->requireAdmin($request);
        abort_unless($aduan->foto_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($aduan->foto_path), 404);
        return \Illuminate\Support\Facades\Storage::disk('local')->response($aduan->foto_path);
    }

    public function aduanFotoSelesai(Request $request, \App\Modules\Sarpras\Models\Aduan $aduan)
    {
        $this->requireAdmin($request);
        abort_unless($aduan->foto_selesai_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($aduan->foto_selesai_path), 404);
        return \Illuminate\Support\Facades\Storage::disk('local')->response($aduan->foto_selesai_path);
    }

    // ==================== DAFTAR PEMINJAMAN ====================

    public function peminjamanIndex(Request $request)
    {
        $isAdmin = self::isAdmin($request);
        $peminjamans = \App\Modules\Sarpras\Models\Aduan::where('jenis', 'Pengajuan Alat')
            ->latest()
            ->get();

        return view('modules.sarpras.peminjaman', [
            'judul' => 'Sarana & Prasarana',
            'peminjamans' => $peminjamans,
            'isAdmin' => $isAdmin,
        ]);
    }
}
