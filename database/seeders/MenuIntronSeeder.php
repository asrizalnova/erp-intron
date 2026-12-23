<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

/**
 * Menu hasil konversi portal Apps Script.
 *
 * 16 grup dan 55 menu, diambil dari MENU_PER_ROLE di Index.html.
 * Menu di-seed lebih dulu walau halamannya belum dibuat, supaya hak akses
 * tiap role bisa diatur sejak awal. Menu yang route-nya masih null otomatis
 * tidak bisa diklik di sidebar, karena Menu::url() mengembalikan null untuk
 * route yang belum terdaftar.
 *
 * Jalankan SETELAH MenuSeeder bawaan, karena Master Data memakai sort_order 90.
 */
class MenuIntronSeeder extends Seeder
{
    public function run(): void
    {
        $menus = [
            [
                'name' => 'Dashboard',
                'slug' => 'dashboard',
                'route' => 'dashboard',
                'icon' => 'dashboard',
                'sort_order' => 1,
                'description' => 'Ringkasan Marketing, Finance, Akademik, dan Job Matching untuk direktur.',
            ],
            [
                'name' => 'Marketing',
                'slug' => 'marketing-grup',
                'route' => null,
                'icon' => 'megaphone',
                'sort_order' => 10,
                'children' => [
                    [
                        'name' => 'Dashboard Marketing',
                        'slug' => 'marketing-dashboard',
                        'route' => 'marketing.dashboard',
                        'icon' => 'chartPie',
                        'sort_order' => 0,
                        'description' => 'Pantau ringkasan & grafik calon siswa: status, sumber, asal daerah, tanda jadi, dan kinerja PIC.',
                    ],
                    [
                        'name' => 'Calon Siswa',
                        'slug' => 'marketing',
                        'route' => 'marketing.leads.index',
                        'icon' => 'megaphone',
                        'sort_order' => 1,
                        'description' => 'Cari & catat calon siswa baru.',
                    ],
                    [
                        'name' => 'Kelola Sumber',
                        'slug' => 'marketing-sumber',
                        'route' => 'marketing.sumber.index',
                        'icon' => 'share',
                        'sort_order' => 2,
                        'description' => 'Tambah / ubah / nonaktifkan pilihan Sumber (Facebook, Instagram, Threads, dst.).',
                    ],
                    [
                        'name' => 'Tanda Jadi',
                        'slug' => 'marketing-tanda-jadi',
                        // Halamannya dibuat bareng modul Finance, karena input
                        // Marketing dan verifikasi Finance itu satu alur.
                        'route' => null,
                        'icon' => 'money',
                        'sort_order' => 3,
                        'description' => 'Input nominal & upload bukti transfer Tanda Jadi siswa yang lulus psikotes; Finance memverifikasi ulang.',
                    ],
                    [
                        'name' => 'Surat Biaya',
                        'slug' => 'marketing-surat-biaya',
                        'route' => null,
                        'icon' => 'invoice',
                        'sort_order' => 4,
                        'description' => 'Unduh Surat Pemberitahuan Biaya dari Finance, kirim ke calon siswa lulus psikotes, lalu tandai sudah dikirim.',
                    ],
                ],
            ],
            [
                'name' => 'HR',
                'slug' => 'hr-grup',
                'route' => null,
                'icon' => 'userCheck',
                'sort_order' => 20,
                'children' => [
                    [
                        'name' => 'Dashboard HR',
                        'slug' => 'hr-dashboard',
                        'route' => 'hr.dashboard',
                        'icon' => 'chartPie',
                        'sort_order' => 0,
                        'description' => 'Grafik psikotes calon siswa dan data karyawan, plus kontrak yang hampir habis.',
                    ],
                    [
                        'name' => 'Psikotes Calon Siswa',
                        'slug' => 'hr',
                        'route' => 'hr.psikotes.index',
                        'icon' => 'userCheck',
                        'sort_order' => 1,
                        'description' => 'Catat hasil psikotes calon siswa dari Marketing.',
                    ],
                    [
                        'name' => 'Data Karyawan',
                        'slug' => 'data-karyawan',
                        'route' => null,
                        'icon' => 'idCard',
                        'sort_order' => 2,
                        'description' => 'Biodata & data kepegawaian seluruh karyawan — NIK, NPWP, BPJS, rekening gaji, dst. Bisa tambah, ubah, nonaktifkan, dan hapus.',
                    ],
                    [
                        'name' => 'Master Jabatan',
                        'slug' => 'hr-jabatan',
                        'route' => 'hr.jabatan.index',
                        'icon' => 'idCard',
                        'sort_order' => 3,
                        'description' => 'Jabatan karyawan beserta kode untuk nomor dokumen',
                    ],
                ],
            ],
            [
                'name' => 'Administrasi',
                'slug' => 'administrasi-grup',
                'route' => null,
                'icon' => 'folder',
                'sort_order' => 30,
                'children' => [
                    [
                        'name' => 'Dashboard',
                        'slug' => 'administrasi-dashboard',
                        'route' => 'administrasi.dashboard',
                        'icon' => 'dashboard',
                        'sort_order' => 0,
                        'description' => 'Ringkasan kelengkapan dokumen siswa.',
                    ],
                    [
                        'name' => 'Kelengkapan Data Siswa',
                        'slug' => 'administrasi',
                        'route' => null,
                        'icon' => 'folder',
                        'sort_order' => 1,
                        'description' => 'Kelengkapan dokumen & biodata siswa.',
                    ],
                ],
            ],
            [
                'name' => 'Akademik',
                'slug' => 'akademik-grup',
                'route' => null,
                'icon' => 'graduation',
                'sort_order' => 40,
                'children' => [
                    [
                        'name' => 'Dashboard',
                        'slug' => 'akademik-dashboard',
                        'route' => 'akademik.dashboard',
                        'icon' => 'chartPie',
                        'sort_order' => 1,
                        'description' => 'Ringkasan JFT/SSW, status pelatihan, nilai, tes kotoba, ujian akhir & pelanggaran - lintas semua batch.',
                    ],
                    [
                        'name' => 'Manajemen Kelas',
                        'slug' => 'akademik-kelas',
                        'route' => 'akademik.kelas.index',
                        'icon' => 'layers',
                        'sort_order' => 2,
                        'description' => 'Kelas/batch pelatihan & progres levelnya.',
                    ],
                    [
                        'name' => 'Manajemen Sensei',
                        'slug' => 'akademik-sensei',
                        'route' => 'akademik.sensei.index',
                        'icon' => 'chalkboard',
                        'sort_order' => 3,
                        'description' => 'Data sensei & beban mengajar.',
                    ],
                    [
                        'name' => 'Manajemen Siswa',
                        'slug' => 'akademik-siswa',
                        'route' => 'akademik.siswa.index',
                        'icon' => 'graduation',
                        'sort_order' => 4,
                        'description' => 'Siswa yang siap & sedang menjalani pelatihan.',
                    ],
                    [
                        'name' => 'Absensi',
                        'slug' => 'akademik-absensi',
                        'route' => 'akademik.absensi.index',
                        'icon' => 'clipboard',
                        'sort_order' => 5,
                        'description' => 'Catat kehadiran harian per kelas.',
                    ],
                    [
                        'name' => 'Nilai Checkpoint',
                        'slug' => 'akademik-nilai',
                        'route' => 'akademik.nilai.index',
                        'icon' => 'star',
                        'sort_order' => 6,
                        'description' => 'Nilai checkpoint per level (KKM 75).',
                    ],
                    [
                        'name' => 'Tes Kotoba',
                        'slug' => 'akademik-teskotoba',
                        'route' => 'akademik.teskotoba.index',
                        'icon' => 'language',
                        'sort_order' => 7,
                        'description' => 'Tes kosakata per Bab (buku いろどり, lulus di total 300 poin).',
                    ],
                    [
                        'name' => 'Ujian Akhir',
                        'slug' => 'akademik-ujian',
                        'route' => 'akademik.ujian.index',
                        'icon' => 'signature',
                        'sort_order' => 8,
                        'description' => 'Ujian akhir, wawancara, dan cetak sertifikat kelulusan.',
                    ],
                    [
                        'name' => 'Ujian JFT & SSW',
                        'slug' => 'akademik-ujiansertifikasi',
                        'route' => 'akademik.ujiansertifikasi.index',
                        'icon' => 'certificate',
                        'sort_order' => 9,
                        'description' => 'Pencatatan ujian JFT Basic A2 & SSW — syarat job matching Program TG.',
                    ],
                    [
                        'name' => 'Jurnal Harian',
                        'slug' => 'akademik-jurnal',
                        'route' => 'akademik.jurnal.index',
                        'icon' => 'book',
                        'sort_order' => 10,
                        'description' => 'Catatan materi & kendala mengajar harian per kelas.',
                    ],
                    [
                        'name' => 'Laporan Siswa',
                        'slug' => 'akademik-laporan',
                        'route' => 'akademik.laporan.index',
                        'icon' => 'filePdf',
                        'sort_order' => 11,
                        'description' => 'Cetak laporan bulanan siswa (PDF) beserta grafik nilai & kehadiran.',
                    ],
                    [
                        'name' => 'Pelanggaran',
                        'slug' => 'akademik-pelanggaran',
                        'route' => 'akademik.master-pelanggaran.index',
                        'icon' => 'alert',
                        'sort_order' => 12,
                        'description' => 'Catat & pantau poin kedisiplinan siswa.',
                    ],
                ],
            ],
            [
                'name' => 'Job Matching',
                'slug' => 'jobmatching-grup',
                'route' => null,
                'icon' => 'users',
                'sort_order' => 50,
                'children' => [
                    [
                        'name' => 'Dashboard',
                        'slug' => 'jobmatching-dashboard',
                        'route' => null,
                        'icon' => 'chartPie',
                        'sort_order' => 1,
                        'description' => 'Statistik kandidat & pengingat dokumen (paspor/COE) yang akan/sudah expired.',
                    ],
                    [
                        'name' => 'Data Kandidat',
                        'slug' => 'jobmatching-kandidat',
                        'route' => null,
                        'icon' => 'users',
                        'sort_order' => 2,
                        'description' => 'Data lengkap kandidat job matching — biodata, penempatan, dokumen, sampai keuangan.',
                    ],
                    [
                        'name' => 'Master Data',
                        'slug' => 'jobmatching-masterdata',
                        'route' => 'jobmatching.master.index',
                        'icon' => 'database',
                        'sort_order' => 3,
                        'description' => 'Kelola daftar Job, Penempatan, Perusahaan, TSK, Status, dan kategori lain untuk proses Job Matching.',
                    ],
                ],
            ],
            [
                'name' => 'Finance',
                'slug' => 'finance-grup',
                'route' => null,
                'icon' => 'wallet',
                'sort_order' => 60,
                'children' => [
                    [
                        'name' => 'Dashboard',
                        'slug' => 'finance-dashboard',
                        'route' => 'finance.dashboard',
                        'icon' => 'chartPie',
                        'sort_order' => 1,
                        'description' => 'Pantau dana masuk (Biaya Pelatihan & Job Matching) vs dana keluar (RFA), plus ringkasan Dana Talang & tren 1 tahun terakhir.',
                    ],
                    [
                        'name' => 'Pembayaran Pelatihan',
                        'slug' => 'finance',
                        'route' => 'finance.pembayaran.index',
                        'icon' => 'wallet',
                        'sort_order' => 2,
                        'description' => 'Catat pembayaran siswa yang sudah Lulus Psikotes.',
                    ],
                    [
                        'name' => 'Verifikasi Tanda Jadi',
                        'slug' => 'finance-tanda-jadi',
                        'route' => null,
                        'icon' => 'check',
                        'sort_order' => 3,
                        'description' => 'Cek nominal & bukti transfer Tanda Jadi yang diinput Marketing: setuju, koreksi nominal, atau tolak.',
                    ],
                    [
                        'name' => 'Dana Talang',
                        'slug' => 'finance-dana-talang',
                        'route' => 'finance.dana-talang.index',
                        'icon' => 'handCoin',
                        'sort_order' => 4,
                        'description' => 'Biaya pelatihan sisa & keberangkatan yang ditalangi LPK sesuai Skema Pembayaran siswa — catat talangan & pelunasannya per siswa.',
                    ],
                    [
                        'name' => 'Arus Kas',
                        'slug' => 'finance-arus-kas',
                        'route' => 'finance.arus-kas.index',
                        'icon' => 'transfer',
                        'sort_order' => 5,
                        'description' => 'Catatan uang masuk & keluar dalam 1 halaman (gabungan transaksi otomatis + manual), lengkap dengan saldo berjalan.',
                    ],
                    [
                        'name' => 'Kelola Kategori Arus Kas',
                        'slug' => 'arus-kas-kategori',
                        'route' => 'finance.kategori-kas.index',
                        'icon' => 'tag',
                        'sort_order' => 6,
                        'description' => 'Atur kategori transaksi manual (Masuk/Keluar/Keduanya) yang bisa dipilih di Arus Kas — tambah, ubah, nonaktifkan, atau hapus.',
                    ],
                    [
                        'name' => 'Aset & Penyusutan',
                        'slug' => 'finance-aset',
                        'route' => 'finance.aset.index',
                        'icon' => 'bank',
                        'sort_order' => 7,
                        'description' => 'Nilai perolehan, penyusutan, dan nilai buku aset — tambah, ubah, nonaktifkan, hapus.',
                    ],
                    [
                        'name' => 'Setelan Biaya',
                        'slug' => 'finance-setelan-biaya',
                        'route' => 'finance.setelan-biaya.index',
                        'icon' => 'sliders',
                        'sort_order' => 8,
                        'description' => 'Atur nominal Tanda Jadi, Uang Seragam, & Biaya Keberangkatan — berlaku untuk semua siswa.',
                    ],
                    [
                        'name' => 'Surat Biaya Pelatihan',
                        'slug' => 'finance-surat-biaya',
                        'route' => null,
                        'icon' => 'invoice',
                        'sort_order' => 9,
                        'description' => 'Buat Surat Pemberitahuan Biaya Pendaftaran & Ketentuan Pembayaran (PDF) untuk calon siswa yang lulus psikotes — tersinkron dengan Surat Pengumuman Hasil dari HR.',
                    ],
                ],
            ],
            [
                'name' => 'KPI',
                'slug' => 'kpi-grup',
                'route' => null,
                'icon' => 'chartColumn',
                'sort_order' => 70,
                'children' => [
                    [
                        'name' => 'KPI Saya',
                        'slug' => 'kpi-saya',
                        'route' => null,
                        'icon' => 'chartColumn',
                        'sort_order' => 1,
                        'description' => 'Evaluasi KPI Anda, penilaian Atasan/Pimpinan yang perlu diisi, dan Suggestion System.',
                    ],
                    [
                        'name' => 'Resume KPI',
                        'slug' => 'kpi-resume',
                        'route' => null,
                        'icon' => 'chartColumn',
                        'sort_order' => 2,
                        'description' => 'Ringkasan performa KPI seluruh staf dengan grafik & tabel.',
                    ],
                    [
                        'name' => 'Kelola Indikator KPI',
                        'slug' => 'kpi-indikator',
                        'route' => null,
                        'icon' => 'dashboard',
                        'sort_order' => 3,
                        'description' => 'Kelola Master Jabatan dan indikator KPI per Jabatan, serta buat evaluasi baru.',
                    ],
                    [
                        'name' => 'Suggestion System',
                        'slug' => 'suggestion-system',
                        'route' => null,
                        'icon' => 'bulb',
                        'sort_order' => 4,
                        'description' => 'Tinjau usulan Suggestion System (Kaizen) dari seluruh staf.',
                    ],
                ],
            ],
            [
                'name' => 'RFA & LPJ',
                'slug' => 'rfa-grup',
                'route' => null,
                'icon' => 'invoice',
                'sort_order' => 80,
                'children' => [
                    [
                        'name' => 'RFA Saya',
                        'slug' => 'rfa-saya',
                        'route' => null,
                        'icon' => 'invoice',
                        'sort_order' => 1,
                        'description' => 'Ajukan permintaan biaya/pembelian (RFA) baru & lihat status pengajuan Anda.',
                    ],
                    [
                        'name' => 'RFA - Review Finance',
                        'slug' => 'rfa-finance',
                        'route' => null,
                        'icon' => 'fileCheck',
                        'sort_order' => 2,
                        'description' => 'Tinjau, ACC, atau tolak pengajuan RFA dari semua divisi.',
                    ],
                    [
                        'name' => 'RFA - Persetujuan Direktur',
                        'slug' => 'rfa-direktur',
                        'route' => null,
                        'icon' => 'signature',
                        'sort_order' => 3,
                        'description' => 'Keputusan akhir (setuju/tolak) RFA yang sudah di-ACC Finance.',
                    ],
                    [
                        'name' => 'Kelola Kategori RFA',
                        'slug' => 'rfa-kategori',
                        'route' => 'rfa.kategori.index',
                        'icon' => 'tag',
                        'sort_order' => 4,
                        'description' => 'Atur daftar Kategori Biaya RFA (OPEX/CAPEX) yang bisa dipilih saat mengajukan RFA.',
                    ],
                    [
                        'name' => 'LPJ Saya',
                        'slug' => 'lpj-saya',
                        'route' => null,
                        'icon' => 'receipt',
                        'sort_order' => 5,
                        'description' => 'Laporkan penggunaan dana RFA yang sudah cair, lengkap dengan bukti per item.',
                    ],
                    [
                        'name' => 'Review LPJ',
                        'slug' => 'lpj-finance',
                        'route' => null,
                        'icon' => 'search',
                        'sort_order' => 6,
                        'description' => 'Tinjau, ACC, atau tolak laporan pertanggungjawaban (LPJ) dari semua divisi.',
                    ],
                ],
            ],
            [
                'name' => 'GA',
                'slug' => 'ga-grup',
                'route' => null,
                'icon' => 'briefcase',
                'sort_order' => 65, // grup divisi di atas grup bersama (KPI, RFA & LPJ)
                'children' => [
                    [
                        'name' => 'Dashboard',
                        'slug' => 'ga',
                        'route' => 'ga.dashboard',
                        'icon' => 'dashboard',
                        'sort_order' => 1,
                    ],
                    [
                        'name' => 'Master Data',
                        'slug' => 'ga-masterdata',
                        'route' => 'ga.area.index',
                        'icon' => 'database',
                        'sort_order' => 2,
                        'description' => 'Kelola daftar Area, Aset, dan Barang Inventaris.',
                    ],
                    [
                        'name' => 'Checklist 5S',
                        'slug' => 'ga-5s',
                        'route' => 'ga.lima-s.index',
                        'icon' => 'broom',
                        'sort_order' => 3,
                        'description' => 'Catat skor 5S per area & pantau statusnya.',
                    ],
                    [
                        'name' => 'Pemantauan Aset',
                        'slug' => 'ga-aset',
                        'route' => 'ga.pemantauan.index',
                        'icon' => 'search',
                        'sort_order' => 4,
                        'description' => 'Catat kondisi aset & pantau yang perlu dicek ulang.',
                    ],
                    [
                        'name' => 'Inventaris & Pengadaan',
                        'slug' => 'ga-inventaris',
                        'route' => 'ga.inventaris.index',
                        'icon' => 'box',
                        'sort_order' => 5,
                        'description' => 'Stok barang & alur pengajuan pembelian.',
                    ],
                    [
                        'name' => 'Pemeliharaan Fasilitas',
                        'slug' => 'ga-pemeliharaan',
                        'route' => 'ga.pemeliharaan.index',
                        'icon' => 'wrench',
                        'sort_order' => 6,
                        'description' => 'Laporan kerusakan fasilitas & status perbaikan.',
                    ],
                ],
            ],
            [
                'name' => 'Penomoran',
                'slug' => 'penomoran-grup',
                'route' => null,
                'icon' => 'hash',
                'sort_order' => 100,
                'children' => [
                    [
                        'name' => 'Penomoran Dokumen',
                        'slug' => 'penomoran',
                        'route' => 'penomoran.kode.index',
                        'icon' => 'hash',
                        'sort_order' => 1,
                        'description' => 'Atur daftar Kode Dokumen yang dipakai mesin penomoran otomatis semua modul.',
                    ],
                ],
            ],
            [
                'name' => 'Laporan Bulanan',
                'slug' => 'laporan-bulanan',
                'route' => 'laporan-bulanan.index',
                'icon' => 'chartColumn',
                'sort_order' => 115, // bagian Lainnya, setelah To Do List
                'description' => 'Laporan bulanan semua divisi per periode, bisa diunduh PDF.',
            ],
            [
                'name' => 'Dashboard Eksekutif',
                'slug' => 'dashboard-eksekutif',
                'route' => 'eksekutif.dashboard',
                'icon' => 'dashboard',
                'sort_order' => 2,
                'description' => 'Pemantauan dan grafik semua divisi untuk Direktur & Manajer.',
            ],
            [
                'name' => 'To Do List',
                'slug' => 'todolist',
                'route' => null,
                'icon' => 'checklist',
                'sort_order' => 110,
                'description' => 'Tugas harian & status pengerjaan.',
            ],
            [
                'name' => 'Pantau To Do List',
                'slug' => 'todolist-monitor',
                'route' => null,
                'icon' => 'checklist',
                'sort_order' => 111,
                'description' => 'Pantau to-do list semua staf di semua divisi.',
            ],
            [
                'name' => 'Progres Semua Divisi',
                'slug' => 'progres',
                'route' => null,
                'icon' => 'chartLine',
                'sort_order' => 112,
                'description' => 'Progres data Marketing, HR, Finance, dan Administrasi.',
            ],
            [
                'name' => 'Ringkasan User',
                'slug' => 'ringkasan-user',
                'route' => null,
                'icon' => 'chartPie',
                'sort_order' => 113,
                'description' => 'Ringkasan jumlah user & aktivitas terbaru.',
            ],
            [
                'name' => 'Kelola User',
                'slug' => 'user',
                'route' => null,
                'icon' => 'users',
                'sort_order' => 114,
                'description' => 'Tambah, nonaktifkan, atau reset password akun staf.',
            ],
        ];

        $this->createMenus($menus);
    }

    /**
     * @param  array<int, array<string, mixed>>  $menus
     */
    private function createMenus(array $menus, ?int $parentId = null): void
    {
        foreach ($menus as $menu) {
            $children = $menu['children'] ?? [];
            unset($menu['children']);

            $record = Menu::updateOrCreate(
                ['slug' => $menu['slug']],
                array_merge($menu, [
                    'parent_id' => $parentId,
                    'is_active' => $menu['is_active'] ?? true,
                ]),
            );

            if ($children !== []) {
                $this->createMenus($children, $record->id);
            }
        }
    }
}
