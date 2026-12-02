<?php

namespace Modules\Hotel\Services\Sms;

use Modules\Hotel\Enums\SmsEvent;

/** What a hotel notification wants to text: the event, its values and what it is about. */
final readonly class SmsMessage
{
    /**
     * @param  array<string, scalar|null>  $variables
     */
    public function __construct(
        public int $clientId,
        public SmsEvent $event,
        public array $variables,
        public ?string $relatedType = null,
        public ?int $relatedId = null,
    ) {}
}
