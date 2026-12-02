<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out users who are disabled, or whose client is disabled or deleted.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->canSignIn()) {
            return $next($request);
        }

        $message = $user->is_active ? 'Your organization account is disabled.' : 'Your account is disabled.';

        if (! $request->hasSession()) {
            abort(403, $message);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
