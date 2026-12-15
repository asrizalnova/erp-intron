# ERP Intron

Sistem ERP internal PT Intron Global Indonesia / LPK Intron Global Academy.
Dibangun dengan Laravel 12 + Inertia 2 + Svelte 5 + Tailwind CSS 4 + MySQL.

Tahap ini berisi fondasi sistem: autentikasi, manajemen pengguna, role, divisi,
menu, dan pengaturan hak akses per menu per aksi. Modul operasional berikutnya
(HRD, finance, akademik, marketing) tinggal ditumpuk di atas fondasi ini.

---

## 1. Kebutuhan Sistem

| Komponen | Versi minimum |
| --- | --- |
| PHP | 8.2 (disarankan 8.3) |
| Composer | 2.x |
| Node.js | 20.x |
| MySQL | 8.0 (atau MariaDB 10.6+) |

Ekstensi PHP: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`.

---

## 2. Instalasi

```bash
# 1. Masuk ke folder project
cd erp-intron

# 2. Install dependency backend
composer install

# 3. Install dependency frontend
npm install

# 4. Siapkan file konfigurasi
cp .env.example .env
php artisan key:generate

# 5. Buat database di MySQL
#    CREATE DATABASE erp_intron CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
#    lalu sesuaikan DB_DATABASE, DB_USERNAME, DB_PASSWORD di file .env

# 6. Jalankan migration + seeder
php artisan migrate --seed

