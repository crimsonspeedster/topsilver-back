<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UkrPoshtaRegion extends Model
{
    protected $fillable = ['ref', 'name_ua', 'name_en', 'koatuu', 'katottg', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function cities(): HasMany
    {
        return $this->hasMany(UkrPoshtaCity::class, 'region_ref', 'ref');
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
