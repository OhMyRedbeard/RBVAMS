<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AirframeType;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class FleetController extends Controller
{
    public function index(): JsonResponse
    {
        $airframes = AirframeType::query()
            ->orderBy('manufacturer')
            ->orderBy('name')
            ->get();

        $data = $airframes->map(fn (AirframeType $airframe): array => [
            'id' => $airframe->id,
            'name' => $airframe->full_name,
            'aircraft' => [[
                'id' => $airframe->id,
                'registration' => $airframe->icao_code,
                'name' => $airframe->short_name,
            ]],
        ])->values()->all();

        return ApiResponse::data($data);
    }
}
