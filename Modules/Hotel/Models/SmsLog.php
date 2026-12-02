<?php

namespace Modules\Hotel\Models;

use App\Models\Concerns\BelongsToClient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Modules\Hotel\Enums\SmsEvent;

/** One SMS the module tried to send, and how it went. */
class SmsLog extends Model
{
    use BelongsToClient;

    public const STATUS_QUEUED = 'queued';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    protected $table = 'hotel_sms_logs';

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'event' => SmsEvent::class,
            'sent_at' => 'immutable_datetime',
        ];
    }

    public function related(): MorphTo
    {
        return $this->morphTo();
    }
}
