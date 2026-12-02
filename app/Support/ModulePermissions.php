<?php

namespace App\Support;

/**
 * Permissions and default roles that modules add to the core catalog.
 *
 * Each module registers its list from its service provider. PermissionCatalog
 * merges them with the core permissions, and ClientProvisioner creates them
 * and hands them to every client's default roles.
 */
class ModulePermissions
{
    /** @var list<string> */
    private array $permissions = [];

    /** @var array<string, list<string>> */
    private array $roles = [];

    /**
     * @param  list<string>  $permissions
     * @param  array<string, list<string>>  $roles  Role name => module permissions it gets by default
     */
    public function register(array $permissions, array $roles = []): void
    {
        $this->permissions = array_values(array_unique([...$this->permissions, ...$permissions]));

        foreach ($roles as $name => $rolePermissions) {
            $this->roles[$name] = array_values(array_unique([...($this->roles[$name] ?? []), ...$rolePermissions]));
        }
    }

    /** @return list<string> */
    public function all(): array
    {
        return $this->permissions;
    }

    /** @return array<string, list<string>> */
    public function rolesFor(): array
    {
        return $this->roles;
    }
}
