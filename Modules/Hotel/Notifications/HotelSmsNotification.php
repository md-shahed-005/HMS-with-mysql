<?php

namespace Modules\Hotel\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Modules\Hotel\Services\Sms\SmsChannel;
use Modules\Hotel\Services\Sms\SmsMessage;

/**
 * A queued SMS to a boarder for one hotel event (booking confirmed, checked
 * in, checked out, payment received, due reminder). It is only queued once
 * the database transaction that caused it has committed.
 */
class HotelSmsNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public SmsMessage $message)
    {
        $this->afterCommit();
    }

    /** @return list<class-string> */
    public function via(object $notifiable): array
    {
        return [SmsChannel::class];
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return $this->message;
    }
}
