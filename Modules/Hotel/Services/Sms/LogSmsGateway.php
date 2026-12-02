<?php

namespace Modules\Hotel\Services\Sms;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Hotel\Models\HotelSetting;

/**
 * Writes messages to the application log instead of sending them. Used for
 * development and tests until the client's Bangladeshi provider is added.
 */
class LogSmsGateway implements SmsGateway
{
    public function send(string $to, string $message, HotelSetting $setting): SmsResult
    {
        $id = 'log-'.Str::ulid();

        Log::info('Hotel SMS', ['client_id' => $setting->client_id, 'to' => $to, 'sender' => $setting->sms_sender_id, 'message' => $message, 'id' => $id]);

        return SmsResult::sent($id);
    }
}
