<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'initials' => $this->initials(),
            'email' => $this->email,
            'employee_number' => $this->employee_number,
            'phone' => $this->phone,
            'position' => $this->position,
            'jabatan_id' => $this->jabatan_id,
            'jabatan_nama' => $this->whenLoaded('jabatan', fn () => $this->jabatan?->nama),
            'atasan_id' => $this->atasan_id,
            'atasan_nama' => $this->whenLoaded('atasan', fn () => $this->atasan?->name),
            'is_active' => $this->is_active,
            'tanpa_kpi' => (bool) $this->tanpa_kpi,
            'joined_at' => $this->joined_at?->format('Y-m-d'),
            'last_login_at' => $this->last_login_at?->format('d/m/Y H:i'),
            'role_id' => $this->role_id,
            'division_id' => $this->division_id,
            'role' => $this->whenLoaded('role', fn () => [
                'id' => $this->role->id,
                'name' => $this->role->name,
                'slug' => $this->role->slug,
                'is_superadmin' => $this->role->is_superadmin,
            ]),
            'division' => $this->whenLoaded('division', fn () => [
                'id' => $this->division->id,
                'name' => $this->division->name,
                'code' => $this->division->code,
            ]),
        ];
    }
}