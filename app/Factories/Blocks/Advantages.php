<?php
namespace App\Factories\Blocks;

use App\Interfaces\Block;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Advantages implements Block
{
    public static function make(): array
    {
        return [
            'key' => Str::uuid()->toString(),
            'layout' => 'Advantages',
            'attributes' => [
                'blocks' => self::blocks(),
            ],
        ];
    }

    private static function blocks(): array
    {
        $blocks = [
            [
                'key' => Str::uuid()->toString(),
                'layout' => 'AdvantageItem',
                'attributes' => [
                    'image' => self::storageImageFromLocal('resources/src/img/production/icons/advantage_1.svg'),
                    'title' => 'БОНУСИ ТА КЕШБЕК',
                    'description' => '<p>Повертаємо 5% від покупки на бонусний рахунок для майбутніх замовлень</p>',
                ],
            ],
            [
                'key' => Str::uuid()->toString(),
                'layout' => 'AdvantageItem',
                'attributes' => [
                    'image' => self::storageImageFromLocal('resources/src/img/production/icons/advantage_2.svg'),
                    'title' => 'БЕЗКОШТОВНА ДОСТАВКА',
                    'description' => '<p>Безкоштовна доставка всіх замовлень від 3000 грн оплачених онлайн</p>',
                ],
            ],
            [
                'key' => Str::uuid()->toString(),
                'layout' => 'AdvantageItem',
                'attributes' => [
                    'image' => self::storageImageFromLocal('resources/src/img/production/icons/advantage_3.svg'),
                    'title' => 'ШВИДКА ВІДПРАВКА',
                    'description' => '<p>Відправляємо замовлення день в день</p> <p>Встигніть замовити до 16:00</p>',
                ],
            ],
            [
                'key' => Str::uuid()->toString(),
                'layout' => 'AdvantageItem',
                'attributes' => [
                    'image' => self::storageImageFromLocal('resources/src/img/production/icons/advantage_4.svg'),
                    'title' => 'ГАРАНТІЯ ЯКОСТІ ТА ОБМІН',
                    'description' => '<p>Бездоганна якість, можливість обміну та гарантійний ремонт впродовж 12 місяців</p>',
                ],
            ],
        ];

        return $blocks;
    }

    private static function storageImageFromLocal(string $path): string
    {
        $source = base_path($path);
        $extension = pathinfo($source, PATHINFO_EXTENSION);
        $fileName = 'settings/' . Str::uuid() . '.' . $extension;

        Storage::disk('public')->put(
            $fileName,
            file_get_contents($source)
        );

        return $fileName;
    }
}
