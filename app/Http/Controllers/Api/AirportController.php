<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class AirportController extends Controller
{
    public function show(string $icao): JsonResponse
    {
        $airport = Airport::query()
            ->where('icao', strtoupper(trim($icao)))
            ->first();

        if ($airport === null) {
            return ApiResponse::error('Airport not found.', 404);
        }

        return ApiResponse::data([
            'icao' => $airport->icao,
            'iata' => $airport->iata,
            'name' => $airport->name,
            'city' => $airport->city,
            'country' => $airport->country,
            'lat' => $airport->latitude,
            'lon' => $airport->longitude,
        ]);
    }
}
