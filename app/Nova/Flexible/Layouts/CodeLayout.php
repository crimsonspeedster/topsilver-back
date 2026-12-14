<?php

namespace App\Nova\Flexible\Layouts;

use Laravel\Nova\Fields\Code;
use Whitecube\NovaFlexibleContent\Layouts\Layout;

class CodeLayout extends Layout
{
    protected $name = 'Code';

    protected $title = 'Code';

    public function fields(): array
    {
        return [
            Code::make('Code')
                ->required(),
        ];
    }
}
