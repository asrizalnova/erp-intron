<?php

use App\Http\Controllers\Akademik\AbsensiController as AkademikAbsensiController;
use App\Http\Controllers\Akademik\KelasController as AkademikKelasController;
use App\Http\Controllers\Akademik\NilaiController as AkademikNilaiController;
use App\Http\Controllers\Akademik\MasterPelanggaranController;
use App\Http\Controllers\Akademik\SenseiController as AkademikSenseiController;
use App\Http\Controllers\Akademik\SiswaController as AkademikSiswaController;
use App\Http\Controllers\Akademik\TesKotobaController as AkademikTesKotobaController;
use App\Http\Controllers\Akademik\JurnalController as AkademikJurnalController;
use App\Http\Controllers\Akademik\UjianSertifikasiController as AkademikUjianSertifikasiController;
use App\Http\Controllers\Akademik\LaporanSiswaController as AkademikLaporanSiswaController;
use App\Http\Controllers\Akademik\UjianAkhirController as AkademikUjianAkhirController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Finance\KategoriKasManualController;
use App\Http\Controllers\GA\GaAreaController;
use App\Http\Controllers\GA\GaInventarisController;
use App\Http\Controllers\GA\GaLimaSController;
use App\Http\Controllers\GA\GaMasterPilihanController;
use App\Http\Controllers\GA\GaPemantauanAsetController;
use App\Http\Controllers\GA\GaPemeliharaanController;
use App\Http\Controllers\HR\JabatanController;
use App\Http\Controllers\HR\PsikotesController;
use App\Http\Controllers\HR\SuratPsikotesController;
use App\Http\Controllers\JobMatching\MasterJobMatchingController;
use App\Http\Controllers\Marketing\DashboardController as MarketingDashboardController;
use App\Http\Controllers\Marketing\LeadController;
use App\Http\Controllers\Marketing\SumberLeadController;
use App\Http\Controllers\Master\ActivityLogController;
use App\Http\Controllers\Master\DivisionController;
use App\Http\Controllers\Master\MenuController;
use App\Http\Controllers\Master\RoleController;
use App\Http\Controllers\Master\RolePermissionController;
use App\Http\Controllers\Master\UserController;
use App\Http\Controllers\Penomoran\KodeDokumenController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RFA\RfaKategoriBiayaController;
use App\Http\Controllers\Administrasi\KelengkapanController;
use App\Http\Controllers\Umum\TodoHarianController;
use App\Http\Controllers\Umum\TodoMonitorController;
use App\Http\Controllers\Kpi\EvaluasiController;
use App\Http\Controllers\Kpi\IndikatorController;
use App\Http\Controllers\Kpi\KpiSayaController;
use App\Http\Controllers\Kpi\BuktiKpiController;
use App\Http\Controllers\Kpi\ResumeController;
use App\Http\Controllers\Kpi\SuggestionController;
use App\Http\Controllers\Finance\RfaSayaController;
use App\Http\Controllers\Finance\RfaDirekturController;
use App\Http\Controllers\Finance\RfaReviewController;
use App\Http\Controllers\Finance\LpjReviewController;
use App\Http\Controllers\Finance\LpjSayaController;
use App\Http\Controllers\HR\KaryawanController;
use App\Http\Controllers\Finance\VerifikasiTandaJadiController;
use App\Http\Controllers\Marketing\TandaJadiController;
use App\Http\Controllers\Finance\SuratBiayaController;
use App\Http\Controllers\Finance\PembayaranPelatihanController;
use App\Http\Controllers\Finance\DanaTalangController;
use App\Http\Controllers\Finance\SetelanBiayaController;
use App\Http\Controllers\Finance\DashboardController as FinanceDashboardController;
use App\Http\Controllers\Marketing\SuratBiayaMarketingController;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

// Ganti bahasa tampilan (Indonesia / Jepang). Disimpan di cookie supaya
// tetap berlaku setelah logout dan di halaman login.
Route::post('bahasa', function (Request $request) {
    $locale = $request->validate(['locale' => ['required', Rule::in(SetLocale::LOCALES)]])['locale'];

    return back()->withCookie(cookie()->forever('locale', $locale));
})->name('locale');

