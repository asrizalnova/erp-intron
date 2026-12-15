<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ga_area', function (Blueprint $t) {
            $t->id();
            $t->string('nama_area', 150);
            $t->text('deskripsi')->nullable();
            $t->timestamps();
        });

        Schema::create('ga_aset', function (Blueprint $t) {
            $t->id();
            $t->string('nama_aset', 150);

            // Diperbaiki: nullable karena menggunakan nullOnDelete()
            $t->unsignedBigInteger('area_id')->nullable();

            $t->string('status', 50);
            $t->date('tanggal_perolehan');
            $t->decimal('harga_perolehan', 15, 2);
            $t->smallInteger('umur_ekonomis_bulan');
            $t->unsignedBigInteger('rfa_pengajuan_id')->nullable();

            $t->timestamps();

            $t->foreign('area_id')
                ->references('id')
                ->on('ga_area')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $t->foreign('rfa_pengajuan_id')
                ->references('id')
                ->on('finance_rfa_pengajuan')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('ga_barang_inventaris', function (Blueprint $t) {
            $t->id();
            $t->string('nama_barang', 150);
            $t->string('kode_barang', 100)->unique();
            $t->integer('jumlah');
            $t->string('satuan', 50);
            $t->timestamps();
        });

        Schema::create('ga_checklist_5s', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('area_id');
            $t->date('tanggal');
            $t->string('kategori', 100);
            $t->text('catatan')->nullable();
            $t->timestamps();

            $t->foreign('area_id')
                ->references('id')
                ->on('ga_area')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('ga_pemantauan_aset', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('aset_id');
            $t->date('tanggal_pemantauan');
            $t->string('kondisi', 100);
            $t->text('catatan')->nullable();
            $t->timestamps();

            $t->foreign('aset_id')
                ->references('id')
                ->on('ga_aset')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('ga_pengajuan_inventaris', function (Blueprint $t) {
            $t->id();
            $t->string('nama_barang', 150);
            $t->integer('jumlah');
            $t->unsignedBigInteger('barang_id');
            $t->timestamps();

            $t->foreign('barang_id')
                ->references('id')
                ->on('ga_barang_inventaris')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('ga_pemeliharaan_fasilitas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('area_id');
            $t->date('tanggal_pemeliharaan');
            $t->text('deskripsi');
            $t->string('status', 50);
            $t->timestamps();

            $t->foreign('area_id')
                ->references('id')
                ->on('ga_area')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ga_pemeliharaan_fasilitas');
        Schema::dropIfExists('ga_pengajuan_inventaris');
        Schema::dropIfExists('ga_pemantauan_aset');
        Schema::dropIfExists('ga_checklist_5s');
        Schema::dropIfExists('ga_barang_inventaris');
        Schema::dropIfExists('ga_aset');
        Schema::dropIfExists('ga_area');
    }
};