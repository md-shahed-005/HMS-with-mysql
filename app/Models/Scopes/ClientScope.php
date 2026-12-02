<?php

namespace App\Models\Scopes;

use App\Support\ClientContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Limits tenant-owned models to the client of the current request.
 */
class ClientScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        $clientId = app(ClientContext::class)->scopedClientId();

        if ($clientId !== null) {
            $builder->where($model->qualifyColumn('client_id'), $clientId);
        }
    }
}
