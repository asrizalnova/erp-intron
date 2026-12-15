<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Log aktivitas hasil migrasi dari Apps Script
 * Asal data: sheet `Activity_Log` di Apps Script.
 */
class ActivityLogsLegacy extends Model
{
    protected $table = 'system_activity_logs_legacy';

    protected $fillable = [
        'username',
        'divisi',
        'aksi',
        'detail',
    ];
}
