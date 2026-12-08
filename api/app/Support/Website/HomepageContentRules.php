<?php

namespace App\Support\Website;

final class HomepageContentRules
{
    public static function rules(): array
    {
        return [

            /*
            |--------------------------------------------------------------------------
            | Hero Slides
            |--------------------------------------------------------------------------
            */

            'hero_slides' => [
                'sometimes',
                'nullable',
                'array',
                'max:6',
            ],

            'hero_slides.*' => [
                'required',
                'array:heading,eyebrow,description,image,imageAlt,primaryLabel,secondaryLabel,enabled',
            ],

            'hero_slides.*.heading' => [
                'required',
                'string',
                'max:150',
            ],

            'hero_slides.*.eyebrow' => [
                'nullable',
                'string',
                'max:80',
            ],

            'hero_slides.*.description' => [
                'nullable',
                'string',
                'max:500',
            ],

            'hero_slides.*.image' => [
                'nullable',
                'string',
                'max:2048',
            ],

            'hero_slides.*.imageAlt' => [
                'nullable',
                'string',
                'max:200',
            ],

            'hero_slides.*.primaryLabel' => [
                'nullable',
                'string',
                'max:40',
            ],

            'hero_slides.*.secondaryLabel' => [
                'nullable',
                'string',
                'max:40',
            ],

            'hero_slides.*.enabled' => [
                'sometimes',
                'boolean',
            ],

            /*
            |--------------------------------------------------------------------------
            | Customer Benefits
            |--------------------------------------------------------------------------
            */

            'benefits' => [
                'sometimes',
                'nullable',
                'array',
                'max:4',
            ],

            'benefits.*' => [
                'required',
                'array:title,description,icon,enabled',
            ],

            'benefits.*.title' => [
                'required',
                'string',
                'max:80',
            ],

            'benefits.*.description' => [
                'nullable',
                'string',
                'max:150',
            ],

            'benefits.*.icon' => [
                'required',
                'in:truck,package,shield,support,gift,returns,award',
            ],

            'benefits.*.enabled' => [
                'sometimes',
                'boolean',
            ],

        ];
    }
}
