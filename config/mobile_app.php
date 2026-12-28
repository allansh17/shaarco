<?php

return [

    /*
    |--------------------------------------------------------------------------
    | ShaarCo native app store links
    |--------------------------------------------------------------------------
    |
    | Leave empty until the listing is live. The storefront footer then shows
    | "Coming Soon" badges (never broken # links). The mobile install banner
    | stays completely hidden until at least one URL is set.
    |
    | Android package (assetlinks / WebView): ps.shaar.app
    |
    */

    'package_name' => 'ps.shaar.app',

    'play_store_url' => trim((string) env('PLAY_STORE_URL', '')),

    'app_store_url' => trim((string) env('APP_STORE_URL', '')),

];
