<?php

namespace App\Modules\Sdm\Controllers;

use App\Core\Audit\Audit;
use App\Http\Controllers\Controller;
use App\Modules\Sdm\Models\Bagian;
use App\Modules\Sdm\Models\Jabatan;
use App\Modules\Sdm\Models\Lokasi;
use App\Modules\Sdm\Models\Referensi;
use App\Modules\Sdm\Models\UnitKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Master data modul SDM: unit kerja, jabatan, bagian, lokasi, referensi bersama.
 * Satu controller generik — pola tabelnya identik, beda hanya field.
 * Mutasi dilindungi perm:sdm.masterdata.manage (cek di server, PRD §10.3).
 */
class MasterDataController extends Controller
{
    /** Konfigurasi tipe master data: model, label, field, aturan validasi. */
    public static function types(): array
    {
        return [
            'unit-kerja' => [
                'model' => UnitKerja::class, 'label' => 'Unit Kerja', 'icon' => 'bi-diagram-3',
                'fields' => ['kode', 'nama'], 'has_unit' => false, 'has_alamat' => false,
            ],
            'jabatan' => [
                'model' => Jabatan::class, 'label' => 'Jabatan', 'icon' => 'bi-person-badge',
                'fields' => ['nama'], 'has_unit' => true, 'has_alamat' => false,
            ],
            'bagian' => [
                'model' => Bagian::class, 'label' => 'Bagian', 'icon' => 'bi-collection',
                'fields' => ['nama'], 'has_unit' => true, 'has_alamat' => false,
            ],
            'lokasi' => [
                'model' => Lokasi::class, 'label' => 'Lokasi', 'icon' => 'bi-geo-alt',
                'fields' => ['nama'], 'has_unit' => true, 'has_alamat' => true,
            ],
            'referensi' => [
                'model' => Referensi::class, 'label' => 'Referensi Bersama', 'icon' => 'bi-journals',
                'fields' => ['kategori', 'kode', 'nama'], 'has_unit' => false, 'has_alamat' => false,
            ],
        ];
    }

    public static function typeOr404(string $type): array
    {
        $config = self::types()[$type] ?? null;
        abort_unless($config !== null, 404);

        return $config;
    }

    public function index(Request $request, string $type)
    {
        $config = self::typeOr404($type);
        $model = $config['model'];

        $items = $model::query()
            ->when($config['has_unit'], fn ($q) => $q->with('unitKerja:id,nama'))
            ->when($request->q, function ($q, $search) use ($config) {
                $fields = array_unique(array_merge($config['fields'], ['nama']));
                $q->where(fn ($w) => collect($fields)
                    ->each(fn ($f) => $w->orWhere($f, 'like', "%{$search}%")));
            })
            ->orderBy($type === 'referensi' ? 'urutan' : 'nama')
            ->paginate(15)
            ->withQueryString();

        $units = $config['has_unit']
            ? UnitKerja::where('is_active', true)->orderBy('nama')->get(['id', 'nama'])
            : collect();

        return view('modules.sdm.masterdata.index', [
            'type' => $type,
            'config' => $config,
            'items' => $items,
            'units' => $units,
            'q' => $request->q,
            'editing' => $request->filled('edit') ? $model::findOrFail($request->edit) : null,
            'canManage' => $request->user()->hasPermission('sdm.masterdata.manage'),
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $config = self::typeOr404($type);
        $data = $this->validated($request, $config);

        $item = DB::transaction(fn () => $config['model']::create($data));

        Audit::log("sdm.masterdata.{$type}.create", subject: $item, properties: ['data' => $data], moduleSlug: 'sdm');

        return redirect()
            ->route('sdm.masterdata', ['type' => $type])
            ->with('ok', "{$config['label']} berhasil ditambahkan.");
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $config = self::typeOr404($type);
        $model = $config['model'];
        $item = $model::findOrFail($id);
        $data = $this->validated($request, $config);

        $before = $item->only(array_keys($data));

        DB::transaction(fn () => $item->update($data));

        Audit::log("sdm.masterdata.{$type}.update", subject: $item,
            properties: ['before' => $before, 'after' => $data], moduleSlug: 'sdm');

        return redirect()
            ->route('sdm.masterdata', ['type' => $type])
            ->with('ok', "{$config['label']} berhasil diperbarui.");
    }

    public function destroy(Request $request, string $type, int $id): RedirectResponse
    {
        $config = self::typeOr404($type);
        $model = $config['model'];
        $item = $model::findOrFail($id);

        // Data master tidak dihapus permanen — dinonaktifkan (PRD: koreksi tercatat).
        $item->update(['is_active' => false]);

        Audit::log("sdm.masterdata.{$type}.deactivate", subject: $item, moduleSlug: 'sdm');

        return redirect()
            ->route('sdm.masterdata', ['type' => $type])
            ->with('ok', "{$config['label']} dinonaktifkan.");
    }

    private function validated(Request $request, array $config): array
    {
        $rules = [
            'nama' => ['required', 'string', 'max:120'],
            'kode' => ['nullable', 'string', 'max:32'],
            'kategori' => ['nullable', 'string', 'max:64'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'unit_kerja_id' => ['nullable', 'integer', 'exists:sdm_unit_kerja,id'],
        ];

        $data = $request->validate($rules);

        // Allowlist field sesuai tipe (PRD §10.8: jangan mass assignment mentah)
        $allowed = array_merge(
            $config['fields'],
            $config['has_unit'] ? ['unit_kerja_id'] : [],
            $config['has_alamat'] ? ['alamat'] : [],
            $config['model'] === Referensi::class ? ['urutan'] : [],
        );
        $data = array_intersect_key($data, array_flip($allowed));
        $data['is_active'] = true;

        return $data;
    }
}
