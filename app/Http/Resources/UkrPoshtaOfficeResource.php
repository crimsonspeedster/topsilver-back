<?php

namespace App\Http\Resources;

use App\Models\UkrPoshtaOffice;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin UkrPoshtaOffice
 */
class UkrPoshtaOfficeResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'ref' => $this->ref,
            'city_ref' => $this->city_ref,
            'postcode' => $this->postcode,
            'techindex' => $this->techindex,
            'name' => $this->name,
            'full_name' => $this->full_name,
            'type' => $this->type,
            'address' => $this->address,
            'phone' => $this->phone,
            'longitude' => $this->longitude,
            'latitude' => $this->latitude,
        ];
    }
}
