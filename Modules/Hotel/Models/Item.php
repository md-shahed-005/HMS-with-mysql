<?php

namespace Modules\Hotel\Models;

use App\Models\Concerns\BelongsToClient;
use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Hotel\Database\Factories\ItemFactory;
use Modules\Hotel\Support\Money;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Something a boarder can be charged for: a meal, bed sheet, swimming hour ...
 *
 * - track_stock: keep a stock count, changed only through stock movements.
 * - is_returnable: goes out and comes back (bed sheet, pillow).
 */
class Item extends Model
{
    /** @use HasFactory<ItemFactory> */
    use BelongsToClient, HasFactory, LogsActivity, Searchable, SoftDeletes;

    protected $table = 'hotel_items';

    protected $fillable = ['item_category_id', 'name', 'unit', 'price', 'track_stock', 'is_returnable', 'reorder_level', 'is_active'];

    protected $attributes = [
        'unit' => 'piece',
        'price' => 0,
        'track_stock' => false,
        'is_returnable' => false,
        'stock_qty' => 0,
        'is_active' => true,
    ];

    protected array $searchable = ['name', 'unit'];

    protected array $sortable = ['id', 'name', 'price', 'stock_qty', 'created_at'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'track_stock' => 'boolean',
            'is_returnable' => 'boolean',
            'stock_qty' => 'decimal:2',
            'reorder_level' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): ItemFactory
    {
        return ItemFactory::new();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ItemCategory::class, 'item_category_id')->withTrashed();
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isLowOnStock(): bool
    {
        return $this->track_stock
            && $this->reorder_level !== null
            && Money::compare($this->stock_qty, $this->reorder_level) <= 0;
    }

    /** Tracked items at or below their reorder level. */
    public function scopeLowOnStock(Builder $query): Builder
    {
        return $query->where('track_stock', true)->whereNotNull('reorder_level')->whereColumn('stock_qty', '<=', 'reorder_level');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'price', 'track_stock', 'is_returnable', 'reorder_level', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('hotel');
    }
}
