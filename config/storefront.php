<?php

return [
    // Brand and phone are transcribed from the supplied banner; no country code is assumed.
    'name' => 'Sasthika ebusiness',
    'phone' => '6382045287',
    // Only an explicit preview source permits asset-derived catalog entries.
    'catalog_source' => env('CATALOG_SOURCE', 'preview'),
    'categories' => [
        'mixed-seeds' => 'Mixed seeds',
        'millets' => 'Millets',
        'single-seeds' => 'Single seeds',
    ],
    'preview_products' => [
        [
            'slug' => 'bird-mixed-seeds',
            'name' => 'Bird Mixed Seeds',
            'category' => 'mixed-seeds',
            'image' => 'media/mixed-seeds.webp',
            'weight' => '500g',
            'description' => 'Bird mixed seeds shown in the supplied product packaging. This is a catalog preview; price and availability are not confirmed.',
            'price_minor' => null,
        ],
        [
            'slug' => 'red-millet',
            'name' => 'Red Millet',
            'category' => 'millets',
            'image' => 'media/red-millet.webp',
            'weight' => '250g',
            'description' => 'Red millet shown in the supplied product packaging. This is a catalog preview; price and availability are not confirmed.',
            'price_minor' => null,
        ],
        [
            'slug' => 'canary-seed',
            'name' => 'Canary Seed',
            'category' => 'single-seeds',
            'image' => 'media/canary-seed.webp',
            'weight' => '250g',
            'description' => 'Canary seed shown in the supplied product packaging. This is a catalog preview; price and availability are not confirmed.',
            'price_minor' => null,
        ],
        [
            'slug' => 'niger-seed',
            'name' => 'Niger Seed',
            'category' => 'single-seeds',
            'image' => 'media/niger-seed.webp',
            'weight' => '250g',
            'description' => 'Niger seed shown in the supplied product packaging. This is a catalog preview; price and availability are not confirmed.',
            'price_minor' => null,
        ],
    ],
];
