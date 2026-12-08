<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UkrPoshtaOffice extends Model
{
    protected $fillable = [
        'ref', 'region_ref', 'city_ref', 'postcode', 'techindex', 'name',
        'full_name', 'type', 'address', 'phone', 'longitude', 'latitude',
        'lock_code', 'payload', 'is_active', 'last_synced_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'is_active' => 'boolean',
        'last_synced_at' => 'datetime',
        'longitude' => 'float',
        'latitude' => 'float',
    ];

    public function city(): BelongsTo
    {
        return $this->belongsTo(UkrPoshtaCity::class, 'city_ref', 'ref');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where(function (Builder $query) use ($search) {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('address', 'like', "%{$search}%")
                ->orWhere('postcode', 'like', "%{$search}%");
        });
    }
}
