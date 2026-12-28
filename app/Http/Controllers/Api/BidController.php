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
            ->with(['schedule.departureAirport', 'schedule.arrivalAirport', 'airframeType'])
            ->orderByDesc('id')
            ->get();

        $data = $bookings
            ->filter(fn (Booking $booking): bool => $booking->schedule !== null
                && $booking->schedule->departureAirport !== null
                && $booking->schedule->arrivalAirport !== null)
            ->map(function (Booking $booking) use ($airlineIcao, $airlineName): array {
                $schedule = $booking->schedule;
                $airframe = $booking->airframeType;
                $distance = (int) $schedule->distance_nm;

                $flight = [
                    'id' => $booking->id,
                    'airline_id' => 1,
                    'airline' => [
                        'id' => 1,
                        'icao' => $airlineIcao,
                        'name' => $airlineName,
                    ],
                    'flight_number' => $schedule->numeric_flight_number,
                    'dpt_airport_id' => $schedule->departureAirport->icao,
                    'arr_airport_id' => $schedule->arrivalAirport->icao,
                    'distance' => [
                        'nmi' => $distance,
                        'mi' => round($distance * 1.15078, 1),
                        'km' => round($distance * 1.852, 1),
                    ],
                    'flight_time' => $schedule->estimatedFlightTimeMinutes($airframe),
                    'flight_type' => $schedule->flight_type ?: 'passenger',
                    'subfleets' => $booking->airframe_type_id !== null
                        ? [['id' => (int) $booking->airframe_type_id]]
                        : [],
                ];

                return [
                    'id' => $booking->id,
                    'reference' => $booking->reference,
                    'flight_type' => $schedule->flight_type ?: 'passenger',
                    'flight' => $flight,
                ];
            })
            ->values()
            ->all();

        return ApiResponse::data($data);
    }
}
