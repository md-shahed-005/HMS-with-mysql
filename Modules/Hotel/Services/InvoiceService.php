<?php

namespace Modules\Hotel\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Hotel\Enums\BookingStatus;
use Modules\Hotel\Enums\InvoiceType;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\Invoice;
use Modules\Hotel\Support\Folio;

/**
 * Bills are snapshots: they copy the running bill's numbers and lines at one
 * moment and never change afterwards (they can only be voided).
 */
class InvoiceService
{
    public function __construct(
        private FolioCalculator $folio,
        private SequenceGenerator $sequences,
        private StayCalculator $stay,
    ) {}

    /** An interim bill: what is owed so far. Changes nothing on the booking. */
    public function interim(Booking $booking, ?User $user = null): Invoice
    {
        if (! $booking->status->holdsRooms()) {
            throw ValidationException::withMessages(['booking' => __('hotel::hotel.not_allowed_in_status', ['status' => $booking->status->label()])]);
        }

        $booking = $booking->fresh();

        return $this->issue($booking, InvoiceType::Interim, $this->folio->calculate($booking), $this->stay->today($booking->client_id), $user);
    }

    /** The final bill, issued once the booking is checked out. */
    public function final(Booking $booking, ?User $user = null): Invoice
    {
        $booking = $booking->fresh();

        if ($booking->status !== BookingStatus::CheckedOut) {
            throw ValidationException::withMessages(['booking' => __('hotel::hotel.not_allowed_in_status', ['status' => $booking->status->label()])]);
        }

        return $this->issue($booking, InvoiceType::Final, $this->folio->calculate($booking), $booking->check_out_date, $user);
    }

    public function void(Invoice $invoice, string $reason): Invoice
    {
        if ($invoice->isVoided()) {
            throw ValidationException::withMessages(['void_reason' => __('hotel::hotel.invoice_already_voided')]);
        }

        $invoice->forceFill(['voided_at' => now(), 'void_reason' => $reason])->save();

        return $invoice;
    }

    private function issue(Booking $booking, InvoiceType $type, Folio $folio, CarbonImmutable $periodEnd, ?User $user): Invoice
    {
        return DB::transaction(function () use ($booking, $type, $folio, $periodEnd, $user) {
            $invoice = new Invoice;
            $invoice->forceFill([
                'client_id' => $booking->client_id,
                'invoice_no' => $this->sequences->next('invoice', $booking->client_id),
                'booking_id' => $booking->id,
                'type' => $type,
                'period_start' => $booking->check_in_date,
                'period_end' => $periodEnd->max($booking->check_in_date),
                'room_total' => $folio->roomTotal,
                'charges_total' => $folio->chargesTotal,
                'discount' => $folio->discount,
                'service_charge_percent' => $folio->serviceChargePercent,
                'service_charge' => $folio->serviceCharge,
                'vat_percent' => $folio->vatPercent,
                'vat' => $folio->vat,
                'total' => $folio->total,
                'paid_to_date' => $folio->paid,
                'balance' => $folio->balance,
                'deposit_held' => $folio->depositHeld,
                'issued_at' => now(),
                'issued_by' => $user?->id,
            ])->save();

            foreach ($folio->lines as $position => $line) {
                $invoice->lines()->create($line + ['sort_order' => $position + 1]);
            }

            return $invoice;
        });
    }
}
