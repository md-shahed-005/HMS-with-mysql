<?php

namespace Modules\Hotel\Services\Sms;

use InvalidArgumentException;
use Modules\Hotel\Models\HotelSetting;

/**
 * Picks the client's SMS driver from config('hotel.sms_drivers'):
 * driver name => SmsGateway class. A provider is added by writing a class
 * and listing it there.
 */
class SmsGatewayFactory
{
    public function for(HotelSetting $setting): SmsGateway
    {
        $drivers = config('hotel.sms_drivers', []);
        $driver = $setting->sms_driver ?: array_key_first($drivers);

        if (! isset($drivers[$driver])) {
            throw new InvalidArgumentException("Unknown SMS driver [{$driver}].");
        }

        return app($drivers[$driver]);
    }
}
