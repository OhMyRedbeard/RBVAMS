<?php

namespace App\Http\Middleware;

use App\Services\Installation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInstalled
{
    public function __construct(private readonly Installation $installation) {}

    /**
     * Send visitors to the installer until RBVAMS is installed, and close the
     * installer once installation is complete.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $installed = $this->installation->isInstalled();
        $isInstaller = $request->is('install', 'install/*');

        if (! $installed && ! $isInstaller) {
            return redirect()->route('install.requirements');
        }

        if ($installed && $isInstaller && ! $request->routeIs('install.complete')) {
            return redirect()->route('home');
        }

        return $next($request);
    }
}
