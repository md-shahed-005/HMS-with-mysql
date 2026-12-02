<?php

namespace App\Models;

use App\Support\ClientContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * A role that belongs to one client (Spatie "teams" with client_id as the team key).
 *
 * There is deliberately no global scope here: Spatie loads roles for
 * permission checks and caching, and a scope would hide a super user's own
 * roles while they view another client. Filter explicitly with inClientContext().
 */
class Role extends SpatieRole
{
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** Only roles of the client the current request is scoped to. */
    public function scopeInClientContext(Builder $query): Builder
    {
        $clientId = app(ClientContext::class)->scopedClientId();

        return $query->when($clientId !== null, fn (Builder $q) => $q->where('client_id', $clientId));
    }

    /** Only roles of one specific client. */
    public function scopeForClient(Builder $query, int $clientId): Builder
    {
        return $query->where('client_id', $clientId);
    }
}
