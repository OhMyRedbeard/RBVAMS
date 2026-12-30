<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pirep;
use App\Models\Schedule;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ScheduleController extends Controller
{
    public function index(): View
    {
        $schedules = Schedule::query()
            ->with(['departureAirport', 'arrivalAirport'])
            ->withCount('bookings')
            ->orderBy('id')
            ->get();

        $flightCounts = Pirep::query()
            ->where('status', Pirep::STATUS_APPROVED)
            ->selectRaw('departure_airport_id, arrival_airport_id, COUNT(*) as total')
            ->groupBy('departure_airport_id', 'arrival_airport_id')
            ->get()
            ->mapWithKeys(fn ($row): array => [
                $row->departure_airport_id.'-'.$row->arrival_airport_id => (int) $row->total,
            ]);

        return view('admin::schedules.index', compact('schedules', 'flightCounts'));
    }

    public function edit(Schedule $schedule): View
    {
        $schedule->load(['departureAirport', 'arrivalAirport']);

        return view('admin::schedules.edit', compact('schedule'));
    }

    public function update(Request $request, Schedule $schedule): RedirectResponse
    {
        $data = $request->validate([
            'flight_type' => ['required', Rule::in(array_keys(Schedule::FLIGHT_TYPES))],
        ], [
            'flight_type.in' => 'Choose either Passenger or Cargo for this schedule.',
        ], [
            'flight_type' => 'flight type',
        ]);

        $schedule->update(['flight_type' => $data['flight_type']]);
        $schedule->load(['departureAirport', 'arrivalAirport']);

        $hint = $schedule->isCargo()
            ? 'Cargo aircraft use their own weight unit.'
            : 'Passenger aircraft use their own weight unit.';

        return redirect()
            ->route('admin.schedules.edit', $schedule)
            ->with('success', sprintf(
                'Flight type for %s → %s is now %s. %s',
                $schedule->departureAirport->icao,
                $schedule->arrivalAirport->icao,
                $schedule->flight_type_label,
                $hint,
            ));
    }
}
