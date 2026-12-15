
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finance_surat_biaya', function (Blueprint $table) {
            $table->unsignedInteger('lead_id')->nullable()->after('id');
            $table->string('nama_calon', 150)->nullable();
            $table->string('skema_pembayaran', 150)->nullable();
            $table->json('rincian_json')->nullable();
            $table->date('batas_bayar')->nullable();
            $table->text('catatan')->nullable();

            $table->string('penandatangan_nama', 150)->nullable();
            $table->string('penandatangan_jabatan', 100)->nullable();
            $table->text('tembusan')->nullable();

            $table->string('status', 30)->default('Draft');

            $table->string('dibuat_oleh', 150)->nullable();
            $table->string('dibuat_nama', 150)->nullable();

            $table->string('terbit_oleh', 150)->nullable();
            $table->string('terbit_nama', 150)->nullable();
            $table->dateTime('tanggal_terbit')->nullable();

            $table->string('terkirim_nama', 150)->nullable();

            $table->index('lead_id');
            $table->index('status');
        });

        // Salin data dari kolom lama ke kolom baru.
        DB::table('finance_surat_biaya')->update([
            'dibuat_oleh' => DB::raw('pembuat_username'),
            'dibuat_nama' => DB::raw('pembuat_nama'),
            'penandatangan_nama' => DB::raw('penandatangan'),
            'penandatangan_jabatan' => DB::raw('jabatan'),
        ]);

        // Sesuaikan status berdasarkan data surat yang sudah ada.
        DB::table('finance_surat_biaya')
            ->whereNotNull('tanggal_terkirim')
            ->update(['status' => 'Terkirim']);

        DB::table('finance_surat_biaya')
            ->whereNull('tanggal_terkirim')
            ->whereNotNull('nomor_surat')
            ->where('nomor_surat', '<>', '')
            ->update(['status' => 'Terbit']);

        DB::table('finance_surat_biaya')
            ->whereIn('status', ['Terbit', 'Terkirim'])
            ->whereNull('tanggal_terbit')
            ->update([
                'tanggal_terbit' => DB::raw('tanggal_surat'),
            ]);
    }

    public function down(): void
    {
        Schema::table('finance_surat_biaya', function (Blueprint $table) {
            $table->dropIndex(['lead_id']);
            $table->dropIndex(['status']);

            $table->dropColumn([
                'lead_id',
                'nama_calon',
                'skema_pembayaran',
                'rincian_json',
                'batas_bayar',
                'catatan',
                'penandatangan_nama',
                'penandatangan_jabatan',
                'tembusan',
                'status',
                'dibuat_oleh',
                'dibuat_nama',
                'terbit_oleh',
                'terbit_nama',
                'tanggal_terbit',
                'terkirim_nama',
            ]);
        });
    }
};
