<?php

/*
|--------------------------------------------------------------------------
| Site settings
|--------------------------------------------------------------------------
| Shubhanga Publications, taken from https://shubhanga.co.in.
| Contact details, shipping and social links can be overridden from
| Admin > Settings (the `settings` table); these are the defaults.
*/

return [
    'name' => 'Shubhanga',
    'full_name' => 'Shubhanga Publications',
    'tagline' => 'Igniting Minds, Fueling Discovery',
    'founded' => 2024,
    'domain' => 'shubhanga.co.in',

    'logo' => '/images/brand/shubhanga-logo.webp',
    'logo_icon' => '/images/brand/shubhanga-icon.png',
    'logo_mark' => '/images/brand/shubhanga-icon.webp',
    'footer_line' => 'Education First, Business Next.',

    // Sample hero photo (Wikimedia Commons, CC BY 2.0, Shixart1985), saved
    // locally in public/images/site. Replace with the client's own photo.
    'hero_image' => '/images/site/hero-library.webp',

    // A thin bar above the header, switched on in Admin > Settings.
    'announcement_on' => false,
    'announcement' => 'Free shipping on prepaid orders above {free_shipping}.',

    // Turned off in Admin > Settings. Stays on while online payment is not set up.
    'cod_enabled' => true,

    // The CBSE landing page. The coupon code is chosen in Admin > Settings.
    'cbse' => [
        'coupon' => env('CBSE_COUPON'),
        // The subdomain whose home page is the CBSE landing page. Empty turns it off.
        'domain' => env('CBSE_DOMAIN', 'cbse.shubhanga.co.in'),
    ],

    // Editable in Admin > Settings.
    'shipping' => [
        'fee' => 49,
        'free_from' => 499,
        'per_kg' => 0,   // each kg after the first
        'cod_fee' => 0,  // on top of the delivery charge
        'cod_min' => 0,
        'cod_max' => 0,
    ],

    'return_days' => 7,
    'low_stock_at' => 10,
    'low_stock_email' => false,
    'cart_reminder' => false,
    'maintenance' => false,
    'maintenance_text' => 'We are making a few changes and will be back soon.',

    // 4901 is the HSN code for printed books, which are exempt from GST.
    'invoice' => ['gstin' => '', 'hsn' => '4901'],

    // The Meta Pixel is the store's own. An id saved in Admin > Settings takes
    // over; set META_PIXEL_ID to nothing in a local .env to keep test visits out.
    'tracking' => ['ga' => null, 'pixel' => env('META_PIXEL_ID', '2093032668081421'), 'google_verify' => null, 'bing_verify' => null],

    // Custom code from Admin > Header and footer code.
    'code' => ['head' => null, 'body' => null, 'footer' => null],

    // Where enquiry and new-order alerts go. Empty: the general contact email. Editable in Admin > Settings.
    'notify_email' => env('NOTIFY_EMAIL'),

    'contact' => [
        'address' => 'Hyderabad, India',
        'email' => 'info@shubhanga.co.in',
        'order_email' => 'order@shubhanga.co.in',
        // Working hours are not on the current site: confirm with the client.
        'hours' => 'Monday to Saturday, 9:30 am to 6:30 pm',
        'phones' => [
            ['label' => 'General enquiries', 'number' => '+91 90323 92424'],
            ['label' => 'Orders and schools', 'number' => '+91 99892 79988'],
            ['label' => 'Specimen copies', 'number' => '+91 90323 92424'],
        ],
    ],

    'stats' => [
        ['value' => 560, 'suffix' => '+', 'label' => 'titles from Nursery to Grade 10'],
        ['value' => 1000, 'suffix' => '+', 'label' => 'partner schools across India'],
        ['value' => 4, 'suffix' => '', 'label' => 'syllabuses: CBSE, Karnataka, Andhra Pradesh, Telangana'],
        ['value' => 2024, 'suffix' => '', 'label' => 'year founded'],
    ],

    'social' => [
        'Instagram' => 'https://www.instagram.com/shubhanga.publications',
        'YouTube' => 'https://youtube.com/@shubhanga.publications',
        'Facebook' => 'https://www.facebook.com/share/19m9mDLsrb/',
        'LinkedIn' => 'https://www.linkedin.com/company/shubhanga-publications1/',
    ],
];
