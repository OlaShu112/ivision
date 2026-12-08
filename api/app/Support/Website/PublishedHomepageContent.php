<?php

namespace App\Support\Website;

use App\Models\StoreTheme;

final class PublishedHomepageContent
{
    public static function from(?StoreTheme $theme): array
    {
        return [
            'hero_title' => $theme?->hero_title,

            'hero_subtitle' => $theme?->hero_subtitle,

            'hero_image' => $theme?->hero_image,

            'hero_button_text' => $theme?->hero_button_text,

            'hero_slides' => self::visibleItems(
                $theme?->hero_slides,
                'heading',
                [
                    'heading',
                    'eyebrow',
                    'description',
                    'image',
                    'imageAlt',
                    'primaryLabel',
                    'secondaryLabel',
                    'enabled',
                ],
                6
            ),

            'benefits' => self::visibleItems(
                $theme?->benefits,
                'title',
                [
                    'title',
                    'description',
                    'icon',
                    'enabled',
                ],
                4
            ),
        ];
    }

    private static function visibleItems(
        mixed $items,
        string $requiredField,
        array $allowedFields,
        int $limit
    ): array {
        if (!is_array($items)) {
            return [];
        }

        $result = [];

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            if (
                !filter_var(
                    $item['enabled'] ?? true,
                    FILTER_VALIDATE_BOOLEAN
                )
            ) {
                continue;
            }

            if (
                !is_string($item[$requiredField] ?? null) ||
                trim($item[$requiredField]) === ''
            ) {
                continue;
            }

            $result[] = array_intersect_key(
                $item,
                array_flip($allowedFields)
            );

            if (count($result) >= $limit) {
                break;
            }
        }

        return $result;
    }
}
