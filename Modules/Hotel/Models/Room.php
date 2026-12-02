<?php

namespace Modules\Hotel\Models;

use App\Models\Concerns\BelongsToClient;
use App\Models\Concerns\HasAttachments;
use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Hotel\Database\Factories\RoomFactory;
use Modules\Hotel\Enums\RoomStatus;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A bookable room. Rooms are always booked whole; `status` only says whether
 * the room can be used at all, availability comes from bookings.
 *
 * Photos and video files are core attachments; `youtube_videos` holds YouTube video ids.
 */
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use BelongsToClient, HasAttachments, HasFactory, LogsActivity, Searchable, SoftDeletes;

    protected $table = 'hotel_rooms';

    protected $fillable = [
        'room_type_id', 'room_number', 'block', 'floor', 'capacity', 'daily_rate',
        'features', 'youtube_videos', 'status', 'notes',
    ];

    protected $attributes = [
        'capacity' => 1,
        'status' => 'active',
    ];

    protected array $searchable = ['room_number', 'block', 'floor'];

    protected array $sortable = ['id', 'room_number', 'block', 'floor', 'capacity', 'created_at'];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'daily_rate' => 'decimal:2',
            'features' => 'array',
            'youtube_videos' => 'array',
            'status' => RoomStatus::class,
        ];
    }

    protected static function newFactory(): RoomFactory
    {
        return RoomFactory::new();
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    /** Uploaded photos, oldest first (the first one is the cover). */
    public function images(): MorphMany
    {
        return $this->attachments()->where('mime', 'like', 'image/%')->oldest('id');
    }

    /** Uploaded video files, oldest first. */
    public function videos(): MorphMany
    {
        return $this->attachments()->where('mime', 'like', 'video/%')->oldest('id');
    }

    /** Folder for this room's photos and videos on the public disk. */
    public function mediaDirectory(): string
    {
        return "hotel/{$this->client_id}/rooms/{$this->id}";
    }

    /** The room's own daily rate, or its room type's rate when it has none. */
    public function effectiveDailyRate(): string
    {
        return $this->daily_rate ?? $this->roomType?->default_daily_rate ?? '0.00';
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['room_type_id', 'room_number', 'block', 'floor', 'capacity', 'daily_rate', 'youtube_videos', 'status'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('hotel');
    }
}
