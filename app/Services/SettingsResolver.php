<?php
namespace App\Services;

use Illuminate\Support\Facades\Storage;

class SettingsResolver
{
    public function resolve(string $type, array $value): array
    {
        switch ($type) {
            case 'contacts':
            case 'social_links':
                $value['data'] = self::resolveContactsBlock($value['data']);
                break;
            case 'image':
                $value['data'] = self::resolveImagePath($value['data']);
                break;
            case 'product_advantages':
                $value['data'] = self::resolveProductAdvantagesBlock($value['data']);
                break;
            default:
                break;
        }

        return $value;
    }

    private function resolveContactsBlock(array $blocks): array
    {
        return array_map(function ($item) {
            $item['attributes']['image'] = $this->resolveImagePath($item['attributes']['image']);
            return $item;
        }, $blocks);
    }

    private function resolveProductAdvantagesBlock(array $blocks): array
    {
        return array_map(function ($item) {
            $item['attributes']['blocks'] = array_map(function ($subitem) {
                $subitem['attributes']['image'] = $this->resolveImagePath($subitem['attributes']['image']);

                return $subitem;
            }, $item['attributes']['blocks']);

            return $item;
        }, $blocks);
    }

    private function resolveImagePath(string $name): string
    {
        return Storage::disk('public')->url($name);
    }
}
