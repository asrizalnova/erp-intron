<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\MenuPermission;
use App\Models\Role;
use App\Support\PermissionAction;
use Illuminate\Database\Seeder;

/**
 * Role tambahan dan hak akses menu hasil konversi portal Apps Script.
 *
 * Pemetaan role lama ke role di sini:
 *
 *   Superadmin    -> super-admin
 *   Marketing     -> marketing
 *   HR            -> hrd
 *   Finance       -> finance
 *   Administrasi  -> admin
 *   Sensei        -> japanese-teacher
 *   Akademik      -> akademik (role baru)
 *   GA            -> ga (role baru)
 *   Job Matching  -> job-matching (role baru)
 *
 * Catatan soal Direktur: di portal lama menu RFA - Persetujuan Direktur
 * menumpuk di Superadmin, karena direkturnya memang belum punya akun di
 * sana. Di sini menu itu dikembalikan ke role Direktur, dan Superadmin
 * tetap bisa mengaksesnya lewat bypass superadmin.
 *
 * Aksi per menu ditentukan dari sifat menunya, karena portal lama hanya
 * mengenal boleh-lihat atau tidak:
 *   - menu pantau (Progres, Resume KPI)      : view, export
 *   - menu persetujuan (RFA/LPJ/Tanda Jadi)  : view, update, export, approve
 *   - menu milik sendiri (RFA Saya, KPI Saya): view, create, update
 *   - sisanya                                : akses kelola penuh
 *
 * Jalankan SETELAH MenuIntronSeeder.
 */
class RoleIntronSeeder extends Seeder
{
    /** Role yang belum ada di RoleSeeder bawaan. */
    
    private const ROLE_BARU = [
        [
            'name' => 'Akademik',
            'slug' => 'akademik',
            'description' => 'Mengelola kelas, siswa, absensi, dan penilaian pelatihan',
            'division_id' => null,
            'sort_order' => 12,
        ],
        [
            'name' => 'General Affairs',
            'slug' => 'ga',
            'description' => 'Mengelola aset, inventaris, 5S, dan pemeliharaan fasilitas',
            'division_id' => null,
            'sort_order' => 13,
        ],
        [
            'name' => 'Job Matching',
            'slug' => 'job-matching',
            'description' => 'Mendampingi kandidat dari interview sampai berangkat ke Jepang',
            'division_id' => null,
            'sort_order' => 14,
        ],
    ];


