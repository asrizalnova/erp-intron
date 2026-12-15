<?php

/*
|--------------------------------------------------------------------------
| Rute modul HR
|--------------------------------------------------------------------------
| Sisipkan ke dalam group ['auth', 'active'] di routes/web.php.
|
| Tambahkan baris use berikut di atas file:
|   use App\Http\Controllers\HR\PsikotesController;
|
| Rute Master Jabatan ada di routes-master.php, prefix yang sama (hr).
| Kalau dua-duanya dipasang, gabungkan isinya ke dalam satu group prefix 'hr'
| supaya tidak ada dua group dengan nama yang sama.
*/

Route::prefix('hr')->name('hr.')->group(function () {

    // Psikotes calon siswa
    Route::prefix('psikotes')->name('psikotes.')->controller(PsikotesController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:hr,view')->name('index');

        // {lead}: psikotes dicatat terhadap calon siswa, bukan terhadap
        // baris psikotes, karena satu lead bisa dipsikotes lebih dari sekali.
        Route::post('{lead}', 'store')->middleware('permission:hr,create')->name('store');

        Route::put('{psikotes}', 'update')->middleware('permission:hr,update')->name('update');
        Route::delete('{psikotes}', 'destroy')->middleware('permission:hr,delete')->name('destroy');
    });
});
