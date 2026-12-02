<?php

namespace Modules\Hotel\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One copied line of a bill. It has no client_id of its own: it is only
 * reached through its invoice, which is client-scoped.
 */
class InvoiceLine extends Model
{
    protected $table = 'hotel_invoice_lines';

    protected $fillable = ['kind', 'description', 'quantity', 'unit_price', 'discount', 'amount', 'sort_order'];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'amount' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
