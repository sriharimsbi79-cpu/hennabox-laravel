<?php

/*
|--------------------------------------------------------------------------
| Henna Box business settings
|--------------------------------------------------------------------------
|
| Copied from the old Lovable app (src/lib/order.ts and src/lib/soak.ts).
| The shades, sizes and stores below are the built-in lists. From Phase 1
| they live in the database and the admin panel edits them; these lists
| are then only used to seed the database and as a fallback.
|
*/

return [

    // Studio WhatsApp number: country code + digits, no "+" or spaces.
    'whatsapp' => env('HENNABOX_WHATSAPP', '917993875280'),

    'town' => 'Chilakaluripet',
    'region' => 'Palnadu District, Andhra Pradesh',

    // Store hours (24 h clock). Soak start and pickup must fall inside them.
    'store_open' => 6,   // 6 AM
    'store_close' => 21, // 9 PM

    // Soak rules.
    'soak_choices' => [5, 6, 7, 8, 9, 10], // hours the customer can pick
    'max_soak_hours' => 12,                // collect-by = soak start + 12 h
    'buffer_minutes' => 30,                // time for the store to see a new order

    // Blog posts (Markdown files). See resources/blog/README.md.
    'blog_path' => resource_path('blog'),

    // In-store application fee, in rupees.
    'service_fee' => 100,

    'shades' => [
        ['id' => 'Natural Brown', 'note' => 'Classic warm stain', 'hex' => '#8b4a28'],
        ['id' => 'Dark Brown', 'note' => 'Deep chocolate', 'hex' => '#4a2615'],
        ['id' => 'Jet Black', 'note' => 'Bold and dark', 'hex' => '#0e0b0c'],
        ['id' => 'Maroon', 'note' => 'Rich wine red', 'hex' => '#6e1527'],
        ['id' => 'Rust Red', 'note' => 'Warm red-orange', 'hex' => '#a8431f'],
        ['id' => 'Burgundy', 'note' => 'Deep purple-red', 'hex' => '#5a1a3a'],
    ],

    'sizes' => [
        ['id' => 'Small', 'desc' => 'Single application · short hair or touch-ups', 'grams' => 100, 'price' => 199],
        ['id' => 'Medium', 'desc' => 'Full application · shoulder-length hair', 'grams' => 200, 'price' => 349],
        ['id' => 'Large', 'desc' => 'Long or thick hair · or two applications', 'grams' => 350, 'price' => 549],
    ],

    // slug = id in the database; name = what the website shows.
    'stores' => [
        ['slug' => 'siva-saloon', 'name' => 'Siva Saloon Shop', 'address' => 'Near Rural Police Station', 'pincode' => '522616', 'maps_url' => null],
        ['slug' => 'ramesh-store', 'name' => 'Ramesh Store', 'address' => 'Opposite Municipality', 'pincode' => '522616', 'maps_url' => null],
        ['slug' => 'amrutha-kiran', 'name' => 'Amrutha Kiran Fancy', 'address' => 'Krishna Nagar', 'pincode' => '522616', 'maps_url' => null],
    ],

];
