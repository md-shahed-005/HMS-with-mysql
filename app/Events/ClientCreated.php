<?php

namespace App\Events;

use App\Models\Client;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when ClientProvisioner has created a client with its roles and first admin.
 * Modules listen to it to create the client's own default data.
 */
class ClientCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(public Client $client) {}
}
