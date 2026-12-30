<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BidController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var \App\Models\Pilot $pilot */
        $pilot = $request->attributes->get('api_pilot');

        $airlineIcao = strtoupper((string) setting('airline.icao', 'RBV')) ?: 'RBV';
        $airlineName = (string) setting('airline.name', 'Redbeard Virtual Airlines');

        $bookings = Booking::query()
            ->where('pilot_id', $pilot->id)
            ->whereNull('pirep_id')
            ->with(['departureAirport', 'arrivalAirport', 'airframeType'])
            ->orderByDesc('id')
            ->get();

        $data = $bookings
            ->filter(fn (Booking $booking): bool => $booking->departureAirport !== null
                && $booking->arrivalAirport !== null)
            ->map(function (Booking $booking) use ($airlineIcao, $airlineName): array {
                $departure = $booking->departureAirport;
                $arrival = $booking->arrivalAirport;
                $airframe = $booking->airframeType;
                $distance = (int) $booking->distance_nm;
                $flightType = $booking->flight_type ?: 'passenger';

                $flight = [
                    'id' => $booking->id,
                    'airline_id' => 1,
                    'airline' => [
                        'id' => 1,
                        'icao' => $airlineIcao,
                        'name' => $airlineName,
                    ],
                    'flight_number' => $booking->numericFlightNumber(),
                    'dpt_airport_id' => $departure->icao,
                    'arr_airport_id' => $arrival->icao,
                    'distance' => [
                        'nmi' => $distance,
                        'mi' => round($distance * 1.15078, 1),
                        'km' => round($distance * 1.852, 1),
                    ],
                    'flight_time' => $booking->estimatedFlightTimeMinutes($airframe),
                    'flight_type' => $flightType,
                    'subfleets' => $booking->airframe_type_id !== null
                        ? [['id' => (int) $booking->airframe_type_id]]
                        : [],
                ];

                return [
                    'id' => $booking->id,
                    'reference' => $booking->reference,
                    'flight_type' => $flightType,
                    'flight' => $flight,
                ];
            })
            ->values()
            ->all();

        return ApiResponse::data($data);
    }
}
