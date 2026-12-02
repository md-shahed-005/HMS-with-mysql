<?php

namespace Modules\Hotel\Services\Sms;

use Modules\Hotel\Models\HotelSetting;

/**
 * An SMS provider. Each client picks a driver and stores its own credentials
 * (encrypted) in hotel_settings; the gateway receives them on every send.
 */
interface SmsGateway
{
    public function send(string $to, string $message, HotelSetting $setting): SmsResult;
}
