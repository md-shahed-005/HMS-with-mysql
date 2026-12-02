<?php

namespace Modules\Hotel\Enums;

/**
 * Moments the module can text a boarder. Each has an editable template per
 * client; {placeholders} are filled in when the message is sent.
 */
enum SmsEvent: string
{
    case BookingConfirmed = 'booking_confirmed';
    case CheckedIn = 'checked_in';
    case CheckedOut = 'checked_out';
    case PaymentReceived = 'payment_received';
    case DueReminder = 'due_reminder';

    public function label(): string
    {
        return __('hotel::hotel.sms_event.'.$this->value);
    }

    /** The message a new client starts with. */
    public function defaultBody(): string
    {
        return match ($this) {
            self::BookingConfirmed => 'Dear {name}, your booking {booking_no} at {hotel} is confirmed for {check_in}. Room: {room}.',
            self::CheckedIn => 'Welcome to {hotel}, {name}! You are in room {room}. Booking {booking_no}.',
            self::CheckedOut => 'Thank you for staying at {hotel}, {name}. Total bill: {total}. Balance: {balance}.',
            self::PaymentReceived => 'Received {amount} for booking {booking_no}. Balance: {balance}. - {hotel}',
            self::DueReminder => 'Dear {name}, {balance} is due on booking {booking_no} at {hotel}. Please pay at the front desk.',
        };
    }

    /**
     * Placeholders this event's messages can use.
     *
     * @return list<string>
     */
    public function placeholders(): array
    {
        $common = ['name', 'booking_no', 'room', 'hotel', 'check_in', 'check_out'];

        return match ($this) {
            self::BookingConfirmed, self::CheckedIn => $common,
            self::CheckedOut => [...$common, 'total', 'balance'],
            self::PaymentReceived => [...$common, 'amount', 'balance'],
            self::DueReminder => [...$common, 'balance'],
        };
    }
}
