<?php

/**
 * Route modul Kontroling. Tema = aplikasi SDM.
 */
use App\Modules\Kontroling\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::prefix('kontroling')->name('kontroling.')->middleware('module:kontroling')->group(function () {
    Route::get('/', [DashboardController::class, 'dashboard'])->name('dashboard');
    Route::post('/tugas', [DashboardController::class, 'simpanTugas'])
        ->middleware('perm:kontroling.tindaklanjut')
        ->name('tugas.simpan');
});
