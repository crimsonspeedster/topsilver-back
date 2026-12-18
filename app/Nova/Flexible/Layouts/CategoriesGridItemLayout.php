<?php
namespace App\Nova\Flexible\Layouts;

use App\Nova\Category;
use Laravel\Nova\Fields\Image;
use Outl1ne\MultiselectField\Multiselect;
use Whitecube\NovaFlexibleContent\Layouts\Layout;

class CategoriesGridItemLayout extends Layout
{
    protected $name = 'CategoriesGridItem';

    protected $title = 'Categories Grid Item';

    public function fields(): array
    {
        return [
            Image::make('Image (PC)', 'image')
                ->required(),

            Image::make('Image (Laptop)', 'image_laptop'),

            Image::make('Image (Mobile)', 'image_mob'),

            Multiselect::make('Category')
                ->singleSelect()
                ->asyncResource(Category::class)
                ->required(),
        ];
    }
}
