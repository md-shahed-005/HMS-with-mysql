<?php

namespace Modules\Hotel\Models;

use App\Models\Concerns\BelongsToClient;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Hotel\Enums\InvoiceType;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A bill: the running bill's numbers copied at one moment. Interim bills can
 * be printed any time; the final bill is issued at check-out.
 */
class Invoice extends Model
{
    use BelongsToClient, LogsActivity;

    protected $table = 'hotel_invoices';

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'type' => InvoiceType::class,
            'period_start' => 'immutable_date',
            'period_end' => 'immutable_date',
            'room_total' => 'decimal:2',
            'charges_total' => 'decimal:2',
            'discount' => 'decimal:2',
            'service_charge_percent' => 'decimal:2',
            'service_charge' => 'decimal:2',
            'vat_percent' => 'decimal:2',
            'vat' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_to_date' => 'decimal:2',
            'balance' => 'decimal:2',
            'deposit_held' => 'decimal:2',
            'issued_at' => 'immutable_datetime',
            'voided_at' => 'immutable_datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class)->withTrashed();
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class)->orderBy('sort_order')->orderBy('id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['invoice_no', 'booking_id', 'type', 'total', 'balance', 'voided_at', 'void_reason'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('hotel');
    }
}
