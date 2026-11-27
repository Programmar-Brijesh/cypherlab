<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Advertisement Master Switch
    |--------------------------------------------------------------------------
    | Global toggle for all advertisement slots. Default is false (disabled)
    | until Google AdSense approval is granted.
    */
    'enabled' => (bool) env('ADS_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Publisher ID
    |--------------------------------------------------------------------------
    | Your Google AdSense Publisher Client ID (e.g., ca-pub-XXXXXXXXXXXXXXXX).
    | Kept null by default so no third-party script loads automatically.
    */
    'publisher_id' => env('ADSENSE_PUBLISHER_ID', null),

    /*
    |--------------------------------------------------------------------------
    | Local / Staging Placeholder Mode
    |--------------------------------------------------------------------------
    | When enabled, renders safe, non-interactive visual bounding boxes
    | indicating ad slot placement and dimensions for layout verification
    | without loading any third-party ad scripts.
    */
    'show_placeholders' => (bool) env('ADS_PLACEHOLDERS', false),

    /*
    |--------------------------------------------------------------------------
    | AdSense Slot Identifiers
    |--------------------------------------------------------------------------
    | Placement-specific slot IDs provided by Google AdSense upon approval.
    */
    'slots' => [
        'leaderboard' => env('ADSENSE_SLOT_LEADERBOARD', null),
        'rectangle'   => env('ADSENSE_SLOT_RECTANGLE', null),
        'responsive'  => env('ADSENSE_SLOT_RESPONSIVE', null),
    ],
];
