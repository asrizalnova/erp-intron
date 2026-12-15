<?php

namespace App\Http\Resources;

use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Role
 */
class RoleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'is_superadmin' => $this->is_superadmin,
            'is_locked' => $this->is_locked,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
            'users_count' => $this->whenCounted('users'),
            'menus_count' => $this->whenCounted('menuPermissions'),
        ];
    }
}
