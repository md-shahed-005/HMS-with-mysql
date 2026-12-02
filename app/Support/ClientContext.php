<?php

namespace App\Support;

use App\Models\Client;
use App\Models\User;

/**
 * Holds the client (tenant) the current request runs for.
 *
 * - A normal user is always locked to their own client.
 * - A user of the super client can see every client ("all" mode) or narrow
 *   the view to one client through the client switcher.
 */
class ClientContext
{
    private ?User $user = null;

    private ?Client $actingClient = null;

    private ?Client $viewingClient = null;

    private bool $initialized = false;

    public function initialize(User $user, ?int $requestedClientId = null): void
    {
        $this->user = $user;
        $this->actingClient = $user->client;
        $this->viewingClient = $this->actingClient;
        $this->initialized = true;

        setPermissionsTeamId($user->client_id);

        if ($this->isSuper()) {
            $this->viewingClient = $requestedClientId ? Client::find($requestedClientId) : null;
        }
    }

    /** Forget the current client, e.g. for a guest request. */
    public function reset(): void
    {
        $this->user = null;
        $this->actingClient = null;
        $this->viewingClient = null;
        $this->initialized = false;
    }

    public function isInitialized(): bool
    {
        return $this->initialized;
    }

    /** True when the signed-in user belongs to the super client. */
    public function isSuper(): bool
    {
        return (bool) $this->actingClient?->is_super;
    }

    /** The signed-in user's own client. */
    public function actingClient(): ?Client
    {
        return $this->actingClient;
    }

    /** The client whose data is shown, or null when a super user views all clients. */
    public function viewingClient(): ?Client
    {
        return $this->viewingClient;
    }

    /** True when a super user is looking at every client at once. */
    public function isViewingAll(): bool
    {
        return $this->isSuper() && $this->viewingClient === null;
    }

    /**
     * The client id that tenant queries are filtered by, or null for "no filter".
     *
     * A normal user always gets their own client id, even when their client
     * record is missing, so a broken relation can never widen their access.
     */
    public function scopedClientId(): ?int
    {
        if (! $this->initialized) {
            return null;
        }

        if (! $this->isSuper()) {
            return $this->user->client_id;
        }

        return $this->viewingClient?->id;
    }

    /** Whether a record owned by the given client is visible in this context. */
    public function canAccess(?int $clientId): bool
    {
        $scopedClientId = $this->scopedClientId();

        return $scopedClientId === null || $scopedClientId === $clientId;
    }

    /** The client whose logo and colors should be shown. */
    public function brandingClient(): ?Client
    {
        return $this->viewingClient ?? $this->actingClient;
    }
}
