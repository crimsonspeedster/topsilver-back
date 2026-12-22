<?php

namespace Database\Seeders;

use App\Enums\SeoRobotTypes;
use App\Factories\Blocks\Advantages;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $logo_path = $this->fakeLogo();
        $banner_path = $this->fakeBanner();

        $home_page = Page::where('id', 1)->first();
        $rules_page = Page::where('id', 4)->first();

        if ($home_page) {
            $this->createRelationPageSetting('home_page', $home_page);
        }

        if ($rules_page) {
            $this->createRelationPageSetting('rules_page', $rules_page);
        }

        $this->createTextSetting('np_api_key', config('services.nova_poshta_key'));
        $this->createTextSetting('ukr_poshta_api_bearer', config('services.ukr_poshta_bearer'));
        $this->createImageSetting('logo', $logo_path);
        $this->createImageSetting('watermark_image', $logo_path);
        $this->createImageSetting('checkout_banner', $banner_path);
        $this->createImageSetting('cart_banner', $banner_path);
        $this->createNumberSetting('free_shipping', 3000);
        $this->createTextSetting('top_banner_text', 'Безкоштовна доставка від 3000 грн по всій Україні.');
        $this->createTextSetting('subscribe_text', "
            <p>TOP SILVER — срібні прикраси створені для тебе, щоб підкреслити жіночність та красу. Стильні та вишукані моделі для особливих подій та повсякденних образів: casual style, стримана геометрія, незмінна у часі класика, дизайнерські форми та актуальні тренди.</p>
            <p class='menu-title corporate-color'>TOP SILVER — прикраси, які тобі личать.</p>
        ");
        $this->createTextSetting('footer_description', "
            <h5 class='menu-title corporate-color'>Графік роботи</h5>

            <p>ПН-ПТ 09:00 - 20:00 <br>
            СБ-НД 09:00 - 20:00</p>
        ");
        $this->createCodeSetting('delivery_and_return', fake()->realText(2000));
        $this->createCodeSetting('size_guide', fake()->realText(1500));
        $this->createSocialLinksSetting('social_links');
        $this->createContactSetting('contacts');
        $this->createSocialBlockSetting('social_block');
        $this->createBoolSetting('show_watermark', false);
        $this->createBoolSetting('enable_shop_availability', false);
        $this->createProductAdvantagesSetting('product_advantages');
        $this->createSeoRobotsSetting();
    }

    public function createNumberSetting(string $key, int $number): void
    {
        Setting::create([
            'key' => $key,
            'value' => [
                'data' => $number
            ],
            'type' => 'number',
        ]);
    }

    public function createBoolSetting(string $key, bool $bool): void
    {
        Setting::create([
            'key' => $key,
            'value' => [
                'data' => $bool
            ],
            'type' => 'boolean',
        ]);
    }

    private function createImageSetting (string $key, string $image_path): void
    {
        Setting::create([
            'key' => $key,
            'value' => [
                'data' => $image_path,
            ],
            'type' => 'image',
        ]);
    }

    private function createTextSetting (string $key, string $text): void
    {
        Setting::create([
            'key' => $key,
            'value' => [
                'data' => $text,
            ],
            'type' => 'text',
        ]);
    }

    private function createCodeSetting (string $key, string $text): void
    {
        Setting::create([
            'key' => $key,
            'value' => [
                'data' => $text,
            ],
            'type' => 'code',
        ]);
    }

    private function createSeoRobotsSetting (): void
    {
        Setting::create([
            'key' => 'seo_robots',
            'value' => [
                'data' => SeoRobotTypes::INDEX_FOLLOW,
            ],
            'type' => 'seo_robots',
        ]);
    }

    private function createRelationPageSetting (string $key, Model $model): void
    {
        $model->loadMissing(['sluggable']);

        Setting::create([
            'key' => $key,
            'value' => [
                'data' => [
                    'model_id' => $model->getKey(),
                    'model_slug' => $model->sluggable?->slug,
                ],
            ],
            'type' => 'relation_page'
        ]);
    }

    private function createProductAdvantagesSetting(string $key): void
    {
        $advantages = Advantages::make();

        Setting::create([
            'key' => $key,
            'value' => [
                'data' => [$advantages],
            ],
            'type' => 'product_advantages',
        ]);
    }

    private function createContactSetting (string $key): void
    {
        $contacts = [
            [
                'key' => Str::uuid()->toString(),
                'layout' => 'ContactItemLink',
                'attributes' => [
                    'title' => '+380 96 977 12 77',
                    'link' => 'tel:+380969771277',
                    'image' => self::storageImageFromLocal('resources/src/img/production/icons/phone.svg'),
                ],
            ],
            [
                'key' => Str::uuid()->toString(),
                'layout' => 'ContactItemLink',
                'attributes' => [
                    'title' => 'sale.top.silver@gmail.com',
                    'link' => 'mailto:sale.top.silver@gmail.com',
                    'image' => self::storageImageFromLocal('resources/src/img/production/icons/mail.svg'),
                ],
            ],
        ];

        Setting::create([
            'key' => $key,
            'value' => [
                'data' => $contacts,
            ],
            'type' => 'contacts'
        ]);
    }

    private function createSocialBlockSetting (string $key): void
    {
        $block = [
            [
                'key' => Str::uuid()->toString(),
                'layout' => 'ContactItemLink',
                'attributes' => [
                    'title' => '@top.silver.ua',
                    'link' => 'https://www.instagram.com/top.silver.ua/',
                    'image' => self::storageImageFromLocal('resources/src/img/production/icons/instagram.svg'),
                ],
            ],
            [
                'key' => Str::uuid()->toString(),
                'layout' => 'ContactItemLink',
                'attributes' => [
                    'title' => '@top.silver.ua',
                    'link' => 'https://t.me/TopSilver_Online/',
                    'image' => self::storageImageFromLocal('resources/src/img/production/icons/telegram.svg'),
                ],
            ],
            [
                'key' => Str::uuid()->toString(),
                'layout' => 'ContactItemLink',
                'attributes' => [
                    'title' => 'TOP SILVER',
                    'link' => 'https://facebook.com/top.silver.ua/',
                    'image' => self::storageImageFromLocal('resources/src/img/production/icons/facebook.svg'),
                ],
            ],
            [
                'key' => Str::uuid()->toString(),
                'layout' => 'ContactItemLink',
                'attributes' => [
                    'title' => '@top.silver.ua',
                    'link' => 'https://www.tiktok.com/@top.silver.ua/',
                    'image' => self::storageImageFromLocal('resources/src/img/production/icons/tik-tok.svg'),
                ],
            ],
            [
                'key' => Str::uuid()->toString(),
                'layout' => 'ContactItemLink',
                'attributes' => [
                    'title' => 'top.silver.ua',
                    'link' => 'https://www.threads.com/@top.silver.ua/',
                    'image' => self::storageImageFromLocal('resources/src/img/production/icons/threads.svg'),
                ],
            ],
        ];

        Setting::create([
            'key' => $key,
            'value' => [
                'data' => $block,
            ],
            'type' => 'contacts'
        ]);
    }

    private function createSocialLinksSetting (string $key): void
    {
        $links = [
            [
                'key' => Str::uuid()->toString(),
                'layout' => 'SocialLinkItem',
                'attributes' => [
                    'link' => 'https://t.me/TopSilver_Online/',
                    'image' => self::storageImageFromLocal('resources/src/img/production/icons/telegram.svg'),
                ],
            ],
            [
                'key' => Str::uuid()->toString(),
                'layout' => 'SocialLinkItem',
                'attributes' => [
                    'link' => 'https://www.instagram.com/top.silver.ua/',
                    'image' => self::storageImageFromLocal('resources/src/img/production/icons/instagram.svg'),
                ],
            ],
            [
                'key' => Str::uuid()->toString(),
                'layout' => 'SocialLinkItem',
                'attributes' => [
                    'link' => 'https://facebook.com/top.silver.ua/',
                    'image' => self::storageImageFromLocal('resources/src/img/production/icons/facebook.svg'),
                ],
            ],
        ];

        Setting::create([
            'key' => $key,
            'value' => [
                'data' => $links,
            ],
            'type' => 'social_links'
        ]);
    }

    private function fakeImage(): string
    {
        $source = base_path('resources/src/img/fake.png');
        $fileName = 'settings/' . Str::uuid() . '.png';

        Storage::disk('public')->put(
            $fileName,
            file_get_contents($source)
        );

        return $fileName;
    }

    public function storageImageFromLocal(string $path): string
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

    public function fakeSocialImage(): string
    {
        $images = [
            'resources/src/img/social_1.png',
            'resources/src/img/social_2.png',
            'resources/src/img/social_3.png',
            'resources/src/img/social_4.png',
            'resources/src/img/social_5.png',
        ];

        $source = base_path(fake()->randomElement($images));
        $fileName = 'settings/' . Str::uuid() . '.png';

        Storage::disk('public')->put(
            $fileName,
            file_get_contents($source)
        );

        return $fileName;
    }

    public function fakeContactImage(): string
    {
        $images = [
            'resources/src/img/contact_1.png',
            'resources/src/img/contact_2.png',
            'resources/src/img/contact_3.png',
        ];

        $source = base_path(fake()->randomElement($images));
        $fileName = 'settings/' . Str::uuid() . '.png';

        Storage::disk('public')->put(
            $fileName,
            file_get_contents($source)
        );

        return $fileName;
    }

    private function fakeBanner(): string
    {
        $images = [
            'resources/src/img/banner_header.jpg',
        ];

        $randomImage = fake()->randomElement($images);
        $source = base_path($randomImage);
        $extension = pathinfo($source, PATHINFO_EXTENSION);
        $fileName = 'settings/' . Str::uuid() . '.' . $extension;

        Storage::disk('public')->put(
            $fileName,
            file_get_contents($source)
        );

        return $fileName;
    }

    private function fakeLogo(): string
    {
        $source = resource_path('src/img/logo.png');
        $fileName = 'settings/' . Str::uuid() . '.png';

        Storage::disk('public')->put(
            $fileName,
            file_get_contents($source)
        );

        return $fileName;
    }
}
