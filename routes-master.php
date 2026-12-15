<?php

/*
|--------------------------------------------------------------------------
| Rute master data hasil konversi portal Apps Script
|--------------------------------------------------------------------------
| Sisipkan ke dalam group ['auth', 'active'] di routes/web.php.
|
| Tambahkan juga baris use berikut di atas file:
|   use App\Http\Controllers\Finance\KategoriKasManualController;
|   use App\Http\Controllers\RFA\RfaKategoriBiayaController;
|   use App\Http\Controllers\Penomoran\KodeDokumenController;
|   use App\Http\Controllers\JobMatching\MasterJobMatchingController;
|   use App\Http\Controllers\Akademik\MasterPelanggaranController;
|   use App\Http\Controllers\GA\GaAreaController;
|   use App\Http\Controllers\GA\GaBarangInventarisController;
|   use App\Http\Controllers\HR\JabatanController;
*/

Route::prefix('finance')->name('finance.')->group(function () {

    // Kelola Kategori Arus Kas
    Route::prefix('kategori-kas')->name('kategori-kas.')->controller(KategoriKasManualController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:arus-kas-kategori,view')->name('index');
        Route::post('/', 'store')->middleware('permission:arus-kas-kategori,create')->name('store');
        Route::put('{kategori_kas_manual}', 'update')->middleware('permission:arus-kas-kategori,update')->name('update');
        Route::patch('{kategori_kas_manual}/status', 'toggleStatus')->middleware('permission:arus-kas-kategori,update')->name('status');
        Route::delete('{kategori_kas_manual}', 'destroy')->middleware('permission:arus-kas-kategori,delete')->name('destroy');
    });

});

Route::prefix('rfa')->name('rfa.')->group(function () {

    // Kelola Kategori RFA
    Route::prefix('kategori')->name('kategori.')->controller(RfaKategoriBiayaController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:rfa-kategori,view')->name('index');
        Route::post('/', 'store')->middleware('permission:rfa-kategori,create')->name('store');
        Route::put('{rfa_kategori_biaya}', 'update')->middleware('permission:rfa-kategori,update')->name('update');
        Route::patch('{rfa_kategori_biaya}/status', 'toggleStatus')->middleware('permission:rfa-kategori,update')->name('status');
        Route::delete('{rfa_kategori_biaya}', 'destroy')->middleware('permission:rfa-kategori,delete')->name('destroy');
    });

});

Route::prefix('penomoran')->name('penomoran.')->group(function () {

    // Kelola Kode Dokumen
    Route::prefix('kode')->name('kode.')->controller(KodeDokumenController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:penomoran-kelola,view')->name('index');
        Route::post('/', 'store')->middleware('permission:penomoran-kelola,create')->name('store');
        Route::put('{kode_dokumen}', 'update')->middleware('permission:penomoran-kelola,update')->name('update');
        Route::patch('{kode_dokumen}/status', 'toggleStatus')->middleware('permission:penomoran-kelola,update')->name('status');
        Route::delete('{kode_dokumen}', 'destroy')->middleware('permission:penomoran-kelola,delete')->name('destroy');
    });

});

Route::prefix('job-matching')->name('jobmatching.')->group(function () {

    // Master Data Job Matching
    Route::prefix('master')->name('master.')->controller(MasterJobMatchingController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:jobmatching-masterdata,view')->name('index');
        Route::post('/', 'store')->middleware('permission:jobmatching-masterdata,create')->name('store');
        Route::put('{master_job_matching}', 'update')->middleware('permission:jobmatching-masterdata,update')->name('update');
        Route::delete('{master_job_matching}', 'destroy')->middleware('permission:jobmatching-masterdata,delete')->name('destroy');
    });

});

Route::prefix('akademik')->name('akademik.')->group(function () {

    // Master Pelanggaran
    Route::prefix('master-pelanggaran')->name('master-pelanggaran.')->controller(MasterPelanggaranController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:akademik-pelanggaran,view')->name('index');
        Route::post('/', 'store')->middleware('permission:akademik-pelanggaran,create')->name('store');
        Route::put('{master_pelanggaran}', 'update')->middleware('permission:akademik-pelanggaran,update')->name('update');
        Route::delete('{master_pelanggaran}', 'destroy')->middleware('permission:akademik-pelanggaran,delete')->name('destroy');
    });

});

Route::prefix('ga')->name('ga.')->group(function () {

    // Master Area
    Route::prefix('area')->name('area.')->controller(GaAreaController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:ga-masterdata,view')->name('index');
        Route::post('/', 'store')->middleware('permission:ga-masterdata,create')->name('store');
        Route::put('{ga_area}', 'update')->middleware('permission:ga-masterdata,update')->name('update');
        Route::patch('{ga_area}/status', 'toggleStatus')->middleware('permission:ga-masterdata,update')->name('status');
        Route::delete('{ga_area}', 'destroy')->middleware('permission:ga-masterdata,delete')->name('destroy');
    });

    // Master Barang Inventaris
    Route::prefix('barang')->name('barang.')->controller(GaBarangInventarisController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:ga-inventaris,view')->name('index');
        Route::post('/', 'store')->middleware('permission:ga-inventaris,create')->name('store');
        Route::put('{ga_barang_inventaris}', 'update')->middleware('permission:ga-inventaris,update')->name('update');
        Route::patch('{ga_barang_inventaris}/status', 'toggleStatus')->middleware('permission:ga-inventaris,update')->name('status');
        Route::delete('{ga_barang_inventaris}', 'destroy')->middleware('permission:ga-inventaris,delete')->name('destroy');
    });

});

Route::prefix('hr')->name('hr.')->group(function () {

    // Master Jabatan
    Route::prefix('jabatan')->name('jabatan.')->controller(JabatanController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:hr-jabatan,view')->name('index');
        Route::post('/', 'store')->middleware('permission:hr-jabatan,create')->name('store');
        Route::put('{jabatan}', 'update')->middleware('permission:hr-jabatan,update')->name('update');
        Route::patch('{jabatan}/status', 'toggleStatus')->middleware('permission:hr-jabatan,update')->name('status');
        Route::delete('{jabatan}', 'destroy')->middleware('permission:hr-jabatan,delete')->name('destroy');
    });

});
