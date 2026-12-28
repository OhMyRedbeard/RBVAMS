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
            ->with(['departureAirport', 'arrivalAirport', 'fares'])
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

        $hadFare = $schedule->defaultFareForType($data['flight_type']) !== null;
        $fare = $schedule->ensureDefaultFare($data['flight_type']);

        $schedule->load(['departureAirport', 'arrivalAirport']);

        $fareMessage = $hadFare
            ? "{$fare->name} (".$fare->formattedPrice().') is the default fare.'
            : "A default {$fare->name} fare was added at ".$fare->formattedPrice().'.';

        return redirect()
            ->route('admin.schedules.fares.edit', $schedule)
            ->with('success', sprintf(
                'Flight type for %s → %s is now %s. %s',
                $schedule->departureAirport->icao,
                $schedule->arrivalAirport->icao,
                $schedule->flight_type_label,
                $fareMessage,
            ));
    }
}
