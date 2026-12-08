<?php

namespace App\Http\Resources;

use App\Models\UkrPoshtaCity;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin UkrPoshtaCity
 */
class UkrPoshtaCityResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'ref' => $this->ref,
            'region_ref' => $this->region_ref,
            'name' => $this->name_ua,
            'name_en' => $this->name_en,
            'type' => $this->type_ua,
            'short_type' => $this->short_type_ua,
            'koatuu' => $this->koatuu,
            'katottg' => $this->katottg,
        ];
    }
}
