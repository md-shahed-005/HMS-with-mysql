<?php

namespace Modules\Hotel\Models;

use App\Models\Concerns\BelongsToClient;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Hotel\Database\Factories\BookingRoomFactory;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * One room of a booking for one span of dates. The daily rate is copied when
 * the span opens, so later price changes never rewrite the bill.
 */
class BookingRoom extends Model
{
    /** @use HasFactory<BookingRoomFactory> */
    use BelongsToClient, HasFactory, LogsActivity;

    protected $table = 'hotel_booking_rooms';

    protected $fillable = ['room_id', 'start_date', 'end_date', 'daily_rate', 'billed_days_override'];

    protected function casts(): array
    {
        return [
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'daily_rate' => 'decimal:2',
            'billed_days_override' => 'integer',
            'released_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): BookingRoomFactory
    {
        return BookingRoomFactory::new();
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class)->withTrashed();
    }

    public function occupants(): HasMany
    {
        return $this->hasMany(BookingOccupant::class)->orderByDesc('is_primary')->orderBy('id');
    }

    /** Occupants still staying in this room. */
    public function activeOccupants(): HasMany
    {
        return $this->hasMany(BookingOccupant::class)->whereNull('end_date')->orderByDesc('is_primary')->orderBy('id');
    }

    public function isReleased(): bool
    {
        return $this->released_at !== null;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['booking_id', 'room_id', 'start_date', 'end_date', 'daily_rate', 'billed_days_override'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('hotel');
    }
}