    /** Hak akses per role: slug role => [slug menu => daftar aksi]. */
    private const IZIN = [
        'admin' => [
            'administrasi-dashboard' => ['view'],
            'administrasi' => ['view', 'create', 'update', 'delete', 'export'],
            'administrasi-grup' => ['view'],
            'kpi-grup' => ['view'],
            'kpi-saya' => ['view', 'create', 'update'],
            'lpj-saya' => ['view', 'create', 'update'],
            'penomoran' => ['view'],
            'penomoran-grup' => ['view'],
            'rfa-grup' => ['view'],
            'rfa-saya' => ['view', 'create', 'update'],
            'todolist' => ['view', 'create', 'update'],
        ],
        'akademik' => [
            'akademik-absensi' => ['view', 'create', 'update', 'delete', 'export'],
            'akademik-dashboard' => ['view'],
            'akademik-grup' => ['view'],
            'akademik-jurnal' => ['view', 'create', 'update', 'delete', 'export'],
            'akademik-kelas' => ['view', 'create', 'update', 'delete', 'export'],
            'akademik-laporan' => ['view', 'update', 'export'],
            'akademik-nilai' => ['view', 'create', 'update', 'delete', 'export'],
            'akademik-pelanggaran' => ['view', 'create', 'update', 'delete', 'export'],
            'akademik-sensei' => ['view', 'create', 'update', 'delete', 'export'],
            'akademik-siswa' => ['view', 'create', 'update', 'delete', 'export'],
            'akademik-teskotoba' => ['view', 'create', 'update', 'delete', 'export'],
            'akademik-ujian' => ['view', 'create', 'update', 'delete', 'export'],
            'akademik-ujiansertifikasi' => ['view', 'create', 'update', 'delete', 'export'],
            'kpi-grup' => ['view'],
            'kpi-saya' => ['view', 'create', 'update'],
            'lpj-saya' => ['view', 'create', 'update'],
            'penomoran' => ['view'],
            'penomoran-grup' => ['view'],
            'rfa-grup' => ['view'],
            'rfa-saya' => ['view', 'create', 'update'],
            'todolist' => ['view', 'create', 'update'],
        ],
        'direktur' => [
            'dashboard-eksekutif' => ['view'],
            'laporan-bulanan' => ['view', 'export'],
            'marketing-dashboard' => ['view'],
            'administrasi-dashboard' => ['view'],
            'finance-dashboard' => ['view'],
            'ga-inventaris' => ['view', 'approve'], // persetujuan pengajuan pembelian GA
            'finance-grup' => ['view'],
            'kpi-grup' => ['view'],
            // Resume KPI = gabungan Penilaian + Daftar Evaluasi + Resume (tanpa KPI Saya).
            // approve = boleh mengisi tahap Evaluasi Pimpinan.
            'kpi-resume' => ['view', 'export', 'approve'],
            'lpj-saya' => ['view', 'create', 'update'],
            'progres' => ['view', 'export'],
            'rfa-direktur' => ['view', 'update', 'export', 'approve'],
            'rfa-grup' => ['view'],
            'rfa-saya' => ['view', 'create', 'update'],
            'ringkasan-user' => ['view', 'export'],
            'todolist' => ['view', 'create', 'update'],
            'todolist-monitor' => ['view', 'export'],
        ],
        'finance' => [
            'arus-kas-kategori' => ['view', 'create', 'update', 'delete', 'export'],
            'finance' => ['view', 'create', 'update', 'delete', 'export'],
            'finance-arus-kas' => ['view', 'create', 'update', 'delete', 'export'],
            'finance-aset' => ['view', 'create', 'update', 'delete', 'export'],
            'finance-dana-talang' => ['view', 'create', 'update', 'delete', 'export'],
            'finance-dashboard' => ['view'],
            'finance-grup' => ['view'],
            'finance-setelan-biaya' => ['view', 'create', 'update', 'delete', 'export'],
            'finance-surat-biaya' => ['view', 'create', 'update', 'delete', 'export'],
            'finance-tanda-jadi' => ['view', 'update', 'export', 'approve'],
            'kpi-grup' => ['view'],
            'kpi-saya' => ['view', 'create', 'update'],
            'lpj-finance' => ['view', 'update', 'export', 'approve'],
            'lpj-saya' => ['view', 'create', 'update'],
            'penomoran' => ['view'],
            'penomoran-grup' => ['view'],
            'rfa-finance' => ['view', 'update', 'export', 'approve'],
            'rfa-grup' => ['view'],
            'rfa-kategori' => ['view', 'create', 'update', 'delete', 'export'],
            'rfa-saya' => ['view', 'create', 'update'],
            'todolist' => ['view', 'create', 'update'],
        ],
        'ga' => [
            'ga' => ['view'],
            'ga-5s' => ['view', 'create', 'update', 'delete', 'export'],
            'ga-aset' => ['view', 'create', 'update', 'delete', 'export'],
            'ga-grup' => ['view'],
            'ga-inventaris' => ['view', 'create', 'update', 'delete', 'export'],
            'ga-masterdata' => ['view', 'create', 'update', 'delete', 'export'],
            'ga-pemeliharaan' => ['view', 'create', 'update', 'delete', 'export'],
            'kpi-grup' => ['view'],
            'kpi-saya' => ['view', 'create', 'update'],
            'lpj-saya' => ['view', 'create', 'update'],
            'penomoran' => ['view'],
            'penomoran-grup' => ['view'],
            'rfa-grup' => ['view'],
            'rfa-saya' => ['view', 'create', 'update'],
            'todolist' => ['view', 'create', 'update'],
        ],
        'hrd' => [
            'data-karyawan' => ['view', 'create', 'update', 'delete', 'export'],
            'hr' => ['view', 'create', 'update', 'delete', 'export'],
            'hr-jabatan' => ['view', 'create', 'update', 'delete', 'export'],
            'hr-grup' => ['view'],
            'kpi-grup' => ['view'],
            'kpi-indikator' => ['view', 'create', 'update', 'delete', 'export'],
            'kpi-resume' => ['view', 'export'],
            // approve = boleh mengisi tahap Evaluasi Pimpinan.
            'kpi-saya' => ['view', 'create', 'update', 'approve'],
            'lpj-saya' => ['view', 'create', 'update'],
            'penomoran' => ['view'],
            'penomoran-grup' => ['view'],
            'rfa-grup' => ['view'],
            'rfa-saya' => ['view', 'create', 'update'],
            'suggestion-system' => ['view', 'create', 'update'],
            'todolist' => ['view', 'create', 'update'],
        ],
        'japanese-teacher' => [
            'akademik-absensi' => ['view', 'create', 'update', 'delete', 'export'],
            'akademik-dashboard' => ['view'],
            'akademik-grup' => ['view'],
            'akademik-kelas' => ['view', 'create', 'update', 'delete', 'export'],
            'akademik-sensei' => ['view', 'create', 'update', 'delete', 'export'],
            'akademik-siswa' => ['view', 'create', 'update', 'delete', 'export'],
            'akademik-jurnal' => ['view', 'create', 'update', 'delete', 'export'],
            'akademik-laporan' => ['view', 'update', 'export'],
            'akademik-nilai' => ['view', 'create', 'update', 'delete', 'export'],
            'akademik-pelanggaran' => ['view', 'create', 'update', 'delete', 'export'],
            'akademik-teskotoba' => ['view', 'create', 'update', 'delete', 'export'],
            'akademik-ujian' => ['view', 'create', 'update', 'delete', 'export'],
            'akademik-ujiansertifikasi' => ['view', 'create', 'update', 'delete', 'export'],
            'kpi-grup' => ['view'],
            'kpi-saya' => ['view', 'create', 'update'],
            'lpj-saya' => ['view', 'create', 'update'],
            'penomoran' => ['view'],
            'penomoran-grup' => ['view'],
            'rfa-grup' => ['view'],
            'rfa-saya' => ['view', 'create', 'update'],
            'todolist' => ['view', 'create', 'update'],
        ],
        'job-matching' => [
            'jobmatching-dashboard' => ['view'],
            'jobmatching-grup' => ['view'],
            'jobmatching-kandidat' => ['view', 'create', 'update', 'delete', 'export'],
            'jobmatching-masterdata' => ['view', 'create', 'update', 'delete', 'export'],
            'kpi-grup' => ['view'],
            'kpi-saya' => ['view', 'create', 'update'],
            'lpj-saya' => ['view', 'create', 'update'],
            'penomoran' => ['view'],
            'penomoran-grup' => ['view'],
            'rfa-grup' => ['view'],
            'rfa-saya' => ['view', 'create', 'update'],
            'todolist' => ['view', 'create', 'update'],
        ],
        'manajer' => [
            'dashboard-eksekutif' => ['view'],
            'laporan-bulanan' => ['view', 'export'],
            'marketing-dashboard' => ['view'],
            'administrasi-dashboard' => ['view'],
            'kpi-grup' => ['view'],
            'kpi-resume' => ['view'],
            'lpj-saya' => ['view', 'create', 'update'],
            'progres' => ['view', 'export'],
            'rfa-grup' => ['view'],
            'rfa-saya' => ['view', 'create', 'update'],
            'todolist' => ['view', 'create', 'update'],
            'todolist-monitor' => ['view', 'export'],
        ],
        'marketing' => [
            'kpi-grup' => ['view'],
            'kpi-saya' => ['view', 'create', 'update'],
            'lpj-saya' => ['view', 'create', 'update'],
            'marketing' => ['view', 'create', 'update', 'delete', 'export'],
            'marketing-dashboard' => ['view', 'export'],
            'marketing-grup' => ['view'],
            'marketing-sumber' => ['view', 'create', 'update', 'delete', 'export'],
            'marketing-surat-biaya' => ['view', 'create', 'update', 'delete', 'export'],
            'marketing-tanda-jadi' => ['view', 'create', 'update', 'delete', 'export'],
            'penomoran' => ['view'],
            'penomoran-grup' => ['view'],
            'rfa-grup' => ['view'],
            'rfa-saya' => ['view', 'create', 'update'],
            'todolist' => ['view', 'create', 'update'],
        ],
    ];

