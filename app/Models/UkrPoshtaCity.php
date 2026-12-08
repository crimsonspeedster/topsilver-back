<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UkrPoshtaCity extends Model
{
    protected $fillable = [
        'ref', 'region_ref', 'district_ref', 'name_ua', 'name_en',
        'type_ua', 'short_type_ua', 'koatuu', 'katottg', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function region(): BelongsTo
    {
        return $this->belongsTo(UkrPoshtaRegion::class, 'region_ref', 'ref');
    }

    public function offices(): HasMany
    {
        return $this->hasMany(UkrPoshtaOffice::class, 'city_ref', 'ref');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where('name_ua', 'like', "%{$search}%");
    }
}
