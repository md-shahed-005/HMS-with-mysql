<?php

use Modules\Hotel\Services\Sms\LogSmsGateway;

return [

    /*
    |--------------------------------------------------------------------------
    | Payment methods that staff may use
    |--------------------------------------------------------------------------
    |
    | Values of Modules\Hotel\Enums\PaymentMethod. Only cash is used for now;
    | bkash, nagad, card and bank switch on here without a schema change.
    |
    */

    'payment_methods' => ['cash'],

    /*
    |--------------------------------------------------------------------------
    | Room features
    |--------------------------------------------------------------------------
    |
    | Keys staff can tick on a room. Labels live in lang/{locale}/hotel.php
    | under "feature.{key}".
    |
    */

    'room_features' => ['ac', 'attached_bath', 'balcony', 'tv', 'wifi', 'hot_water', 'fridge'],

    /*
    |--------------------------------------------------------------------------
    | Room photos and videos (all optional)
    |--------------------------------------------------------------------------
    |
    | Sizes are in kilobytes. Uploaded photos and videos are public files;
    | YouTube videos are stored as video ids only.
    |
    */

    'room_media' => [
        'max_images' => 12,
        'image_max_kb' => 4096,
        'image_mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        'max_videos' => 3,
        'video_max_kb' => 51200,
        'video_mimetypes' => ['video/mp4', 'video/webm', 'video/quicktime'],
        'max_youtube_videos' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Boarder documents (ID scans)
    |--------------------------------------------------------------------------
    |
    | Kept on the private "local" disk and served only through a permission check.
    |
    */

    'boarder_documents' => [
        'disk' => 'local',
        'max_files' => 6,
        'max_kb' => 5120,
        'mimes' => ['pdf', 'jpg', 'jpeg', 'png', 'webp'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Document number prefixes
    |--------------------------------------------------------------------------
    */

    'number_prefixes' => [
        'boarder' => 'BRD',
        'booking' => 'BK',
        'invoice' => 'INV',
        'receipt' => 'RC',
    ],

    /*
    |--------------------------------------------------------------------------
    | SMS
    |--------------------------------------------------------------------------
    |
    | Driver name => class implementing Modules\Hotel\Services\Sms\SmsGateway.
    | "log" writes messages to the log (development). Add the client's
    | Bangladeshi provider here once it is chosen.
    |
    | A boarder who owes money is reminded at most once every N days.
    |
    */

    'sms_drivers' => [
        'log' => LogSmsGateway::class,
    ],

    'due_reminder_every_days' => 3,

];
