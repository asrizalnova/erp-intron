<?php

/*
|--------------------------------------------------------------------------
| Rute modul Marketing
|--------------------------------------------------------------------------
| Sisipkan blok ini ke dalam group ['auth', 'active'] di routes/web.php,
| sejajar dengan group 'master'. Tambahkan juga dua baris use di atas file:
|
|   use App\Http\Controllers\Marketing\LeadController;
|   use App\Http\Controllers\Marketing\SumberLeadController;
|
| Slug menu yang dipakai middleware:
|   marketing        -> Calon Siswa
|   marketing-sumber -> Kelola Sumber
*/

Route::prefix('marketing')->name('marketing.')->group(function () {

    // Calon siswa
    Route::prefix('calon-siswa')->name('leads.')->controller(LeadController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:marketing,view')->name('index');
        Route::post('/', 'store')->middleware('permission:marketing,create')->name('store');
        Route::put('{lead}', 'update')->middleware('permission:marketing,update')->name('update');
        Route::delete('{lead}', 'destroy')->middleware('permission:marketing,delete')->name('destroy');
    });

    // Master sumber leads
    Route::prefix('sumber')->name('sumber.')->controller(SumberLeadController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:marketing-sumber,view')->name('index');
        Route::post('/', 'store')->middleware('permission:marketing-sumber,create')->name('store');
        Route::put('{sumber}', 'update')->middleware('permission:marketing-sumber,update')->name('update');
        Route::patch('{sumber}/status', 'toggleStatus')->middleware('permission:marketing-sumber,update')->name('status');
        Route::delete('{sumber}', 'destroy')->middleware('permission:marketing-sumber,delete')->name('destroy');
    });
});
