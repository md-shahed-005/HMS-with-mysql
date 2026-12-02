<?php

namespace Modules\Hotel\Models;

use App\Models\Concerns\BelongsToClient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One boarder staying in one booking room. end_date is null while they stay.
 */
class BookingOccupant extends Model
{
    use BelongsToClient;

    protected $table = 'hotel_booking_occupants';

    protected $fillable = ['boarder_id', 'start_date', 'end_date', 'is_primary'];

    protected function casts(): array
    {
        return [
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'is_primary' => 'boolean',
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
}
