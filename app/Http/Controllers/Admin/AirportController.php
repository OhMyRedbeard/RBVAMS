<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\Pirep;
use App\Models\Schedule;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AirportController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $airports = Airport::query()
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function ($inner) use ($like): void {
                    $inner->where('icao', 'like', $like)
                        ->orWhere('iata', 'like', $like)
                        ->orWhere('name', 'like', $like)
                        ->orWhere('city', 'like', $like)
                        ->orWhere('country', 'like', $like);
                });
            })
            ->orderBy('icao')
            ->paginate(20)
            ->withQueryString();

        return view('admin::airports.index', compact('airports', 'search'));
    }

    public function create(): View
    {
        return view('admin::airports.form', ['airport' => new Airport]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        Airport::query()->create($data);

        return redirect()
            ->route('admin.airports.index')
            ->with('success', "{$data['icao']} was added to the airport list.");
    }

    public function edit(Airport $airport): View
    {
        return view('admin::airports.form', compact('airport'));
    }

    public function update(Request $request, Airport $airport): RedirectResponse
    {
        $data = $this->validated($request, $airport);

        $airport->update($data);

        return redirect()
            ->route('admin.airports.index')
            ->with('success', "{$airport->icao} was updated.");
    }

    public function destroy(Airport $airport): RedirectResponse
    {
        $usedByRoutes = Schedule::query()
            ->where('departure_airport_id', $airport->id)
            ->orWhere('arrival_airport_id', $airport->id)
            ->exists();

        $usedByPireps = Pirep::query()
            ->where('departure_airport_id', $airport->id)
            ->orWhere('arrival_airport_id', $airport->id)
            ->exists();

        $usedByBookings = Booking::query()
            ->where('departure_airport_id', $airport->id)
            ->orWhere('arrival_airport_id', $airport->id)
            ->exists();

        // Tour legs restrict airport deletion at the database level too.
        $usedByTours = Schema::hasTable('tour_legs') && DB::table('tour_legs')
            ->where('departure_airport_id', $airport->id)
            ->orWhere('arrival_airport_id', $airport->id)
            ->exists();

        // Destination of the Month restricts airport deletion at the database level too.
        $usedByDestinations = Schema::hasTable('destination_months') && DB::table('destination_months')
            ->where('airport_id', $airport->id)
            ->exists();

        if ($usedByRoutes || $usedByPireps || $usedByBookings || $usedByTours || $usedByDestinations) {
            return redirect()
                ->route('admin.airports.index')
                ->with('error', "{$airport->icao} cannot be deleted because schedules, PIREPs, bookings, tours or monthly destinations use it.");
        }

        $icao = $airport->icao;
        $airport->delete();

        return redirect()
            ->route('admin.airports.index')
            ->with('success', "{$icao} was removed from the airport list.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Airport $airport = null): array
    {
        $request->merge([
            'icao' => Str::upper(trim((string) $request->input('icao'))),
            'iata' => Str::upper(trim((string) $request->input('iata'))),
            'latitude' => $request->filled('latitude') ? $request->input('latitude') : null,
            'longitude' => $request->filled('longitude') ? $request->input('longitude') : null,
        ]);

        return $request->validate([
            'icao' => ['required', 'string', 'size:4', 'regex:/^[A-Z]{4}$/', Rule::unique('airports', 'icao')->ignore($airport?->id)],
            'iata' => ['nullable', 'string', 'size:3', 'regex:/^[A-Z0-9]{3}$/'],
            'name' => ['required', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ], [
            'icao.regex' => 'The ICAO code must be four letters (for example KDTW).',
            'icao.unique' => 'That ICAO code already exists in the airport list.',
            'iata.regex' => 'The IATA code must be three letters or numbers (for example DTW).',
            'latitude.between' => 'Latitude must be between -90 and 90 degrees.',
            'longitude.between' => 'Longitude must be between -180 and 180 degrees.',
        ], [
            'icao' => 'ICAO code',
            'iata' => 'IATA code',
            'name' => 'airport name',
            'city' => 'city',
            'country' => 'country',
            'latitude' => 'latitude',
            'longitude' => 'longitude',
        ]);
    }
}