/*
|--------------------------------------------------------------------------
| Rute Tamu (belum login)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/', fn () => redirect()->route('login'));
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:10,1');
});

/*
|--------------------------------------------------------------------------
| Rute Terautentikasi
|--------------------------------------------------------------------------
| Setiap menu dilindungi middleware "permission:{slug-menu},{aksi}".
| Slug menu diambil dari tabel `menus`, aksi: view|create|update|delete|export|approve.
*/
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    // Pop-up sesi "Tetap Login": cukup menyentuh sesi supaya tidak kedaluwarsa.
    Route::post('sesi/perpanjang', fn () => response()->noContent())->name('sesi.perpanjang');

    Route::get('dashboard', DashboardController::class)
        ->middleware('permission:dashboard,view')
        ->name('dashboard');

    // Laporan bulanan semua divisi per periode (+ unduh PDF).
    Route::get('laporan-bulanan', [\App\Http\Controllers\LaporanBulananController::class, 'index'])
        ->middleware('permission:laporan-bulanan,view')->name('laporan-bulanan.index');
    Route::get('laporan-bulanan/pdf', [\App\Http\Controllers\LaporanBulananController::class, 'pdf'])
        ->middleware('permission:laporan-bulanan,export')->name('laporan-bulanan.pdf');
    Route::put('laporan-bulanan/saya', [\App\Http\Controllers\LaporanBulananController::class, 'simpan'])
        ->middleware('permission:laporan-bulanan,update')->name('laporan-bulanan.simpan');

    // Dashboard Eksekutif: pemantauan semua divisi (Direktur & Manajer).
    Route::get('eksekutif/dashboard', \App\Http\Controllers\EksekutifDashboardController::class)
        ->middleware('permission:dashboard-eksekutif,view')
        ->name('eksekutif.dashboard');

    // Profil akun sendiri, tidak perlu hak akses menu.
    Route::prefix('profil')->name('profile.')->controller(ProfileController::class)->group(function () {
        Route::get('/', 'edit')->name('edit');
        Route::put('/', 'update')->name('update');
        Route::put('password', 'updatePassword')->name('password');
    });

    Route::prefix('master')->name('master.')->group(function () {

        // Pengguna
        Route::prefix('pengguna')->name('users.')->controller(UserController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:master-users,view')->name('index');
            Route::post('/', 'store')->middleware('permission:master-users,create')->name('store');
            Route::put('{user}', 'update')->middleware('permission:master-users,update')->name('update');
            Route::delete('{user}', 'destroy')->middleware('permission:master-users,delete')->name('destroy');
            Route::patch('{user}/status', 'toggleActive')->middleware('permission:master-users,update')->name('status');
            Route::patch('{user}/reset-password', 'resetPassword')->middleware('permission:master-users,update')->name('reset-password');
        });

        // Role & hak akses
        Route::prefix('role')->name('roles.')->group(function () {
            Route::controller(RoleController::class)->group(function () {
                Route::get('/', 'index')->middleware('permission:master-roles,view')->name('index');
                Route::post('/', 'store')->middleware('permission:master-roles,create')->name('store');
                Route::put('{role}', 'update')->middleware('permission:master-roles,update')->name('update');
                Route::delete('{role}', 'destroy')->middleware('permission:master-roles,delete')->name('destroy');
            });

            Route::controller(RolePermissionController::class)->group(function () {
                Route::get('{role}/hak-akses', 'edit')->middleware('permission:master-roles,view')->name('permissions.edit');
                Route::put('{role}/hak-akses', 'update')->middleware('permission:master-roles,update')->name('permissions.update');
            });
        });

        // Divisi
        Route::prefix('divisi')->name('divisions.')->controller(DivisionController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:master-divisions,view')->name('index');
            Route::post('/', 'store')->middleware('permission:master-divisions,create')->name('store');
            Route::put('{division}', 'update')->middleware('permission:master-divisions,update')->name('update');
            Route::delete('{division}', 'destroy')->middleware('permission:master-divisions,delete')->name('destroy');
        });

        // Menu aplikasi
        Route::prefix('menu')->name('menus.')->controller(MenuController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:master-menus,view')->name('index');
            Route::post('/', 'store')->middleware('permission:master-menus,create')->name('store');
            Route::put('{menu}', 'update')->middleware('permission:master-menus,update')->name('update');
            Route::delete('{menu}', 'destroy')->middleware('permission:master-menus,delete')->name('destroy');
            Route::patch('urutan', 'reorder')->middleware('permission:master-menus,update')->name('reorder');
        });

        // Log aktivitas
        Route::get('log-aktivitas', ActivityLogController::class)
            ->middleware('permission:master-activity-logs,view')
            ->name('activity-logs.index');
    });

    /*
    |----------------------------------------------------------------------
    | Modul hasil konversi portal Apps Script
    |----------------------------------------------------------------------
    | Urutan group di bawah ini mengikuti alur bisnis: calon siswa masuk
    | lewat Marketing, dipsikotes HR, lalu diproses Akademik dan Finance.
    */

    // ----- Marketing --------------------------------------------------
    Route::prefix('marketing')->name('marketing.')->group(function () {

        // Dashboard pemantauan calon siswa
        Route::get('dashboard', MarketingDashboardController::class)
            ->middleware('permission:marketing-dashboard,view')
            ->name('dashboard');

        // Calon siswa
        Route::prefix('calon-siswa')->name('leads.')->controller(LeadController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:marketing,view')->name('index');
            Route::post('/', 'store')->middleware('permission:marketing,create')->name('store');
            Route::put('{lead}', 'update')->middleware('permission:marketing,update')->name('update');
            Route::delete('{lead}', 'destroy')->middleware('permission:marketing,delete')->name('destroy');
        });

        // Master sumber leads
        // Daftar batch calon siswa: hanya Superadmin (dicek di controller).
        Route::prefix('batch')->name('batch.')->controller(\App\Http\Controllers\Marketing\BatchController::class)->group(function () {
            Route::post('/', 'store')->name('store');
            Route::patch('{batch}/status', 'status')->name('status');
            Route::patch('{batch}/berjalan', 'berjalan')->name('berjalan');
            Route::delete('{batch}', 'destroy')->name('destroy');
        });

        Route::prefix('sumber')->name('sumber.')->controller(SumberLeadController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:marketing-sumber,view')->name('index');
            Route::post('/', 'store')->middleware('permission:marketing-sumber,create')->name('store');
            Route::put('{sumber}', 'update')->middleware('permission:marketing-sumber,update')->name('update');
            Route::patch('{sumber}/status', 'toggleStatus')->middleware('permission:marketing-sumber,update')->name('status');
            Route::delete('{sumber}', 'destroy')->middleware('permission:marketing-sumber,delete')->name('destroy');
        });
        // Tanda Jadi: input bukti transfer siswa lulus psikotes
        Route::prefix('tanda-jadi')->name('tanda-jadi.')->controller(TandaJadiController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:marketing-tanda-jadi,view')->name('index');
            Route::get('bukti/{tandaJadi}', 'bukti')->name('bukti'); // Hak akses dicek di controller: Marketing ATAU Finance (verifikasi) boleh membuka.
            Route::post('{lead}', 'store')->middleware('permission:marketing-tanda-jadi,create')->name('store');
            Route::put('input/{tandaJadi}', 'update')->middleware('permission:marketing-tanda-jadi,update')->name('update');
            Route::delete('input/{tandaJadi}', 'destroy')->middleware('permission:marketing-tanda-jadi,delete')->name('destroy');
        });
        // Surat Biaya yang sudah diterbitkan Finance
        Route::prefix('surat-biaya')->name('surat-biaya.')->controller(SuratBiayaMarketingController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:marketing-surat-biaya,view')->name('index');
            Route::patch('{suratBiaya}/terkirim', 'terkirim')->middleware('permission:marketing-surat-biaya,update')->name('terkirim');
        });
    });

    // ----- HR ---------------------------------------------------------
    Route::prefix('hr')->name('hr.')->group(function () {

        Route::get('dashboard', \App\Http\Controllers\HR\DashboardController::class)->middleware('permission:hr-dashboard,view')->name('dashboard');

        // Psikotes calon siswa
        Route::prefix('psikotes')->name('psikotes.')->controller(PsikotesController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:hr,view')->name('index');

            // Surat Undangan / Pengumuman Hasil Psikotes per batch (menerbitkan nomor DSPM).
            Route::get('surat/{jenis}', [SuratPsikotesController::class, 'unduh'])
                ->whereIn('jenis', ['undangan', 'pengumuman'])
                ->middleware('permission:hr,create')->name('surat');

            // Catat hasil sekaligus untuk calon siswa yang dicentang. Harus di atas {lead}.
            Route::post('massal', 'storeMassal')->middleware('permission:hr,create')->name('store-massal');

            // {lead}: psikotes dicatat terhadap calon siswa, bukan terhadap
            // baris psikotes, karena satu lead bisa dipsikotes lebih dari sekali.
            Route::post('{lead}', 'store')->middleware('permission:hr,create')->name('store');

            Route::put('{psikotes}', 'update')->middleware('permission:hr,update')->name('update');
            Route::patch('{psikotes}/kembalikan', 'kembalikan')->middleware('permission:hr,update')->name('kembalikan');
            Route::delete('{psikotes}', 'destroy')->middleware('permission:hr,delete')->name('destroy');
        });

        // Master jabatan
        Route::prefix('jabatan')->name('jabatan.')->controller(JabatanController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:hr-jabatan,view')->name('index');
            Route::post('/', 'store')->middleware('permission:hr-jabatan,create')->name('store');
            Route::put('{jabatan}', 'update')->middleware('permission:hr-jabatan,update')->name('update');
            Route::patch('{jabatan}/status', 'toggleStatus')->middleware('permission:hr-jabatan,update')->name('status');
            Route::delete('{jabatan}', 'destroy')->middleware('permission:hr-jabatan,delete')->name('destroy');
        });

        // Data induk karyawan, berdiri sendiri dari akun login portal
        Route::prefix('karyawan')->name('karyawan.')->controller(KaryawanController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:data-karyawan,view')->name('index');
            Route::post('/', 'store')->middleware('permission:data-karyawan,create')->name('store');
            Route::put('{karyawan}', 'update')->middleware('permission:data-karyawan,update')->name('update');
            Route::patch('{karyawan}/status')->middleware('permission:data-karyawan,update')->name('status');
            Route::delete('{karyawan}', 'destroy')->middleware('permission:data-karyawan,delete')->name('destroy');
        });
    });

    // ----- Akademik ---------------------------------------------------
    Route::prefix('akademik')->name('akademik.')->group(function () {

        Route::get('dashboard', \App\Http\Controllers\Akademik\DashboardController::class)->middleware('permission:akademik-dashboard,view')->name('dashboard');

        Route::prefix('kelas')->name('kelas.')->controller(AkademikKelasController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:akademik-kelas,view')->name('index');
            Route::post('/', 'store')->middleware('permission:akademik-kelas,create')->name('store');
            Route::put('{kelas}', 'update')->middleware('permission:akademik-kelas,update')->name('update');
            Route::delete('{kelas}', 'destroy')->middleware('permission:akademik-kelas,delete')->name('destroy');
        });

        Route::prefix('sensei')->name('sensei.')->controller(AkademikSenseiController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:akademik-sensei,view')->name('index');
            Route::post('/', 'store')->middleware('permission:akademik-sensei,create')->name('store');
            Route::put('{sensei}', 'update')->middleware('permission:akademik-sensei,update')->name('update');
            Route::delete('{sensei}', 'destroy')->middleware('permission:akademik-sensei,delete')->name('destroy');
        });

        Route::prefix('absensi')->name('absensi.')->controller(AkademikAbsensiController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:akademik-absensi,view')->name('index');
            Route::get('ekspor', 'ekspor')->middleware('permission:akademik-absensi,export')->name('ekspor');
            Route::get('pdf', 'pdf')->middleware('permission:akademik-absensi,export')->name('pdf');
            Route::post('/', 'simpan')->middleware('permission:akademik-absensi,create')->name('simpan');
            Route::delete('/', 'hapus')->middleware('permission:akademik-absensi,delete')->name('hapus');
        });

        Route::prefix('nilai')->name('nilai.')->controller(AkademikNilaiController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:akademik-nilai,view')->name('index');
            Route::get('ekspor', 'ekspor')->middleware('permission:akademik-nilai,export')->name('ekspor');
            Route::get('pdf', 'pdf')->middleware('permission:akademik-nilai,export')->name('pdf');
            Route::post('/', 'simpan')->middleware('permission:akademik-nilai,create')->name('simpan');
        });

        Route::prefix('laporan-siswa')->name('laporan.')->controller(AkademikLaporanSiswaController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:akademik-laporan,view')->name('index');
            Route::get('pdf', 'pdf')->middleware('permission:akademik-laporan,export')->name('pdf');
            Route::post('/', 'simpan')->middleware('permission:akademik-laporan,update')->name('simpan');
        });

        Route::prefix('jurnal')->name('jurnal.')->controller(AkademikJurnalController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:akademik-jurnal,view')->name('index');
            Route::get('ekspor', 'ekspor')->middleware('permission:akademik-jurnal,export')->name('ekspor');
            Route::get('pdf', 'pdf')->middleware('permission:akademik-jurnal,export')->name('pdf');
            Route::post('/', 'store')->middleware('permission:akademik-jurnal,create')->name('store');
            Route::put('{jurnal}', 'update')->middleware('permission:akademik-jurnal,update')->name('update');
            Route::delete('{jurnal}', 'destroy')->middleware('permission:akademik-jurnal,delete')->name('destroy');
        });

        Route::prefix('ujian-sertifikasi')->name('ujiansertifikasi.')->controller(AkademikUjianSertifikasiController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:akademik-ujiansertifikasi,view')->name('index');
            Route::get('ekspor', 'ekspor')->middleware('permission:akademik-ujiansertifikasi,export')->name('ekspor');
            Route::get('pdf', 'pdf')->middleware('permission:akademik-ujiansertifikasi,export')->name('pdf');
            Route::post('/', 'store')->middleware('permission:akademik-ujiansertifikasi,create')->name('store');
            Route::put('{ujian}', 'update')->middleware('permission:akademik-ujiansertifikasi,update')->name('update');
            Route::delete('{ujian}', 'destroy')->middleware('permission:akademik-ujiansertifikasi,delete')->name('destroy');
        });

        Route::prefix('ujian-akhir')->name('ujian.')->controller(AkademikUjianAkhirController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:akademik-ujian,view')->name('index');
            Route::get('ekspor', 'ekspor')->middleware('permission:akademik-ujian,export')->name('ekspor');
            Route::get('pdf', 'pdf')->middleware('permission:akademik-ujian,export')->name('pdf');
            Route::get('{ujian}/sertifikat', 'sertifikat')->middleware('permission:akademik-ujian,export')->name('sertifikat');
            Route::post('/', 'simpan')->middleware('permission:akademik-ujian,create')->name('simpan');
        });

        Route::prefix('tes-kotoba')->name('teskotoba.')->controller(AkademikTesKotobaController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:akademik-teskotoba,view')->name('index');
            Route::get('ekspor', 'ekspor')->middleware('permission:akademik-teskotoba,export')->name('ekspor');
            Route::get('pdf', 'pdf')->middleware('permission:akademik-teskotoba,export')->name('pdf');
            Route::post('/', 'simpan')->middleware('permission:akademik-teskotoba,create')->name('simpan');
        });

        // Siswa datang otomatis dari Lulus Psikotes, jadi tidak ada tambah/hapus manual.
        Route::prefix('siswa')->name('siswa.')->controller(AkademikSiswaController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:akademik-siswa,view')->name('index');
            Route::post('tempatkan', 'tempatkan')->middleware('permission:akademik-siswa,update')->name('tempatkan');
            Route::put('{siswa}', 'update')->middleware('permission:akademik-siswa,update')->name('update');
        });

        // Master pelanggaran
        Route::prefix('master-pelanggaran')->name('master-pelanggaran.')->controller(MasterPelanggaranController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:akademik-pelanggaran,view')->name('index');
            Route::post('/', 'store')->middleware('permission:akademik-pelanggaran,create')->name('store');
            Route::put('{master_pelanggaran}', 'update')->middleware('permission:akademik-pelanggaran,update')->name('update');
            Route::delete('{master_pelanggaran}', 'destroy')->middleware('permission:akademik-pelanggaran,delete')->name('destroy');
        });
    });

    // ----- Job Matching -----------------------------------------------
    Route::prefix('job-matching')->name('jobmatching.')->group(function () {

        // Master data job matching
        Route::prefix('master')->name('master.')->controller(MasterJobMatchingController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:jobmatching-masterdata,view')->name('index');
            Route::post('/', 'store')->middleware('permission:jobmatching-masterdata,create')->name('store');
            Route::put('{master_job_matching}', 'update')->middleware('permission:jobmatching-masterdata,update')->name('update');
            Route::delete('{master_job_matching}', 'destroy')->middleware('permission:jobmatching-masterdata,delete')->name('destroy');
        });
    });

    // ----- Finance ----------------------------------------------------
    Route::prefix('finance')->name('finance.')->group(function () {

        Route::get('dashboard', FinanceDashboardController::class)->middleware('permission:finance-dashboard,view')->name('dashboard');

        // Kelola kategori arus kas
        Route::prefix('kategori-kas')->name('kategori-kas.')->controller(KategoriKasManualController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:arus-kas-kategori,view')->name('index');
            Route::post('/', 'store')->middleware('permission:arus-kas-kategori,create')->name('store');
            Route::put('{kategori_kas_manual}', 'update')->middleware('permission:arus-kas-kategori,update')->name('update');
            Route::patch('{kategori_kas_manual}/status', 'toggleStatus')->middleware('permission:arus-kas-kategori,update')->name('status');
            Route::delete('{kategori_kas_manual}', 'destroy')->middleware('permission:arus-kas-kategori,delete')->name('destroy');
        });
        // Verifikasi Tanda Jadi yang diinput Marketing
        Route::prefix('tanda-jadi')->name('tanda-jadi.')->controller(VerifikasiTandaJadiController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:finance-tanda-jadi,view')->name('index');
            Route::patch('{tandaJadi}/verifikasi', 'verifikasi')->middleware('permission:finance-tanda-jadi,approve')->name('verifikasi');
        });
        // Pembayaran pelatihan siswa Lulus Psikotes (ledger bertahap)
        Route::prefix('pembayaran')->name('pembayaran.')->controller(PembayaranPelatihanController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:finance,view')->name('index');
            Route::post('{lead}', 'store')->middleware('permission:finance,create')->name('store');
            Route::delete('baris/{pembayaran}', 'destroy')->middleware('permission:finance,delete')->name('destroy');
        });
        // Dana talang LPK per siswa
        Route::prefix('dana-talang')->name('dana-talang.')->controller(DanaTalangController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:finance-dana-talang,view')->name('index');
            Route::post('{lead}', 'store')->middleware('permission:finance-dana-talang,create')->name('store');
            Route::delete('baris/{danaTalang}', 'destroy')->middleware('permission:finance-dana-talang,delete')->name('destroy');
        });
        // Arus kas: gabungan otomatis + kas manual
        Route::prefix('arus-kas')->name('arus-kas.')->controller(\App\Http\Controllers\Finance\ArusKasController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:finance-arus-kas,view')->name('index');
            Route::get('ekspor-excel', 'eksporExcel')->middleware('permission:finance-arus-kas,export')->name('ekspor-excel');
            Route::get('ekspor-pdf', 'eksporPdf')->middleware('permission:finance-arus-kas,export')->name('ekspor-pdf');
            Route::post('/', 'store')->middleware('permission:finance-arus-kas,create')->name('store');
            Route::put('{kasManual}', 'update')->middleware('permission:finance-arus-kas,update')->name('update');
            Route::delete('{kasManual}', 'destroy')->middleware('permission:finance-arus-kas,delete')->name('destroy');
        });
        // Aset & penyusutan (tabel bersama master aset GA)
        Route::prefix('aset')->name('aset.')->controller(\App\Http\Controllers\Finance\AsetController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:finance-aset,view')->name('index');
            Route::post('/', 'store')->middleware('permission:finance-aset,create')->name('store');
            Route::put('{aset}', 'update')->middleware('permission:finance-aset,update')->name('update');
            Route::patch('{aset}/status', 'status')->middleware('permission:finance-aset,update')->name('status');
            Route::delete('{aset}', 'destroy')->middleware('permission:finance-aset,delete')->name('destroy');
        });
        // Setelan nominal biaya global
        Route::prefix('setelan-biaya')->name('setelan-biaya.')->controller(SetelanBiayaController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:finance-setelan-biaya,view')->name('index');
            Route::post('/', 'store')->middleware('permission:finance-setelan-biaya,create')->name('store');
            Route::put('{kunci}', 'update')->middleware('permission:finance-setelan-biaya,update')->name('update');
            Route::delete('{kunci}', 'destroy')->middleware('permission:finance-setelan-biaya,delete')->name('destroy');
        });
        // Surat Biaya: Finance menerbitkan, Marketing menyampaikan
        Route::prefix('surat-biaya')->name('surat-biaya.')->controller(SuratBiayaController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:finance-surat-biaya,view')->name('index');
            Route::put('{suratBiaya}', 'update')->middleware('permission:finance-surat-biaya,update')->name('update');
            Route::patch('{suratBiaya}/terbitkan', 'terbitkan')->middleware('permission:finance-surat-biaya,approve')->name('terbitkan');
            Route::delete('{suratBiaya}', 'destroy')->middleware('permission:finance-surat-biaya,delete')->name('destroy');

            // Tanpa middleware permission: controllernya sendiri yang
            // mengizinkan Finance atau Marketing, karena keduanya perlu
            // mencetak surat yang sama.
            Route::get('{suratBiaya}/cetak', 'cetak')->name('cetak');
        });
    });

    // ----- RFA --------------------------------------------------------
    Route::prefix('rfa')->name('rfa.')->group(function () {

        // Kelola kategori RFA
        Route::prefix('kategori')->name('kategori.')->controller(RfaKategoriBiayaController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:rfa-kategori,view')->name('index');
            Route::post('/', 'store')->middleware('permission:rfa-kategori,create')->name('store');
            Route::put('{rfa_kategori_biaya}', 'update')->middleware('permission:rfa-kategori,update')->name('update');
            Route::patch('{rfa_kategori_biaya}/status', 'toggleStatus')->middleware('permission:rfa-kategori,update')->name('status');
            Route::delete('{rfa_kategori_biaya}', 'destroy')->middleware('permission:rfa-kategori,delete')->name('destroy');
        });
    });

    // ----- General Affairs --------------------------------------------
    Route::prefix('ga')->name('ga.')->group(function () {
        Route::get('dashboard', \App\Http\Controllers\GA\GaDashboardController::class)->middleware('permission:ga,view')->name('dashboard');

        // Master area
        Route::prefix('area')->name('area.')->controller(GaAreaController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:ga-masterdata,view')->name('index');
            Route::post('/', 'store')->middleware('permission:ga-masterdata,create')->name('store');
            Route::put('{ga_area}', 'update')->middleware('permission:ga-masterdata,update')->name('update');
            Route::patch('{ga_area}/status', 'toggleStatus')->middleware('permission:ga-masterdata,update')->name('status');
            Route::delete('{ga_area}', 'destroy')->middleware('permission:ga-masterdata,delete')->name('destroy');
        });

        // Data sumber dropdown: kategori barang, satuan, lokasi simpan.
        Route::prefix('master/{jenis}')->name('pilihan.')->whereIn('jenis', ['kategori', 'satuan', 'lokasi'])->controller(GaMasterPilihanController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:ga-masterdata,view')->name('index');
            Route::post('/', 'simpan')->middleware('permission:ga-masterdata,create')->name('store');
            Route::put('{pilihan}', 'simpan')->middleware('permission:ga-masterdata,update')->name('update');
            Route::patch('{pilihan}/status', 'status')->middleware('permission:ga-masterdata,update')->name('status');
            Route::delete('{pilihan}', 'hapus')->middleware('permission:ga-masterdata,delete')->name('destroy');
        });

        // Halaman master barang lama digabung ke Inventaris & Pengadaan.
        Route::redirect('barang', '/ga/inventaris')->name('barang.index');

        // Inventaris & Pengadaan: stok barang, pengajuan pembelian, riwayat stok.
        Route::prefix('inventaris')->name('inventaris.')->controller(GaInventarisController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:ga-inventaris,view')->name('index');
            Route::get('ekspor', 'ekspor')->middleware('permission:ga-inventaris,export')->name('ekspor');
            Route::post('barang', 'simpanBarang')->middleware('permission:ga-inventaris,create')->name('barang.store');
            Route::put('barang/{barang}', 'simpanBarang')->middleware('permission:ga-inventaris,update')->name('barang.update');
            Route::patch('barang/{barang}/status', 'statusBarang')->middleware('permission:ga-inventaris,update')->name('barang.status');
            Route::delete('barang/{barang}', 'hapusBarang')->middleware('permission:ga-inventaris,delete')->name('barang.destroy');
            Route::post('mutasi', 'simpanMutasi')->middleware('permission:ga-inventaris,update')->name('mutasi');
            Route::post('pengajuan', 'simpanPengajuan')->middleware('permission:ga-inventaris,create')->name('pengajuan.store');
            Route::put('pengajuan/{pengajuan}', 'simpanPengajuan')->middleware('permission:ga-inventaris,update')->name('pengajuan.update');
            Route::delete('pengajuan/{pengajuan}', 'hapusPengajuan')->middleware('permission:ga-inventaris,delete')->name('pengajuan.destroy');
            Route::patch('pengajuan/{pengajuan}/putuskan', 'putuskan')->middleware('permission:ga-inventaris,approve')->name('pengajuan.putuskan');
            Route::patch('pengajuan/{pengajuan}/lanjutkan', 'lanjutkan')->middleware('permission:ga-inventaris,update')->name('pengajuan.lanjutkan');
        });

        // Pemantauan kondisi aset (aset didaftarkan di Finance › Aset & Penyusutan).
        Route::prefix('pemantauan-aset')->name('pemantauan.')->controller(GaPemantauanAsetController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:ga-aset,view')->name('index');
            Route::get('ekspor', 'ekspor')->middleware('permission:ga-aset,export')->name('ekspor');
            Route::get('aset/{aset}/riwayat', 'riwayat')->middleware('permission:ga-aset,view')->name('riwayat');
            Route::post('/', 'simpan')->middleware('permission:ga-aset,create')->name('store');
            Route::put('{cek}', 'simpan')->middleware('permission:ga-aset,update')->name('update');
            Route::delete('{cek}', 'hapus')->middleware('permission:ga-aset,delete')->name('destroy');
        });

        // Pemeliharaan fasilitas: laporan kerusakan & perbaikan.
        Route::prefix('pemeliharaan')->name('pemeliharaan.')->controller(GaPemeliharaanController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:ga-pemeliharaan,view')->name('index');
            Route::get('ekspor', 'ekspor')->middleware('permission:ga-pemeliharaan,export')->name('ekspor');
            Route::post('/', 'simpan')->middleware('permission:ga-pemeliharaan,create')->name('store');
            Route::put('{laporan}', 'simpan')->middleware('permission:ga-pemeliharaan,update')->name('update');
            Route::patch('{laporan}/proses', 'proses')->middleware('permission:ga-pemeliharaan,update')->name('proses');
            Route::delete('{laporan}', 'hapus')->middleware('permission:ga-pemeliharaan,delete')->name('destroy');
        });

        // Checklist 5S per area.
        Route::prefix('5s')->name('lima-s.')->controller(GaLimaSController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:ga-5s,view')->name('index');
            Route::get('ekspor', 'ekspor')->middleware('permission:ga-5s,export')->name('ekspor');
            Route::post('/', 'simpan')->middleware('permission:ga-5s,create')->name('store');
            Route::put('{cek}', 'simpan')->middleware('permission:ga-5s,update')->name('update');
            Route::delete('{cek}', 'hapus')->middleware('permission:ga-5s,delete')->name('destroy');
        });
    });

        // ----- Administrasi -----------------------------------------------
    Route::prefix('administrasi')->name('administrasi.')->group(function () {

        Route::get('dashboard', \App\Http\Controllers\Administrasi\DashboardController::class)->middleware('permission:administrasi-dashboard,view')->name('dashboard');

        // Kelengkapan data siswa
        Route::prefix('kelengkapan')->name('kelengkapan.')->controller(KelengkapanController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:administrasi,view')->name('index');

            // Satu calon siswa hanya punya satu berkas kelengkapan, jadi
            // simpan pertama dan perubahan memakai endpoint yang sama.
            Route::put('{lead}', 'simpan')->middleware('permission:administrasi,update')->name('simpan');

            // Scan/foto dokumen siswa (KTP, KK, ijazah, ...), satu berkas per dokumen.
            $dokumen = implode('|', array_keys(\App\Support\KelengkapanOption::DOKUMEN));
            Route::get('{lead}/berkas/{dokumen}', 'lihatBerkas')->where('dokumen', $dokumen)->middleware('permission:administrasi,view')->name('berkas.lihat');
            Route::post('{lead}/berkas/{dokumen}', 'unggahBerkas')->where('dokumen', $dokumen)->middleware('permission:administrasi,update')->name('berkas.unggah');
            Route::delete('{lead}/berkas/{dokumen}', 'hapusBerkas')->where('dokumen', $dokumen)->middleware('permission:administrasi,update')->name('berkas.hapus');
        });
    });

    // ----- Penomoran --------------------------------------------------
    Route::prefix('penomoran')->name('penomoran.')->group(function () {

        // Penomoran Dokumen (kode dokumen)
        Route::prefix('kode')->name('kode.')->controller(KodeDokumenController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:penomoran,view')->name('index');
            Route::post('/', 'store')->middleware('permission:penomoran,create')->name('store');
            Route::put('{kode_dokumen}', 'update')->middleware('permission:penomoran,update')->name('update');
            Route::patch('{kode_dokumen}/status', 'toggleStatus')->middleware('permission:penomoran,update')->name('status');
            Route::delete('{kode_dokumen}', 'destroy')->middleware('permission:penomoran,delete')->name('destroy');
        });
    });
    // ----- To Do List (lintas divisi) ---------------------------------
    Route::prefix('todo')->name('todo.')->group(function () {

        // Monitor To Do List
        Route::get('monitor', [TodoMonitorController::class, 'index'])
            ->middleware('permission:todolist-monitor,view')
            ->name('monitor');

        // Hapus tugas dari halaman monitor
        Route::delete('monitor/{id}', [TodoMonitorController::class, 'destroy'])
            ->middleware('permission:todolist-monitor,delete')
            ->name('monitor.destroy');

        // To Do List pribadi
        Route::controller(TodoHarianController::class)->group(function () {
            Route::get('/', 'index')
                ->middleware('permission:todolist,view')
                ->name('index');

            Route::post('/', 'store')
                ->middleware('permission:todolist,create')
                ->name('store');

            Route::put('{todo}', 'update')
                ->middleware('permission:todolist,update')
                ->name('update');

            Route::patch('{todo}/status', 'ubahStatus')
                ->middleware('permission:todolist,update')
                ->name('status');

            Route::delete('{todo}', 'destroy')
                ->middleware('permission:todolist,delete')
                ->name('destroy');
        });
    });
    // ----- KPI (lintas divisi) ----------------------------------------
        // KPI Saya milik semua orang, termasuk HR dan Superadmin. Yang membedakan
        // peran bukan menunya, tapi isi halamannya.
        Route::prefix('kpi')->name('kpi.')->group(function () {

            // KPI Saya, semua role
            Route::prefix('saya')->name('saya.')->controller(KpiSayaController::class)->group(function () {
                Route::get('/', 'index')->middleware('permission:kpi-saya,view')->name('index');
                Route::put('{evaluasi}/skor', 'simpanSkor')->middleware('permission:kpi-saya,update')->name('skor');
            });
            // Bukti pendukung, satu berkas per indikator
            Route::prefix('bukti')->name('bukti.')->controller(BuktiKpiController::class)->group(function () {
                Route::get('{skor}', 'show')->middleware('permission:kpi-saya|kpi-resume,view')->name('show');
                Route::post('{skor}', 'store')->middleware('permission:kpi-saya,update')->name('store');
                // Menilai bukti: atasan/pimpinan, termasuk Direktur & Manajer lewat Resume KPI.
                Route::patch('{skor}/nilai', 'nilai')->middleware('permission:kpi-saya|kpi-resume,view')->name('nilai');
                Route::delete('{skor}', 'destroy')->middleware('permission:kpi-saya,update')->name('destroy');
            });

            // Kelola indikator, HR dan Superadmin
            Route::prefix('indikator')->name('indikator.')->controller(IndikatorController::class)->group(function () {
                Route::get('/', 'index')->middleware('permission:kpi-indikator,view')->name('index');
                Route::post('/', 'store')->middleware('permission:kpi-indikator,create')->name('store');
                Route::put('{indikator}', 'update')->middleware('permission:kpi-indikator,update')->name('update');
                Route::patch('{indikator}/status', 'toggleStatus')->middleware('permission:kpi-indikator,update')->name('status');
                Route::delete('{indikator}', 'destroy')->middleware('permission:kpi-indikator,delete')->name('destroy');
            });

            // Buat dan pantau evaluasi: hak akses menu Evaluasi KPI (kpi-evaluasi)
            Route::prefix('evaluasi')->name('evaluasi.')->controller(EvaluasiController::class)->group(function () {
                Route::get('/', 'index')->middleware('permission:kpi-evaluasi,view')->name('index');
                Route::post('/', 'store')->middleware('permission:kpi-evaluasi,create')->name('store');
                Route::patch('{evaluasi}/batas-mandiri', 'ubahBatasMandiri')->middleware('permission:kpi-evaluasi,update')->name('batas-mandiri');
                Route::delete('{evaluasi}', 'destroy')->middleware('permission:kpi-evaluasi,delete')->name('destroy');
            });

            // Rekap nilai seluruh karyawan, hanya baca
                Route::get('resume', ResumeController::class)
                    ->middleware('permission:kpi-resume,view')
                    ->name('resume.index');

                // Direktur & Manajer menilai KPI staf dari Resume KPI. Kewenangan per
                // tahap (atasan tercatat / pimpinan) tetap dicek di controller.
                Route::put('resume/{evaluasi}/skor', [KpiSayaController::class, 'simpanSkor'])
                    ->middleware('permission:kpi-resume,view')
                    ->name('resume.skor');
                });

            // ----- Suggestion System / Kaizen (lintas divisi) -----------------
            // Semua staf boleh mengajukan. Hak menilai dipisah lewat aksi approve
            // pada menu yang sama, jadi tidak perlu menu kedua khusus HR.
            Route::prefix('kaizen')->name('kaizen.')->controller(SuggestionController::class)->group(function () {
                Route::get('/', 'index')->middleware('permission:suggestion-system,view')->name('index');
                Route::post('/', 'store')->middleware('permission:suggestion-system,create')->name('store');
                Route::put('{suggestion}', 'update')->middleware('permission:suggestion-system,update')->name('update');
                Route::delete('{suggestion}', 'destroy')->middleware('permission:suggestion-system,delete')->name('destroy');

                // Penilaian HR
                Route::patch('{suggestion}/tinjau', 'tinjau')->middleware('permission:suggestion-system,approve')->name('tinjau');

                // Bukti sebelum dan setelah
                Route::get('{suggestion}/bukti/{sisi}', 'unduhBukti')->middleware('permission:suggestion-system,view')->name('bukti.unduh');
                Route::post('{suggestion}/bukti/{sisi}', 'unggahBukti')->middleware('permission:suggestion-system,update')->name('bukti.unggah');
                Route::delete('{suggestion}/bukti/{sisi}', 'hapusBukti')->middleware('permission:suggestion-system,update')->name('bukti.hapus');
            });

            // ----- RFA (lintas divisi) ----------------------------------------
                // Semua staf boleh mengajukan dana operasional untuk divisinya.
                // Pemeriksaan Finance dan keputusan Direktur ada di menu terpisah.
                Route::prefix('rfa/saya')->name('rfa.saya.')->controller(RfaSayaController::class)->group(function () {
                    Route::get('/', 'index')->middleware('permission:rfa-saya,view')->name('index');
                    Route::post('/', 'store')->middleware('permission:rfa-saya,create')->name('store');
                    Route::put('{rfa}', 'update')->middleware('permission:rfa-saya,update')->name('update');
                    Route::delete('{rfa}', 'destroy')->middleware('permission:rfa-saya,delete')->name('destroy');
                    // Hak lihat dicek di controller: pemohon, Finance, atau Direktur.
                    Route::get('{rfa}/bukti', 'unduhBukti')->name('bukti');
                });   
                
                // Review Finance, tahap pertama
                Route::prefix('rfa/review')->name('rfa.review.')->controller(RfaReviewController::class)->group(function () {
                    Route::get('/', 'index')
                        ->middleware('permission:rfa-finance,view')
                        ->name('index');

                    Route::get('ekspor', 'ekspor')
                        ->middleware('permission:rfa-finance,export')
                        ->name('ekspor');

                    Route::get('ekspor-excel', 'eksporExcel')
                        ->middleware('permission:rfa-finance,export')
                        ->name('ekspor-excel');

                    Route::get('{rfa}/pdf', 'pdf')
                        ->middleware('permission:rfa-finance,export')
                        ->name('pdf');

                    Route::patch('{rfa}/acc', 'acc')
                        ->middleware('permission:rfa-finance,approve')
                        ->name('acc');

                    Route::patch('{rfa}/tolak', 'tolak')
                        ->middleware('permission:rfa-finance,approve')
                        ->name('tolak');

                    Route::patch('{rfa}/cairkan', 'cairkan')
                        ->middleware('permission:rfa-finance,approve')
                        ->name('cairkan');

                    Route::patch('{rfa}/koreksi', 'koreksi')
                        ->middleware('permission:rfa-finance,update')
                        ->name('koreksi');
                });


            // Persetujuan Direktur, tahap kedua
            Route::prefix('rfa/direktur')->name('rfa.direktur.')->controller(RfaDirekturController::class)->group(function () {
                Route::get('/', 'index')->middleware('permission:rfa-direktur,view')->name('index');
                Route::patch('{rfa}/setuju', 'setuju')->middleware('permission:rfa-direktur,approve')->name('setuju');
                Route::patch('{rfa}/tolak', 'tolak')->middleware('permission:rfa-direktur,approve')->name('tolak');
            });       
            // ----- LPJ (lintas divisi) ----------------------------------------
            // Pertanggungjawaban dana RFA yang sudah cair. Satu tahap saja,
            // Finance, tanpa Direktur.
            Route::prefix('lpj/saya')->name('lpj.saya.')->controller(LpjSayaController::class)->group(function () {
                Route::get('/', 'index')->middleware('permission:lpj-saya,view')->name('index');
                Route::post('/', 'store')->middleware('permission:lpj-saya,create')->name('store');
                Route::put('{lpj}', 'update')->middleware('permission:lpj-saya,update')->name('update');
                Route::delete('{lpj}', 'destroy')->middleware('permission:lpj-saya,delete')->name('destroy');
            });

            // Bukti dan nomor invoice per baris. Dipakai pelapor maupun Finance,
            // jadi hak aksesnya ditaruh di menu LPJ Saya yang dipegang semua role,
            // sedangkan wewenang sebenarnya dicek di controller.
            Route::prefix('lpj/baris')->name('lpj.baris.')->controller(LpjSayaController::class)->group(function () {
                Route::get('{item}/bukti', 'unduhBukti')->middleware('permission:lpj-saya,view')->name('bukti.unduh');
                Route::post('{item}/bukti', 'unggahBukti')->middleware('permission:lpj-saya,update')->name('bukti.unggah');
                Route::delete('{item}/bukti', 'hapusBukti')->middleware('permission:lpj-saya,update')->name('bukti.hapus');
                Route::patch('{item}/invoice', 'simpanInvoice')->middleware('permission:lpj-saya,update')->name('invoice');
            });

            // Review Finance
            Route::prefix('lpj/review')->name('lpj.review.')->controller(LpjReviewController::class)->group(function () {
                Route::get('/', 'index')->middleware('permission:lpj-finance,view')->name('index');
                Route::get('ekspor-excel', 'eksporExcel')->middleware('permission:lpj-finance,export')->name('ekspor-excel');
                Route::get('ekspor', 'ekspor')->middleware('permission:lpj-finance,export')->name('ekspor');
                Route::get('{lpj}/pdf', 'pdf')->middleware('permission:lpj-finance,export')->name('pdf');
                Route::patch('{lpj}/acc', 'acc')->middleware('permission:lpj-finance,approve')->name('acc');
                Route::patch('{lpj}/tolak', 'tolak')->middleware('permission:lpj-finance,approve')->name('tolak');
            });     
        });