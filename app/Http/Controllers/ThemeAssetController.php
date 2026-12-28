<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves the built-in files of the single base theme (themes/base/assets).
 */
class ThemeAssetController extends Controller
{
    /**
     * Explicit types for the asset kinds the base theme uses. Browsers refuse
     * to apply a stylesheet served as text/plain, and finfo often guesses that
     * for CSS.
     *
     * @var array<string, string>
     */
    private const MIME_TYPES = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'text/javascript; charset=UTF-8',
        'mjs' => 'text/javascript; charset=UTF-8',
        'json' => 'application/json',
        'map' => 'application/json',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'ico' => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'otf' => 'font/otf',
        'txt' => 'text/plain; charset=UTF-8',
        'xml' => 'application/xml; charset=UTF-8',
    ];

    public function __invoke(string $path): BinaryFileResponse
    {
        $relative = str_replace('\\', '/', trim($path));
        $relative = ltrim($relative, '/');

        abort_if($relative === '' || str_contains($relative, '..') || str_contains($relative, "\0"), 404);

        $assetsRoot = realpath(base_path('themes/base/assets'));
        abort_if($assetsRoot === false, 404);

        $target = realpath($assetsRoot.'/'.$relative);

        abort_if(
            $target === false
            || ! is_file($target)
            || ! str_starts_with($target, $assetsRoot.DIRECTORY_SEPARATOR),
            404
        );

        $extension = strtolower(pathinfo($target, PATHINFO_EXTENSION));
        $mime = self::MIME_TYPES[$extension] ?? 'application/octet-stream';

        return response()->file($target, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
