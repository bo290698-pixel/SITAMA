<?php

namespace App\Modules\Kontroling\Controllers;

use App\Core\Audit\Audit;
use App\Http\Controllers\Controller;
use App\Modules\Kontroling\Models\Tugas;
use App\Modules\Sarpras\Models\Aduan;
use App\Modules\Sarpras\Models\Aset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Dashboard agregat lintas modul (PRD §4.1 #7).
 * - SDM: data real dari DB legacy (sdm_*)
 * - Sarpras: data real dari modul Sarpras (sarpras_*)
 * - Keuangan: modul belum dibangun → panel degradasi halus (PRD §9.3)
 */
class DashboardController extends Controller
{
    public function dashboard(Request $request)
    {
        $sdm = $this->sdmStats();
        $sarpras = $this->sarprasStats();
        $keuangan = $this->keuanganStats();

        $tugas = Tugas::query()
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->modul, fn ($q, $m) => $q->where('modul', $m))
            ->when($request->q, fn ($q, $s) => $q->where('judul', 'like', "%{$s}%"))
            ->orderByRaw("CASE status WHEN 'belum_selesai' THEN 0 WHEN 'proses' THEN 1 ELSE 2 END")
            ->orderBy('tenggat')
            ->paginate(10)
            ->withQueryString();

        return view('modules.kontroling.dashboard', [
            'sdm' => $sdm,
            'sarpras' => $sarpras,
            'keuangan' => $keuangan,
            'tren' => $this->trenKehadiran(),
            'tugas' => $tugas,
            'modul' => Tugas::MODUL,
            'statusList' => Tugas::STATUS,
            'filters' => $request->only(['status', 'modul', 'q']),
            'editing' => $request->filled('edit') ? Tugas::findOrFail($request->edit) : null,
        ]);
    }

    public function modulStats(string $slug)
    {
        $detail = match ($slug) {
            'sdm' => $this->sdmDetailStats(),
            'keuangan' => $this->keuanganDetailStats(),
            'sarpras' => $this->sarprasDetailStats(),
            default => abort(404),
        };

        return view('modules.kontroling.modul', [
            'slug' => $slug,
            'detail' => $detail,
        ]);
    }

    public function simpanTugas(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'edit' => ['nullable', 'integer', 'exists:ctrl_tugas,id'],
            'judul' => ['required', 'string', 'max:200'],
            'modul' => ['required', Rule::in(array_keys(Tugas::MODUL))],
            'pic' => ['required', 'string', 'max:120'],
            'tenggat' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_keys(Tugas::STATUS))],
        ]);

        $editId = $data['edit'] ?? null;
        unset($data['edit']);

        if ($editId !== null) {
            $tugas = Tugas::findOrFail($editId);
            $user = $request->user();

            // Cegah IDOR: hanya pembuat tugas atau superadmin yang boleh mengubah
            if (! $user->isSuperadmin() && $tugas->user_id !== null && (int) $tugas->user_id !== (int) $user->id) {
                Audit::log('access.denied', subject: $tugas, properties: [
                    'action' => 'kontroling.tugas.update',
                ], moduleSlug: 'kontroling');

                abort(403, 'Anda tidak berwenang mengubah tugas ini.');
            }

            $tugas->update($data);
            $action = 'kontroling.tugas.update';
        } else {
            $tugas = Tugas::create($data + ['user_id' => $request->user()->id]);
            $action = 'kontroling.tugas.create';
        }

        Audit::log($action, subject: $tugas, properties: ['data' => $data], moduleSlug: 'kontroling');

        return redirect()->route('kontroling.dashboard')->with('ok', 'Tugas berhasil disimpan.');
    }

    // ---------- Agregasi ----------

    private function sdmStats(): array
    {
        $pdo = \App\Modules\Sdm\Compat\LegacyDb::pdo();

        $pegawai = (int) $pdo->query("SELECT COUNT(*) FROM sdm_pegawai WHERE is_active = 1")->fetchColumn();
        $hadir = (int) $pdo->query("SELECT COUNT(*) FROM sdm_presensi_log WHERE tgl_presensi = CURDATE() AND status_kehadiran = 'Hadir'")->fetchColumn();
        $izinPending = (int) $pdo->query("SELECT COUNT(*) FROM sdm_izin WHERE status = 'Pending'")->fetchColumn();
        $cutiPending = (int) $pdo->query("SELECT COUNT(*) FROM sdm_izin_cuti WHERE status_approval = 'Pending'")->fetchColumn();

        $dosen = (int) $pdo->query("SELECT COUNT(*) FROM sdm_pegawai WHERE kategori_pegawai = 'Dosen' AND is_active = 1")->fetchColumn();
        $tendik = (int) $pdo->query("SELECT COUNT(*) FROM sdm_pegawai WHERE kategori_pegawai != 'Dosen' AND is_active = 1")->fetchColumn();

        return [
            'pegawai_aktif' => $pegawai,
            'hadir_hari_ini' => $hadir,
            'hadir_persen' => $pegawai > 0 ? (int) round($hadir / $pegawai * 100) : 0,
            'izin_pending' => $izinPending,
            'cuti_pending' => $cutiPending,
            'dosen' => $dosen,
            'tendik' => $tendik,
        ];
    }

    private function sarprasStats(): array
    {
        return [
            'total' => Aset::count(),
            'baik' => Aset::where('kondisi', 'baik')->count(),
            'perlu_perbaikan' => Aset::whereIn('kondisi', ['rusak_ringan', 'rusak_berat'])->count(),
            'dipinjam' => Aset::where('status', 'dipinjam')->count(),
        ];
    }

    private function keuanganStats(): array
    {
        try {
            $pdo = \App\Modules\Keuangan\Compat\LegacyDb::pdo();
            $pagu = (float) $pdo->query("SELECT COALESCE(SUM(pagu_anggaran), 0) FROM keu_unit_kerja")->fetchColumn();
            $anggaran = (float) $pdo->query("SELECT COALESCE(SUM(nominal), 0) FROM keu_pengajuan WHERE status IN ('approved', 'completed')")->fetchColumn();
            $realisasi = (float) $pdo->query("SELECT COALESCE(SUM(total_realisasi), 0) FROM keu_laporan WHERE status IN ('approved', 'completed')")->fetchColumn();
            $pengajuanBaru = (int) $pdo->query("SELECT COUNT(*) FROM keu_pengajuan WHERE status = 'submitted'")->fetchColumn();
            $lpjMenunggu = (int) $pdo->query("SELECT COUNT(*) FROM keu_laporan WHERE status = 'submitted'")->fetchColumn();

            return [
                'tersedia' => true,
                'pagu' => $pagu,
                'anggaran' => $anggaran > 0 ? $anggaran : $pagu,
                'realisasi' => $realisasi,
                'pengajuan_baru' => $pengajuanBaru,
                'menunggu_persetujuan' => $pengajuanBaru + $lpjMenunggu,
            ];
        } catch (\Throwable $e) {
            return [
                'tersedia' => false,
                'pagu' => 0,
                'anggaran' => 0,
                'realisasi' => 0,
                'pengajuan_baru' => 0,
                'menunggu_persetujuan' => 0,
            ];
        }
    }

    private function sdmDetailStats(): array
    {
        $pdo = \App\Modules\Sdm\Compat\LegacyDb::pdo();
        $summary = $this->sdmStats();

        $izinBulan = (int) $pdo->query("SELECT COUNT(*) FROM sdm_presensi_log WHERE MONTH(tgl_presensi) = MONTH(CURDATE()) AND YEAR(tgl_presensi) = YEAR(CURDATE()) AND status_kehadiran IN ('Izin','Sakit')")->fetchColumn();
        $cutiBulan = (int) $pdo->query("SELECT COUNT(*) FROM sdm_presensi_log WHERE MONTH(tgl_presensi) = MONTH(CURDATE()) AND YEAR(tgl_presensi) = YEAR(CURDATE()) AND status_kehadiran = 'Cuti'")->fetchColumn();
        $alphaBulan = (int) $pdo->query("SELECT COUNT(*) FROM sdm_presensi_log WHERE MONTH(tgl_presensi) = MONTH(CURDATE()) AND YEAR(tgl_presensi) = YEAR(CURDATE()) AND status_kehadiran = 'Alpha'")->fetchColumn();

        $pendingList = $pdo->query(
            "SELECT i.jenis_izin, i.tgl_mulai, i.tgl_selesai, i.status, p.nama_lengkap, p.nip
             FROM sdm_izin i
             JOIN sdm_pegawai p ON p.id_pegawai = i.id_pegawai
             WHERE i.status = 'Pending'
             ORDER BY i.id_izin DESC LIMIT 10"
        )->fetchAll();

        $byStatus = $pdo->query(
            "SELECT COALESCE(NULLIF(status_pegawai, ''), 'Lainnya') AS label, COUNT(*) AS total
             FROM sdm_pegawai WHERE is_active = 1 GROUP BY status_pegawai"
        )->fetchAll();

        return [
            'title' => 'Statistik Modul SDM',
            'summary' => $summary + [
                'izin_bulan' => $izinBulan,
                'cuti_bulan' => $cutiBulan,
                'alpha_bulan' => $alphaBulan,
            ],
            'tren' => $this->trenKehadiran(),
            'by_status' => $byStatus,
            'pending_list' => $pendingList,
        ];
    }

    private function keuanganDetailStats(): array
    {
        $pdo = \App\Modules\Keuangan\Compat\LegacyDb::pdo();
        $summary = $this->keuanganStats();

        $unitBreakdown = $pdo->query(
            "SELECT u.kode, u.nama, u.pagu_anggaran,
                    COALESCE((SELECT SUM(p.nominal) FROM keu_pengajuan p WHERE p.unit_kerja_id = u.id AND p.status IN ('approved','completed')), 0) AS total_disetujui,
                    COALESCE((SELECT SUM(l.total_realisasi) FROM keu_laporan l WHERE l.unit_kerja_id = u.id AND l.status IN ('approved','completed')), 0) AS total_realisasi
             FROM keu_unit_kerja u ORDER BY u.pagu_anggaran DESC"
        )->fetchAll();

        $kategoriBreakdown = $pdo->query(
            "SELECT k.kode, k.nama, COALESCE(SUM(li.jumlah), 0) AS total
             FROM keu_kategori_pengeluaran k
             LEFT JOIN keu_laporan_item li ON li.kategori_id = k.id
             GROUP BY k.id, k.kode, k.nama ORDER BY total DESC"
        )->fetchAll();

        $recentPengajuan = $pdo->query(
            "SELECT p.no_pengajuan, p.judul, p.nominal, p.status, p.tanggal_pengajuan, u.nama AS nama_unit
             FROM keu_pengajuan p
             LEFT JOIN keu_unit_kerja u ON u.id = p.unit_kerja_id
             ORDER BY p.id DESC LIMIT 10"
        )->fetchAll();

        return [
            'title' => 'Statistik Modul Keuangan',
            'summary' => $summary,
            'unit_breakdown' => $unitBreakdown,
            'kategori_breakdown' => $kategoriBreakdown,
            'recent_pengajuan' => $recentPengajuan,
        ];
    }

    private function sarprasDetailStats(): array
    {
        $summary = $this->sarprasStats() + [
            'tersedia' => Aset::where('status', 'tersedia')->count(),
            'rusak_ringan' => Aset::where('kondisi', 'rusak_ringan')->count(),
            'rusak_berat' => Aset::where('kondisi', 'rusak_berat')->count(),
            'diperbaiki' => Aset::where('status', 'diperbaiki')->count(),
            'aduan_total' => Aduan::count(),
            'aduan_aktif' => Aduan::whereNotIn('status', ['Selesai', 'Ditolak', 'selesai', 'ditolak'])->count(),
        ];

        $byKategori = Aset::query()
            ->selectRaw('kategori, COUNT(*) AS total')
            ->groupBy('kategori')
            ->orderByDesc('total')
            ->get();

        $recentAduan = Aduan::query()->latest()->limit(8)->get();

        return [
            'title' => 'Statistik Modul Sarana & Prasarana',
            'summary' => $summary,
            'by_kategori' => $byKategori,
            'recent_aduan' => $recentAduan,
        ];
    }

    private function trenKehadiran(): array
    {
        $pdo = \App\Modules\Sdm\Compat\LegacyDb::pdo();
        $rows = $pdo->query(
            "SELECT tgl_presensi, SUM(status_kehadiran = 'Hadir') AS hadir,
                    SUM(status_kehadiran = 'Izin') AS izin
             FROM sdm_presensi_log
             WHERE tgl_presensi >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY tgl_presensi ORDER BY tgl_presensi"
        )->fetchAll();

        $labels = $hadir = $izin = [];
        for ($i = 6; $i >= 0; $i--) {
            $tgl = date('Y-m-d', strtotime("-{$i} days"));
            $labels[] = date('D', strtotime($tgl));
            $row = collect($rows)->firstWhere('tgl_presensi', $tgl);
            $hadir[] = (int) ($row['hadir'] ?? 0);
            $izin[] = (int) ($row['izin'] ?? 0);
        }

        return ['labels' => $labels, 'hadir' => $hadir, 'izin' => $izin];
    }
}
