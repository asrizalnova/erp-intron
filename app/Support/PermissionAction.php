<?php

namespace App\Support;

/**
 * Daftar aksi hak akses yang tersedia untuk setiap menu.
 *
 * Menambah aksi baru: tambahkan konstanta + label di sini, lalu buat
 * migration untuk menambah kolom `can_{aksi}` pada tabel menu_permissions.
 */
final class PermissionAction
{
    public const VIEW = 'view';

    public const CREATE = 'create';

    public const UPDATE = 'update';

    public const DELETE = 'delete';

    public const EXPORT = 'export';

    public const APPROVE = 'approve';

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return [
            self::VIEW,
            self::CREATE,
            self::UPDATE,
            self::DELETE,
            self::EXPORT,
            self::APPROVE,
        ];
    }

    /**
     * Label bahasa Indonesia untuk ditampilkan di UI.
     *
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::VIEW => 'Lihat',
            self::CREATE => 'Tambah',
            self::UPDATE => 'Ubah',
            self::DELETE => 'Hapus',
            self::EXPORT => 'Export',
            self::APPROVE => 'Approve',
        ];
    }

    /**
     * Nama kolom pada tabel menu_permissions.
     */
    public static function column(string $action): string
    {
        return 'can_'.$action;
    }

    /**
     * @return array<int, string>
     */
    public static function columns(): array
    {
        return array_map(static fn (string $action): string => self::column($action), self::all());
    }

    public static function isValid(string $action): bool
    {
        return in_array($action, self::all(), true);
    }

    /**
     * Semua aksi dalam kondisi mati, dipakai sebagai nilai awal matriks.
     *
     * @return array<string, bool>
     */
    public static function emptyMatrix(): array
    {
        return array_fill_keys(self::all(), false);
    }
}
