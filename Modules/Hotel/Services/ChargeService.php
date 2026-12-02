<?php

namespace Modules\Hotel\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Hotel\Enums\ChargeType;
use Modules\Hotel\Enums\StockMovementType;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\BookingCharge;
use Modules\Hotel\Models\Item;
use Modules\Hotel\Support\Money;

/**
 * Add-on lines on a booking's running bill.
 *
 * Item lines copy the item's name and price. Tracked consumables write a
 * sale to the stock ledger; returnable items are issued and later returned.
 * Voiding a line reverses whatever stock it still holds.
 */
class ChargeService
{
    public function __construct(private StockService $stock) {}

    /**
     * A line for an inventory item. A missing or null unit_price means "the item's own price".
     *
     * @param  array{quantity: string, unit_price?: ?string, discount?: ?string, booking_room_id?: ?int, boarder_id?: ?int}  $line
     */
    public function addItem(Booking $booking, Item $item, array $line, ?User $user = null): BookingCharge
    {
        return DB::transaction(function () use ($booking, $item, $line, $user) {
            $this->ensureOpen($booking);

            if (! $item->is_active) {
                $this->fail('item_id', __('hotel::hotel.item_inactive', ['item' => $item->name]));
            }

            $charge = $this->saveLine($booking, [
                'item_id' => $item->id,
                'type' => ChargeType::Item,
                'description' => $item->name,
                'unit_price' => $line['unit_price'] ?? $item->price,
            ] + $line, $user);

            if ($item->track_stock) {
                $this->stock->move(
                    $item,
                    $item->is_returnable ? StockMovementType::Issue : StockMovementType::Sale,
                    $charge->quantity,
                    $user,
                    $booking->booking_no,
                    charge: $charge,
                );
            }

            return $charge;
        });
    }

    /**
     * A typed line with no inventory item: early check-in, late check-out, damage, other.
     *
     * @param  array{type: ChargeType, description: string, quantity: string, unit_price: string, discount?: ?string, booking_room_id?: ?int, boarder_id?: ?int}  $line
     */
    public function addManual(Booking $booking, array $line, ?User $user = null): BookingCharge
    {
        return DB::transaction(function () use ($booking, $line, $user) {
            $this->ensureOpen($booking);

            return $this->saveLine($booking, ['item_id' => null] + $line, $user);
        });
    }

    /** Some or all pieces of a returnable item came back. */
    public function markReturned(BookingCharge $charge, string $quantity, ?User $user = null): BookingCharge
    {
        return DB::transaction(function () use ($charge, $quantity, $user) {
            $charge = BookingCharge::query()->withoutGlobalScopes()->with(['item', 'booking'])->lockForUpdate()->findOrFail($charge->id);
            $this->ensureOpen($charge->booking);

            if ($charge->isVoided() || ! $charge->item?->is_returnable) {
                $this->fail('quantity', __('hotel::hotel.charge_not_returnable'));
            }

            if (Money::compare($quantity, $charge->outstandingQuantity()) > 0) {
                $this->fail('quantity', __('hotel::hotel.return_too_many', ['max' => $charge->outstandingQuantity() + 0]));
            }

            $this->stock->move($charge->item, StockMovementType::Return, $quantity, $user, $charge->booking->booking_no, charge: $charge);
            $charge->forceFill(['returned_qty' => Money::add($charge->returned_qty, $quantity)])->save();

            return $charge;
        });
    }

    /**
     * Returnable pieces that will not come back (lost or damaged). Stock already
     * went out when they were issued; an optional damage line bills the boarder.
     */
    public function markLost(BookingCharge $charge, string $quantity, string $damageAmount = '0', ?User $user = null): BookingCharge
    {
        return DB::transaction(function () use ($charge, $quantity, $damageAmount, $user) {
            $charge = BookingCharge::query()->withoutGlobalScopes()->with(['item', 'booking'])->lockForUpdate()->findOrFail($charge->id);
            $this->ensureOpen($charge->booking);

            if ($charge->isVoided() || ! $charge->item?->is_returnable) {
                $this->fail('quantity', __('hotel::hotel.charge_not_returnable'));
            }

            if (Money::compare($quantity, $charge->outstandingQuantity()) > 0) {
                $this->fail('quantity', __('hotel::hotel.return_too_many', ['max' => $charge->outstandingQuantity() + 0]));
            }

            $charge->forceFill(['lost_qty' => Money::add($charge->lost_qty, $quantity)])->save();

            if (Money::compare($damageAmount, '0') > 0) {
                $this->saveLine($charge->booking, [
                    'item_id' => null,
                    'type' => ChargeType::Damage,
                    'description' => __('hotel::hotel.lost_line', ['item' => $charge->item->name, 'qty' => $quantity + 0]),
                    'quantity' => '1',
                    'unit_price' => $damageAmount,
                    'booking_room_id' => $charge->booking_room_id,
                    'boarder_id' => $charge->boarder_id,
                ], $user);
            }

            return $charge;
        });
    }

    /** Cancel a wrong line. It stays on record; stock it still holds goes back. */
    public function void(BookingCharge $charge, string $reason, ?User $user = null): BookingCharge
    {
        return DB::transaction(function () use ($charge, $reason, $user) {
            $charge = BookingCharge::query()->withoutGlobalScopes()->with(['item', 'booking'])->lockForUpdate()->findOrFail($charge->id);
            $this->ensureOpen($charge->booking);

            if ($charge->isVoided()) {
                $this->fail('void_reason', __('hotel::hotel.charge_already_voided'));
            }

            $stillOut = $charge->outstandingQuantity();

            if ($charge->item?->track_stock && Money::compare($stillOut, '0') > 0) {
                $this->stock->move(
                    $charge->item,
                    $charge->item->is_returnable ? StockMovementType::Return : StockMovementType::Adjustment,
                    $stillOut,
                    $user,
                    __('hotel::hotel.voided_line', ['booking' => $charge->booking->booking_no]),
                    charge: $charge,
                );
            }

            $charge->forceFill(['voided_at' => now(), 'void_reason' => $reason])->save();

            return $charge;
        });
    }

    /**
     * @param  array<string, mixed>  $line
     */
    private function saveLine(Booking $booking, array $line, ?User $user): BookingCharge
    {
        $quantity = Money::round($line['quantity']);
        $unitPrice = Money::round($line['unit_price']);
        $discount = Money::round($line['discount'] ?? '0');
        $gross = Money::multiply($quantity, $unitPrice);

        if (Money::compare($discount, $gross) > 0) {
            $this->fail('discount', __('hotel::hotel.discount_too_big'));
        }

        $charge = new BookingCharge;
        $charge->forceFill([
            'client_id' => $booking->client_id,
            'booking_id' => $booking->id,
            'booking_room_id' => $line['booking_room_id'] ?? null,
            'boarder_id' => $line['boarder_id'] ?? null,
            'item_id' => $line['item_id'],
            'type' => $line['type'],
            'description' => $line['description'],
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'discount' => $discount,
            'amount' => Money::subtract($gross, $discount),
            'returned_qty' => 0,
            'charged_at' => now(),
            'created_by' => $user?->id,
        ])->save();

        return $charge;
    }

    private function ensureOpen(Booking $booking): void
    {
        if (! $booking->status->holdsRooms()) {
            $this->fail('booking', __('hotel::hotel.not_allowed_in_status', ['status' => $booking->status->label()]));
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
