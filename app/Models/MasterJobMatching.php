<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Master data Job Matching, 1 baris = 1 pilihan per kategori
 * Asal data: sheet `MasterJobMatching` di Apps Script.
 */
class MasterJobMatching extends Model
{
    protected $table = 'jobmatching_master_job_matching';

    protected $fillable = [
        'kategori',
        'nilai',
    ];
}
