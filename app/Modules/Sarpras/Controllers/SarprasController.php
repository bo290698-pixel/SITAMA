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

        $userName = $request->user()?->name;
        $allUserPengajuan = \App\Modules\Sarpras\Models\Aduan::where('jenis', 'Pengajuan Barang')
            ->where('nama_pelapor', $userName)
            ->get(['detail']);
        $totalNominalPengajuan = 0;
        foreach ($allUserPengajuan as $pgRow) {
            if (preg_match('/Total:\s*Rp([\d\.]+)/u', (string) $pgRow->detail, $mTot)) {
                $totalNominalPengajuan += (int) str_replace('.', '', $mTot[1]);
            }
        }

        $pegawaiStats = [
            'total_peminjaman' => \App\Modules\Sarpras\Models\Aduan::where('jenis', 'Pengajuan Alat')->where('nama_pelapor', $userName)->count(),
            'total_pengajuan' => $allUserPengajuan->count(),
            'total_nominal_pengajuan' => $totalNominalPengajuan,
        ];
        $recentPeminjaman = \App\Modules\Sarpras\Models\Aduan::where('jenis', 'Pengajuan Alat')
            ->where('nama_pelapor', $userName)
            ->latest()
            ->limit(5)
            ->get();
        $recentPengajuan = \App\Modules\Sarpras\Models\Aduan::where('jenis', 'Pengajuan Barang')
            ->where('nama_pelapor', $userName)
            ->latest()
            ->limit(5)
            ->get();

        return view('modules.sarpras.dashboard', [
            'isAdmin' => $isAdmin,
            'stats' => $stats,
            'byKategori' => $byKategori,
            'recentAsets' => $recentAsets,
            'pegawaiStats' => $pegawaiStats,
            'recentPeminjaman' => $recentPeminjaman,
            'recentPengajuan' => $recentPengajuan,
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

        $nama = $ruang->nama;
        Audit::log('sarpras.ruang.delete', subject: $ruang, properties: ['nama' => $nama], moduleSlug: 'sarpras');
        $ruang->delete();

        return redirect()->route('sarpras.ruang')->with('ok', "Ruang {$nama} berhasil dihapus.");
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

        return Storage::disk('local')->response($kawasan->foto, null, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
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

        $nama = $kawasan->nama;
        if ($kawasan->foto && Storage::disk('local')->exists($kawasan->foto)) {
            Storage::disk('local')->delete($kawasan->foto);
        }
        Audit::log('sarpras.kawasan.delete', subject: $kawasan, properties: ['nama' => $nama], moduleSlug: 'sarpras');
        $kawasan->delete();

        return redirect()->route('sarpras.kawasan')->with('ok', "Kawasan {$nama} berhasil dihapus.");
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

        $nama = $kategori->nama;
        Audit::log('sarpras.kategori.delete', subject: $kategori, properties: ['nama' => $nama], moduleSlug: 'sarpras');
        $kategori->delete();

        return redirect()->route('sarpras.master')->with('ok', "Kategori {$nama} berhasil dihapus.");
    }

    public function downloadMasterTemplate(Request $request, string $type = 'all')
    {
        $this->requireAdmin($request);

        $sheets = [
            'Kategori' => [
                ['kode', 'nama'],
                ['ATK', 'Alat Tulis Kantor'],
            ],
            'Kawasan' => [
                ['kode', 'nama', 'luas', 'latitude', 'longitude', 'keterangan'],
                ['KW-05', 'Kompleks Baru', '500 m2', '-7.8400', '110.4400', 'Deskripsi kawasan'],
            ],
            'Ruang' => [
                ['kode', 'nama', 'kawasan', 'kapasitas', 'kondisi', 'penanggung_jawab'],
                ['R-102', 'Ruang Kuliah 2', 'Kompleks Kuden', '40', 'baik', 'Admin Sarpras'],
            ],
            'Inventaris' => [
                ['nama', 'kategori', 'lokasi', 'kondisi', 'penanggung_jawab', 'status'],
                ['Kursi Kuliah', 'Furnitur', 'Ruang Kelas 1', 'baik', 'Admin Sarpras', 'tersedia'],
            ],
        ];

        $tmpFile = \App\Modules\Sarpras\Services\MasterXlsxService::createTempWorkbook($sheets);

        return response()->download(
            $tmpFile,
            'template-master-data-sarpras.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    public function importMasterData(Request $request): RedirectResponse
    {
        $this->requireAdmin($request);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
        ], [
            'file.mimes' => 'File harus berformat Excel (.xlsx).',
        ]);

        $sheets = \App\Modules\Sarpras\Services\MasterXlsxService::readWorkbook($request->file('file')->getRealPath());
        if ($sheets === []) {
            return back()->withErrors(['file' => 'File Excel kosong atau tidak memiliki sheet yang valid.']);
        }

        $kodeSetting = KodeSetting::current();
        $counts = ['kategori' => 0, 'kawasan' => 0, 'ruang' => 0, 'inventaris' => 0];

        $toAssoc = function (array $rows): array {
            if (count($rows) < 2) {
                return [];
            }
            $header = array_map(fn ($h) => strtolower(trim((string) $h)), $rows[0]);
            $out = [];
            for ($i = 1; $i < count($rows); $i++) {
                $r = $rows[$i];
                if (count(array_filter($r, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }
                $assoc = [];
                foreach ($header as $idx => $key) {
                    $assoc[$key] = isset($r[$idx]) ? trim((string) $r[$idx]) : '';
                }
                $out[] = $assoc;
            }
            return $out;
        };

        // Urutan impor: Kategori -> Kawasan -> Ruang -> Inventaris (agar relasi langsung cocok)
        foreach ($sheets as $sheetName => $rows) {
            $key = strtolower(trim($sheetName));
            if ($key === 'kategori') {
                foreach ($toAssoc($rows) as $item) {
                    if (! empty($item['kode']) && ! empty($item['nama'])) {
                        Kategori::updateOrCreate(['kode' => strtoupper($item['kode'])], ['nama' => $item['nama'], 'is_active' => true]);
                        $counts['kategori']++;
                    }
                }
            }
        }
        foreach ($sheets as $sheetName => $rows) {
            $key = strtolower(trim($sheetName));
            if ($key === 'kawasan') {
                foreach ($toAssoc($rows) as $item) {
                    if (! empty($item['kode']) && ! empty($item['nama'])) {
                        Kawasan::updateOrCreate(['kode' => $item['kode']], [
                            'nama' => $item['nama'],
                            'luas' => $item['luas'] ?: null,
                            'latitude' => is_numeric($item['latitude'] ?? null) ? (float) $item['latitude'] : null,
                            'longitude' => is_numeric($item['longitude'] ?? null) ? (float) $item['longitude'] : null,
                            'keterangan' => $item['keterangan'] ?: null,
                            'is_active' => true,
                        ]);
                        $counts['kawasan']++;
                    }
                }
            }
        }
        foreach ($sheets as $sheetName => $rows) {
            $key = strtolower(trim($sheetName));
            if ($key === 'ruang') {
                foreach ($toAssoc($rows) as $item) {
                    if (! empty($item['kode']) && ! empty($item['nama'])) {
                        $kw = ! empty($item['kawasan']) ? Kawasan::where('nama', $item['kawasan'])->first() : null;
                        Ruang::updateOrCreate(['kode' => $item['kode']], [
                            'nama' => $item['nama'],
                            'kawasan_id' => $kw?->id,
                            'kapasitas' => is_numeric($item['kapasitas'] ?? null) ? (int) $item['kapasitas'] : null,
                            'kondisi' => in_array($item['kondisi'] ?? '', ['baik', 'rusak_ringan', 'rusak_berat'], true) ? $item['kondisi'] : 'baik',
                            'penanggung_jawab' => $item['penanggung_jawab'] ?: null,
                            'is_active' => true,
                        ]);
                        $counts['ruang']++;
                    }
                }
            }
        }
        foreach ($sheets as $sheetName => $rows) {
            $key = strtolower(trim($sheetName));
            if ($key === 'inventaris') {
                foreach ($toAssoc($rows) as $item) {
                    if (! empty($item['nama'])) {
                        $katNama = $item['kategori'] ?: 'Lainnya';
                        $kat = Kategori::where('nama', $katNama)->first();
                        Aset::create([
                            'kode' => $kodeSetting->generateNextCode($kat?->kode),
                            'nama' => $item['nama'],
                            'kategori' => $katNama,
                            'lokasi' => $item['lokasi'] ?: null,
                            'kondisi' => in_array($item['kondisi'] ?? '', ['baik', 'rusak_ringan', 'rusak_berat'], true) ? $item['kondisi'] : 'baik',
                            'penanggung_jawab' => $item['penanggung_jawab'] ?: null,
                            'status' => in_array($item['status'] ?? '', ['tersedia', 'dipinjam', 'diperbaiki'], true) ? $item['status'] : 'tersedia',
                        ]);
                        $counts['inventaris']++;
                    }
                }
            }
        }

        $total = array_sum($counts);
        Audit::log('sarpras.master.import', properties: $counts, moduleSlug: 'sarpras');

        return back()->with('ok', "Import selesai ({$total} data): {$counts['kategori']} Kategori, {$counts['kawasan']} Kawasan, {$counts['ruang']} Ruang, {$counts['inventaris']} Inventaris.");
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

        // Ambil seluruh daftar pegawai dari database SDM (tanpa filter is_active)
        $sdmPegawai = [];
        try {
            $pdo = LegacyDb::pdo();
            $stmt = $pdo->query(
                "SELECT p.id_pegawai AS id, p.nip, p.nama_lengkap, COALESCE(u.email, p.email_institusi) AS email
                 FROM sdm_pegawai p
                 LEFT JOIN sdm_users u ON u.id_pegawai = p.id_pegawai
                 WHERE COALESCE(u.email, p.email_institusi) IS NOT NULL
                   AND COALESCE(u.email, p.email_institusi) <> ''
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

        $allowedRoles = Role::where('module_slug', 'sarpras')->pluck('slug')->all();
        if (empty($allowedRoles)) {
            $allowedRoles = ['sarpras.admin', 'sarpras.staff'];
        }

        $pegawaiIds = array_values(array_unique(array_filter(array_map('intval',
            (array) ($request->input('sdm_pegawai_ids') ?: ($request->filled('sdm_pegawai_id') ? [$request->input('sdm_pegawai_id')] : []))
        ))));
        $roleSlugs = array_values(array_unique(array_filter(array_map('strval',
            (array) ($request->input('role_slugs') ?: ($request->filled('role_slug') ? [$request->input('role_slug')] : []))
        ))));

        $request->merge([
            'sdm_pegawai_ids' => $pegawaiIds,
            'role_slugs' => $roleSlugs,
        ]);

        $validated = $request->validate([
            'sdm_pegawai_ids' => ['required', 'array', 'min:1'],
            'sdm_pegawai_ids.*' => ['integer'],
            'role_slugs' => ['required', 'array', 'min:1'],
            'role_slugs.*' => [Rule::in($allowedRoles)],
        ], [
            'sdm_pegawai_ids.required' => 'Pilih minimal satu pegawai dari SDM.',
            'sdm_pegawai_ids.min' => 'Pilih minimal satu pegawai dari SDM.',
            'role_slugs.required' => 'Pilih minimal satu peran Sarpras.',
            'role_slugs.min' => 'Pilih minimal satu peran Sarpras.',
        ]);

        $pdo = LegacyDb::pdo();
        $placeholders = implode(',', array_fill(0, count($validated['sdm_pegawai_ids']), '?'));
        $stmt = $pdo->prepare(
            "SELECT p.id_pegawai AS id, p.nip, p.nama_lengkap, COALESCE(u.email, p.email_institusi) AS email
             FROM sdm_pegawai p
             LEFT JOIN sdm_users u ON u.id_pegawai = p.id_pegawai
             WHERE p.id_pegawai IN ($placeholders)"
        );
        $stmt->execute($validated['sdm_pegawai_ids']);
        $pegawaiRows = array_filter($stmt->fetchAll(), fn ($p) => ! empty($p['email']));

        if (empty($pegawaiRows)) {
            return back()->withErrors(['sdm_pegawai_ids' => 'Pegawai SDM tidak ditemukan atau belum memiliki email.']);
        }

        $roles = Role::where('module_slug', 'sarpras')
            ->whereIn('slug', $validated['role_slugs'])
            ->get();

        $sarprasRoleIds = Role::where('module_slug', 'sarpras')->pluck('id')->all();
        $roleIdsToAttach = $roles->pluck('id')->all();
        $registeredCount = 0;

        foreach ($pegawaiRows as $pegawai) {
            $user = User::firstOrCreate(
                ['email' => $pegawai['email']],
                [
                    'id_pegawai' => $pegawai['id'],
                    'name' => $pegawai['nama_lengkap'],
                    'password' => Hash::make(Str::random(16)),
                    'is_active' => true,
                ],
            );

            if (empty($user->id_pegawai)) {
                $user->forceFill(['id_pegawai' => $pegawai['id']])->save();
            }

            $user->roles()->detach($sarprasRoleIds);
            $user->roles()->syncWithoutDetaching($roleIdsToAttach);

            Audit::log('sarpras.akun.assign', subject: $user, properties: [
                'sdm_pegawai_id' => $pegawai['id'],
                'roles' => $validated['role_slugs'],
            ], moduleSlug: 'sarpras');

            $registeredCount++;
        }

        $roleLabel = $roles->pluck('name')->implode(', ');
        return redirect()->route('sarpras.akun')
            ->with('ok', "{$registeredCount} akun berhasil didaftarkan ({$roleLabel}).");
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

        $aduans = \App\Modules\Sarpras\Models\Aduan::whereNotIn('jenis', [
            'Pengajuan Alat',
            'Pengajuan Barang',
            'Peminjaman Ruang',
        ])->latest()->get();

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
            $updatePayload = [
                'status' => 'Tindakan Lapangan',
                'petugas' => trim((string) ($data['petugas'] ?? '')) ?: $loggedInName,
                'catatan_verifikasi' => $data['catatan_verifikasi'] ?? null,
                'alasan_tolak' => null,
                'verified_at' => now(),
            ];

            // Sinkron otomatis ke Google Calendar saat Peminjaman Ruang disetujui
            if ($aduan->jenis === 'Peminjaman Ruang' && ! $aduan->gcal_event_id) {
                if (preg_match('/\((\d{2}\/\d{2}\/\d{4}\s+\d{2}:\d{2})\s+s\/d\s+(\d{2}\/\d{2}\/\d{4}\s+\d{2}:\d{2})\)/', (string) $aduan->detail, $mW)) {
                    try {
                        $tz = config('app.timezone', 'Asia/Jakarta');
                        $start = \Carbon\Carbon::createFromFormat('d/m/Y H:i', $mW[1], $tz);
                        $end = \Carbon\Carbon::createFromFormat('d/m/Y H:i', $mW[2], $tz);
                        $ruangNama = trim(str_replace($mW[0], '', (string) $aduan->detail));
                        $desc = "Kode: {$aduan->kode_tiket}\nPeminjam: {$aduan->nama_pelapor}";
                        if ($aduan->catatan_admin) {
                            $desc .= "\nCatatan: {$aduan->catatan_admin}";
                        }
                        $gcal = app(\App\Modules\Sarpras\Services\GoogleCalendarService::class);
                        $eventId = $gcal->createEvent(
                            "[Pinjam Ruang] {$ruangNama} — {$aduan->nama_pelapor}",
                            "{$ruangNama}, {$aduan->kawasan}",
                            $desc,
                            $start,
                            $end
                        );
                        if ($eventId) {
                            $updatePayload['gcal_event_id'] = $eventId;
                        }
                    } catch (\Throwable $e) {
                        report($e);
                    }
                }
            }

            $aduan->update($updatePayload);
            Audit::log('sarpras.aduan.verify_accept', subject: $aduan, properties: ['kode_tiket' => $aduan->kode_tiket], moduleSlug: 'sarpras');

            return redirect()->route('sarpras.aduan.index')->with('ok', "Aduan {$aduan->kode_tiket} diterima dan masuk tahap Tindakan Lapangan.");
        }

        if ($action === 'tolak') {
            $data = $request->validate([
                'catatan_verifikasi' => 'required|string|max:1000',
            ]);
            if ($aduan->gcal_event_id) {
                app(\App\Modules\Sarpras\Services\GoogleCalendarService::class)->deleteEvent($aduan->gcal_event_id);
            }
            $aduan->update([
                'status' => 'Ditolak',
                'petugas' => $loggedInName,
                'alasan_tolak' => $data['catatan_verifikasi'],
                'gcal_event_id' => null,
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

    public function aduanDestroy(Request $request, \App\Modules\Sarpras\Models\Aduan $aduan): RedirectResponse
    {
        $isAdmin = self::isAdmin($request);
        if (! $isAdmin && $aduan->nama_pelapor !== $request->user()?->name) {
            abort(403, 'Anda tidak berhak menghapus data ini.');
        }

        if ($aduan->gcal_event_id) {
            app(\App\Modules\Sarpras\Services\GoogleCalendarService::class)->deleteEvent($aduan->gcal_event_id);
        }
        if ($aduan->foto_path && Storage::disk('local')->exists($aduan->foto_path)) {
            Storage::disk('local')->delete($aduan->foto_path);
        }
        if ($aduan->foto_selesai_path && Storage::disk('local')->exists($aduan->foto_selesai_path)) {
            Storage::disk('local')->delete($aduan->foto_selesai_path);
        }

        $kode = $aduan->kode_tiket;
        Audit::log('sarpras.aduan.delete', subject: $aduan, properties: ['kode_tiket' => $kode, 'jenis' => $aduan->jenis], moduleSlug: 'sarpras');
        $aduan->delete();

        return back()->with('ok', "Data {$kode} berhasil dihapus.");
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
        $barangs = Aset::orderBy('nama')->get(['id', 'kode', 'nama', 'lokasi', 'status']);

        return view('modules.sarpras.peminjaman', [
            'judul' => 'Sarana & Prasarana',
            'peminjamans' => $peminjamans,
            'barangs' => $barangs,
            'isAdmin' => $isAdmin,
        ]);
    }

    public function peminjamanStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode_tiket' => 'nullable|string|max:32',
            'aset_ids' => 'required|array|min:1',
            'aset_ids.*' => 'exists:sarpras_aset,id',
            'waktu_selesai' => 'required|date|after:now',
            'catatan' => 'nullable|string|max:1000',
        ]);

        $asets = Aset::whereIn('id', array_unique($data['aset_ids']))->get();
        // Waktu mulai selalu diambil dari server (tidak bisa diubah user)
        $mulai = now()->format('d/m/Y H:i');
        $selesai = \Carbon\Carbon::parse($data['waktu_selesai'])->format('d/m/Y H:i');

        $barangListText = $asets->map(fn ($a) => "{$a->kode} - {$a->nama}")->implode(', ');
        $detail = $barangListText;

        $requestedKode = trim((string) ($data['kode_tiket'] ?? ''));
        if ($requestedKode !== '' && preg_match('/^[A-Za-z0-9]{8}$/', $requestedKode) && ! \App\Modules\Sarpras\Models\Aduan::where('kode_tiket', $requestedKode)->exists()) {
            $kode = $requestedKode;
        } else {
            $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
            do {
                $kode = '';
                for ($i = 0; $i < 8; $i++) {
                    $kode .= $chars[random_int(0, 61)];
                }
            } while (\App\Modules\Sarpras\Models\Aduan::where('kode_tiket', $kode)->exists());
        }

        $isAdmin = self::isAdmin($request);
        $aduan = \App\Modules\Sarpras\Models\Aduan::create([
            'kode_tiket' => $kode,
            'nama_pelapor' => $request->user()?->name ?? 'Pegawai STITMA',
            'no_wa' => '-',
            'kawasan' => $asets->pluck('lokasi')->filter()->unique()->implode(', ') ?: 'Gudang Sarpras',
            'jenis' => 'Pengajuan Alat',
            'detail' => $detail,
            'catatan_admin' => ! empty($data['catatan']) ? trim($data['catatan']) : null,
            'status' => $isAdmin ? 'Tindakan Lapangan' : 'Kirim Laporan',
            'petugas' => $isAdmin ? ($request->user()?->name ?? 'Admin Sarpras') : null,
            'verified_at' => $isAdmin ? now() : null,
        ]);

        Audit::log('sarpras.peminjaman.create', subject: $aduan, properties: [
            'kode_tiket' => $kode,
            'aset_ids' => $asets->pluck('id')->all(),
            'auto_accepted' => $isAdmin,
        ], moduleSlug: 'sarpras');

        $msg = $isAdmin
            ? "Peminjaman ({$kode}) berhasil ditambahkan & otomatis diterima."
            : "Pengajuan peminjaman ({$kode}) berisi {$asets->count()} barang berhasil dikirim.";

        return redirect()->route('sarpras.peminjaman.index')->with('ok', $msg);
    }

    // ==================== PENGAJUAN BARANG ====================

    private function resolveUserBagianFromSdm(Request $request): string
    {
        $user = $request->user();
        if (! $user) {
            return '';
        }

        try {
            $pdo = LegacyDb::pdo();
            if (! empty($user->id_pegawai)) {
                $stmt = $pdo->prepare(
                    "SELECT m.nama_unit
                     FROM sdm_pegawai p
                     LEFT JOIN sdm_master_unit m ON m.id_unit = p.id_unit
                     WHERE p.id_pegawai = ?
                     LIMIT 1"
                );
                $stmt->execute([$user->id_pegawai]);
                $row = $stmt->fetch();
                if ($row && ! empty($row['nama_unit'])) {
                    return (string) $row['nama_unit'];
                }
            }

            $email = $user->email;
            $stmt = $pdo->prepare(
                "SELECT m.nama_unit
                 FROM sdm_pegawai p
                 LEFT JOIN sdm_users u ON u.id_pegawai = p.id_pegawai
                 LEFT JOIN sdm_master_unit m ON m.id_unit = p.id_unit
                 WHERE (u.email = ? OR p.email_institusi = ?)
                 LIMIT 1"
            );
            $stmt->execute([$email, $email]);
            $row = $stmt->fetch();
            if ($row && ! empty($row['nama_unit'])) {
                return (string) $row['nama_unit'];
            }
        } catch (\Throwable $e) {
            // Abaikan jika tabel SDM tidak tersedia
        }

        return '';
    }

    public function pengajuanIndex(Request $request)
    {
        $isAdmin = self::isAdmin($request);
        $pengajuans = \App\Modules\Sarpras\Models\Aduan::where('jenis', 'Pengajuan Barang')
            ->latest()
            ->get();
        $kawasans = Kawasan::where('is_active', true)->orderBy('kode')->pluck('nama')->all();
        $userBagian = $this->resolveUserBagianFromSdm($request);

        return view('modules.sarpras.pengajuan', [
            'judul' => 'Sarana & Prasarana',
            'pengajuans' => $pengajuans,
            'kawasans' => $kawasans,
            'userBagian' => $userBagian,
            'isAdmin' => $isAdmin,
        ]);
    }

    public function pengajuanStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bagian' => 'nullable|string|max:120',
            'kawasan' => 'required|string|max:120',
            'items' => 'required|array|min:1',
            'items.*.nama' => 'required|string|max:160',
            'items.*.jumlah' => 'required|integer|min:1|max:999',
            'items.*.harga' => 'required|numeric|min:0',
            'catatan' => 'nullable|string|max:1000',
        ]);

        $bagian = $this->resolveUserBagianFromSdm($request) ?: (trim((string) ($data['bagian'] ?? '')) ?: 'Umum');

        $total = 0;
        $lines = [];
        foreach ($data['items'] as $it) {
            $qty = (int) $it['jumlah'];
            $harga = (int) $it['harga'];
            $sub = $qty * $harga;
            $total += $sub;
            $lines[] = "{$it['nama']} ({$qty} x Rp" . number_format($harga, 0, ',', '.') . ')';
        }
        $totalFmt = 'Rp' . number_format($total, 0, ',', '.');
        $detail = "[{$bagian}] " . implode(', ', $lines) . " · Total: {$totalFmt}";

        $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
        do {
            $kode = '';
            for ($i = 0; $i < 8; $i++) {
                $kode .= $chars[random_int(0, 61)];
            }
        } while (\App\Modules\Sarpras\Models\Aduan::where('kode_tiket', $kode)->exists());

        $aduan = \App\Modules\Sarpras\Models\Aduan::create([
            'kode_tiket' => $kode,
            'nama_pelapor' => $request->user()?->name ?? 'Pegawai STITMA',
            'no_wa' => '-',
            'kawasan' => $data['kawasan'],
            'jenis' => 'Pengajuan Barang',
            'detail' => $detail,
            'catatan_admin' => ! empty($data['catatan']) ? trim($data['catatan']) : null,
            'status' => 'Kirim Laporan',
        ]);

        Audit::log('sarpras.pengajuan.create', subject: $aduan, properties: [
            'kode_tiket' => $kode,
            'bagian' => $bagian,
            'total' => $total,
            'item_count' => count($data['items']),
        ], moduleSlug: 'sarpras');

        return redirect()->route('sarpras.pengajuan.index')->with('ok', "Pengajuan barang ({$kode}) · {$totalFmt} berhasil dikirim.");
    }

    // ==================== PEMINJAMAN RUANG ====================

    public function peminjamanRuangIndex(Request $request)
    {
        $isAdmin = self::isAdmin($request);
        $peminjamans = \App\Modules\Sarpras\Models\Aduan::where('jenis', 'Peminjaman Ruang')
            ->latest()
            ->get();
        $ruangs = Ruang::with('kawasan')
            ->where('is_active', true)
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama', 'kawasan_id', 'kapasitas']);

        return view('modules.sarpras.peminjaman-ruang', [
            'judul' => 'Sarana & Prasarana',
            'peminjamans' => $peminjamans,
            'ruangs' => $ruangs,
            'isAdmin' => $isAdmin,
        ]);
    }

    public function peminjamanRuangStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode_tiket' => 'nullable|string|max:32',
            'ruang_id' => 'required|exists:sarpras_ruang,id',
            'waktu_mulai' => 'required|date',
            'waktu_selesai' => 'required|date|after:waktu_mulai',
            'catatan' => 'nullable|string|max:1000',
        ]);

        $ruang = Ruang::with('kawasan')->findOrFail($data['ruang_id']);
        $mulai = \Carbon\Carbon::parse($data['waktu_mulai'])->format('d/m/Y H:i');
        $selesai = \Carbon\Carbon::parse($data['waktu_selesai'])->format('d/m/Y H:i');

        $requestedKode = trim((string) ($data['kode_tiket'] ?? ''));
        if ($requestedKode !== '' && preg_match('/^[A-Za-z0-9]{8}$/', $requestedKode) && ! \App\Modules\Sarpras\Models\Aduan::where('kode_tiket', $requestedKode)->exists()) {
            $kode = $requestedKode;
        } else {
            $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
            do {
                $kode = '';
                for ($i = 0; $i < 8; $i++) {
                    $kode .= $chars[random_int(0, 61)];
                }
            } while (\App\Modules\Sarpras\Models\Aduan::where('kode_tiket', $kode)->exists());
        }

        $isAdmin = self::isAdmin($request);
        $gcalEventId = null;
        if ($isAdmin) {
            try {
                $tz = config('app.timezone', 'Asia/Jakarta');
                $startCarbon = \Carbon\Carbon::parse($data['waktu_mulai'], $tz);
                $endCarbon = \Carbon\Carbon::parse($data['waktu_selesai'], $tz);
                $desc = "Kode: {$kode}\nPeminjam: " . ($request->user()?->name ?? 'Admin Sarpras');
                if (! empty($data['catatan'])) {
                    $desc .= "\nCatatan: " . trim($data['catatan']);
                }
                $gcalEventId = app(\App\Modules\Sarpras\Services\GoogleCalendarService::class)->createEvent(
                    "[Pinjam Ruang] {$ruang->kode} - {$ruang->nama}",
                    "{$ruang->nama}, " . ($ruang->kawasan?->nama ?? ''),
                    $desc,
                    $startCarbon,
                    $endCarbon
                );
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $aduan = \App\Modules\Sarpras\Models\Aduan::create([
            'kode_tiket' => $kode,
            'nama_pelapor' => $request->user()?->name ?? 'Pegawai STITMA',
            'no_wa' => '-',
            'kawasan' => $ruang->kawasan?->nama ?? $ruang->nama,
            'jenis' => 'Peminjaman Ruang',
            'detail' => "{$ruang->kode} - {$ruang->nama} ({$mulai} s/d {$selesai})",
            'catatan_admin' => ! empty($data['catatan']) ? trim($data['catatan']) : null,
            'status' => $isAdmin ? 'Tindakan Lapangan' : 'Kirim Laporan',
            'petugas' => $isAdmin ? ($request->user()?->name ?? 'Admin Sarpras') : null,
            'gcal_event_id' => $gcalEventId,
            'verified_at' => $isAdmin ? now() : null,
        ]);

        Audit::log('sarpras.peminjaman_ruang.create', subject: $aduan, properties: [
            'kode_tiket' => $kode,
            'ruang_id' => $ruang->id,
            'auto_accepted' => $isAdmin,
        ], moduleSlug: 'sarpras');

        $msg = $isAdmin
            ? "Peminjaman ruang ({$kode}) berhasil ditambahkan & otomatis diterima."
            : "Pengajuan peminjaman ruang ({$kode}) berhasil dikirim.";

        return redirect()->route('sarpras.peminjaman_ruang.index')->with('ok', $msg);
    }
}
