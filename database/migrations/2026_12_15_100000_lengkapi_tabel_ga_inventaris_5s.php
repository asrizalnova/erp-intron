<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lengkapi tabel GA untuk menu Inventaris & Pengadaan dan Checklist 5S.
 *
 * Tabel GA dibuat dengan kolom seadanya lalu diganti nama (ga_area -> ga_master_area, dst.),
 * sementara model sudah memakai kolom lain (status, stok_saat_ini, skor 5S...). Saat migrasi
 * ini dibuat semua tabel di bawah masih kosong (kecuali master area), jadi aman diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Area: kolom status dipakai tombol aktif/nonaktif di Master Data.
        if (! Schema::hasColumn('ga_master_area', 'status')) {
            Schema::table('ga_master_area', function (Blueprint $t) {
                $t->string('status', 20)->default('Aktif')->after('deskripsi');
            });
        }

        // Barang inventaris + stok.
        Schema::table('ga_master_barang_inventaris', function (Blueprint $t) {
            $t->renameColumn('jumlah', 'stok_saat_ini');
        });
        Schema::table('ga_master_barang_inventaris', function (Blueprint $t) {
            $t->string('kode_barang', 100)->nullable()->change();
            $t->integer('stok_saat_ini')->default(0)->change();
            $t->string('satuan', 50)->default('pcs')->change();
            $t->string('kategori', 100)->nullable()->after('kode_barang');
            $t->integer('stok_minimum')->default(0)->after('stok_saat_ini');
            $t->string('lokasi', 150)->nullable()->after('stok_minimum');
            $t->string('status', 20)->default('Aktif')->after('lokasi');
        });

        // Pengajuan pembelian: Diajukan -> Disetujui/Ditolak -> Dibeli -> Diterima (stok bertambah).
        Schema::table('ga_pengajuan_inventaris', function (Blueprint $t) {
            $t->unsignedBigInteger('barang_id')->nullable()->change(); // boleh barang baru yang belum ada di daftar
            $t->string('satuan', 50)->nullable()->after('jumlah');
            $t->decimal('estimasi_harga', 15, 2)->nullable()->after('satuan');
            $t->string('peminta', 150)->nullable()->after('estimasi_harga');
            $t->text('keterangan')->nullable()->after('peminta');
            $t->string('status', 20)->default('Diajukan')->after('keterangan');
            $t->text('catatan_status')->nullable()->after('status');
            $t->date('tanggal_disetujui')->nullable()->after('catatan_status');
            $t->string('disetujui_oleh', 150)->nullable()->after('tanggal_disetujui');
            $t->date('tanggal_dibeli')->nullable()->after('disetujui_oleh');
            $t->date('tanggal_diterima')->nullable()->after('tanggal_dibeli');
            $t->string('dicatat_oleh', 150)->nullable()->after('tanggal_diterima');
            $t->index('status');
        });

        // Riwayat keluar-masuk stok.
        if (! Schema::hasTable('ga_mutasi_stok')) {
            Schema::create('ga_mutasi_stok', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('barang_id');
                $t->date('tanggal');
                $t->string('jenis', 10); // Masuk / Keluar
                $t->integer('jumlah');
                $t->integer('stok_sesudah');
                $t->text('keterangan')->nullable();
                $t->unsignedBigInteger('pengajuan_id')->nullable();
                $t->string('dicatat_oleh', 150)->nullable();
                $t->timestamps();
                $t->index(['barang_id', 'tanggal']);
                $t->foreign('barang_id')->references('id')->on('ga_master_barang_inventaris')->cascadeOnDelete()->cascadeOnUpdate();
                $t->foreign('pengajuan_id')->references('id')->on('ga_pengajuan_inventaris')->nullOnDelete()->cascadeOnUpdate();
            });
        }

        // Checklist 5S: skor 1-5 per S.
        Schema::table('ga_checklist_5s', function (Blueprint $t) {
            $t->dropColumn('kategori');
        });
        Schema::table('ga_checklist_5s', function (Blueprint $t) {
            foreach (['seiri', 'seiton', 'seiso', 'seiketsu', 'shitsuke'] as $i => $s) {
                $t->unsignedTinyInteger('skor_'.$s)->after($i ? 'skor_'.['seiri', 'seiton', 'seiso', 'seiketsu'][$i - 1] : 'tanggal');
            }
            $t->string('dicatat_oleh', 150)->nullable()->after('catatan');
            $t->index(['area_id', 'tanggal']);
        });

        // Menu: aktifkan Inventaris & Pengadaan (halaman baru) dan Checklist 5S.
        DB::table('system_menus')->where('slug', 'ga-inventaris')->update(['route' => 'ga.inventaris.index', 'is_active' => 1, 'updated_at' => now()]);
        DB::table('system_menus')->where('slug', 'ga-5s')->update(['route' => 'ga.lima-s.index', 'is_active' => 1, 'updated_at' => now()]);

        // Persetujuan pengajuan pembelian oleh Direktur.
        $menu = DB::table('system_menus')->where('slug', 'ga-inventaris')->value('id');
        $direktur = DB::table('system_roles')->where('slug', 'direktur')->value('id');
        if ($menu && $direktur) {
            DB::table('system_menu_permissions')->updateOrInsert(
                ['menu_id' => $menu, 'role_id' => $direktur],
                ['can_view' => 1, 'can_approve' => 1, 'updated_at' => now()],
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ga_mutasi_stok');
        DB::table('system_menus')->where('slug', 'ga-inventaris')->update(['route' => 'ga.barang.index']);
        DB::table('system_menus')->where('slug', 'ga-5s')->update(['route' => null]);
    }
};