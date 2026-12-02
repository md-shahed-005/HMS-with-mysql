<?php

namespace App\Models\Concerns;

use App\Models\Client;
use App\Models\Scopes\ClientScope;
use App\Support\ClientContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Marks a model as owned by a client (tenant).
 *
 * - Queries only return rows of the current client (see ClientScope).
 * - New rows get the current client's id when none is set.
 */
trait BelongsToClient
{
    public static function bootBelongsToClient(): void
    {
        static::addGlobalScope(new ClientScope);

        static::creating(function (Model $model) {
            if (blank($model->client_id)) {
                $model->client_id = $model->resolveClientIdForCreation();
            }
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** The client id given to a new row that has none. */
    protected function resolveClientIdForCreation(): ?int
    {
        return app(ClientContext::class)->scopedClientId();
    }
}
