<?php

namespace Modules\Hotel\Models;

use App\Models\Concerns\BelongsToClient;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Hotel\Database\Factories\ItemCategoryFactory;

/** A group of inventory items the client defines (Food, Linen & Bedding ...). */
class ItemCategory extends Model
{
    /** @use HasFactory<ItemCategoryFactory> */
    use BelongsToClient, HasFactory, SoftDeletes;

    /** Created for every client; they may rename or delete them. */
    public const DEFAULTS = ['Food', 'Linen & Bedding', 'Recreation', 'Laundry', 'Other'];

    protected $table = 'hotel_item_categories';

    protected $fillable = ['name', 'sort_order'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    protected static function newFactory(): ItemCategoryFactory
    {
        return ItemCategoryFactory::new();
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }
}
