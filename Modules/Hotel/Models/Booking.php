<?php

namespace Modules\Hotel\Models;

use App\Models\Concerns\BelongsToClient;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Hotel\Database\Factories\BookingFactory;
use Modules\Hotel\Enums\BookingSource;
use Modules\Hotel\Enums\BookingStatus;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A stay: one or more rooms from check-in to check-out (or open-ended), and
 * later its running bill. VAT and service charge rates are copied from the
 * client's settings when the booking is made.
 */
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use BelongsToClient, HasFactory, LogsActivity, SoftDeletes;

    protected $table = 'hotel_bookings';

    protected $fillable = [
        'primary_boarder_id', 'check_in_date', 'check_out_date', 'source', 'notes',
    ];

    protected $attributes = [
        'status' => 'reserved',
        'discount' => 0,
        'vat_percent' => 0,
        'service_charge_percent' => 0,
        'vat_on_service_charge' => false,
    ];

    protected function casts(): array
    {
        return [
            'check_in_date' => 'immutable_date',
            'check_out_date' => 'immutable_date',
            'checked_in_at' => 'immutable_datetime',
            'checked_out_at' => 'immutable_datetime',
            'status' => BookingStatus::class,
            'source' => BookingSource::class,
            'discount' => 'decimal:2',
            'vat_percent' => 'decimal:2',
            'service_charge_percent' => 'decimal:2',
            'vat_on_service_charge' => 'boolean',
        ];
    }

    protected static function newFactory(): BookingFactory
    {
        return BookingFactory::new();
    }

    public function primaryBoarder(): BelongsTo
    {
        return $this->belongsTo(Boarder::class, 'primary_boarder_id')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Every room span, including ones closed by a transfer. */
    public function bookingRooms(): HasMany
    {
        return $this->hasMany(BookingRoom::class)->orderBy('start_date')->orderBy('id');
    }

    /** Room spans not yet closed by a transfer or check-out. */
    public function activeBookingRooms(): HasMany
    {
        return $this->hasMany(BookingRoom::class)->whereNull('released_at')->orderBy('id');
    }

    public function occupants(): HasMany
    {
        return $this->hasMany(BookingOccupant::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('paid_at')->orderBy('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->orderBy('issued_at')->orderBy('id');
    }

    /** Add-on lines of the running bill, voided ones included. */
    public function charges(): HasMany
    {
        return $this->hasMany(BookingCharge::class)->orderBy('charged_at')->orderBy('id');
    }

    public function isOpenStay(): bool
    {
        return $this->check_out_date === null;
    }

    /** Bookings that hold their rooms (reserved or checked in). */
    public function scopeHoldingRooms(Builder $query): Builder
    {
        return $query->whereIn('status', BookingStatus::roomHoldingValues());
    }

    /** Search by booking number or the primary boarder's name, phone or code. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $inner) use ($term) {
            $inner->where('booking_no', 'like', "%{$term}%")
                ->orWhereHas('primaryBoarder', fn (Builder $boarder) => $boarder
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%"));
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['booking_no', 'status', 'check_in_date', 'check_out_date', 'cancel_reason'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('hotel');
    }
}
