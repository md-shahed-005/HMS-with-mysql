<?php

use Modules\Hotel\HotelServiceProvider;

return [

    /*
    |--------------------------------------------------------------------------
    | Enabled modules
    |--------------------------------------------------------------------------
    |
    | Module name => service provider. DatabaseSeeder runs each module's
    | Modules\{Name}\Database\Seeders\{Name}DatabaseSeeder when it exists.
    | The providers themselves are loaded from bootstrap/providers.php.
    |
    */

    'enabled' => [
        'Hotel' => HotelServiceProvider::class,
    ],

];
