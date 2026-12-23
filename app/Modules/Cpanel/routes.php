<?php

/**
 * Route modul Control Panel (khusus Administrator / Superadmin).
 * Dimuat otomatis oleh core dari registry (config/modules.php).
 */
use App\Modules\Cpanel\Controllers\CpanelController;
use Illuminate\Support\Facades\Route;

Route::prefix('cpanel')->name('cpanel.')->middleware('module:cpanel')->group(function () {
    Route::get('/', [CpanelController::class, 'dashboard'])->name('dashboard');

    // Manajemen Daftar Akun
    Route::get('/users', [CpanelController::class, 'users'])->name('users');
    Route::post('/users', [CpanelController::class, 'storeUser'])->name('users.store');
    Route::put('/users/{user}', [CpanelController::class, 'updateUser'])->name('users.update');
    Route::delete('/users/{user}', [CpanelController::class, 'deactivateUser'])->name('users.deactivate');
    Route::post('/users/bulk-deactivate', [CpanelController::class, 'bulkDeactivateUsers'])->name('users.bulk-deactivate');

    // Manajemen Daftar Modul (aktif / non-aktif & edit metadata)
    Route::get('/modules', [CpanelController::class, 'modules'])->name('modules');
    Route::put('/modules/{slug}', [CpanelController::class, 'updateModule'])->name('modules.update');
    Route::post('/modules/{slug}/toggle', [CpanelController::class, 'toggleModule'])->name('modules.toggle');

    // Log Aktivitas Lintas Modul (append-only, read-only)
    Route::get('/logs', [CpanelController::class, 'logs'])->name('logs');
});
