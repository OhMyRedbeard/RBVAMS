<?php

namespace App\Http\Controllers;

use App\Services\Appearance;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves uploaded appearance images from storage/app/public/appearance.
 * Files are streamed through the app so no storage symlink is required.
 */
class MediaController extends Controller
{
    private const MIME_TYPES = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'ico' => 'image/x-icon',
    ];

    public function __invoke(string $file): BinaryFileResponse
    {
        abort_unless(preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $file) === 1, 404);

        $disk = Storage::disk(Appearance::DISK);
        $path = Appearance::UPLOAD_DIRECTORY.'/'.$file;

        abort_unless($disk->exists($path), 404);

        $fullPath = $disk->path($path);
        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $mime = self::MIME_TYPES[$extension] ?? 'application/octet-stream';

        return response()->file($fullPath, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
