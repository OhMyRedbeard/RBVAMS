<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AirframeType;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FleetController extends Controller
{
    public function index(): View
    {
        $airframes = AirframeType::query()
            ->withCount(['pireps', 'bookings'])
            ->orderBy('manufacturer')
            ->orderBy('name')
            ->get();

        return view('admin::fleet.index', compact('airframes'));
    }

    public function create(): View
    {
        return view('admin::fleet.form', ['airframe' => new AirframeType]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        AirframeType::query()->create($data);

        return redirect()
            ->route('admin.fleet.index')
            ->with('success', "{$data['icao_code']} was added to the fleet. It is available for bookings now.");
    }

    public function edit(AirframeType $airframeType): View
    {
        return view('admin::fleet.form', ['airframe' => $airframeType]);
    }

    public function update(Request $request, AirframeType $airframeType): RedirectResponse
    {
        $data = $this->validated($request, $airframeType);

        $airframeType->update($data);

        return redirect()
            ->route('admin.fleet.index')
            ->with('success', "{$airframeType->full_name} was updated.");
    }

    public function destroy(AirframeType $airframeType): RedirectResponse
    {
        $name = $airframeType->full_name;
        $airframeType->delete();

        return redirect()
            ->route('admin.fleet.index')
            ->with('success', "{$name} was removed from the fleet. Past PIREPs and bookings keep the aircraft name.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?AirframeType $airframe = null): array
    {
        $request->merge([
            'icao_code' => Str::upper(trim((string) $request->input('icao_code'))),
            'cargo_capacity_lbs' => $request->filled('cargo_capacity_lbs') ? $request->input('cargo_capacity_lbs') : null,
        ]);

        return $request->validate([
            'icao_code' => [
                'required',
                'string',
                'max:8',
                'regex:/^[A-Z0-9]{2,8}$/',
                Rule::unique('airframe_types', 'icao_code')->ignore($airframe?->id),
            ],
            'manufacturer' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:150'],
            'passenger_capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            'cargo_capacity_lbs' => ['nullable', 'integer', 'min:0', 'max:2000000'],
            'range_nm' => ['required', 'integer', 'min:50', 'max:20000'],
            'cruise_speed_kts' => ['required', 'integer', 'min:50', 'max:1000'],
        ], [
            'icao_code.regex' => 'Use 2 to 8 letters or numbers for the ICAO type code (for example B738).',
            'icao_code.unique' => 'That ICAO type code is already in the fleet.',
            'range_nm.min' => 'Enter a range of at least 50 nautical miles.',
            'cruise_speed_kts.min' => 'Enter a cruise speed of at least 50 knots.',
            'cargo_capacity_lbs.integer' => 'Enter the cargo capacity as a whole number of pounds.',
            'cargo_capacity_lbs.max' => 'Cargo capacity cannot be more than 2,000,000 lb.',
        ], [
            'icao_code' => 'ICAO type code',
            'manufacturer' => 'manufacturer',
            'name' => 'aircraft name',
            'passenger_capacity' => 'passenger capacity',
            'cargo_capacity_lbs' => 'cargo capacity',
            'range_nm' => 'range',
            'cruise_speed_kts' => 'cruise speed',
        ]);
    }
}
