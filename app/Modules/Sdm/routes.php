<?php

/**
 * Route modul SDM. Dimuat oleh core dari registry (config/modules.php).
 * Semua di dalam prefix /sdm, wajib modul sdm aktif + user berhak.
 *
 * Tampilan modul = aplikasi SDM legacy (disalin utuh), dijembatani ke
 * auth Laravel via SdmBridgeController.
 */
use App\Http\Controllers\Sdm\SdmBridgeController;
use App\Modules\Sdm\Controllers\MasterDataController;
use Illuminate\Support\Facades\Route;

Route::prefix('sdm')->name('sdm.')->middleware('module:sdm')->group(function () {
    // ---- CRUD master data versi Laravel (harus di atas wildcard {any}) ----
    Route::middleware('perm:sdm.masterdata.view')->group(function () {
        Route::get('/master-data/{type}', [MasterDataController::class, 'index'])->name('masterdata');
        Route::post('/master-data/{type}', [MasterDataController::class, 'store'])
            ->middleware('perm:sdm.masterdata.manage')->name('masterdata.store');
        Route::put('/master-data/{type}/{id}', [MasterDataController::class, 'update'])
            ->middleware('perm:sdm.masterdata.manage')->name('masterdata.update');
        Route::delete('/master-data/{type}/{id}', [MasterDataController::class, 'destroy'])
            ->middleware('perm:sdm.masterdata.manage')->name('masterdata.destroy');
    });

    // ---- Aplikasi SDM legacy (shell + AJAX + rute lama) ----
    Route::get('/', SdmBridgeController::class)->defaults('any', '')->name('home');
    Route::any('index.php', SdmBridgeController::class)->defaults('any', 'index.php')->name('legacy.index');
    Route::any('{any}', SdmBridgeController::class)->where('any', '.*')->name('legacy');
});

