<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class Menu extends Model
{
    protected $table = 'system_menus';

    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'route',
        'icon',
        'sort_order',
        'is_active',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Menu $menu): void {
            if (blank($menu->slug)) {
                $menu->slug = Str::slug($menu->name);
            }
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(MenuPermission::class);
    }

    /**
     * Menu grup hanya pembungkus, tidak punya halaman sendiri.
     */
    public function isGroup(): bool
    {
        return blank($this->route);
    }

    /**
     * URL menu. Null kalau grup atau route belum terdaftar.
     */
    public function url(): ?string
    {
        if (blank($this->route) || ! Route::has($this->route)) {
            return null;
        }

        return route($this->route);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
