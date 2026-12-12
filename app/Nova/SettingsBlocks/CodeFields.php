<?php

namespace App\Nova\SettingsBlocks;

use App\Interfaces\SettingFields;
use Laravel\Nova\Fields\Code;

class CodeFields implements SettingFields
{
    public static function type(): string
    {
        return 'code';
    }

    public static function fields(): array
    {
        return [
            Code::make('Text', 'value->data')
                ->required(),
        ];
    }
}
