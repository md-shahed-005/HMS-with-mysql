<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Services\ClientProvisioner;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Create every catalog permission and make sure each existing client has
     * its default roles. Roles a client already has are left unchanged.
     * The permission list lives in App\Support\PermissionCatalog.
     */
    public function run(ClientProvisioner $provisioner): void
    {
        $provisioner->syncPermissions();

        Client::query()->each(fn (Client $client) => $provisioner->provisionRoles($client));
    }
}
