<?php

namespace Modules\Hotel\Listeners;

use App\Events\ClientCreated;
use Modules\Hotel\Services\HotelProvisioner;

/**
 * Gives a newly created client its hotel settings and default data.
 */
class ProvisionHotelForClient
{
    public function __construct(private HotelProvisioner $provisioner) {}

    public function handle(ClientCreated $event): void
    {
        $this->provisioner->provision($event->client);
    }
}
