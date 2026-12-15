<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Division;
use Illuminate\Database\Seeder;

/**
 * Divisi tambahan yang dipakai portal Apps Script tapi belum ada di
 * DivisionSeeder bawaan.
 *
 * Nama divisi di sheet Users_Roles tidak seluruhnya sama dengan nama di
 * tabel `divisions`. Pemetaannya ada di UserIntronSeeder::DIVISI. Dua divisi
 * di bawah ini memang belum punya padanan sama sekali, jadi dibuat baru.
 *
 * Jalankan SEBELUM UserIntronSeeder.
 */
class DivisionIntronSeeder extends Seeder
{
    public function run(): void
    {
        $divisions = [
            [
                'name' => 'General Affairs',
                'code' => 'GA',
                'description' => 'Aset, inventaris, 5S, dan pemeliharaan fasilitas kantor',
                'sort_order' => 8,
            ],
            [
                'name' => 'Job Matching',
                'code' => 'JM',
                'description' => 'Pendampingan kandidat dari interview sampai berangkat ke Jepang',
                'sort_order' => 9,
            ],
        ];

        foreach ($divisions as $division) {
            Division::updateOrCreate(
                ['code' => $division['code']],
                array_merge($division, ['is_active' => true]),
            );
        }
    }
}
