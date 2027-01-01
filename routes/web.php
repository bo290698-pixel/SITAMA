<?php

use App\Core\Support\Modules;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\ModuleAccessController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ModuleEnterController;
use App\Http\Controllers\ModulePortalController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Area publik (tanpa login) — hanya aktif jika modul aduan enabled
|--------------------------------------------------------------------------
*/
if (Modules::find('aduan')['enabled'] ?? false) {
Route::domain('aduan.stitmadani.ac.id')->group(function () {
    Route::get('/', function () {
        $portal = Modules::find('aduan');
        $kawasans = \App\Modules\Sarpras\Models\Kawasan::where('is_active', true)
            ->withCount('ruangs')
            ->orderBy('kode')
            ->get();

        return view('portal.aduan-mockup', [
            'portal' => $portal,
            'kawasans' => $kawasans,
        ]);
    })->name('aduan.domain.home');
});

Route::get('/aduan', function () {
    $portal = Modules::find('aduan');
    $kawasans = \App\Modules\Sarpras\Models\Kawasan::where('is_active', true)
        ->withCount('ruangs')
        ->orderBy('kode')
        ->get();

    return view('portal.aduan-mockup', [
        'portal' => $portal,
        'kawasans' => $kawasans,
    ]);
})->name('portal.aduan');

Route::post('/aduan/lacak', function (\Illuminate\Http\Request $request) {
    $data = $request->validate([
        'kode_tiket' => 'required|string|max:32',
    ]);

    $kode = trim($data['kode_tiket']);
    $a = \App\Modules\Sarpras\Models\Aduan::whereRaw('BINARY kode_tiket = ?', [$kode])->first();
    if (! $a || $a->kode_tiket !== $kode) {
        return response()->json([
            'ok' => false,
            'message' => 'Kode tiket tidak ditemukan.',
        ], 404);
    }

    $stepMap = [
        'Kirim Laporan' => 1,
        'Verifikasi Admin' => 2,
        'Tindakan Lapangan' => 3,
        'Konfirmasi Selesai' => 4,
        'Ditolak' => 0,
    ];

    return response()->json([
        'ok' => true,
        'ticket' => [
            'kode' => $a->kode_tiket,
            'tgl' => $a->created_at ? $a->created_at->format('d/m/Y') : '-',
            'kawasan' => $a->kawasan,
            'jenis' => $a->jenis,
            'ringkasan' => $a->detail,
            'status' => $a->status,
            'step' => $stepMap[$a->status] ?? 1,
            'petugas' => $a->petugas,
            'catatan_verifikasi' => $a->catatan_verifikasi,
            'catatan_admin' => $a->catatan_admin,
            'alasan_tolak' => $a->alasan_tolak,
            'foto_selesai_url' => $a->foto_selesai_path ? route('portal.aduan.fotoSelesai', $a->kode_tiket) : null,
        ],
    ]);
})->middleware('throttle:30,1')->name('portal.aduan.lacak');

Route::get('/aduan/tiket/{kode}/foto-selesai', function (string $kode) {
    $a = \App\Modules\Sarpras\Models\Aduan::whereRaw('BINARY kode_tiket = ?', [$kode])->first();
    abort_unless($a && $a->foto_selesai_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($a->foto_selesai_path), 404);
    return \Illuminate\Support\Facades\Storage::disk('local')->response($a->foto_selesai_path);
})->name('portal.aduan.fotoSelesai');

Route::post('/aduan', function (\Illuminate\Http\Request $request) {
    $data = $request->validate([
        'nama_pelapor' => 'required|string|max:120',
        'no_wa' => ['required', 'string', 'regex:/^08[0-9]{8,12}$/'],
        'latitude' => 'required|numeric|between:-90,90',
        'longitude' => 'required|numeric|between:-180,180',
        'jenis' => 'required|string|max:60',
        'detail' => 'required|string|max:2000',
        'foto' => 'required|image|max:4096',
    ], [
        'nama_pelapor.required' => 'Nama pelapor wajib diisi.',
        'no_wa.required' => 'No. WhatsApp wajib diisi.',
        'no_wa.regex' => 'No. WhatsApp harus berupa angka diawali 08 (10–14 digit).',
        'latitude.required' => 'Titik lokasi GPS wajib ditentukan.',
        'longitude.required' => 'Titik lokasi GPS wajib ditentukan.',
        'jenis.required' => 'Jenis kendala wajib dipilih.',
        'detail.required' => 'Detail laporan wajib diisi.',
        'foto.required' => 'Bukti foto wajib dijepret.',
        'foto.image' => 'Bukti foto harus berupa file gambar.',
        'foto.max' => 'Ukuran foto maksimal 4 MB.',
    ]);

    // Verifikasi posisi pelapor wajib berada di dalam radius kawasan lingkungan kampus (150 m)
    $zoneRadiusM = 150;
    $zones = \App\Modules\Sarpras\Models\Kawasan::whereNotNull('latitude')
        ->whereNotNull('longitude')
        ->get(['nama', 'latitude', 'longitude'])
        ->map(fn ($k) => ['nama' => $k->nama, 'lat' => (float) $k->latitude, 'lng' => (float) $k->longitude])
        ->values()
        ->all();

    if (empty($zones)) {
        $zones = [
            ['nama' => 'Kompleks Kuden', 'lat' => -7.8425057027961405, 'lng' => 110.4363286381726],
            ['nama' => 'Kompleks Aisyah', 'lat' => -7.840652854749318, 'lng' => 110.44433569198321],
            ['nama' => 'Kompleks Khadijah', 'lat' => -7.839994304962725, 'lng' => 110.44439746168595],
            ['nama' => 'Kompleks Juday', 'lat' => -7.839684792357625, 'lng' => 110.44799740949688],
        ];
    }

    $lat1 = deg2rad((float) $data['latitude']);
    $lng1 = (float) $data['longitude'];
    $nearestName = null;
    $minDist = INF;
    foreach ($zones as $z) {
        $lat2 = deg2rad($z['lat']);
        $dp = deg2rad($z['lat'] - (float) $data['latitude']);
        $dl = deg2rad($z['lng'] - $lng1);
        $a = sin($dp / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dl / 2) ** 2;
        $dist = 6371000 * 2 * atan2(sqrt($a), sqrt(1 - $a));
        if ($dist < $minDist) {
            $minDist = $dist;
            $nearestName = $z['nama'];
        }
    }

    if ($minDist > $zoneRadiusM || ! $nearestName) {
        return response()->json([
            'ok' => false,
            'message' => 'Lokasi Anda berada di luar kawasan lingkungan kampus (~' . round($minDist) . 'm dari ' . ($nearestName ?? 'kampus') . '). Pengaduan hanya dapat dikirim dari dalam area kampus.',
        ], 422);
    }

    $fotoPath = $request->file('foto')->store('sarpras/aduan', 'local');

    $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
    do {
        $kode = '';
        for ($i = 0; $i < 8; $i++) {
            $kode .= $chars[random_int(0, 61)];
        }
    } while (\App\Modules\Sarpras\Models\Aduan::where('kode_tiket', $kode)->exists());

    $aduan = \App\Modules\Sarpras\Models\Aduan::create([
        'kode_tiket' => $kode,
        'nama_pelapor' => $data['nama_pelapor'],
        'no_wa' => $data['no_wa'],
        'kawasan' => $nearestName,
        'latitude' => $data['latitude'],
        'longitude' => $data['longitude'],
        'jenis' => $data['jenis'],
        'detail' => $data['detail'],
        'foto_path' => $fotoPath,
        'status' => 'Kirim Laporan',
    ]);

    \App\Core\Audit\Audit::log(
        'aduan.submitted',
        subject: $aduan,
        properties: [
            'nama_pengaju' => $aduan->nama_pelapor,
            'kode_tiket' => $aduan->kode_tiket,
            'kawasan' => $aduan->kawasan,
            'jenis' => $aduan->jenis,
        ],
        moduleSlug: 'aduan'
    );

    return response()->json([
        'ok' => true,
        'ticket' => [
            'kode' => $aduan->kode_tiket,
            'tgl' => $aduan->created_at->format('d/m/Y'),
            'kawasan' => $aduan->kawasan,
            'latitude' => $aduan->latitude,
            'longitude' => $aduan->longitude,
            'jenis' => $aduan->jenis,
            'ringkasan' => $aduan->detail,
            'status' => $aduan->status,
            'step' => 1,
        ],
    ]);
})->middleware('throttle:20,1')->name('portal.aduan.store');

Route::get('/aduan/kawasan/{kawasan}/foto', function (\App\Modules\Sarpras\Models\Kawasan $kawasan) {
    abort_unless($kawasan->foto && \Illuminate\Support\Facades\Storage::disk('local')->exists($kawasan->foto), 404);
    return \Illuminate\Support\Facades\Storage::disk('local')->response($kawasan->foto);
})->name('portal.aduan.kawasan.foto');
}

