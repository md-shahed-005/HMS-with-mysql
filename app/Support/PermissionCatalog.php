<?php

namespace App\Support;

/**
 * Central list of permissions and the default roles every client receives.
 *
 * Permissions are global (shared by all clients); roles are per client.
 */
final class PermissionCatalog
{
    /** Core permissions. Modules add their own through ModulePermissions::register(). */
    public const PERMISSIONS = [
        'users.view', 'users.create', 'users.update', 'users.delete', 'users.export',
        'roles.manage',
        'activity.view',
        'settings.manage',
        'backups.manage',
        'clients.manage',
    ];

    /** Permissions that only users of the super client may ever hold. */
    public const PLATFORM_PERMISSIONS = [
        'clients.manage',
        'backups.manage',
    ];

    /** Role that bypasses every permission check. It only exists inside the super client. */
    public const SUPER_ADMIN_ROLE = 'super-admin';

    /**
     * Default roles created for every new client, keyed by role name.
     * A null value means "every permission the client is allowed to hold".
     *
     * @var array<string, list<string>|null>
     */
    public const DEFAULT_ROLES = [
        'admin' => null,
        'manager' => ['users.view', 'users.create', 'users.update', 'users.export', 'activity.view'],
        'user' => [],
    ];

    /**
     * Core permissions together with every permission registered by a module.
     *
     * @return list<string>
     */
    public static function all(): array
    {
        return array_values(array_unique([...self::PERMISSIONS, ...app(ModulePermissions::class)->all()]));
    }

    /**
     * Core default roles, extended with the roles and permissions modules register.
     * A null value means "every permission the client is allowed to hold".
     *
     * @return array<string, list<string>|null>
     */
    public static function defaultRoles(): array
    {
        $roles = self::DEFAULT_ROLES;

        foreach (app(ModulePermissions::class)->rolesFor() as $name => $permissions) {
            if (array_key_exists($name, $roles) && $roles[$name] === null) {
                continue;
            }

            $roles[$name] = array_values(array_unique([...($roles[$name] ?? []), ...$permissions]));
        }

        return $roles;
    }

    /**
     * Permissions a role inside the given kind of client is allowed to hold.
     *
     * @return list<string>
     */
    public static function assignableTo(bool $isSuperClient): array
    {
        if ($isSuperClient) {
            return self::all();
        }

        return array_values(array_diff(self::all(), self::PLATFORM_PERMISSIONS));
    }

    public static function isPlatformPermission(string $ability): bool
    {
        return in_array($ability, self::PLATFORM_PERMISSIONS, true);
    }
}
