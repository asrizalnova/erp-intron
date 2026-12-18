<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    protected $table = 'system_users';

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'username',
        'email',
        'employee_number',
        'password',
        'phone',
        'position',
        'staff_code',
        'atasan_id',
        'jabatan_id',
        'role_id',
        'division_id',
        'is_active',
        'tanpa_kpi',
        'joined_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'tanpa_kpi' => 'boolean',
            'joined_at' => 'date',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi
    |--------------------------------------------------------------------------
    */

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function atasan(): BelongsTo
    {
        return $this->belongsTo(self::class, 'atasan_id');
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Helper
    |--------------------------------------------------------------------------
    */

    public function isSuperAdmin(): bool
    {
        return (bool) $this->role?->is_superadmin;
    }

    /**
     * Boleh mengisi tahap Evaluasi Pimpinan KPI?
     *
     * Superadmin, atau role yang diberi aksi "approve" pada menu KPI Saya atau Resume KPI
     * (mis. Direktur). Diatur lewat halaman Hak Akses Role.
     */
    public function bolehNilaiPimpinanKpi(): bool
    {
        return $this->isSuperAdmin()
            || app(\App\Services\PermissionService::class)->allows($this, 'kpi-saya', 'approve')
            || app(\App\Services\PermissionService::class)->allows($this, 'kpi-resume', 'approve');
    }

    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => Str::upper(Str::substr($part, 0, 1)))
            ->implode('');
    }

    /*
    |--------------------------------------------------------------------------
    | Scope
    |--------------------------------------------------------------------------
    */

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $like = '%'.$term.'%';

            $q->where('name', 'like', $like)
            ->orWhere('username', 'like', $like)
            ->orWhere('email', 'like', $like)
            ->orWhere('employee_number', 'like', $like)
            ->orWhere('position', 'like', $like);
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
