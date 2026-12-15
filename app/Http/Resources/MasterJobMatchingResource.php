<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\MasterJobMatching;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MasterJobMatching
 */
class MasterJobMatchingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'kategori' => $this->kategori,
            'nilai' => $this->nilai,
            'dipakai' => $this->dipakai ?? 0,
        ];
    }
}
