<?php

namespace Modules\Hotel\Models;

use App\Models\Concerns\BelongsToClient;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Hotel\Enums\ChargeType;
use Modules\Hotel\Support\Money;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * One add-on line of a booking's running bill. The item's name and price are
 * copied when the line is added. Lines are voided, never deleted.
 */
class BookingCharge extends Model
{
    use BelongsToClient, LogsActivity;

    protected $table = 'hotel_booking_charges';

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'type' => ChargeType::class,
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'amount' => 'decimal:2',
            'returned_qty' => 'decimal:2',
            'lost_qty' => 'decimal:2',
            'charged_at' => 'immutable_datetime',
            'voided_at' => 'immutable_datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function bookingRoom(): BelongsTo
    {
        return $this->belongsTo(BookingRoom::class);
    }

    public function boarder(): BelongsTo
    {
        return $this->belongsTo(Boarder::class)->withTrashed();
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    /** A returnable item line with pieces still out with the boarder. */
    public function hasUnreturned(): bool
    {
        return ! $this->isVoided()
            && $this->item?->is_returnable
            && Money::compare($this->outstandingQuantity(), '0') > 0;
    }

    /** Pieces still with the boarder: neither returned nor written off as lost. */
    public function outstandingQuantity(): string
    {
        return Money::subtract(Money::subtract($this->quantity, $this->returned_qty), $this->lost_qty ?? '0');
    }

    public function scopeNotVoided(Builder $query): Builder
    {
        return $query->whereNull('voided_at');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['booking_id', 'description', 'quantity', 'unit_price', 'discount', 'amount', 'returned_qty', 'lost_qty', 'voided_at', 'void_reason'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('hotel');
    }
}
