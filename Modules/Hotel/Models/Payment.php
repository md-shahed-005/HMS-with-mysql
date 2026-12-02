<?php

namespace Modules\Hotel\Models;

use App\Models\Concerns\BelongsToClient;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Hotel\Enums\PaymentMethod;
use Modules\Hotel\Enums\PaymentType;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Money in or out of a booking, with its own receipt number. Payments are
 * never edited; a mistake is corrected with a refund.
 */
class Payment extends Model
{
    use BelongsToClient, LogsActivity;

    protected $table = 'hotel_payments';

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'type' => PaymentType::class,
            'method' => PaymentMethod::class,
            'amount' => 'decimal:2',
            'paid_at' => 'immutable_datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class)->withTrashed();
    }

    public function boarder(): BelongsTo
    {
        return $this->belongsTo(Boarder::class)->withTrashed();
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['receipt_no', 'booking_id', 'type', 'method', 'amount'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('hotel');
    }
}
