<?php

use App\Models\Setting;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('with_permissions_team')) {
    /**
     * Run a callback with Spatie's permission team set to the given client,
     * then restore the previous team. Use it when assigning or looking up
     * roles of a client other than the signed-in user's own.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    function with_permissions_team(?int $clientId, callable $callback): mixed
    {
        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId($clientId);

        try {
            return $callback();
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }
}
