<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Division;
use App\Models\Jabatan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * 12 akun staf dari sheet Users_Roles portal Apps Script.
 *
 * Password TIDAK di-reset. Hash SHA-256 + salt dibawa apa adanya ke kolom
 * legacy_password_hash / legacy_password_salt, dan kolom password bcrypt
 * dibiarkan kosong. Saat staf login pertama kali, App\Auth\LegacyUserProvider
 * memverifikasi dengan cara lama lalu menuliskan ulang password-nya sebagai
 * bcrypt. Jadi tidak ada staf yang perlu dibagikan password baru.
 *
 * Email sengaja tidak unik: marketing.intronglobal@gmail.com dipakai bersama
 * oleh Aditya, Rizal, dan Asrizal karena itu mailbox divisi, dan tiga akun
 * lain tidak punya email sama sekali. Login memakai username.
 *
 * Jalankan SETELAH RoleIntronSeeder dan setelah tabel jabatan terisi.
 */
class UserIntronSeeder extends Seeder
{
    private const AKUN = [
        [
            'username' => 'superadmin',
            'name' => 'INTRON GLOBAL ACADEMY',
            'email' => null,
            'role' => 'super-admin',
            'division' => 'Superadmin',
            'position' => null,
            'staff_code' => null,
            'is_active' => true,
            'atasan' => null,
            'legacy_hash' => '37878c50e3aa12acfcffa7982ca4d48ef2ed73fde4e45ff61fa60fc2cc7f8b14',
            'legacy_salt' => '089a020179b64534a989978e04ff3d76',
            'created_at' => '2026-09-08 14:36:13',
        ],
        [
            'username' => 'ga1',
            'name' => 'Staff Ga',
            'email' => null,
            'role' => 'ga',
            'division' => 'GA',
            'position' => null,
            'staff_code' => null,
            'is_active' => true,
            'atasan' => null,
            'legacy_hash' => '059e963cb1c908cdd774aeec758079c5442c551f6bbea94f71297f7f745b21e3',
            'legacy_salt' => '2a865742b67a460a91d56ee546bedc25',
            'created_at' => '2026-09-08 16:57:46',
        ],
        [
            'username' => 'Diah',
            'name' => 'Diah Panca Putri Sekaria Rini',
            'email' => 'japaneseteacher.intronglobal@gmail.com',
            'role' => 'akademik',
            'division' => 'Akademik',
            'position' => 'Japanese Teacher Staff',
            'staff_code' => 'DPP',
            'is_active' => true,
            'atasan' => 'Hadi',
            'legacy_hash' => 'f71dad0743f336da80a9cc8a63a355348e9bd80eb0d2ab78e8381d91a15f285c',
            'legacy_salt' => 'c6ed1df2b9bc4451b8a61ec645438e67',
            'created_at' => '2026-09-08 22:27:28',
        ],
        [
            'username' => 'riska',
            'name' => 'Japanese Teacher Staff',
            'email' => null,
            'role' => 'japanese-teacher',
            'division' => 'Sensei',
            'position' => null,
            'staff_code' => null,
            'is_active' => true,
            'atasan' => null,
            'legacy_hash' => '4df240c5b131da58c11edfe95d51f98c4ea6ae4f605ed61989213bded460fba3',
            'legacy_salt' => 'ffbe81703b1a4d11940948385ed52e0f',
            'created_at' => '2026-09-09 14:55:27',
        ],
        [
            'username' => 'Aditya',
            'name' => 'Aditya Mahardika',
            'email' => 'marketing.intronglobal@gmail.com',
            'role' => 'marketing',
            'division' => 'Marketing',
            'position' => 'Content Creator',
            'staff_code' => 'CCR',
            'is_active' => true,
            'atasan' => 'Hadi',
            'legacy_hash' => '133b5c6466dc236ea239b583d15e2e02df8f297b308f91373520f926f4e978f0',
            'legacy_salt' => 'a682a0a36d764a61bf00f7d23b338c64',
            'created_at' => '2026-10-23 17:35:46',
        ],
        [
            'username' => 'Aisha',
            'name' => 'Aisha Sofhia Hapsari Ardiansyah',
            'email' => 'hrd.intronglobal@gmail.com',
            'role' => 'hrd',
            'division' => 'HR',
            'position' => 'HR Generalist Staff',
            'staff_code' => 'ASH',
            'is_active' => true,
            'atasan' => 'Hadi',
            'legacy_hash' => '51d0898006e0d386c3dbee720f78b230dc13b3e7d6fdafe10dbb2d6f94831d52',
            'legacy_salt' => '167fc8053d774e3ca12f5e159b064f13',
            'created_at' => '2026-10-23 17:40:38',
        ],
        [
            'username' => 'Rizal',
            'name' => 'Rizal Irfansyah Putra',
            'email' => 'marketing.intronglobal@gmail.com',
            'role' => 'marketing',
            'division' => 'Marketing',
            'position' => 'Digital Marketing Staff',
            'staff_code' => 'RIP',
            'is_active' => true,
            'atasan' => 'Hadi',
            'legacy_hash' => '6a23a90638785aa701de64a7009cf5d3dc682ad4aff4653713011026e70ef433',
            'legacy_salt' => 'c7db5d618a7241faa11fb56c1adf617c',
            'created_at' => '2026-10-23 17:41:35',
        ],
        [
            'username' => 'Rianti',
            'name' => 'Rianti Novitasari',
            'email' => 'finance.intronglobal@gmail.com',
            'role' => 'finance',
            'division' => 'Finance',
            'position' => 'Finance Staff',
            'staff_code' => 'RNO',
            'is_active' => true,
            'atasan' => 'Hadi',
            'legacy_hash' => 'bb99381f3b1d2ac2c9f6b14de6fe3833d8f88d5257a4d2b3a1392e582fa9c824',
            'legacy_salt' => 'f293c1beefd74e589a55ef618d87adbf',
            'created_at' => '2026-10-23 17:43:07',
        ],
        [
            'username' => 'Rania',
            'name' => 'Rania Amira',
            'email' => 'adminjapan.intronglobal@gmail.com',
            'role' => 'admin',
            'division' => 'Administrasi',
            'position' => 'Administration Staff',
            'staff_code' => 'RAM',
            'is_active' => true,
            'atasan' => 'Hadi',
            'legacy_hash' => '8df2daba2fa44ee7bf45480e5236b6bd2d08678c3f682b2791b808d6ac266dd7',
            'legacy_salt' => '4c4db4fab1df41579fc3731c8456857f',
            'created_at' => '2026-10-23 17:43:37',
        ],
        [
            'username' => 'Asrizal',
            'name' => 'Asrizal Nova Akhsanu',
            'email' => 'marketing.intronglobal@gmail.com',
            'role' => 'marketing',
            'division' => 'Marketing',
            'position' => 'IT Staff',
            'staff_code' => 'ANA',
            'is_active' => true,
            'atasan' => 'Hadi',
            'legacy_hash' => 'f3f6b339f267b919c8bbbb9d8febca3984b0052d5344d325e94c653973d74511',
            'legacy_salt' => '069e824bb4f64538bb838f554993b25e',
            'created_at' => '2026-10-23 17:44:45',
        ],
        [
            'username' => 'Hadi',
            'name' => 'Hadi Bunedi',
            'email' => 'hbunedi@gmail.com',
            'role' => 'super-admin',
            'division' => 'Superadmin',
            'position' => 'Manager',
            'staff_code' => 'HBU',
            'is_active' => true,
            'atasan' => 'Andi',
            'legacy_hash' => 'f169fc96a56b54169b054abec6aca562fa3e61a98d310515167c51ecdbbb5b2e',
            'legacy_salt' => '678dd21b831c49bfbcc4259e78c73a7e',
            'created_at' => '2026-10-25 02:05:11',
        ],
        [
            'username' => 'Andi',
            'name' => 'Andi Syahputra',
            'email' => 'Andone27@gmail.com',
            'role' => 'super-admin',
            'division' => 'Superadmin',
            'position' => 'Director',
            'staff_code' => null,
            'is_active' => true,
            'atasan' => null,
            'legacy_hash' => '5b70bcd32d7a316a7e74fa9d57a621739e3e4e76b9115e17dd2f91b34bb1297f',
            'legacy_salt' => '3bf295a2b2574e79a86713bfd9aa171e',
            'created_at' => '2026-10-25 04:16:11',
        ],
    ];

