<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Role extends Model
{
    protected $table = 'system_roles';

    use SoftDeletes;

    protected $fillable = [
        'division_id',
        'name',
        'slug',
        'description',
        'is_superadmin',
        'is_locked',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'division_id' => 'integer',
            'is_superadmin' => 'boolean',
            'is_locked' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Role $role): void {
            if (blank($role->slug)) {
                $role->slug = Str::slug($role->name);
            }
        });
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function menuPermissions(): HasMany
    {
        return $this->hasMany(MenuPermission::class);
    }

    public function menus(): BelongsToMany
    {
        return $this->belongsToMany(Menu::class, 'system_menu_permissions')
            ->withPivot([
                'can_view',
                'can_create',
                'can_update',
                'can_delete',
                'can_export',
                'can_approve',
            ])
            ->withTimestamps();
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $like = '%' . $term . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('name', 'like', $like)
                ->orWhere('slug', 'like', $like);
        });
    }

    public function scopeAssignable(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
