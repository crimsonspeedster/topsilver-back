<?php
namespace App\Nova\Flexible\Layouts;

use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\URL;
use Whitecube\NovaFlexibleContent\Layouts\Layout;

class InstagramGridLayout extends Layout
{
    protected $name = 'InstagramGrid';

    protected $title = 'Instagram Grid';

    public function fields(): array
    {
        return [
            Text::make('Title')
                ->required(),

            Text::make('Subtitle'),

            URL::make('Link', 'instagram_link'),
        ];
    }
}
