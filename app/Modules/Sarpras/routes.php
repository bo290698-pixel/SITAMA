<?php

/**
 * Route modul Sarpras. Tema seragam SDM.
 * 2 Role: Admin (akses penuh 6 menu) & Pegawai (Dashboard + Data Inventaris read-only).
 */
use App\Modules\Sarpras\Controllers\AsetController;
use App\Modules\Sarpras\Controllers\SarprasController;
use Illuminate\Support\Facades\Route;

Route::prefix('sarpras')->name('sarpras.')->middleware('module:sarpras')->group(function () {
    // Dashboard (Admin & Pegawai)
    Route::get('/', [SarprasController::class, 'dashboard'])->name('dashboard');

    // Data Inventaris (Admin CRUD, Pegawai read-only)
    Route::get('/inventaris', [AsetController::class, 'index'])->name('index');
    Route::middleware('perm:sarpras.aset.create')->group(function () {
        Route::post('/aset', [AsetController::class, 'store'])->name('store');
        Route::put('/aset/{aset}', [AsetController::class, 'update'])->name('update');
        Route::delete('/aset/{aset}', [AsetController::class, 'destroy'])->name('destroy');
    });

    // Data Ruang (Admin)
    Route::get('/ruang', [SarprasController::class, 'ruang'])->name('ruang');
    Route::post('/ruang', [SarprasController::class, 'storeRuang'])->name('ruang.store');
    Route::put('/ruang/{ruang}', [SarprasController::class, 'updateRuang'])->name('ruang.update');
    Route::delete('/ruang/{ruang}', [SarprasController::class, 'destroyRuang'])->name('ruang.destroy');

    // Data Kawasan (Admin)
    Route::get('/kawasan', [SarprasController::class, 'kawasan'])->name('kawasan');
    Route::post('/kawasan', [SarprasController::class, 'storeKawasan'])->name('kawasan.store');
    Route::put('/kawasan/{kawasan}', [SarprasController::class, 'updateKawasan'])->name('kawasan.update');
    Route::delete('/kawasan/{kawasan}', [SarprasController::class, 'destroyKawasan'])->name('kawasan.destroy');
    Route::get('/kawasan/{kawasan}/foto', [SarprasController::class, 'showKawasanFoto'])->name('kawasan.foto');
    Route::get('/kawasan/{kawasan}/dokumen/{index}', [SarprasController::class, 'downloadKawasanDokumen'])->name('kawasan.dokumen.download');

    // Master Data: Kode Inventaris & Kategori Barang (Admin)
    Route::get('/master-data', [SarprasController::class, 'masterData'])->name('master');
    Route::put('/master-data/kode', [SarprasController::class, 'updateKodeSetting'])->name('master.kode.update');
    Route::post('/master-data/kategori', [SarprasController::class, 'storeKategori'])->name('master.kategori.store');
    Route::put('/master-data/kategori/{kategori}', [SarprasController::class, 'updateKategori'])->name('master.kategori.update');
    Route::delete('/master-data/kategori/{kategori}', [SarprasController::class, 'destroyKategori'])->name('master.kategori.destroy');
    Route::get('/master-data/template/{type}', [SarprasController::class, 'downloadMasterTemplate'])->name('master.template');
    Route::post('/master-data/import', [SarprasController::class, 'importMasterData'])->name('master.import');

    // Data Akun Sarpras — daftar & tambah dari data SDM (Admin)
    Route::get('/akun', [SarprasController::class, 'akun'])->name('akun');
    Route::post('/akun', [SarprasController::class, 'storeAkun'])->name('akun.store');
    Route::delete('/akun/{user}', [SarprasController::class, 'revokeAkun'])->name('akun.revoke');

    // Daftar Aduan (masuk dari Portal Aduan — workflow berurutan)
    Route::get('/aduan', [SarprasController::class, 'aduanIndex'])->name('aduan.index');
    Route::put('/aduan/{aduan}', [SarprasController::class, 'aduanUpdate'])->name('aduan.update');
    Route::delete('/aduan/bulk', [SarprasController::class, 'aduanBulkDestroy'])->name('aduan.bulkDestroy');
    Route::delete('/aduan/{aduan}', [SarprasController::class, 'aduanDestroy'])->name('aduan.destroy');
    Route::get('/aduan/{aduan}/foto', [SarprasController::class, 'aduanFoto'])->name('aduan.foto');
    Route::get('/aduan/{aduan}/foto-selesai', [SarprasController::class, 'aduanFotoSelesai'])->name('aduan.fotoSelesai');

    // Peminjaman Barang (Sirkulasi)
    Route::get('/peminjaman', [SarprasController::class, 'peminjamanIndex'])->name('peminjaman.index');
    Route::post('/peminjaman', [SarprasController::class, 'peminjamanStore'])->name('peminjaman.store');

    // Peminjaman Ruang (Sirkulasi)
    Route::get('/peminjaman-ruang', [SarprasController::class, 'peminjamanRuangIndex'])->name('peminjaman_ruang.index');
    Route::post('/peminjaman-ruang', [SarprasController::class, 'peminjamanRuangStore'])->name('peminjaman_ruang.store');

    // Pengajuan Barang (Sirkulasi)
    Route::get('/pengajuan', [SarprasController::class, 'pengajuanIndex'])->name('pengajuan.index');
    Route::post('/pengajuan', [SarprasController::class, 'pengajuanStore'])->name('pengajuan.store');
});
