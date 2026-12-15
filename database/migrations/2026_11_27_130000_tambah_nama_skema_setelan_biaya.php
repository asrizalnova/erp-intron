<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Setelan Biaya bisa ditambah Finance: biaya tambahan punya nama sendiri dan
 * berlaku untuk skema tertentu (dipisah koma, mis. "Skema 1,Skema 2").
 * Tiga baris inti (TandaJadi, UangSeragam, BiayaKeberangkatan) tetap memakai
 * aturan lama dan kolom ini dibiarkan kosong.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finance_setelan_biaya', function (Blueprint $t) {
            $t->string('nama', 50)->nullable()->after('kunci');
            $t->string('skema', 50)->nullable()->after('nilai');
        });
    }

    public function down(): void
    {
        Schema::table('finance_setelan_biaya', function (Blueprint $t) {
            $t->dropColumn(['nama', 'skema']);
        });
    }
};
