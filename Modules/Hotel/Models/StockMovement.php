<?php

namespace Modules\Hotel\Models;

use App\Models\Concerns\BelongsToClient;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Hotel\Enums\StockMovementType;

/**
 * One line of the stock ledger. Rows are only ever added (see StockService);
 * quantity is signed and balance_after is the item's stock after the move.
 */
class StockMovement extends Model
{
    use BelongsToClient;

    protected $table = 'hotel_stock_movements';

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'quantity' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'unit_cost' => 'decimal:2',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class)->withTrashed();
    }

    public function charge(): BelongsTo
    {
        return $this->belongsTo(BookingCharge::class, 'booking_charge_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
