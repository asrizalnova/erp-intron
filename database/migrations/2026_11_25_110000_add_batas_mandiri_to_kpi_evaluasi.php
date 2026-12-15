<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Batas waktu karyawan mengisi Evaluasi Mandiri. Nullable untuk evaluasi lama.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kpi_evaluasi', function (Blueprint $table) {
            $table->dateTime('batas_mandiri')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('kpi_evaluasi', function (Blueprint $table) {
            $table->dropColumn('batas_mandiri');
        });
    }
};
