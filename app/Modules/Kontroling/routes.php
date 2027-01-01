<?php

/**
 * Route modul Kontroling (khusus Pimpinan). Tema = aplikasi SDM.
 */
use App\Modules\Kontroling\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::prefix('kontroling')->name('kontroling.')->middleware(['module:kontroling', 'perm:kontroling.view'])->group(function () {
    Route::get('/', [DashboardController::class, 'dashboard'])->name('dashboard');
    Route::get('/modul/{slug}', [DashboardController::class, 'modulStats'])
        ->whereIn('slug', ['sdm', 'keuangan', 'sarpras'])
        ->name('modul');
    Route::post('/tugas', [DashboardController::class, 'simpanTugas'])
        ->middleware('perm:kontroling.tindaklanjut')
        ->name('tugas.simpan');
});
