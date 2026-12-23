<?php

namespace App\Modules\Kontroling\Controllers;

use App\Core\Audit\Audit;
use App\Http\Controllers\Controller;
use App\Modules\Kontroling\Models\Tugas;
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
        return [
            'tersedia' => false, // modul keuangan belum dibangun — degradasi halus (tanpa angka dummy)
            'anggaran' => 0,
            'realisasi' => 0,
            'pengajuan_baru' => 0,
            'menunggu_persetujuan' => 0,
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
