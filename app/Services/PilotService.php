<?php

namespace App\Services;

use App\Models\Pilot;
use App\Models\Pirep;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Pilot records are real pilot accounts with approved flights summarised
 * from PIREPs that belong to that account.
 */
class PilotService
{
    /**
     * Active pilot roster, highest number of approved flights first.
     * Pilots without approved flights are listed too.
     *
     * @return Collection<int, array{key: string, pilot_id: int, name: string, email: string, flights: int, minutes: int, hours: float, distance_nm: int, passengers: int, cargo_lbs: int, first_flight: mixed, last_flight: mixed, rank: int}>
     */
    public function roster(): Collection
    {
        $pilots = Pilot::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $aggregates = $this->aggregatesFor($pilots->pluck('id')->all());

        return $pilots
            ->map(fn (Pilot $pilot): array => $this->row($pilot, $aggregates->get($pilot->id)))
            ->sort(function (array $a, array $b): int {
                return [$b['flights'], $b['minutes'], $a['name']] <=> [$a['flights'], $a['minutes'], $b['name']];
            })
            ->values()
            ->map(function (array $pilot, int $index): array {
                $pilot['rank'] = $index + 1;

                return $pilot;
            });
    }

    /**
     * Approved flight record for one pilot account, with roster rank when active.
     *
     * @return array{key: string, pilot_id: int, name: string, email: string, flights: int, minutes: int, hours: float, distance_nm: int, passengers: int, cargo_lbs: int, first_flight: mixed, last_flight: mixed, rank: int|null}
     */
    public function statsForPilot(Pilot $pilot): array
    {
        if ($pilot->is_active) {
            $ranked = $this->roster()->firstWhere('key', (string) $pilot->id);

            if ($ranked !== null) {
                return $ranked;
            }
        }

        $aggregates = $this->aggregatesFor([$pilot->id]);
        $row = $this->row($pilot, $aggregates->get($pilot->id));
        $row['rank'] = null;

        return $row;
    }

    /**
     * Find an active pilot's record by pilot account ID.
     *
     * @return array{key: string, pilot_id: int, name: string, email: string, flights: int, minutes: int, hours: float, distance_nm: int, passengers: int, cargo_lbs: int, first_flight: mixed, last_flight: mixed, rank: int}|null
     */
    public function find(int|string|null $pilotId, ?Collection $roster = null): ?array
    {
        if ($pilotId === null || $pilotId === '') {
            return null;
        }

        return ($roster ?? $this->roster())->firstWhere('key', (string) $pilotId);
    }

    /**
     * Approved flight counts for one pilot account, keyed by "departureId-arrivalId".
     *
     * @return array<string, int>
     */
    public function routeCountsFor(Pilot|int|string|null $pilot): array
    {
        $pilotId = $pilot instanceof Pilot ? $pilot->getKey() : (is_numeric($pilot) ? (int) $pilot : null);

        if ($pilotId === null) {
            return [];
        }

        return Pirep::query()
            ->where('status', Pirep::STATUS_APPROVED)
            ->where('pilot_id', $pilotId)
            ->selectRaw('departure_airport_id, arrival_airport_id, COUNT(*) as total')
            ->groupBy('departure_airport_id', 'arrival_airport_id')
            ->get()
            ->mapWithKeys(fn ($row): array => [
                $row->departure_airport_id.'-'.$row->arrival_airport_id => (int) $row->total,
            ])
            ->all();
    }

    /**
     * One grouped query for the approved-flight totals of several pilots.
     *
     * @param  array<int, int|string>  $pilotIds
     * @return Collection<int|string, object>
     */
    private function aggregatesFor(array $pilotIds): Collection
    {
        if ($pilotIds === []) {
            return collect();
        }

        return Pirep::query()
            ->where('status', Pirep::STATUS_APPROVED)
            ->whereIn('pilot_id', $pilotIds)
            ->selectRaw(
                'pilot_id, COUNT(*) as flights, COALESCE(SUM(flight_time_minutes), 0) as minutes, '
                .'COALESCE(SUM(distance_nm), 0) as distance_nm, COALESCE(SUM(passengers), 0) as passengers, '
                .'COALESCE(SUM(cargo_lbs), 0) as cargo_lbs, MIN(flight_date) as first_flight, MAX(flight_date) as last_flight'
            )
            ->groupBy('pilot_id')
            ->get()
            ->keyBy('pilot_id');
    }

    /**
     * @return array{key: string, pilot_id: int, name: string, email: string, flights: int, minutes: int, hours: float, distance_nm: int, passengers: int, cargo_lbs: int, first_flight: mixed, last_flight: mixed}
     */
    private function row(Pilot $pilot, ?object $aggregate): array
    {
        $minutes = (int) ($aggregate->minutes ?? 0);
        $firstFlight = $aggregate->first_flight ?? null;
        $lastFlight = $aggregate->last_flight ?? null;

        return [
            'key' => (string) $pilot->id,
            'pilot_id' => (int) $pilot->id,
            'name' => $pilot->name,
            'email' => $pilot->email,
            'flights' => (int) ($aggregate->flights ?? 0),
            'minutes' => $minutes,
            'hours' => round($minutes / 60, 1),
            'distance_nm' => (int) ($aggregate->distance_nm ?? 0),
            'passengers' => (int) ($aggregate->passengers ?? 0),
            'cargo_lbs' => (int) ($aggregate->cargo_lbs ?? 0),
            'first_flight' => $firstFlight !== null ? Carbon::parse((string) $firstFlight) : null,
            'last_flight' => $lastFlight !== null ? Carbon::parse((string) $lastFlight) : null,
        ];
    }
}
