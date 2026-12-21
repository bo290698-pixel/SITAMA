<?php

namespace App\Modules\Sarpras\Controllers;

use App\Core\Audit\Audit;
use App\Http\Controllers\Controller;
use App\Modules\Sarpras\Models\Aset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AsetController extends Controller
{
    public function index(Request $request)
    {
        $q = Aset::query()
            ->when($request->q, fn ($query, $s) => $query->where(fn ($w) => $w
                ->where('kode', 'like', "%{$s}%")
                ->orWhere('nama', 'like', "%{$s}%")))
            ->when($request->kategori, fn ($query, $k) => $query->where('kategori', $k))
            ->when($request->kondisi, fn ($query, $k) => $query->where('kondisi', $k))
            ->when($request->lokasi, fn ($query, $l) => $query->where('lokasi', 'like', "%{$l}%"))
            ->orderBy('kode');

        return view('modules.sarpras.index', [
            'stats' => [
                'total' => Aset::count(),
                'baik' => Aset::where('kondisi', 'baik')->count(),
                'perbaikan' => Aset::whereIn('kondisi', ['rusak_ringan', 'rusak_berat'])->count(),
                'dipinjam' => Aset::where('status', 'dipinjam')->count(),
            ],
            'items' => (clone $q)->paginate(15)->withQueryString(),
            'lokasiList' => Aset::select('lokasi')->distinct()->whereNotNull('lokasi')->pluck('lokasi'),
            'kategori' => Aset::KATEGORI,
            'kondisi' => Aset::KONDISI,
            'status' => Aset::STATUS,
            'filters' => $request->only(['q', 'kategori', 'kondisi', 'lokasi']),
            'editing' => $request->filled('edit') ? Aset::findOrFail($request->edit) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $data['kode'] = $data['kode'] ?? ('SPT-' . strtoupper(Str::random(4)));
        $aset = Aset::create($data);

        Audit::log('sarpras.aset.create', subject: $aset, properties: ['data' => $data], moduleSlug: 'sarpras');

        return redirect()->route('sarpras.index')->with('ok', "Aset {$aset->kode} berhasil ditambahkan.");
    }

    public function update(Request $request, Aset $aset): RedirectResponse
    {
        $data = $this->validated($request, $aset->id);
        $before = $aset->only(array_keys($data));

        $aset->update($data);

        Audit::log('sarpras.aset.update', subject: $aset,
            properties: ['before' => $before, 'after' => $data], moduleSlug: 'sarpras');

        return redirect()->route('sarpras.index')->with('ok', "Aset {$aset->kode} berhasil diperbarui.");
    }

    public function destroy(Request $request, Aset $aset): RedirectResponse
    {
        // Tidak dihapus permanen — ditandai rusak berat & dikeluarkan dari sirkulasi
        $aset->update(['status' => 'diperbaiki', 'kondisi' => 'rusak_berat']);

        Audit::log('sarpras.aset.deactivate', subject: $aset, moduleSlug: 'sarpras');

        return redirect()->route('sarpras.index')->with('ok', "Aset {$aset->kode} ditandai non-aktif (rusak berat).");
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'kode' => ['nullable', 'string', 'max:32', Rule::unique('sarpras_aset', 'kode')->ignore($ignoreId)],
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::in(Aset::KATEGORI)],
            'lokasi' => ['nullable', 'string', 'max:120'],
            'kondisi' => ['required', Rule::in(array_keys(Aset::KONDISI))],
            'penanggung_jawab' => ['nullable', 'string', 'max:120'],
            'status' => ['required', Rule::in(array_keys(Aset::STATUS))],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        return $data;
    }
}
