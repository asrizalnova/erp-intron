# Standarisasi ID Numerik ERP INTRON

## Perubahan kode

- Seluruh 50 model yang sebelumnya memakai `HasUuids` sekarang memakai perilaku Eloquent default: `BIGINT` auto-increment.
- Seluruh migration yang sebelumnya mendefinisikan primary key UUID (`$t->uuid('id')->primary()`) diubah menjadi `$t->id()`.
- Kolom relasi UUID yang teridentifikasi diubah menjadi `unsignedBigInteger`.
- `ActivityLogger` tetap mengambil `$subject->getKey()`; setelah model memakai ID numerik, nilai `subject_id` yang disimpan adalah angka.

## Konversi database yang sudah berisi data

File `database/manual/convert_uuid_to_numeric_ids.sql` disiapkan untuk database `erp_intron` yang tabelnya SUDAH memakai nama divisi seperti `marketing_leads`, `system_users`, `system_activity_logs`, dan `akademik_siswa`.

Script memetakan UUID lama ke ID angka baru, mengubah 50 primary key dan 41 kolom relasi, lalu memasang kembali 48 foreign key yang tercantum dalam dump database yang diberikan. Script memakai `ROW_NUMBER()` sehingga membutuhkan MySQL 8.0+ (database sumber menyebut MySQL 8.0.30).

### Langkah wajib

1. Hentikan Laravel (`php artisan serve`) dan proses worker/queue yang sedang berjalan.
2. Export/backup penuh database `erp_intron` melalui phpMyAdmin sebelum menjalankan apa pun.
3. Pastikan tabel sudah memakai nama hasil rename divisi. Jangan jalankan script ini pada database yang masih memakai nama tabel lama seperti `leads`, `users`, atau `activity_logs`.
4. Jalankan seluruh file SQL tersebut sekaligus pada database `erp_intron` dalam satu sesi/koneksi, misalnya melalui tab SQL phpMyAdmin.
5. Jika ada error nama tabel/foreign key tidak ditemukan atau pesan `UUID orphan found`, hentikan proses. Jangan lanjut menjalankan bagian berikutnya secara manual; struktur database aktual perlu dicocokkan dulu dengan dump.
6. Setelah SQL selesai tanpa error, gunakan source code dari ZIP ini.
7. Jalankan `php artisan optimize:clear` dan `composer dump-autoload`.
8. Jalankan aplikasi dan uji tambah/edit/hapus data di modul-modul terkait.

**Jangan jalankan `php artisan migrate:fresh`, jangan drop database, dan jangan import ulang dump SQL lama.** Migration file di source ini sudah disesuaikan untuk instalasi baru; pada database yang migration-nya sudah tercatat, Laravel tidak otomatis mengulang migration lama yang telah diedit.

## Kolom yang sengaja tetap string

- `file_id` dan `bukti_file_id`: token/ID file; dump tidak menyediakan tabel target yang dapat dipastikan untuk pemetaan.
- `referensi_id`: referensi polimorfik pada log penomoran; target tabel bergantung pada modul sehingga tidak aman ditebak.
- Field teks seperti `lead_ids` dan `pembayaran_ids`: dapat berisi daftar ID yang diserialisasi. Script tidak mengubah isi teks tersebut secara otomatis.

Ketiga jenis kolom di atas bukan primary key tabel. Jika aplikasi menggunakan isinya sebagai referensi ke record yang UUID-nya berubah, nilai historisnya perlu dipetakan berdasarkan format dan konteks modul terlebih dahulu.

## Batas verifikasi

Source PHP dan migration diperiksa dengan `php -l`. Script SQL dibuat berdasarkan `erp_intron.sql` dan daftar rename tabel yang diberikan. Script belum dijalankan terhadap server MySQL milik pengguna; karena itu backup dan pemeriksaan kecocokan skema aktual wajib dilakukan sebelum eksekusi.
