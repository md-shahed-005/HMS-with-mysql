<?php

namespace Modules\Hotel\Models;

use App\Models\Concerns\BelongsToClient;
use Illuminate\Database\Eloquent\Model;
use Modules\Hotel\Enums\SmsEvent;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/** A client's message for one SMS event (Bangla or English). */
class SmsTemplate extends Model
{
    use BelongsToClient, LogsActivity;

    protected $table = 'hotel_sms_templates';

    protected $fillable = ['body', 'is_active'];

    protected function casts(): array
    {
        return [
            'event' => SmsEvent::class,
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['event', 'body', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('hotel');
    }
}
