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

    private function resolveImagePath(string $name): string
    {
        return Storage::disk('public')->url($name);
    }
}
