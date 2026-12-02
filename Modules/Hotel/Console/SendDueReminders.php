<?php

namespace Modules\Hotel\Console;

use Illuminate\Console\Command;
use Modules\Hotel\Enums\BookingStatus;
use Modules\Hotel\Enums\SmsEvent;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\HotelSetting;
use Modules\Hotel\Models\SmsLog;
use Modules\Hotel\Services\FolioCalculator;
use Modules\Hotel\Services\Sms\HotelSms;

/**
 * Texts boarders in the house who owe money, at most once every
 * config('hotel.due_reminder_every_days') days per booking. Runs daily.
 */
class SendDueReminders extends Command
{
    protected $signature = 'hotel:send-due-reminders';

    protected $description = 'Send SMS reminders to checked-in boarders with a balance due';

    public function handle(FolioCalculator $folio, HotelSms $sms): int
    {
        $every = max(1, (int) config('hotel.due_reminder_every_days', 3));
        $clientIds = HotelSetting::query()->withoutGlobalScopes()->where('sms_enabled', true)->pluck('client_id');
        $sent = 0;

        Booking::query()->withoutGlobalScopes()
            ->whereIn('client_id', $clientIds)
            ->whereNull('deleted_at')
            ->where('status', BookingStatus::CheckedIn)
            ->each(function (Booking $booking) use ($folio, $sms, $every, &$sent) {
                $balance = $folio->calculate($booking)->balance;

                if ((float) $balance <= 0 || $this->remindedRecently($booking, $every)) {
                    return;
                }

                $sms->forBooking($booking, SmsEvent::DueReminder, ['balance' => $balance]);
                $sent++;
            });

        $this->info("Due reminders queued: {$sent}");

        return self::SUCCESS;
    }

    private function remindedRecently(Booking $booking, int $days): bool
    {
        return SmsLog::query()->withoutGlobalScopes()
            ->where('related_type', $booking->getMorphClass())
            ->where('related_id', $booking->id)
            ->where('event', SmsEvent::DueReminder)
            ->where('created_at', '>', now()->subDays($days))
            ->exists();
    }
}
