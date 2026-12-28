<?php

namespace App\Http\Middleware;

use App\Models\Pilot;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticatePilotApi
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('X-API-Key');

        if (! is_string($key) || trim($key) === '') {
            $authorization = $request->header('Authorization');

            if (is_string($authorization) && preg_match('/^Bearer\s+(.+)$/i', trim($authorization), $matches)) {
                $key = $matches[1];
            }
        }

        $pilot = Pilot::findByApiKey($key);

        if ($pilot === null) {
            return response()->json([
                'error' => ['message' => 'Invalid or missing API key.'],
            ], 401);
        }

        if (! $pilot->is_active) {
            return response()->json([
                'error' => ['message' => 'This pilot account is inactive.'],
            ], 403);
        }

        $request->attributes->set('api_pilot', $pilot);

        return $next($request);
    }
}
