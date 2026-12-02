<?php

namespace Modules\Hotel\Services\Sms;

use App\Models\Client;
use Modules\Hotel\Enums\SmsEvent;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\HotelSetting;
use Modules\Hotel\Notifications\HotelSmsNotification;

/**
 * Sends the booking's paying boarder an SMS for an event, with the standard
 * placeholders filled in. Does nothing (and queues nothing) while the client
 * has SMS switched off.
 */
class HotelSms
{
    /**
     * @param  array<string, scalar|null>  $extra  Event values such as amount, balance, total
     */
    public function forBooking(Booking $booking, SmsEvent $event, array $extra = []): void
    {
        $setting = HotelSetting::forClient($booking->client_id);

        if (! $setting->sms_enabled) {
            return;
        }

        $booking = $booking->fresh(['primaryBoarder', 'activeBookingRooms.room']) ?? $booking;
        $boarder = $booking->primaryBoarder;

        if ($boarder === null || blank($boarder->phone)) {
            return;
        }

        $money = fn ($amount) => $setting->currency_symbol.number_format((float) $amount, 2);
        $rooms = $booking->activeBookingRooms->isNotEmpty()
            ? $booking->activeBookingRooms
            : $booking->bookingRooms()->withoutGlobalScopes()->with('room')->get();

        $variables = [
            'name' => $boarder->name,
            'booking_no' => $booking->booking_no,
            'room' => $rooms->map(fn ($span) => $span->room?->room_number)->filter()->unique()->implode(', '),
            'hotel' => Client::query()->whereKey($booking->client_id)->value('name'),
            'check_in' => $booking->check_in_date->format('d M Y'),
            'check_out' => $booking->check_out_date?->format('d M Y') ?? '',
        ] + array_map(fn ($value) => is_numeric($value) ? $money($value) : $value, $extra);

        $boarder->notify(new HotelSmsNotification(new SmsMessage(
            clientId: $booking->client_id,
            event: $event,
            variables: $variables,
            relatedType: $booking->getMorphClass(),
            relatedId: $booking->id,
        )));
    }
}
