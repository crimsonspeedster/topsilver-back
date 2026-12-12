<?php
namespace App\Factories\Blocks;

use App\Interfaces\Block;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BannersSlider implements Block
{
    public static function make(): array
    {
        return [
            'key' => Str::uuid()->toString(),
            'layout' => 'BannersSlider',
            'attributes' => [
                'slides' => self::blocks(),
            ],
        ];
    }

    private static function blocks(): array
    {
        $blocks = [];

        for ($i = 1; $i <= 3; $i++) {
            $fake_image_path = self::fakeImage($i - 1);

            $blocks[] = [
                'key' => Str::uuid()->toString(),
                'layout' => 'BannersSliderItem',
                'attributes' => [
                    'overhead' => null,
                    'title' => null,
                    'text_color' => null,
                    'title_tag' => null,
                    'position' => null,
                    'button' => [self::button()],
                    'image' => $fake_image_path,
                ],
            ];
        }

        return $blocks;
    }

    private static function button(): array
    {
        return [
            'key' => Str::uuid()->toString(),
            'layout' => 'Button',
            'attributes' => [
                'title' => 'Button',
                'link_type' => 'external',
                'link' => '#',
            ]
        ];
    }

    private static function fakeImage(int $num): string
    {
        $images = [
            'resources/src/img/production/banners_slider/banner_1.jpg',
            'resources/src/img/production/banners_slider/banner_2.jpg',
            'resources/src/img/production/banners_slider/banner_3.jpg',
        ];

        $randomImage = $num ? $images[$num] : fake()->randomElement($images);
        $source = base_path($randomImage);
        $extension = pathinfo($source, PATHINFO_EXTENSION);
        $fileName = 'settings/' . Str::uuid() . '.' . $extension;

        Storage::disk('public')->put(
            $fileName,
            file_get_contents($source)
        );

        return $fileName;
    }
}
