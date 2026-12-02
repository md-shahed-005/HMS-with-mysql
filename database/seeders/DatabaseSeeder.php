<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\User;
use App\Services\ClientProvisioner;
use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(ClientProvisioner $provisioner): void
    {
        // Production-safe: always create the super client and its owner account.
        $superClient = Client::super() ?? $this->createSuperClient();

        $this->call(RolesAndPermissionsSeeder::class);

        $admin = User::withoutGlobalScopes()->firstOrNew(['email' => env('ADMIN_EMAIL', 'admin@example.com')]);

        if (! $admin->exists) {
            $admin->fill(['name' => 'Super Admin', 'password' => env('ADMIN_PASSWORD', 'ChangeMe!123')]);
            $admin->client_id = $superClient->id;
            $admin->email_verified_at = now();
            $admin->save();
        }

        $admin->syncClientRoles(PermissionCatalog::SUPER_ADMIN_ROLE);

        // Demo data only outside production.
        if (! app()->environment('production')) {
            $this->seedDemoClients($provisioner);
        }

        // Module seeders (config/modules.php) are chained here
        foreach (array_keys(config('modules.enabled', [])) as $name) {
            $seeder = "Modules\\{$name}\\Database\\Seeders\\{$name}DatabaseSeeder";
            if (class_exists($seeder)) {
                $this->call($seeder);
            }
        }
    }

    private function createSuperClient(): Client
    {
        $client = new Client([
            'name' => config('app.name'),
            'email' => env('ADMIN_EMAIL', 'admin@example.com'),
        ]);
        $client->is_super = true;
        $client->save();

        return $client;
    }

    private function seedDemoClients(ClientProvisioner $provisioner): void
    {
        $demoClients = [
            ['name' => 'Acme Corporation', 'primary_color' => '#0f766e', 'admin' => 'admin@acme.test'],
            ['name' => 'Globex Limited', 'primary_color' => '#c2410c', 'admin' => 'admin@globex.test'],
        ];

        foreach ($demoClients as $demo) {
            if (User::withoutGlobalScopes()->where('email', $demo['admin'])->exists()) {
                continue;
            }

            $client = $provisioner->create(
                ['name' => $demo['name'], 'email' => $demo['admin'], 'primary_color' => $demo['primary_color']],
                ['name' => "{$demo['name']} Admin", 'email' => $demo['admin'], 'password' => 'password'],
            );

            User::factory()->count(10)->for($client)->create()
                ->each(fn (User $user) => $user->syncClientRoles(collect(['manager', 'user'])->random()));
        }
    }
}
