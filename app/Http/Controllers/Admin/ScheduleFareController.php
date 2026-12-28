<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Models\ScheduleFare;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ScheduleFareController extends Controller
{
    public function edit(Schedule $schedule): View
    {
        $schedule->load(['departureAirport', 'arrivalAirport']);

        $fares = $schedule->fares()
            ->get()
            ->sortBy(fn (ScheduleFare $fare): array => [
                $fare->type === Schedule::TYPE_PASSENGER ? 0 : 1,
                (int) $fare->sort_order,
                (int) $fare->id,
            ])
            ->values();

        $passengerCount = $fares->where('type', Schedule::TYPE_PASSENGER)->count();
        $cargoCount = $fares->where('type', Schedule::TYPE_CARGO)->count();
        $defaultPassenger = $schedule->defaultFareForType(Schedule::TYPE_PASSENGER);
        $defaultCargo = $schedule->defaultFareForType(Schedule::TYPE_CARGO);

        return view('admin::schedules.fares', compact(
            'schedule',
            'fares',
            'passengerCount',
            'cargoCount',
            'defaultPassenger',
            'defaultCargo',
        ));
    }

    public function store(Request $request, Schedule $schedule): RedirectResponse
    {
        $data = $this->validated($request, $schedule);

        $fare = $schedule->fares()->create([
            'code' => $data['code'],
            'name' => $data['name'],
            'type' => $data['type'],
            'price' => number_format((float) $data['price'], 2, '.', ''),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        return redirect()
            ->route('admin.schedules.fares.edit', $schedule)
            ->with('success', "{$fare->name} ({$fare->type}) was added to {$schedule->departureAirport->icao} → {$schedule->arrivalAirport->icao} at ".$fare->formattedPrice().'.');
    }

    public function update(Request $request, Schedule $schedule, ScheduleFare $fare): RedirectResponse
    {
        abort_unless((int) $fare->schedule_id === (int) $schedule->id, 404);

        $data = $this->validated($request, $schedule, $fare);

        $fare->update([
            'code' => $data['code'],
            'name' => $data['name'],
            'type' => $data['type'],
            'price' => number_format((float) $data['price'], 2, '.', ''),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        return redirect()
            ->route('admin.schedules.fares.edit', $schedule)
            ->with('success', "{$fare->name} was updated.");
    }

    public function destroy(Schedule $schedule, ScheduleFare $fare): RedirectResponse
    {
        abort_unless((int) $fare->schedule_id === (int) $schedule->id, 404);

        $type = $fare->type === Schedule::TYPE_CARGO ? Schedule::TYPE_CARGO : Schedule::TYPE_PASSENGER;
        $sameTypeCount = $schedule->fares()->where('type', $type)->count();

        if ($type === $schedule->flight_type && $sameTypeCount <= 1) {
            $label = $type === Schedule::TYPE_CARGO ? 'cargo' : 'passenger';

            return redirect()
                ->route('admin.schedules.fares.edit', $schedule)
                ->with('error', "Add another {$label} fare before deleting the last one. Every schedule needs at least one fare for the type it sells.");
        }

        $name = $fare->name;
        $fare->delete();

        return redirect()
            ->route('admin.schedules.fares.edit', $schedule)
            ->with('success', "{$name} was removed from this schedule. Existing bookings and PIREPs keep their saved fare details.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Schedule $schedule, ?ScheduleFare $fare = null): array
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
            'name' => trim((string) $request->input('name')),
            'sort_order' => $request->filled('sort_order') ? $request->input('sort_order') : 0,
        ]);

        return $request->validate([
            'code' => [
                'required',
                'string',
                'max:16',
                'regex:/^[A-Z0-9_-]{2,16}$/',
                Rule::unique('schedule_fares', 'code')
                    ->where(fn ($query) => $query->where('schedule_id', $schedule->id))
                    ->ignore($fare?->id),
            ],
            'name' => ['required', 'string', 'max:80'],
            'type' => ['required', Rule::in(array_keys(Schedule::FLIGHT_TYPES))],
            'price' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [
            'code.regex' => 'Use 2 to 16 letters, numbers, hyphens or underscores for the fare code (for example ECON or CARGO).',
            'code.unique' => 'This schedule already has a fare with that code.',
            'price.min' => 'The price must be at least 0.01.',
        ], [
            'code' => 'fare code',
            'name' => 'fare name',
            'type' => 'fare type',
            'price' => 'price',
            'sort_order' => 'sort order',
        ]);
    }
}
