<?php

namespace App\Http\Resources;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ActivityLog
 */
class ActivityLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_name' => $this->user_name ?? 'Sistem',
            'event' => $this->event,
            'module' => $this->module,
            'description' => $this->description,
            'ip_address' => $this->ip_address,
            'created_at' => $this->created_at?->format('d/m/Y H:i:s'),
            'properties' => $this->properties,
        ];
    }
}
