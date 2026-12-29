<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureInstalled;
use App\Http\Middleware\PreviewAsUser;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/*
|--------------------------------------------------------------------------
| Installer bootstrap
|--------------------------------------------------------------------------
|
| Before RBVAMS is installed, the web installer needs a working application
| key so it can start a session and show its forms. If no key exists yet, we
| create a temporary .env from .env.example (or add a key to the existing
| file) before Laravel loads its configuration.
|
*/
$rbvamsRoot = dirname(__DIR__);
$rbvamsEnvPath = $rbvamsRoot.'/.env';
$rbvamsLockPath = $rbvamsRoot.'/storage/app/installed.lock';

if (! is_file($rbvamsLockPath)) {
    $rbvamsEnv = is_file($rbvamsEnvPath)
        ? (string) file_get_contents($rbvamsEnvPath)
        : (is_file($rbvamsRoot.'/.env.example') ? (string) file_get_contents($rbvamsRoot.'/.env.example') : '');

    $rbvamsServerKey = $_SERVER['APP_KEY'] ?? $_ENV['APP_KEY'] ?? getenv('APP_KEY');
    $rbvamsServerKey = is_string($rbvamsServerKey) && preg_match('/^base64:\S+$/', $rbvamsServerKey);

    if (! preg_match('/^APP_KEY=base64:\S+$/m', $rbvamsEnv) && ! $rbvamsServerKey) {
        $rbvamsKey = 'base64:'.base64_encode(random_bytes(32));
        $rbvamsEnv = preg_match('/^APP_KEY=.*$/m', $rbvamsEnv)
            ? (string) preg_replace('/^APP_KEY=.*$/m', 'APP_KEY='.$rbvamsKey, $rbvamsEnv, 1)
            : rtrim($rbvamsEnv)."\nAPP_KEY=".$rbvamsKey."\n";

        $canWrite = is_file($rbvamsEnvPath) ? is_writable($rbvamsEnvPath) : is_writable($rbvamsRoot);

        if (! $canWrite || @file_put_contents($rbvamsEnvPath, $rbvamsEnv, LOCK_EX) === false) {
            // Show a clear message instead of a framework error page when the
            // host does not let PHP write the environment file.
            http_response_code(503);
            header('Content-Type: text/html; charset=utf-8');
            echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>RBVAMS setup</title></head>'
                .'<body style="font-family: system-ui, sans-serif; max-width: 40rem; margin: 3rem auto; padding: 0 1rem; line-height: 1.6;">'
                .'<h1>RBVAMS cannot write the .env file</h1>'
                .'<p>RBVAMS needs to save an application key in the <code>.env</code> file in the project folder before the installer can start.</p>'
                .'<p>Make the <code>.env</code> file writable, or make the project folder writable if <code>.env</code> does not exist yet. You can do this in your hosting control panel or file manager. Then reload this page.</p>'
                .'</body></html>';
            exit;
        }
    }

    unset($rbvamsEnv, $rbvamsKey, $canWrite, $rbvamsServerKey);
}

unset($rbvamsRoot, $rbvamsEnvPath, $rbvamsLockPath);

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Honour X-Forwarded-* headers from reverse proxies and preview hosts so
        // generated links and assets use the public site address.
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            EnsureInstalled::class,
            PreviewAsUser::class,
        ]);

        $middleware->alias([
            'admin' => EnsureAdmin::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request) {
            $route = $request->route();
            $middleware = $route !== null ? $route->gatherMiddleware() : [];
            $usesPilotGuard = collect($middleware)->contains(
                fn ($item) => is_string($item) && ($item === 'auth:pilot' || str_starts_with($item, 'auth:pilot:')),
            );
            $isAdminRoute = $request->is('admin', 'admin/*') || collect($middleware)->contains('admin');

            if ($isAdminRoute) {
                return route('admin.login');
            }

            if ($usesPilotGuard || $request->is('pilot', 'pilot/*')) {
                return route('pilot.login');
            }

            return route('pilot.login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // WingACARS reads {"error":{"message":"..."}} and "details" from failures.
        $exceptions->render(function (ValidationException $exception, Request $request) {
            if ($request->is('api/*')) {
                $errors = $exception->errors();

                return response()->json([
                    'error' => ['message' => collect($errors)->flatten()->first() ?? $exception->getMessage()],
                    'details' => $errors,
                    'errors' => $errors,
                ], 422);
            }
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['error' => ['message' => 'Unauthenticated.']], 401);
            }
        });

        $exceptions->render(function (ModelNotFoundException $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['error' => ['message' => 'Not found.']], 404);
            }
        });

        // Route model binding and unknown API paths throw NotFoundHttpException,
        // so keep the WingACARS error shape there too instead of Laravel's raw 404.
        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['error' => ['message' => 'Not found.']], 404);
            }
        });
    })->create();
