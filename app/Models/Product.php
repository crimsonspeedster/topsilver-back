<?php

namespace App\Models;

use App\Enums\EntityStatus;
use App\Enums\ProductRelationTypes;
use App\Enums\ProductTypes;
use App\Enums\StockStatus;
use App\Interfaces\HasMeta;
use App\Traits\HasPublishedAt;
use App\Traits\HasSeo;
use App\Traits\HasSeoBlock;
use App\Traits\HasSlug;
use App\Transformers\ProductAttributeTransformer;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Spatie\Image\Enums\AlignPosition;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Enums\Unit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Product extends Model implements HasMedia, HasMeta
{
    use HasFactory, HasSlug, HasSeo, HasSeoBlock, HasPublishedAt, InteractsWithMedia;

    protected $casts = [
        'stock_status' => StockStatus::class,
        'status' => EntityStatus::class,
        'published_at' => 'datetime',
        'manage_stock' => 'boolean',
        'price' => 'decimal:2',
        'price_on_sale' => 'decimal:2',
        'rating_avg' => 'decimal:2',
        'rating_count' => 'integer',
        'selling_count' => 'integer',
        'rating_distribution' => 'array',
        'type' => ProductTypes::class,
    ];

    protected $fillable = [
        'group_key',
        'sku',
        'status',
        'title',
        'type',
        'description',
        'short_description',
        'price',
        'price_on_sale',
        'manage_stock',
        'stock',
        'stock_status',
        'published_at',
        'rating_avg',
        'rating_count',
        'selling_count',
        'rating_distribution',
        'external_id',
    ];

    public function registerMediaCollections(): void
    {
        $this
            ->addMediaCollection('media')
            ->singleFile();

        $this
            ->addMediaCollection('gallery');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $watermark = settings('watermark_image');

        if (!$watermark)
            return;

        $path = Storage::disk('public')->path($watermark);

        $this
            ->addMediaConversion('web')
            ->watermark(
                $path,
                AlignPosition::Center,
                width: 43,
                widthUnit: Unit::Percent,
                height: 43,
                heightUnit: Unit::Percent,
                fit: Fit::Contain,
                alpha: 35,
            );
    }

    public function shouldShowWatermark(): bool
    {
        return (bool) settings('show_watermark', false)
            && (bool) settings('watermark_image');
    }

    public function variants (): HasMany
    {
        return $this->hasMany(
            ProductVariant::class,
        );
    }

    public function categories (): BelongsToMany
    {
        return $this->belongsToMany(
            Category::class,
            'product_category',
            'product_id',
            'category_id',
        );
    }

    public function promotions (): BelongsToMany
    {
        return $this->belongsToMany(
            Promotion::class,
            'product_promotion',
            'product_id',
            'promotion_id',
        );
    }

    public function shops(): BelongsToMany
    {
        return $this->belongsToMany(
            Shop::class,
            'shop_product',
        );
    }

    public function videos(): HasMany
    {
        return $this->hasMany(
            Video::class
        );
    }

    public function bundles (): BelongsToMany
    {
        return $this->belongsToMany(
            Bundle::class,
            'bundle_items',
            'product_id',
            'bundle_id',
        );
    }

    public function subscribers(): HasMany
    {
        return $this->hasMany(
            ProductSubscriber::class,
        );
    }

    public function collections (): BelongsToMany
    {
        return $this->belongsToMany(
            Collection::class,
            'product_collection',
            'product_id',
            'collection_id',
        );
    }

    public function labels (): BelongsToMany
    {
        return $this->belongsToMany(
            Label::class,
            'label_products',
            'product_id',
            'label_id',
        );
    }

    public function relations (): HasMany
    {
        return $this->hasMany(
            ProductRelation::class,
        );
    }

    public function reviews (): HasMany
    {
        return $this->hasMany(
            ProductReview::class,
        );
    }

    public function filterIndex(): HasMany
    {
        return $this->hasMany(
            ProductFilterIndex::class,
            'product_id',
        );
    }

    public function crossSells(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'product_relations',
            'product_id',
            'related_product_id',
        )
            ->wherePivot('type', ProductRelationTypes::CROSS_SELL)
            ->withPivot('sort_order');
    }

    public function crossSellsLimited(): BelongsToMany
    {
        return $this->crossSells()
            ->orderBy('product_relations.sort_order')
            ->limit(8);
    }

    public function attributeTerms (): BelongsToMany
    {
        return $this->belongsToMany(
            AttributeTerm::class,
            'product_attribute_terms',
            'product_id',
            'attribute_term_id',
        )
            ->withPivot('is_variation');
    }

    public function groupProducts (): HasMany
    {
        return $this->hasMany(
            self::class,
            'group_key',
            'group_key'
        );
    }

    public function decrementStock(int $qty): void
    {
        $this->decrement('stock', $qty);
        $this->refresh();

        if ($this->stock <= 0 && $this->stock_status !== StockStatus::OutOfStock) {
            $this->update(['stock_status' => StockStatus::OutOfStock]);
        }
    }

    public function getVariantAttributesAttribute(): \Illuminate\Support\Collection
    {
        $terms = $this->attributeTerms;

        return ProductAttributeTransformer::make(
            $terms->filter(fn ($term) => $term->pivot->is_variation)
        );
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

    public function getSeoTitle(): string
    {
        return $this->title;
    }

    public function getSeoDescription(): ?string
    {
        return $this->short_description ?? $this->description;
    }

    public function getDiscountPercent(): ?int
    {
        if (!$this->price_on_sale) {
            return null;
        }

        return round((1 - $this->price_on_sale / $this->price) * 100);
    }
}
