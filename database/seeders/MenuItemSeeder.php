<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Enums\MenuItemEntityTypes;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MenuItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $menus = Menu::all();

        foreach ($menus as $menu) {
            if ($menu->location?->name === 'header') {
                $this->seedHeaderMenu($menu);
                continue;
            }

            $parents = MenuItem::factory()
                ->count(rand(3, 7))
                ->create([
                    'menu_id' => $menu->id,
                    'parent_id' => null,
                ]);

            foreach ($parents as $parent) {
                MenuItem::factory()
                    ->count(rand(2, 5))
                    ->create([
                        'menu_id' => null,
                        'parent_id' => $parent->id,
                    ]);
            }
        }
    }

    private function seedHeaderMenu(Menu $menu): void
    {
        $categories = [
            'Сережки' => ['Золоті сережки', 'Сережки з керамікою', 'Срібні сережки', 'Срібні сережки з позолотою', 'Срібні сережки з цирконом'],
            'Каблучки' => ['Заручальні каблучки', 'Золоті каблучки', 'Каблучки з керамікою', 'Срібні каблучки', 'Срібні каблучки з позолотою'],
            'Кольє' => ['Золоті кольє', 'Срібні кольє', 'Срібні кольє з позолотою'],
            'Браслети' => ['Золоті браслети', 'Срібні браслети', 'Срібні браслети з позолотою'],
            'Підвіски' => ['Золоті підвіски (кулони)', 'Підвіски з керамікою', 'Срібні підвіски', 'Срібні підвіски до браслетів', 'Срібні підвіски з позолотою'],
            'Ланцюжки' => ['Золоті ланцюжки', 'Срібні ланцюжки'],
            'GIFT CARD' => [],
            'SALE' => [],
            'Подарунки' => ['Дівчаткам', 'Чоловікам', 'Колекції', 'Новинки', 'Набори', 'Premium подарункове пакування'],
        ];

        $order = 0;
        foreach ($categories as $title => $children) {
            $parent = MenuItem::create([
                'menu_id' => $menu->id,
                'parent_id' => null,
                'title' => $title,
                'type' => MenuItemEntityTypes::CUSTOM,
                'url' => '/test',
                'order' => $order,
            ]);

            foreach ($children as $childOrder => $childTitle) {
                MenuItem::create([
                    'menu_id' => null,
                    'parent_id' => $parent->id,
                    'title' => $childTitle,
                    'type' => MenuItemEntityTypes::CUSTOM,
                    'url' => '/test',
                    'order' => $childOrder,
                ]);
            }
            $order++;
        }
    }
}
