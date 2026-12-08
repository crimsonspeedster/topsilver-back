<?php

namespace App\Http\Resources;

use App\Models\UkrPoshtaRegion;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin UkrPoshtaRegion
 */
class UkrPoshtaRegionResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'ref' => $this->ref,
            'name' => $this->name_ua,
            'name_en' => $this->name_en,
            'koatuu' => $this->koatuu,
            'katottg' => $this->katottg,
        ];
    }
}
