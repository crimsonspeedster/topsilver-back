<?php
namespace App\Models;

use App\Enums\EntityStatus;
use App\Interfaces\HasMeta;
use App\Traits\HasSeo;
use App\Traits\HasSeoBlock;
use App\Traits\HasSlug;
use App\Traits\HasTaxonomyHierarchy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Interfaces\ContentEntityInterface;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

abstract class TaxonomyEntity extends Model implements ContentEntityInterface, HasMedia, HasMeta
{
    use HasFactory,
        HasSeo,
        HasSeoBlock,
        HasSlug,
        HasTaxonomyHierarchy,
        InteractsWithMedia;

    protected function casts(): array
    {
        return [
            'status' => EntityStatus::class,
            'published_at' => 'datetime',
            'content' => 'array',
        ];
    }

    protected function baseFillable(): array
    {
        return [
            'overhead',
            'external_id',
            'parent_external_id',
            'status',
            'title',
            'published_at',
            'parent_id',
            'content',
            'description',
        ];
    }

    public function getSeoTitle(): string
    {
        return $this->title;
    }

    public function getSeoDescription(): ?string
    {
        return $this->description;
    }

    public function getFillable(): array
    {
        return array_merge(
            $this->baseFillable(),
            $this->extraFillable()
        );
    }

    protected function extraFillable(): array
    {
        return [];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(static::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(static::class, 'parent_id');
    }

    public function ancestors(): Collection
    {
        $ancestors = collect();
        $current = $this->parent;

        while ($current) {
            $ancestors->push($current);
            $current = $current->parent;
        }

        return $ancestors->reverse()->values();
    }

    public function registerMediaCollections(): void
    {
        $this
            ->addMediaCollection('media')
            ->singleFile();

        $this
            ->addMediaCollection('banner')
            ->singleFile();
    }

    #[Scope]
    protected function scopeParents (Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    #[Scope]
    protected function scopePublished (Builder $query): Builder
    {
        return $query->where(
            'status',
            '=',
            EntityStatus::Published
        );
    }
}
