<?php

namespace App\Models;

use App\Support\PermissionAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuPermission extends Model
{
    protected $table = 'system_menu_permissions';

    protected $fillable = [
        'role_id',
        'menu_id',
        'can_view',
        'can_create',
        'can_update',
        'can_delete',
        'can_export',
        'can_approve',
    ];

    protected function casts(): array
    {
        return [
            'can_view' => 'boolean',
            'can_create' => 'boolean',
            'can_update' => 'boolean',
            'can_delete' => 'boolean',
            'can_export' => 'boolean',
            'can_approve' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    /**
     * Bentuk baris ini menjadi array aksi => boolean.
     *
     * @return array<string, bool>
     */
    public function toMatrix(): array
    {
        $matrix = [];

        foreach (PermissionAction::all() as $action) {
            $matrix[$action] = (bool) $this->{PermissionAction::column($action)};
        }

        return $matrix;
    }

    /**
     * Apakah semua aksi mati? Baris seperti ini bisa dihapus.
     */
    public function isEmpty(): bool
    {
        foreach (PermissionAction::columns() as $column) {
            if ($this->{$column}) {
                return false;
            }
        }

        return true;
    }
}
