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
        $blocks = [
            [
                'key' => Str::uuid()->toString(),
                'layout' => 'BannersSliderItem',
                'attributes' => [
                    'overhead' => null,
                    'title' => null,
                    'text_color' => null,
                    'title_tag' => null,
                    'position' => null,
                    'button' => [self::button()],
                    'image_pc' => self::storageImageFromLocal('resources/src/img/production/banners_slider/banner_1.webp'),
                    'image_laptop' => self::storageImageFromLocal('resources/src/img/production/banners_slider/banner_1_laptop.webp'),
                    'image_mob' => self::storageImageFromLocal('resources/src/img/production/banners_slider/banner_1_mob.webp'),
                ],
            ],
            [
                'key' => Str::uuid()->toString(),
                'layout' => 'BannersSliderItem',
                'attributes' => [
                    'overhead' => null,
                    'title' => null,
                    'text_color' => null,
                    'title_tag' => null,
                    'position' => null,
                    'button' => [self::button()],
                    'image_pc' => self::storageImageFromLocal('resources/src/img/production/banners_slider/banner_2.webp'),
                    'image_laptop' => self::storageImageFromLocal('resources/src/img/production/banners_slider/banner_2_laptop.webp'),
                    'image_mob' => self::storageImageFromLocal('resources/src/img/production/banners_slider/banner_2_mob.webp'),
                ],
            ],
            [
                'key' => Str::uuid()->toString(),
                'layout' => 'BannersSliderItem',
                'attributes' => [
                    'overhead' => null,
                    'title' => null,
                    'text_color' => null,
                    'title_tag' => null,
                    'position' => null,
                    'button' => [self::button()],
                    'image_pc' => self::storageImageFromLocal('resources/src/img/production/banners_slider/banner_3.webp'),
                    'image_laptop' => self::storageImageFromLocal('resources/src/img/production/banners_slider/banner_3_laptop.webp'),
                    'image_mob' => self::storageImageFromLocal('resources/src/img/production/banners_slider/banner_3_mob.webp'),
                ],
            ],
            [
                'key' => Str::uuid()->toString(),
                'layout' => 'BannersSliderItem',
                'attributes' => [
                    'overhead' => null,
                    'title' => null,
                    'text_color' => null,
                    'title_tag' => null,
                    'position' => null,
                    'button' => [self::button()],
                    'image_pc' => self::storageImageFromLocal('resources/src/img/production/banners_slider/banner_4.webp'),
                    'image_laptop' => self::storageImageFromLocal('resources/src/img/production/banners_slider/banner_4_laptop.webp'),
                    'image_mob' => self::storageImageFromLocal('resources/src/img/production/banners_slider/banner_4_mob.webp'),
                ],
            ],
            [
                'key' => Str::uuid()->toString(),
                'layout' => 'BannersSliderItem',
                'attributes' => [
                    'overhead' => null,
                    'title' => null,
                    'text_color' => null,
                    'title_tag' => null,
                    'position' => null,
                    'button' => [self::button()],
                    'image_pc' => self::storageImageFromLocal('resources/src/img/production/banners_slider/banner_5.webp'),
                    'image_laptop' => self::storageImageFromLocal('resources/src/img/production/banners_slider/banner_5_laptop.webp'),
                    'image_mob' => self::storageImageFromLocal('resources/src/img/production/banners_slider/banner_5_mob.webp'),
                ],
            ],
            [
                'key' => Str::uuid()->toString(),
                'layout' => 'BannersSliderItem',
                'attributes' => [
                    'overhead' => null,
                    'title' => null,
                    'text_color' => null,
                    'title_tag' => null,
                    'position' => null,
                    'button' => [self::button()],
                    'image_pc' => self::storageImageFromLocal('resources/src/img/production/banners_slider/banner_6.webp'),
                    'image_laptop' => self::storageImageFromLocal('resources/src/img/production/banners_slider/banner_6_laptop.webp'),
                    'image_mob' => self::storageImageFromLocal('resources/src/img/production/banners_slider/banner_6_mob.webp'),
                ],
            ],
        ];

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

    private static function storageImageFromLocal(string $path): string
    {
        $source = base_path($path);
        $extension = pathinfo($source, PATHINFO_EXTENSION);
        $fileName = Str::uuid() . '.' . $extension;

        Storage::disk('public')->put(
            $fileName,
            file_get_contents($source)
        );

        return $fileName;
    }
}
