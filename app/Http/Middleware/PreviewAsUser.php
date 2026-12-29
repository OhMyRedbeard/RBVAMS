<?php

namespace App\Http\Middleware;

use App\Models\Pilot;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets an administrator browse the public site as a regular visitor. While
 * the preview session flag is set, public helpers treat the visitor as a
 * guest, pilot-only routes redirect to sign-in, and admin pages clear the
 * flag so returning to the admin panel always ends the preview.
 */
class PreviewAsUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession() || $request->session()->get('admin.view_as_user', false) !== true) {
            return $next($request);
        }

        $user = Auth::guard('pilot')->user();

        if (! $user instanceof Pilot || ! $user->is_admin) {
            $request->session()->forget('admin.view_as_user');

            return $next($request);
        }

        if ($request->is('admin', 'admin/*')) {
            // Any admin page ends the preview. Starting a new preview sets the
            // flag again in the controller after this middleware has run.
            $request->session()->forget('admin.view_as_user');

            return $next($request);
        }

        if ($this->requiresPilot($request)) {
            if ($request->expectsJson()) {
                abort(401, 'Please sign in as a pilot to continue.');
            }

            return redirect()->guest(route('pilot.login'));
        }

        return $next($request);
    }

    private function requiresPilot(Request $request): bool
    {
        $route = $request->route();

        if ($route === null) {
            return false;
        }

        foreach ($route->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && ($middleware === 'auth:pilot' || str_starts_with($middleware, 'auth:pilot:'))) {
                return true;
            }
        }

        return false;
    }
}
