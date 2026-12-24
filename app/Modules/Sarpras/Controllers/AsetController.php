<?php

namespace App\Modules\Sarpras\Controllers;

use App\Core\Audit\Audit;
use App\Http\Controllers\Controller;
use App\Modules\Sarpras\Models\Aset;
use App\Modules\Sarpras\Models\Kategori;
use App\Modules\Sarpras\Models\KodeSetting;
use App\Modules\Sarpras\Models\Ruang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AsetController extends Controller
{
    private function isAdmin(Request $request): bool
    {
        $user = $request->user();
        if (! $user) {
            return false;
        }
        $sessionRole = session('module_role_sarpras');
        if ($sessionRole === 'user') {
            return false;
        }

        return $user->isSuperadmin() || $user->hasRole('sarpras.admin');
    }

    public function index(Request $request)
    {
        $isAdmin = $this->isAdmin($request);
        $kategoriRows = Kategori::where('is_active', true)->orderBy('nama')->get();
        $kategoriList = $kategoriRows->pluck('nama')->all();
        if ($kategoriList === []) {
            $kategoriList = Aset::KATEGORI;
        }

        $kodeSetting = KodeSetting::current();
        $kategoriKodeMap = [];
        foreach ($kategoriRows as $kr) {
            $kategoriKodeMap[$kr->nama] = $kodeSetting->generateNextCode($kr->kode);
        }

        $q = Aset::query()
            ->when($request->q, fn ($query, $s) => $query->where(fn ($w) => $w
                ->where('kode', 'like', "%{$s}%")
                ->orWhere('nama', 'like', "%{$s}%")))
            ->when($request->kategori, fn ($query, $k) => $query->where('kategori', $k))
            ->when($request->kondisi, fn ($query, $k) => $query->where('kondisi', $k))
            ->when($request->lokasi, fn ($query, $l) => $query->where('lokasi', 'like', "%{$l}%"))
            ->orderBy('kode');

        return view('modules.sarpras.index', [
            'isAdmin' => $isAdmin,
            'stats' => [
                'total' => Aset::count(),
                'baik' => Aset::where('kondisi', 'baik')->count(),
                'perbaikan' => Aset::whereIn('kondisi', ['rusak_ringan', 'rusak_berat'])->count(),
                'dipinjam' => Aset::where('status', 'dipinjam')->count(),
            ],
            'items' => (clone $q)->paginate(10)->withQueryString(),
            'lokasiList' => Ruang::where('is_active', true)->orderBy('nama')->pluck('nama')
                ->merge(Aset::select('lokasi')->distinct()->whereNotNull('lokasi')->pluck('lokasi'))
                ->unique()->values(),
            'kategori' => $kategoriList,
            'kondisi' => Aset::KONDISI,
            'status' => Aset::STATUS,
            'kodePreview' => $kodeSetting->generateNextCode(),
            'kategoriKodeMap' => $kategoriKodeMap,
            'filters' => $request->only(['q', 'kategori', 'kondisi', 'lokasi']),
            'editing' => ($isAdmin && $request->filled('edit')) ? Aset::findOrFail($request->edit) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->isAdmin($request), 403, 'Hanya Admin Sarpras yang dapat menambah inventaris.');

        $data = $this->validated($request);

        $kat = Kategori::where('nama', $data['kategori'])->first();
        $data['kode'] = KodeSetting::current()->generateNextCode($kat?->kode);
        $aset = Aset::create($data);

        Audit::log('sarpras.aset.create', subject: $aset, properties: ['data' => $data], moduleSlug: 'sarpras');

        return redirect()->route('sarpras.index')->with('ok', "Aset {$aset->kode} berhasil ditambahkan.");
    }

    public function update(Request $request, Aset $aset): RedirectResponse
    {
        abort_unless($this->isAdmin($request), 403, 'Hanya Admin Sarpras yang dapat mengubah inventaris.');

        $data = $this->validated($request, $aset->id);
        $before = $aset->only(array_keys($data));

        $aset->update($data);

        Audit::log('sarpras.aset.update', subject: $aset,
            properties: ['before' => $before, 'after' => $data], moduleSlug: 'sarpras');

        return redirect()->route('sarpras.index')->with('ok', "Aset {$aset->kode} berhasil diperbarui.");
    }

    public function destroy(Request $request, Aset $aset): RedirectResponse
    {
        abort_unless($this->isAdmin($request), 403, 'Hanya Admin Sarpras yang dapat menghapus inventaris.');

        $kode = $aset->kode;
        Audit::log('sarpras.aset.delete', subject: $aset, properties: ['kode' => $kode], moduleSlug: 'sarpras');
        $aset->delete();

        return redirect()->route('sarpras.index')->with('ok', "Inventaris {$kode} berhasil dihapus.");
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $kategoriList = Kategori::where('is_active', true)->pluck('nama')->all();
        if ($kategoriList === []) {
            $kategoriList = Aset::KATEGORI;
        }

        return $request->validate([
            'kode' => ['nullable', 'string', 'max:32', Rule::unique('sarpras_aset', 'kode')->ignore($ignoreId)],
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::in($kategoriList)],
            'lokasi' => ['nullable', 'string', 'max:120'],
            'kondisi' => ['required', Rule::in(array_keys(Aset::KONDISI))],
            'penanggung_jawab' => ['nullable', 'string', 'max:120'],
            'status' => ['required', Rule::in(array_keys(Aset::STATUS))],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
