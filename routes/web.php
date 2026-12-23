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
| Area publik (tanpa login)
|--------------------------------------------------------------------------
*/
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

Route::get('/aduan/kawasan/{kawasan}/foto', function (\App\Modules\Sarpras\Models\Kawasan $kawasan) {
    abort_unless($kawasan->foto && \Illuminate\Support\Facades\Storage::disk('local')->exists($kawasan->foto), 404);
    return \Illuminate\Support\Facades\Storage::disk('local')->response($kawasan->foto);
})->name('portal.aduan.kawasan.foto');

Route::middleware('guest')->group(function () {
    Route::get('/', fn () => redirect()->route('login'));

    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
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
