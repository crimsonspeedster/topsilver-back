<?php
namespace App\Traits;

use App\Enums\EntityStatus;
use App\Nova\Flexible\Presets\PagePreset;
use App\Nova\Product;
use App\Nova\Seo;
use App\Nova\SeoBlock;
use App\Nova\Slug;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\BelongsToMany;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Image;
use Laravel\Nova\Fields\Markdown;
use Laravel\Nova\Fields\MorphOne;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Whitecube\NovaFlexibleContent\Flexible;

trait HasTaxonomyCollectionFields
{
    public function commonFields(string $resourceClass): array
    {
        return [
            ID::make()->sortable(),

            Text::make('Title')
                ->rules('required'),

            Text::make('Overhead'),

            Text::make('External ID', 'external_id')
                ->readonly(),

            Markdown::make('Description'),

            Flexible::make('Content')
                ->preset(PagePreset::class),

            Select::make('Status')
                ->options(EntityStatus::options())
                ->displayUsingLabels()
                ->sortable()
                ->rules('required'),

            Image::make('Image')
                ->store($this->imageStoreCallback('media'))
                ->preview(fn ($value, $disk, $model) => $model->getFirstMediaUrl('media'))
                ->thumbnail(fn ($value, $disk, $model) => $model->getFirstMediaUrl('media'))
                ->disableDownload(),

            Image::make('Banner')
                ->store($this->imageStoreCallback('banner'))
                ->preview(fn ($value, $disk, $model) => $model->getFirstMediaUrl('banner'))
                ->thumbnail(fn ($value, $disk, $model) => $model->getFirstMediaUrl('banner'))
                ->disableDownload(),

            BelongsTo::make('Parent', 'parent', $resourceClass)
                ->nullable()
                ->searchable(),

            HasMany::make('Children', 'children', $resourceClass),

            BelongsToMany::make('Products', 'products', Product::class),

            MorphOne::make('Slug', 'sluggable', Slug::class),

            MorphOne::make('Seo', 'seo', Seo::class),

            MorphOne::make('SeoBlock', 'seoBlock', SeoBlock::class)
                ->onlyOnDetail(),
        ];
    }

    protected function imageStoreCallback(string $collection_name): callable
    {
        return function ($request, $model, $attribute) use ($collection_name) {
            if ($request->hasFile($attribute)) {
                $model->addMediaFromRequest($attribute)->toMediaCollection($collection_name);
            }

            return [];
        };
    }
}
