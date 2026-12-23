<?php

/**
 * Route modul Sarpras. Tema = aplikasi SDM.
 */
use App\Modules\Sarpras\Controllers\AsetController;
use Illuminate\Support\Facades\Route;

Route::prefix('sarpras')->name('sarpras.')->middleware('module:sarpras')->group(function () {
    Route::get('/', [AsetController::class, 'index'])->name('index');

    Route::middleware('perm:sarpras.aset.create')->group(function () {
        Route::post('/aset', [AsetController::class, 'store'])->name('store');
        Route::put('/aset/{aset}', [AsetController::class, 'update'])->name('update');
        Route::delete('/aset/{aset}', [AsetController::class, 'destroy'])->name('destroy');
    });

    // Halaman dalam pengerjaan (menu penuh menyusul)
    foreach (['peminjaman', 'pemeliharaan', 'mutasi', 'laporan'] as $page) {
        Route::view($page, 'modules.sarpras.segera', ['page' => ucfirst($page)])->name($page);
    }
});
