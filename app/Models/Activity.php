<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClient;
use App\Support\ClientContext;
use Spatie\Activitylog\Models\Activity as SpatieActivity;

/**
 * Activity log entry, owned by the client whose data it describes.
 */
class Activity extends SpatieActivity
{
    use BelongsToClient;

    /**
     * Prefer the client of the changed record, then the client of whoever made
     * the change, so a super user editing client B logs the entry under client B.
     */
    protected function resolveClientIdForCreation(): ?int
    {
        $subject = $this->subject;

        if ($subject instanceof Client) {
            return $subject->getKey();
        }

        return $subject?->client_id
            ?? $this->causer?->client_id
            ?? app(ClientContext::class)->actingClient()?->id;
    }
}
