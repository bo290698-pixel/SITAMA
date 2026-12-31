<?php

use App\Http\Controllers\Keuangan\KeuanganBridgeController;
use Illuminate\Support\Facades\Route;

Route::prefix('keuangan')->name('keuangan.')->middleware('module:keuangan')->group(function () {
    Route::get('/', KeuanganBridgeController::class)->defaults('any', '')->name('home');
    Route::any('index.php', KeuanganBridgeController::class)->defaults('any', 'index.php')->name('legacy.index');
    Route::any('{any}', KeuanganBridgeController::class)->where('any', '.*')->name('legacy');
});
