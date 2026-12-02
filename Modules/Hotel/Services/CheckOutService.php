<?php

namespace Modules\Hotel\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Hotel\Enums\BookingStatus;
use Modules\Hotel\Enums\PaymentMethod;
use Modules\Hotel\Enums\PaymentType;
use Modules\Hotel\Enums\SmsEvent;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\BookingCharge;
use Modules\Hotel\Models\Invoice;
use Modules\Hotel\Services\Sms\HotelSms;
use Modules\Hotel\Support\Folio;
use Modules\Hotel\Support\Money;

/**
 * Check-out:
 *   1. every returnable item is back or written off,
 *   2. rooms are given back today and the bill is final,
 *   3. the held deposit is used for the bill and/or refunded (all of it),
 *   4. the rest is paid in cash, or overpaid money is refunded,
 *   5. the final bill is issued.
 *
 * Everything runs in one transaction: if any step fails, nothing changes.
 */
class CheckOutService
{
    public function __construct(
        private FolioCalculator $folio,
        private PaymentService $payments,
        private InvoiceService $invoices,
        private StayCalculator $stay,
        private HotelSms $sms,
    ) {}

    /** The date rooms are given back if the guest leaves now. */
    public function checkOutDate(Booking $booking): CarbonImmutable
    {
        return $this->stay->today($booking->client_id);
    }

    /**
     * What check-out would look like now.
     *
     * @return array{folio: Folio, unreturned: Collection<int, BookingCharge>, checkOutDate: CarbonImmutable, suggestedAdjustment: string, suggestedRefund: string, dueAfterDeposit: string}
     */
    public function preview(Booking $booking): array
    {
        $checkOutDate = $this->checkOutDate($booking);
        $folio = $this->folio->calculate($booking->fresh(), $checkOutDate);

        $owed = $folio->owesMoney() ? $folio->balance : '0.00';
        $adjustment = Money::compare($folio->depositHeld, $owed) <= 0 ? $folio->depositHeld : $owed;

        return [
            'folio' => $folio,
            'unreturned' => $this->unreturned($booking),
            'checkOutDate' => $checkOutDate,
            'suggestedAdjustment' => $adjustment,
            'suggestedRefund' => Money::subtract($folio->depositHeld, $adjustment),
            'dueAfterDeposit' => Money::subtract($folio->balance, $adjustment),
        ];
    }

    /**
     * @param  array{deposit_adjustment: string, deposit_refund: string, payment: string, refund: string}  $settlement
     */
    public function complete(Booking $booking, array $settlement, ?User $user = null, bool $mayLeaveDue = false): Invoice
    {
        return DB::transaction(function () use ($booking, $settlement, $user, $mayLeaveDue) {
            $booking = Booking::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($booking->id);

            if ($booking->status !== BookingStatus::CheckedIn) {
                $this->fail('booking', __('hotel::hotel.not_allowed_in_status', ['status' => $booking->status->label()]));
            }

            if ($this->unreturned($booking)->isNotEmpty()) {
                $this->fail('booking', __('hotel::hotel.items_still_out'));
            }

            $this->closeStay($booking, $this->checkOutDate($booking));

            $folio = $this->folio->calculate($booking->fresh());
            $adjustment = Money::round($settlement['deposit_adjustment']);
            $depositRefund = Money::round($settlement['deposit_refund']);

            if (Money::compare(Money::add($adjustment, $depositRefund), $folio->depositHeld) !== 0) {
                $this->fail('deposit_refund', __('hotel::hotel.settle_whole_deposit', ['held' => $folio->depositHeld]));
            }

            $this->recordIfPositive($booking, PaymentType::DepositAdjustment, $adjustment, $user);
            $this->recordIfPositive($booking, PaymentType::DepositRefund, $depositRefund, $user);
            $this->recordIfPositive($booking, PaymentType::Payment, Money::round($settlement['payment']), $user);
            $this->recordIfPositive($booking, PaymentType::Refund, Money::round($settlement['refund']), $user);

            $folio = $this->folio->calculate($booking->fresh());

            if ($folio->isOverpaid()) {
                $this->fail('refund', __('hotel::hotel.refund_the_extra', ['amount' => Money::negate($folio->balance)]));
            }

            if ($folio->owesMoney() && ! $mayLeaveDue) {
                $this->fail('payment', __('hotel::hotel.balance_still_due', ['amount' => $folio->balance]));
            }

            $invoice = $this->invoices->final($booking, $user);
            $this->sms->forBooking($booking, SmsEvent::CheckedOut, ['total' => $invoice->total, 'balance' => $invoice->balance]);

            return $invoice;
        });
    }

    /**
     * Returnable lines still with the boarder.
     *
     * @return Collection<int, BookingCharge>
     */
    public function unreturned(Booking $booking): Collection
    {
        return BookingCharge::query()->withoutGlobalScopes()
            ->with('item')
            ->where('booking_id', $booking->id)
            ->whereNull('voided_at')
            ->get()
            ->filter(fn (BookingCharge $charge) => $charge->hasUnreturned())
            ->values();
    }

    /** Give every room back on the check-out date and mark the booking checked out. */
    private function closeStay(Booking $booking, CarbonImmutable $checkOutDate): void
    {
        foreach ($booking->activeBookingRooms()->withoutGlobalScopes()->get() as $span) {
            $span->forceFill(['end_date' => $checkOutDate->max($span->start_date), 'released_at' => now()])->save();
            $span->occupants()->withoutGlobalScopes()->whereNull('end_date')->update(['end_date' => $checkOutDate->max($span->start_date)->format('Y-m-d')]);
        }

        $booking->forceFill([
            'status' => BookingStatus::CheckedOut,
            'checked_out_at' => now(),
            'check_out_date' => $checkOutDate->max($booking->check_in_date),
        ])->save();
    }

    private function recordIfPositive(Booking $booking, PaymentType $type, string $amount, ?User $user): void
    {
        if (Money::compare($amount, '0') > 0) {
            $this->payments->record($booking, $type, $amount, PaymentMethod::Cash, [], $user, notify: false);
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
