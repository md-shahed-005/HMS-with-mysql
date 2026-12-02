<?php

namespace App\Services;

use App\Events\ClientCreated;
use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Sets up new clients: their default roles and their first admin account.
 *
 * Bound as a scoped instance, so one seeder run shares one provisioner and
 * remembers which permissions it created during that run.
 */
class ClientProvisioner
{
    /** @var list<string> Permissions created by this provisioner, e.g. by a newly installed module. */
    private array $createdPermissions = [];

    /** Make sure every catalog permission (core and modules) exists. Safe to run repeatedly. */
    public function syncPermissions(): void
    {
        foreach (PermissionCatalog::all() as $name) {
            if (Permission::findOrCreate($name, 'web')->wasRecentlyCreated) {
                $this->createdPermissions[] = $name;
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Create the client's default roles (core and modules).
     *
     * A role that already exists keeps the client's own changes. It only
     * receives those of its default permissions that were created during this
     * run, so the admin of an existing client gets a newly installed module.
     */
    public function provisionRoles(Client $client): void
    {
        $this->syncPermissions();

        $roles = PermissionCatalog::defaultRoles();

        if ($client->is_super) {
            $roles = [PermissionCatalog::SUPER_ADMIN_ROLE => []] + $roles;
        }

        $assignable = PermissionCatalog::assignableTo($client->is_super);

        with_permissions_team($client->id, function () use ($roles, $assignable) {
            foreach ($roles as $name => $permissions) {
                $role = Role::findOrCreate($name, 'web');
                $defaults = array_values(array_intersect($permissions ?? $assignable, $assignable));

                if ($role->wasRecentlyCreated) {
                    $role->syncPermissions($defaults);

                    continue;
                }

                $newDefaults = array_values(array_intersect($defaults, $this->createdPermissions));

                if ($newDefaults !== []) {
                    $role->givePermissionTo($newDefaults);
                }
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Create a client together with its default roles and first admin user.
     *
     * @param  array<string, mixed>  $clientAttributes
     * @param  array{name: string, email: string, password: string}  $admin
     */
    public function create(array $clientAttributes, array $admin): Client
    {
        return DB::transaction(function () use ($clientAttributes, $admin) {
            $client = Client::create($clientAttributes);

            $this->provisionRoles($client);

            $user = new User([
                'name' => $admin['name'],
                'email' => $admin['email'],
                'password' => $admin['password'],
                'locale' => config('app.locale'),
                'is_active' => true,
            ]);
            $user->client_id = $client->id;
            $user->email_verified_at = now();
            $user->save();

            $user->syncClientRoles('admin');

            ClientCreated::dispatch($client);

            return $client;
        });
    }
}
