<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

class ApiResponse
{
    public static function data(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $data], $status);
    }

    /**
     * @param  array<string, mixed>|null  $details
     */
    public static function error(string $message, int $status = 422, ?array $details = null): JsonResponse
    {
        $payload = ['error' => ['message' => $message]];

        if ($details !== null) {
            $payload['details'] = $details;
        }

        return response()->json($payload, $status);
    }
}