    /**
     * Nama divisi di sheet Users_Roles -> kode divisi di tabel `divisions`.
     *
     * Dicocokkan lewat KODE, bukan nama, karena namanya memang berbeda:
     * portal lama menulis "HR" dan "Administrasi", sedangkan DivisionSeeder
     * bawaan memakai "HRD" dan "Admin". Mencocokkan lewat nama membuat
     * tujuh dari dua belas akun masuk tanpa divisi.
     *
     * Dua catatan pemetaan:
     *   - Sensei -> AKD. Sensei adalah pengajar bahasa Jepang, dan deskripsi
     *     divisi Akademik di DivisionSeeder memang "Pengajar bahasa Jepang
     *     dan kurikulum pelatihan".
     *   - Superadmin -> null. Itu role sistem, bukan divisi nyata. Tiga akun
     *     (superadmin, Hadi, Andi) sengaja dibiarkan tanpa divisi daripada
     *     ditebak, silakan diisi sendiri lewat menu Pengguna.
     */
    private const DIVISI = [
        'Marketing' => 'MKT',
        'Finance' => 'FIN',
        'Akademik' => 'AKD',
        'HR' => 'HRD',
        'Administrasi' => 'ADM',
        'GA' => 'GA',
        'Job Matching' => 'JM',
        'Sensei' => 'AKD',
        'Superadmin' => null,
    ];

