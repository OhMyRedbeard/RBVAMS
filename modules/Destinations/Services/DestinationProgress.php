<?php

namespace Modules\Destinations\Services;

use App\Models\Pilot;
use App\Models\Pirep;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Modules\Destinations\Models\DestinationMonth;

/**
 * Matches a pilot's approved PIREPs with the published destinations.
 *
 * A destination is complete when the pilot has an approved PIREP that lands
 * at the destination airport with a flight date inside that destination's
 * calendar month. Landing at every destination published for a calendar year
 * earns that year's Destination of the Month award.
 */
class DestinationProgress
{
    /**
     * Calendar years for the year switcher: every year with a destination,
     * plus the current year so pilots can always open the current calendar.
     *
     * @return array<int, int>
     */
    public function years(): array
    {
        $years = $this->configuredYears();
        $current = (int) now()->year;

        if (! in_array($current, $years, true)) {
            $years[] = $current;
            rsort($years);
        }

        return array_values(array_unique($years));
    }

    /**
     * Calendar years that have at least one published destination, newest first.
     *
     * @return array<int, int>
     */
    public function configuredYears(): array
    {
        return DestinationMonth::query()
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn ($year): int => (int) $year)
            ->all();
    }

    /**
     * @return EloquentCollection<int, DestinationMonth>
     */
    public function destinationsForYear(int $year): EloquentCollection
    {
        return DestinationMonth::query()
            ->with('airport')
            ->where('year', $year)
            ->orderBy('month')
            ->get();
    }

    /**
     * Destination progress for one pilot in one calendar year.
     *
     * @param  Collection<int, DestinationMonth>|null  $destinations
     * @return array{year: int, total: int, completed: int, remaining: int, percent: int, earned: bool, destinations: array<int, array{destination: DestinationMonth, done: bool, flight_date: string|null}>}
     */
    public function forPilot(Pilot|int|null $pilot, int $year, ?Collection $destinations = null): array
    {
        $destinations = $destinations ?? $this->destinationsForYear($year);
        $completions = $this->completionsForPilot($pilot, $year, $destinations);

        $rows = $destinations
            ->map(fn (DestinationMonth $destination): array => [
                'destination' => $destination,
                'done' => isset($completions[$destination->month]),
                'flight_date' => $completions[$destination->month] ?? null,
            ])
            ->values()
            ->all();

        $total = count($rows);
        $completed = count(array_filter($rows, fn (array $row): bool => $row['done']));

        return [
            'year' => $year,
            'total' => $total,
            'completed' => $completed,
            'remaining' => $total - $completed,
            'percent' => $total > 0 ? (int) floor($completed / $total * 100) : 0,
            'earned' => $total > 0 && $completed === $total,
            'destinations' => $rows,
        ];
    }

    /**
     * Annual award status for every calendar year that has published destinations.
     *
     * @return array<int, array{year: int, total: int, completed: int, remaining: int, percent: int, earned: bool}>
     */
    public function awardsForPilot(Pilot|int|null $pilot): array
    {
        $byYear = DestinationMonth::query()
            ->orderByDesc('year')
            ->orderBy('month')
            ->get()
            ->groupBy('year');

        $awards = [];

        foreach ($byYear as $year => $destinations) {
            $progress = $this->forPilot($pilot, (int) $year, $destinations->values());

            $awards[] = [
                'year' => $progress['year'],
                'total' => $progress['total'],
                'completed' => $progress['completed'],
                'remaining' => $progress['remaining'],
                'percent' => $progress['percent'],
                'earned' => $progress['earned'],
            ];
        }

        return $awards;
    }

    /**
     * Flight dates of a pilot's approved landings at each destination month.
     *
     * @param  Collection<int, DestinationMonth>  $destinations
     * @return array<int, string> Month number => first qualifying flight date (Y-m-d).
     */
    private function completionsForPilot(Pilot|int|null $pilot, int $year, Collection $destinations): array
    {
        $pilotId = $pilot instanceof Pilot ? (int) $pilot->getKey() : ($pilot !== null ? (int) $pilot : null);

        if ($pilotId === null || $destinations->isEmpty()) {
            return [];
        }

        $airportIds = $destinations->pluck('airport_id')->unique()->values()->all();

        $pireps = Pirep::query()
            ->where('pilot_id', $pilotId)
            ->where('status', Pirep::STATUS_APPROVED)
            ->whereIn('arrival_airport_id', $airportIds)
            ->where('flight_date', '>=', sprintf('%04d-01-01', $year))
            ->where('flight_date', '<', sprintf('%04d-01-01', $year + 1))
            ->orderBy('flight_date')
            ->orderBy('id')
            ->get(['arrival_airport_id', 'flight_date']);

        $completions = [];

        foreach ($destinations as $destination) {
            $landing = $pireps->first(function (Pirep $pirep) use ($destination) {
                $date = $pirep->flight_date;

                return $date !== null
                    && (int) $pirep->arrival_airport_id === (int) $destination->airport_id
                    && (int) $date->year === (int) $destination->year
                    && (int) $date->month === (int) $destination->month;
            });

            if ($landing !== null) {
                $completions[$destination->month] = $landing->flight_date->toDateString();
            }
        }

        return $completions;
    }
}