Route::middleware('guest')->group(function () {
    Route::get('/', fn () => redirect()->route('login'));

    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
    Route::get('/auth/google', [LoginController::class, 'redirectToGoogle'])->name('login.google');
    Route::get('/auth/google/callback', [LoginController::class, 'handleGoogleCallback'])->name('login.google.callback');
});

/*
|--------------------------------------------------------------------------
| Area internal (wajib login) — default tolak
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Pengaturan akun terpusat (SSO)
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');

    // Portal pemilihan modul
    Route::get('/portal', [ModulePortalController::class, 'index'])->name('portal');
    Route::get('/portal/enter/{slug}', [ModuleEnterController::class, 'enter'])->name('portal.enter');
    Route::get('/portal/{slug}', [ModulePortalController::class, 'show'])->name('portal.module');

    // Manajemen user & role (hanya yang berwenang)
    Route::middleware('perm:users.manage')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
            ->parameters(['users' => 'user']);
        Route::resource('roles', RoleController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['roles' => 'role']);

        // Manajemen akses per modul (multi-role pengguna di tiap modul)
        Route::get('/modules/{slug}', [ModuleAccessController::class, 'show'])->name('modules.access');
        Route::post('/modules/{slug}/assign', [ModuleAccessController::class, 'assign'])->name('modules.assign');
        Route::delete('/modules/{slug}/revoke/{user}/{role}', [ModuleAccessController::class, 'revoke'])->name('modules.revoke');
    });

    /*
    | Route modul dari registry:
    | - modul dengan file route sendiri (app/Modules/<Nama>/routes.php) dimuat dari situ
    | - modul belum dibangun memakai halaman placeholder
    */
    $modulesPath = app_path('Modules');
    foreach (Modules::all() as $slug => $module) {
        if (($module['guard'] ?? 'internal') !== 'internal') {
            continue; // modul guard lain mendaftar route-nya sendiri nanti
        }

        $moduleRoutes = $modulesPath . '/' . ucfirst($slug) . '/routes.php';
        if (is_file($moduleRoutes)) {
            require $moduleRoutes;
            continue;
        }

        if ($module['entry'] ?? null) {
            Route::get($module['entry'], fn () => view('modules.placeholder', ['module' => $module, 'slug' => $slug]))
                ->middleware("module:{$slug}")
                ->name("module.{$slug}");
        }
    }
});
