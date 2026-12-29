<?php

namespace App\Http\Middleware;

use App\Models\Pilot;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only administrator accounts may use the admin panel. A regular signed-in
 * pilot gets a 403, so admin routes are never exposed to general users.
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('pilot')->user();

        if ($user instanceof Pilot && $user->is_active === false) {
            Auth::guard('pilot')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('admin.login')
                ->withErrors(['email' => 'This administrator account is inactive. Contact another airline administrator.']);
        }

        if (! $user instanceof Pilot || ! $user->is_admin) {
            abort(403, 'This area is for administrators.');
        }

        return $next($request);
    }
}
