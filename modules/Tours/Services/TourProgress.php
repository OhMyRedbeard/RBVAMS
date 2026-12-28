<?php

namespace Modules\Tours\Services;

use App\Models\Pilot;
use App\Services\PilotService;
use Modules\Tours\Models\Tour;

/**
 * Compares a pilot's approved PIREPs with the legs of a tour.
 */
class TourProgress
{
    public function __construct(private readonly PilotService $pilots) {}

    /**
     * @param  array<string, int>|null  $routes  Optional preloaded route counts for the pilot.
     * @return array{completed: int, total: int, legs: array<int, array{leg: \Modules\Tours\Models\TourLeg, done: bool, flights: int}>}
     */
    public function forPilot(Tour $tour, Pilot|int|null $pilot, ?array $routes = null): array
    {
        $pilotId = $pilot instanceof Pilot ? (int) $pilot->getKey() : ($pilot !== null ? (int) $pilot : null);

        if ($routes === null) {
            $routes = $pilotId !== null ? $this->pilots->routeCountsFor($pilotId) : [];
        }

        $tour->loadMissing(['legs.departureAirport', 'legs.arrivalAirport']);
        $seen = [];

        $legs = $tour->legs
            ->map(function ($leg) use ($routes, &$seen): array {
                $key = $leg->routeKey();
                // A tour may repeat a city pair: each repeat needs its own flight.
                $required = ($seen[$key] ?? 0) + 1;
                $seen[$key] = $required;
                $flights = $routes[$key] ?? 0;

                return [
                    'leg' => $leg,
                    'done' => $flights >= $required,
                    'flights' => $flights,
                ];
            })
            ->values()
            ->all();

        return [
            'completed' => collect($legs)->where('done', true)->count(),
            'total' => count($legs),
            'legs' => $legs,
        ];
    }
}
