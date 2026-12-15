<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Bukti/lampiran pendukung RFA, opsional.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finance_rfa_pengajuan', function (Blueprint $table) {
            $table->string('bukti_file_url')->nullable();
            $table->string('bukti_file_nama')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('finance_rfa_pengajuan', function (Blueprint $table) {
            $table->dropColumn(['bukti_file_url', 'bukti_file_nama']);
        });
    }
};