    public function run(): void
    {
        $roles = Role::pluck('id', 'slug');
        $divisions = Division::pluck('id', 'code');
        $jabatan = Jabatan::pluck('id', 'nama');

        // Tahap 1: buat semua akun dulu, atasan_id dikosongkan.
        // Atasan juga seorang user, jadi barisnya belum tentu sudah ada
        // saat akun bawahannya dibuat.
        foreach (self::AKUN as $a) {
            User::withTrashed()->updateOrCreate(
                ['username' => $a['username']],
                [
                    'name' => $a['name'],
                    'email' => $a['email'],
                    //'password' => '',
                    'legacy_password_hash' => $a['legacy_hash'],
                    'legacy_password_salt' => $a['legacy_salt'],
                    'staff_code' => $a['staff_code'],
                    'position' => $a['position'],
                    'is_active' => $a['is_active'],
                    'role_id' => $roles->get($a['role']),
                    'division_id' => $this->divisiId($divisions, $a['division']),
                    'jabatan_id' => $a['position'] ? $jabatan->get($a['position']) : null,
                    'created_at' => $a['created_at'],
                    'deleted_at' => null,
                ],
            );
        }

        // Tahap 2: baru sambungkan atasan.
        $ids = User::pluck('id', 'username');

        foreach (self::AKUN as $a) {
            if (! $a['atasan'] || ! $ids->has($a['atasan'])) {
                continue;
            }

            User::where('username', $a['username'])
                ->update(['atasan_id' => $ids->get($a['atasan'])]);
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<string, int>  $divisions
     */
    private function divisiId($divisions, ?string $namaDiPortalLama): ?int
    {
        if (blank($namaDiPortalLama)) {
            return null;
        }

        if (! array_key_exists($namaDiPortalLama, self::DIVISI)) {
            $this->command->warn("Divisi [{$namaDiPortalLama}] tidak dikenali, akun dibiarkan tanpa divisi.");

            return null;
        }

        $kode = self::DIVISI[$namaDiPortalLama];

        if ($kode === null) {
            return null;
        }

        $id = $divisions->get($kode);

        if ($id === null) {
            $this->command->warn("Divisi berkode [{$kode}] belum ada. Jalankan DivisionIntronSeeder lebih dulu.");
        }

        return $id;
    }
}
