<?php

namespace Modules\Hotel\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Hotel\Enums\StockMovementType;
use Modules\Hotel\Models\BookingCharge;
use Modules\Hotel\Models\HotelSetting;
use Modules\Hotel\Models\Item;
use Modules\Hotel\Models\StockMovement;
use Modules\Hotel\Support\Money;

/**
 * The only way stock changes. Each move locks the item row, writes a ledger
 * line and updates the cached stock_qty in the same transaction.
 */
class StockService
{
    /**
     * @param  string  $quantity  Positive amount; the type gives the direction (an adjustment keeps its own sign)
     */
    public function move(
        Item $item,
        StockMovementType $type,
        string $quantity,
        ?User $user = null,
        ?string $note = null,
        ?string $unitCost = null,
        ?BookingCharge $charge = null,
    ): StockMovement {
        return DB::transaction(function () use ($item, $type, $quantity, $user, $note, $unitCost, $charge) {
            $item = Item::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($item->id);

            if (! $item->track_stock) {
                $this->fail('item_id', __('hotel::hotel.item_not_tracked', ['item' => $item->name]));
            }

            $signed = match ($type->direction()) {
                1 => Money::round($quantity),
                -1 => Money::negate($quantity),
                default => Money::round($quantity),
            };

            if (Money::compare($signed, '0') === 0) {
                $this->fail('quantity', __('hotel::hotel.quantity_not_zero'));
            }

            $balance = Money::add($item->stock_qty, $signed);

            if (Money::compare($balance, '0') < 0 && Money::compare($signed, '0') < 0 && ! HotelSetting::forClient($item->client_id)->allow_negative_stock) {
                $this->fail('quantity', __('hotel::hotel.not_enough_stock', ['item' => $item->name, 'stock' => $item->stock_qty + 0]));
            }

            $item->forceFill(['stock_qty' => $balance])->save();

            $movement = new StockMovement;
            $movement->forceFill([
                'client_id' => $item->client_id,
                'item_id' => $item->id,
                'type' => $type,
                'quantity' => $signed,
                'balance_after' => $balance,
                'unit_cost' => $unitCost,
                'booking_charge_id' => $charge?->id,
                'note' => $note,
                'created_by' => $user?->id,
            ])->save();

            return $movement;
        });
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
