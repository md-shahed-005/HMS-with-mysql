<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\ClientContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Decides which client the current request belongs to.
 *
 * Runs before route model binding (see bootstrap/app.php) so bound models are
 * already limited to the current client.
 *
 * Super client users pick the client to view with the switcher (stored in the
 * session) or, on the API, with the X-Client-Id header.
 */
class ResolveClientContext
{
    public const SESSION_KEY = 'viewing_client_id';

    public const HEADER = 'X-Client-Id';

    public function __construct(private ClientContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            $this->context->initialize($user, $this->requestedClientId($request));
        } else {
            $this->context->reset();
        }

        return $next($request);
    }

    private function requestedClientId(Request $request): ?int
    {
        $requested = $request->hasSession()
            ? $request->session()->get(self::SESSION_KEY)
            : null;

        $requested ??= $request->header(self::HEADER);

        return filter_var($requested, FILTER_VALIDATE_INT) ?: null;
    }
}
