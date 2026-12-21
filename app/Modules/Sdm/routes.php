<?php

/**
 * Route modul SDM. Dimuat oleh core dari registry (config/modules.php).
 * Semua di dalam prefix /sdm, wajib modul sdm aktif + user berhak.
 */
use App\Modules\Sdm\Controllers\MasterDataController;
use Illuminate\Support\Facades\Route;

Route::prefix('sdm')->name('sdm.')->middleware('module:sdm')->group(function () {
    // Halaman utama modul = daftar master data (unit kerja dst.)
    Route::redirect('/', '/sdm/master-data/unit-kerja')->name('home');

    Route::middleware('perm:sdm.masterdata.view')->group(function () {
        Route::get('/master-data/{type}', [MasterDataController::class, 'index'])->name('masterdata');
        Route::post('/master-data/{type}', [MasterDataController::class, 'store'])
            ->middleware('perm:sdm.masterdata.manage')->name('masterdata.store');
        Route::put('/master-data/{type}/{id}', [MasterDataController::class, 'update'])
            ->middleware('perm:sdm.masterdata.manage')->name('masterdata.update');
        Route::delete('/master-data/{type}/{id}', [MasterDataController::class, 'destroy'])
            ->middleware('perm:sdm.masterdata.manage')->name('masterdata.destroy');
    });
});
