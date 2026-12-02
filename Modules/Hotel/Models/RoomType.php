<?php

namespace Modules\Hotel\Models;

use App\Models\Concerns\BelongsToClient;
use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Hotel\Database\Factories\RoomTypeFactory;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A kind of room (Single, Double, Deluxe ...) with its default capacity and daily rate.
 */
class RoomType extends Model
{
    /** @use HasFactory<RoomTypeFactory> */
    use BelongsToClient, HasFactory, LogsActivity, Searchable, SoftDeletes;

    protected $table = 'hotel_room_types';

    protected $fillable = ['name', 'description', 'default_capacity', 'default_daily_rate', 'is_active'];

    protected $attributes = [
        'default_capacity' => 1,
        'default_daily_rate' => 0,
        'is_active' => true,
    ];

    protected array $searchable = ['name', 'description'];

    protected array $sortable = ['id', 'name', 'default_capacity', 'default_daily_rate', 'created_at'];

    protected function casts(): array
    {
        return [
            'default_capacity' => 'integer',
            'default_daily_rate' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): RoomTypeFactory
    {
        return RoomTypeFactory::new();
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'default_capacity', 'default_daily_rate', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('hotel');
    }
}
