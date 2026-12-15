<?php

namespace Database\Seeders;

use App\Models\Division;
use Illuminate\Database\Seeder;

class DivisionSeeder extends Seeder
{
    public function run(): void
    {
        $divisions = [
            [
                'name' => 'Direksi',
                'code' => 'DIR',
                'description' => 'Direktur dan jajaran pimpinan',
                'sort_order' => 1,
            ],
            [
                'name' => 'Manajemen',
                'code' => 'MGT',
                'description' => 'Manajer operasional dan koordinasi antar divisi',
                'sort_order' => 2,
            ],
            [
                'name' => 'HRD',
                'code' => 'HRD',
                'description' => 'Rekrutmen, data karyawan, dan kesiswaan',
                'sort_order' => 3,
            ],
            [
                'name' => 'Marketing',
                'code' => 'MKT',
                'description' => 'Content creator, digital marketing, dan IT',
                'sort_order' => 4,
            ],
            [
                'name' => 'Finance',
                'code' => 'FIN',
                'description' => 'Keuangan, penagihan, dan pelaporan',
                'sort_order' => 5,
            ],
            [
                'name' => 'Admin',
                'code' => 'ADM',
                'description' => 'Administrasi dokumen dan operasional harian',
                'sort_order' => 6,
            ],
            [
                'name' => 'Akademik',
                'code' => 'AKD',
                'description' => 'Pengajar bahasa Jepang dan kurikulum pelatihan',
                'sort_order' => 7,
            ],
            [
                'name' => 'General Affairs',
                'code' => 'GA',
                'description' => 'Pengelolaan aset, inventaris, dan fasilitas perusahaan',
                'sort_order' => 8,
            ],
            [
                'name' => 'Job Matching',
                'code' => 'JM',
                'description' => 'Pengelolaan penempatan dan pendampingan kandidat',
                'sort_order' => 9,
            ],
        ];

        foreach ($divisions as $division) {
            Division::updateOrCreate(
                ['code' => $division['code']],
                $division + ['is_active' => true],
            );
        }
    }
}
