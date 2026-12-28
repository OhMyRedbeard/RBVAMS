<?php

namespace App\Http\Middleware;

use App\Models\Pilot;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends an existing pilot web session as soon as an administrator deactivates
 * the account. The API already rejects inactive pilots on every request.
 */
class EnsurePilotIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $pilot = Auth::guard('pilot')->user();

        if ($pilot instanceof Pilot && ! $pilot->is_active) {
            Auth::guard('pilot')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('pilot.login')
                ->withErrors(['email' => 'This pilot account is inactive. Contact an airline administrator.']);
        }

        return $next($request);
    }
}