# 7. Jalankan aplikasi (dua terminal terpisah)
php artisan serve       # terminal 1 -> http://localhost:8000
npm run dev             # terminal 2 -> Vite dev server
```

Untuk produksi: `npm run build`, lalu arahkan document root web server ke folder `public/`.

### Akun Awal

Dibuat oleh seeder, bisa diubah lewat `.env` sebelum `migrate --seed`:

```
Email    : superadmin@intronglobal.co.id
Password : Superadmin123!
```

Ganti password ini setelah login pertama melalui menu Profil Saya.

---

## 3. Isi Sistem

### Role Bawaan

| Role | Hak akses awal |
| --- | --- |
| Super Admin | Akses penuh ke semua menu, termasuk menu yang dibuat nanti |
| Direktur | Lihat semua master data dan log aktivitas |
| Manajer | Lihat + tambah + ubah pengguna, lihat divisi |
| HRD | CRUD pengguna, CRUD divisi |
| Finance | Dashboard |
| Marketing | Dashboard |
| Admin | Dashboard, lihat pengguna |
| Japanese Teacher | Dashboard |

Hak akses di atas hanya titik awal. Semuanya bisa diubah dari menu
**Master Data > Role & Hak Akses**, dan role baru bisa dibuat kapan saja.

### Divisi Bawaan

Direksi (DIR), Manajemen (MGT), HRD, Marketing (MKT), Finance (FIN), Admin (ADM), Akademik (AKD).

### Menu Bawaan

```
Dashboard                       dashboard
Master Data (grup)              master-data
├── Pengguna                    master-users
├── Role & Hak Akses            master-roles
├── Divisi                      master-divisions
├── Menu Aplikasi               master-menus
└── Log Aktivitas               master-activity-logs
```

---

## 4. Cara Kerja Hak Akses

Hak akses disusun per **menu** dan per **aksi**. Enam aksi tersedia:
`view`, `create`, `update`, `delete`, `export`, `approve`.

Alurnya:

1. Tabel `menus` menyimpan daftar menu, masing-masing punya `slug` sebagai identitas hak akses.
2. Tabel `menu_permissions` menyimpan centangan per role per menu (`can_view`, `can_create`, dst).
3. Route dilindungi middleware `permission:{slug-menu},{aksi}`:

   ```php
   Route::get('/', 'index')->middleware('permission:master-users,view');
   Route::post('/', 'store')->middleware('permission:master-users,create');
   ```

4. `App\Services\PermissionService` membaca matriks hak akses role (dengan cache),
   dan role dengan flag `is_superadmin` selalu lolos pengecekan.
5. `App\Services\MenuService` menyusun sidebar hanya dari menu yang boleh dilihat user.
6. Di frontend, helper `can()` dipakai untuk menyembunyikan tombol:

   ```svelte
   <script>
       import { page } from '@inertiajs/svelte';
       import { can } from '../lib/permissions.js';
   </script>

   {#if can($page, 'master-users', 'create')}
       <AppButton icon="plus">Tambah Pengguna</AppButton>
   {/if}
   ```

   Ini hanya kosmetik. Penjaga sebenarnya tetap middleware di `routes/web.php`.

Cache hak akses otomatis dibersihkan setiap kali role, menu, atau matriks hak akses diubah.

---

## 5. Menambah Modul Baru

Contoh menambah modul "Data Siswa":

1. **Migration + Model**

   ```bash
   php artisan make:model Student -m
   php artisan migrate
   ```

2. **Controller + Form Request**

   ```bash
   php artisan make:controller Akademik/StudentController
   php artisan make:request Akademik/StudentRequest
   ```

3. **Route** di `routes/web.php`, di dalam grup `auth` + `active`:

   ```php
   Route::prefix('akademik/siswa')->name('akademik.students.')
       ->controller(StudentController::class)->group(function () {
           Route::get('/', 'index')->middleware('permission:akademik-students,view')->name('index');
           Route::post('/', 'store')->middleware('permission:akademik-students,create')->name('store');
           Route::put('{student}', 'update')->middleware('permission:akademik-students,update')->name('update');
           Route::delete('{student}', 'destroy')->middleware('permission:akademik-students,delete')->name('destroy');
       });
   ```

4. **Halaman Svelte** di `resources/js/Pages/Akademik/Students/Index.svelte`
   (contoh terdekat: `Pages/Master/Divisions/Index.svelte`, plus modal formnya di
   `Components/Forms/DivisionFormModal.svelte`).

5. **Daftarkan menu** lewat UI: Master Data > Menu Aplikasi > Tambah Menu.
   Isi slug `akademik-students` dan pilih route `akademik.students.index`.

6. **Atur hak akses** di Master Data > Role & Hak Akses untuk setiap role yang berhak.

Tidak perlu menyentuh kode hak akses sama sekali, cukup slug menu yang konsisten
antara middleware dan data menu.

---

## 6. Struktur Folder Penting

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Auth/AuthenticatedSessionController.php   login & logout
│   │   ├── DashboardController.php
│   │   ├── ProfileController.php
│   │   └── Master/                                   CRUD master data
│   ├── Middleware/
│   │   ├── CheckMenuPermission.php                   middleware permission:
│   │   ├── EnsureUserIsActive.php                    blokir akun non-aktif
│   │   └── HandleInertiaRequests.php                 props global Inertia
│   ├── Requests/                                     validasi form
│   └── Resources/                                    bentuk data untuk frontend
├── Models/                                           User, Role, Division, Menu, MenuPermission, ActivityLog
├── Services/
│   ├── PermissionService.php                         inti pengecekan hak akses
│   ├── MenuService.php                               penyusun sidebar
│   └── ActivityLogger.php                            pencatat log aktivitas
└── Support/PermissionAction.php                      daftar aksi hak akses

resources/js/
├── app.js                                            titik masuk Inertia + Svelte
├── Components/
│   ├── Forms/                                        modal tambah/ubah
│   ├── Partials/                                     sidebar & topbar
│   └── UI/                                           komponen dasar yang dipakai ulang
├── lib/
│   ├── permissions.js                                helper can() untuk tampilan
│   └── filters.svelte.js                             filter tabel dengan debounce
├── Layouts/AppLayout.svelte                          sidebar + topbar + area konten
└── Pages/                                            satu folder per modul
```

Catatan Svelte: komponen ditulis memakai runes Svelte 5 (`$props`, `$state`,
`$derived`, `$effect`). Satu pengecualian adalah `Layouts/AppLayout.svelte` yang
memakai mode klasik dengan `<slot />`, karena itulah cara adapter Inertia
menyuntikkan halaman ke dalam layout. Komunikasi dari anak ke induk memakai
callback prop (`onclose`, `onconfirm`, `oninput`), bukan `createEventDispatcher`.

---

## 7. Catatan Teknis

- **Satu user = satu role.** Kalau nanti butuh multi-role, tambahkan tabel pivot
  `role_user` dan sesuaikan `PermissionService::matrixFor()`.
- **Soft delete** aktif pada `users`, `roles`, dan `divisions`, jadi data terhapus
  masih bisa dipulihkan langsung dari database.
- **Log aktivitas** mencatat login, logout, dan semua perubahan master data,
  termasuk nama pelaku agar tetap terbaca walau akunnya dihapus.
- **Pengaman bawaan**: akun sendiri tidak bisa dihapus atau dinonaktifkan,
  superadmin terakhir tidak bisa dinonaktifkan, role sistem tidak bisa dihapus,
  divisi dan role yang masih dipakai tidak bisa dihapus, dan hanya superadmin
  yang bisa mengelola akun superadmin lain.
- **Menambah aksi hak akses baru** (misal `print`): tambahkan konstanta di
  `App\Support\PermissionAction`, lalu buat migration untuk kolom `can_print`
  pada tabel `menu_permissions`.
- **Session dan cache**: session memakai database (tabelnya sudah dibuat migration),
  cache memakai file. Bisa diganti ke Redis lewat `.env` tanpa ubah kode.
- **Form dan validasi**: pengiriman form memakai `router.post/put` dari Inertia,
  pesan error ditangkap lewat callback `onError` lalu ditampilkan per field.
  Notifikasi sukses atau gagal dikirim dari Laravel lewat session flash dan
  muncul sebagai toast di kanan atas.

---

## 8. Perintah Harian

```bash
php artisan migrate:fresh --seed    # reset ulang database beserta data awal
php artisan optimize:clear          # bersihkan semua cache
php artisan cache:clear             # bersihkan cache hak akses
./vendor/bin/pint                   # rapikan format kode PHP
npm run build                       # build asset untuk produksi
```
