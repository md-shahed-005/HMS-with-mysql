<?php

namespace Modules\Hotel\Models;

use App\Models\Concerns\BelongsToClient;
use App\Models\Concerns\HasAttachments;
use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;
use Modules\Hotel\Database\Factories\BoarderFactory;
use Modules\Hotel\Enums\Gender;
use Modules\Hotel\Enums\IdType;
use Modules\Hotel\Services\SequenceGenerator;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A person who stays with a client. Boarders never sign in; staff keep their
 * profile. Only name and phone are required. ID scans are private attachments.
 */
class Boarder extends Model
{
    /** @use HasFactory<BoarderFactory> */
    use BelongsToClient, HasAttachments, HasFactory, LogsActivity, Notifiable, Searchable, SoftDeletes;

    protected $table = 'hotel_boarders';

    protected $fillable = [
        'name', 'phone', 'alt_phone', 'email', 'gender', 'date_of_birth',
        'id_type', 'id_number', 'present_address', 'permanent_address', 'occupation',
        'emergency_contact_name', 'emergency_contact_phone', 'photo',
        'is_blacklisted', 'blacklist_reason', 'notes',
    ];

    protected $attributes = [
        'is_blacklisted' => false,
    ];

    protected array $searchable = ['code', 'name', 'phone', 'alt_phone', 'id_number', 'email'];

    protected array $sortable = ['id', 'code', 'name', 'phone', 'created_at'];

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'date_of_birth' => 'date',
            'id_type' => IdType::class,
            'is_blacklisted' => 'boolean',
        ];
    }

    /** Every new boarder gets the client's next code (BRD-00001). */
    protected static function booted(): void
    {
        static::creating(function (Boarder $boarder) {
            if (blank($boarder->code) && $boarder->client_id) {
                $boarder->code = app(SequenceGenerator::class)->next('boarder', $boarder->client_id);
            }
        });
    }

    protected static function newFactory(): BoarderFactory
    {
        return BoarderFactory::new();
    }

    /** Built from the current request's host (not APP_URL), like User::avatar_url. */
    public function getPhotoUrlAttribute(): string
    {
        return $this->photo
            ? asset('storage/'.$this->photo)
            : 'https://ui-avatars.com/api/?background=64748b&color=fff&name='.urlencode($this->name);
    }

    /** The number hotel SMS go to. */
    public function routeNotificationForSms(): ?string
    {
        return $this->phone;
    }

    /** Folder for this boarder's ID scans on the private disk. */
    public function documentDirectory(): string
    {
        return "hotel/{$this->client_id}/boarders/{$this->id}";
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'phone', 'id_type', 'id_number', 'is_blacklisted', 'blacklist_reason'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('hotel');
    }
}
