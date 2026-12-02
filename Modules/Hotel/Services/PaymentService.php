<?php

namespace Modules\Hotel\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Hotel\Enums\BookingStatus;
use Modules\Hotel\Enums\PaymentMethod;
use Modules\Hotel\Enums\PaymentType;
use Modules\Hotel\Enums\SmsEvent;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\Payment;
use Modules\Hotel\Services\Sms\HotelSms;
use Modules\Hotel\Support\Money;

/**
 * Takes money in and gives money back. Each payment gets the client's next
 * receipt number. The booking row is locked so two desks never pay out the
 * same deposit or refund twice.
 */
class PaymentService
{
    public function __construct(private SequenceGenerator $sequences, private FolioCalculator $folio, private HotelSms $sms) {}

    /**
     * @param  array{reference_no?: ?string, notes?: ?string, boarder_id?: ?int}  $details
     * @param  bool  $notify  Text the boarder for money received (off inside check-out, which sends its own SMS)
     */
    public function record(Booking $booking, PaymentType $type, string $amount, PaymentMethod $method = PaymentMethod::Cash, array $details = [], ?User $user = null, bool $notify = true): Payment
    {
        return DB::transaction(function () use ($booking, $type, $amount, $method, $details, $user, $notify) {
            $booking = Booking::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($booking->id);
            $amount = Money::round($amount);

            if (Money::compare($amount, '0') <= 0) {
                $this->fail('amount', __('hotel::hotel.amount_must_be_positive'));
            }

            if (! $method->isEnabled()) {
                $this->fail('method', __('hotel::hotel.method_not_enabled', ['method' => $method->label()]));
            }

            $this->ensureAllowed($booking, $type, $amount);

            $payment = new Payment;
            $payment->forceFill([
                'client_id' => $booking->client_id,
                'receipt_no' => $this->sequences->next('receipt', $booking->client_id),
                'booking_id' => $booking->id,
                'boarder_id' => $details['boarder_id'] ?? $booking->primary_boarder_id,
                'type' => $type,
                'method' => $method,
                'amount' => $amount,
                'reference_no' => $details['reference_no'] ?? null,
                'notes' => $details['notes'] ?? null,
                'paid_at' => now(),
                'received_by' => $user?->id,
            ])->save();

            if ($notify && in_array($type, [PaymentType::Advance, PaymentType::Payment], true)) {
                $this->sms->forBooking($booking, SmsEvent::PaymentReceived, [
                    'amount' => $amount,
                    'balance' => $this->folio->calculate($booking->fresh())->balance,
                ]);
            }

            return $payment;
        });
    }

    /**
     * Deposit and advance taken when booking or checking in. An advance is a
     * "payment" once the guest is in the house.
     */
    public function takeUpfront(Booking $booking, string $deposit, string $advance, ?User $user = null): void
    {
        if (Money::compare($deposit, '0') > 0) {
            $this->record($booking, PaymentType::Deposit, $deposit, PaymentMethod::Cash, [], $user);
        }

        if (Money::compare($advance, '0') > 0) {
            $type = $booking->fresh()->status === BookingStatus::Reserved ? PaymentType::Advance : PaymentType::Payment;
            $this->record($booking, $type, $advance, PaymentMethod::Cash, [], $user);
        }
    }

    /** Rules for each kind of money movement, checked against the current bill. */
    private function ensureAllowed(Booking $booking, PaymentType $type, string $amount): void
    {
        $status = $booking->status;
        $folio = $this->folio->calculate($booking);
        $owedBack = $folio->isOverpaid() ? Money::negate($folio->balance) : '0.00';

        match ($type) {
            PaymentType::Advance => $status === BookingStatus::Reserved
                || $this->fail('type', __('hotel::hotel.advance_only_before_check_in')),
            PaymentType::Payment => in_array($status, [BookingStatus::CheckedIn, BookingStatus::CheckedOut], true)
                || $this->fail('type', __('hotel::hotel.payment_needs_stay')),
            PaymentType::Deposit => $status->holdsRooms()
                || $this->fail('type', __('hotel::hotel.not_allowed_in_status', ['status' => $status->label()])),
            PaymentType::DepositAdjustment, PaymentType::DepositRefund => Money::compare($amount, $folio->depositHeld) <= 0
                || $this->fail('amount', __('hotel::hotel.more_than_deposit', ['held' => $folio->depositHeld])),
            PaymentType::Refund => Money::compare($amount, $owedBack) <= 0
                || $this->fail('amount', __('hotel::hotel.refund_more_than_owed', ['owed' => $owedBack])),
        };

        if ($type === PaymentType::DepositAdjustment && Money::compare($amount, $folio->balance) > 0) {
            $this->fail('amount', __('hotel::hotel.adjustment_more_than_balance', ['balance' => $folio->balance]));
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