    /** Role divisi Marketing; IT Staff & Content Creator disamakan dengan Digital Marketing. */
    private const SAMA_DENGAN_MARKETING = ['digital-marketing', 'content-creator', 'it'];

    public function run(): void
    {
        
        $divisionIds = \App\Models\Division::pluck('id', 'code');

        $roleDivisions = [
            'akademik' => 'AKD',
            'ga' => 'GA',
            'job-matching' => 'JM',
        ];

        foreach (self::ROLE_BARU as $data) {
            $divisionCode = $roleDivisions[$data['slug']] ?? null;

            if ($divisionCode && ! $divisionIds->has($divisionCode)) {
                $this->command->warn(
                    "Divisi [{$divisionCode}] tidak ditemukan untuk role [{$data['slug']}]."
                );

                continue;
            }

            $data['division_id'] = $divisionCode
                ? $divisionIds->get($divisionCode)
                : null;

            Role::updateOrCreate(
                ['slug' => $data['slug']],
                array_merge($data, ['is_active' => true]),
            );
        }


        $menuIds = Menu::pluck('id', 'slug');
        $roles = Role::pluck('id', 'slug');

        $izin = self::IZIN;

        foreach (self::SAMA_DENGAN_MARKETING as $slug) {
            $izin[$slug] = self::IZIN['marketing'];
        }

        // Suggestion System (Kaizen) untuk semua staf: ajukan & lihat usulan sendiri.
        // HRD juga meninjau (approve).
        foreach (array_keys($izin) as $slug) {
            $izin[$slug]['kpi-grup'] = array_values(array_unique([...($izin[$slug]['kpi-grup'] ?? []), 'view']));
            $izin[$slug]['suggestion-system'] = array_values(array_unique([
                ...($izin[$slug]['suggestion-system'] ?? []), 'view', 'create', 'update', 'delete',
                ...($slug === 'hrd' ? ['approve'] : []),
            ]));
        }

        foreach ($izin as $roleSlug => $menus) {
            if (! $roles->has($roleSlug)) {
                $this->command->warn("Role [{$roleSlug}] tidak ditemukan, hak aksesnya dilewati.");

                continue;
            }

            foreach ($menus as $menuSlug => $actions) {
                if (! $menuIds->has($menuSlug)) {
                    continue;
                }

                $values = PermissionAction::emptyMatrix();

                foreach ($actions as $action) {
                    if (PermissionAction::isValid($action)) {
                        $values[$action] = true;
                    }
                }

                $columns = [];

                foreach ($values as $action => $allowed) {
                    $columns[PermissionAction::column($action)] = $allowed;
                }

                MenuPermission::updateOrCreate(
                    ['role_id' => $roles->get($roleSlug), 'menu_id' => $menuIds->get($menuSlug)],
                    $columns,
                );
            }
        }
    }
}
