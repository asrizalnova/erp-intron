<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Roster sensei
 * Asal data: sheet `Sensei_Akademik` di Apps Script.
 */
class Sensei extends Model
{

    protected $table = 'akademik_sensei';

    protected $fillable = [
        'id',
        'nama_sensei',
        'level',
        'login',
        'status',
        'catatan',
        'pic',
    ];
}
