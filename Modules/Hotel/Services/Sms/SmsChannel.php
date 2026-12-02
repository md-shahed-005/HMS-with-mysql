<?php

namespace Modules\Hotel\Services\Sms;

use Illuminate\Notifications\Notification;
use Modules\Hotel\Models\HotelSetting;
use Modules\Hotel\Models\SmsLog;
use Modules\Hotel\Models\SmsTemplate;
use Throwable;

/**
 * Notification channel that texts a boarder through the client's SMS driver
 * and records every attempt in hotel_sms_logs.
 *
 * Nothing is sent when the client has SMS switched off, the event's template
 * is off, or the boarder has no phone number.
 */
class SmsChannel
{
    public function __construct(private SmsGatewayFactory $gateways, private TemplateRenderer $renderer) {}

    public function send(object $notifiable, Notification $notification): ?SmsLog
    {
        /** @var SmsMessage $message */
        $message = $notification->toSms($notifiable);
        $setting = HotelSetting::forClient($message->clientId);
        $phone = $notifiable->routeNotificationFor('sms', $notification);

        if (! $setting->sms_enabled || blank($phone)) {
            return null;
        }

        $template = SmsTemplate::query()->withoutGlobalScopes()
            ->where('client_id', $message->clientId)
            ->where('event', $message->event)
            ->where('is_active', true)
            ->first();

        if ($template === null) {
            return null;
        }

        $log = new SmsLog;
        $log->forceFill([
            'client_id' => $message->clientId,
            'to' => $phone,
            'body' => $this->renderer->render($template->body, $message->variables),
            'event' => $message->event,
            'driver' => $setting->sms_driver ?: array_key_first(config('hotel.sms_drivers', [])),
            'status' => SmsLog::STATUS_QUEUED,
            'related_type' => $message->relatedType,
            'related_id' => $message->relatedId,
        ])->save();

        try {
            $result = $this->gateways->for($setting)->send($phone, $log->body, $setting);
        } catch (Throwable $exception) {
            $result = SmsResult::failed(mb_substr($exception->getMessage(), 0, 250));
        }

        $log->forceFill([
            'status' => $result->sent ? SmsLog::STATUS_SENT : SmsLog::STATUS_FAILED,
            'provider_message_id' => $result->providerMessageId,
            'error' => $result->error,
            'sent_at' => $result->sent ? now() : null,
        ])->save();

        return $log;
    }
}
