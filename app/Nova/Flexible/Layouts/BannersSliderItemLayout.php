<?php
namespace App\Nova\Flexible\Layouts;

use Laravel\Nova\Fields\Image;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Whitecube\NovaFlexibleContent\Flexible;
use Whitecube\NovaFlexibleContent\Layouts\Layout;

class BannersSliderItemLayout extends Layout
{
    protected $name = 'BannersSliderItem';

    protected $title = 'Banners Slide';

    public function fields(): array
    {
        return [
            Select::make('Text Color', 'text_color')
                ->options([
                    'white' => 'White',
                    'black' => 'Black',
                ])
                ->displayUsingLabels(),

            Select::make('Position', 'position')
                ->options([
                    'left' => 'Left',
                    'center' => 'Center',
                ])
                ->displayUsingLabels(),

            Text::make('Overhead'),

            Text::make('Title'),

            Select::make('Title tag', 'title_tag')
                ->options([
                    'h1' => 'H1',
                    'h2' => 'H2',
                    'h3' => 'H3',
                    'h4' => 'H4',
                    'h5' => 'H5',
                    'h6' => 'H6',
                ]),

            Flexible::make('Button')
                ->addLayout(ButtonLayout::class)
                ->rules('max:1', 'required'),

            Image::make('Image (PC)', 'image_pc')
                ->required(),

            Image::make('Image (Laptop)', 'image_laptop'),

            Image::make('Image (Mobile)', 'image_mob'),
        ];
    }
}
