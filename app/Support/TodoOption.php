<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Status dan aturan To Do Harian.
 *
 * Disalin dari Todoharian.gs. To Do List dipakai semua divisi, jadi modul ini
 * tidak berada di bawah divisi mana pun.
 */
final class TodoOption
{
    public const BELUM_MULAI = 'Belum Mulai';

    public const ON_PROGRESS = 'On Progress';

    public const HOLD = 'Hold';

    public const FINISH = 'Finish';

    /** @return array<int, string> */
    public static function status(): array
    {
        return [self::BELUM_MULAI, self::ON_PROGRESS, self::HOLD, self::FINISH];
    }

    /**
     * Warna badge per status, dipakai di halaman To Do dan Monitor.
     *
     * @return array<string, string>
     */
    public static function warna(): array
    {
        return [
            self::BELUM_MULAI => 'slate',
            self::ON_PROGRESS => 'sky',
            self::HOLD => 'amber',
            self::FINISH => 'green',
        ];
    }
}