<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Harga Setelan Biaya per skema: `nilai_skema` = {"Skema 1": 25000000, "Skema 3": 35000000}.
 * Skema yang tidak ada di peta berarti biayanya tidak berlaku untuk skema itu.
 * Kolom `skema` (daftar dipisah koma) digantikan peta ini.
 */
return new class extends Migration
{
    private const SEMUA = ['Skema 1', 'Skema 2', 'Skema 3'];

    public function up(): void
    {
        Schema::table('finance_setelan_biaya', function (Blueprint $t) {
            $t->json('nilai_skema')->nullable()->after('nilai');
        });

        foreach (DB::table('finance_setelan_biaya')->get() as $b) {
            $skema = match ($b->kunci) {
                'TandaJadi', 'UangSeragam' => self::SEMUA,
                'BiayaKeberangkatan' => ['Skema 1'],
                default => array_filter(array_map('trim', explode(',', (string) $b->skema))),
            };

            DB::table('finance_setelan_biaya')->where('kunci', $b->kunci)->update([
                'nilai_skema' => json_encode(array_fill_keys(array_values($skema), (float) $b->nilai)),
            ]);
        }

        Schema::table('finance_setelan_biaya', function (Blueprint $t) {
            $t->dropColumn('skema');
        });
    }

    public function down(): void
    {
        Schema::table('finance_setelan_biaya', function (Blueprint $t) {
            $t->string('skema', 50)->nullable()->after('nilai');
        });

        foreach (DB::table('finance_setelan_biaya')->get() as $b) {
            DB::table('finance_setelan_biaya')->where('kunci', $b->kunci)
                ->update(['skema' => implode(',', array_keys((array) json_decode((string) $b->nilai_skema, true)))]);
        }

        Schema::table('finance_setelan_biaya', function (Blueprint $t) {
            $t->dropColumn('nilai_skema');
        });
    }
};
