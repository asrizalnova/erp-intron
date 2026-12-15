# Migrasi nama tabel ERP INTRON

Pemetaan 65 tabel tersedia pada `mapping_tabel_database_intron.csv`. Untuk database yang sudah berjalan, backup database terlebih dahulu lalu jalankan `rename_tables_intron.sql` pada database `erp_intron`. Setelah itu ganti source code dengan ZIP hasil patch ini.

Jangan jalankan `migrate:fresh` atau import full dump ke database produksi. Setelah deploy kode, jalankan `php artisan optimize:clear`, lalu uji login, dashboard, dan CRUD tiap modul.

Tersedia `rollback_rename_tables_intron.sql` jika perlu mengembalikan nama tabel. SQL DDL tidak dibungkus transaksi; backup wajib dilakukan sebelum menjalankan.

Tabel framework `migrations`, `sessions`, dan `password_reset_tokens` juga memakai prefix `system_`; konfigurasi Laravel disesuaikan. Session driver default tetap `file`; jika `.env` memakai `SESSION_DRIVER=database`, tabel yang dipakai adalah `system_sessions`.
