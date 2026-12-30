<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AirframeType;
use App\Services\SimBriefService;
use App\Support\Weight;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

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
        $airframe = new AirframeType(['type' => AirframeType::TYPE_PASSENGER, 'weight_unit' => Weight::UNIT_LBS]);

        return view('admin::fleet.form', compact('airframe'));
    }

    /**
     * Look up the SimBrief variants and options for an ICAO type code.
     */
    public function simbrief(Request $request, SimBriefService $simBrief): JsonResponse
    {
        $icao = Str::upper(trim((string) $request->query('icao', '')));

        if (! preg_match('/^[A-Z0-9]{2,8}$/', $icao)) {
            return response()->json([
                'message' => 'Enter a valid ICAO type code first (2 to 8 letters or numbers).',
            ], 422);
        }

        try {
            $variants = $simBrief->airframeVariants($icao);
        } catch (Throwable) {
            return response()->json([
                'message' => 'Could not load SimBrief airframe data. Check the server connection and try again.',
            ], 502);
        }

        if ($variants === null) {
            return response()->json([
                'message' => "SimBrief has no airframe data for {$icao}.",
            ], 404);
        }

        return response()->json($variants);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $airframe = AirframeType::query()->create($data);

        return redirect()
            ->route('admin.fleet.index')
            ->with('success', "{$airframe->icao_code} was added to the fleet. It is available for bookings now.");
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
     * Validate the airframe fields supplied by SimBrief.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?AirframeType $airframe = null): array
    {
        $request->merge([
            'icao_code' => Str::upper(trim((string) $request->input('icao_code'))),
            'type' => Str::lower(trim((string) ($request->input('type') ?: AirframeType::TYPE_PASSENGER))),
            'weight_unit' => strtolower(trim((string) ($request->input('weight_unit') ?: $airframe?->weightUnit() ?: Weight::UNIT_LBS))) ?: Weight::UNIT_LBS,
        ]);

        $data = $request->validate([
            'icao_code' => [
                'required',
                'string',
                'max:8',
                'regex:/^[A-Z0-9]{2,8}$/',
                Rule::unique('airframe_types', 'icao_code')->ignore($airframe?->id),
            ],
            'simbrief_airframe_id' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9]+(?:_[A-Za-z0-9]+)*$/'],
            'manufacturer' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(array_keys(AirframeType::TYPES))],
            'weight_unit' => ['required', Rule::in(array_keys(Weight::UNITS))],
            'range_nm' => ['required', 'integer', 'min:50', 'max:20000'],
            'cruise_speed_kts' => ['required', 'integer', 'min:50', 'max:1000'],
        ], [
            'icao_code.regex' => 'Use 2 to 8 letters or numbers for the ICAO type code (for example B738).',
            'icao_code.unique' => 'That ICAO type code is already in the fleet.',
            'simbrief_airframe_id.regex' => 'Fetch the airframe variant from SimBrief to fill the variant ID.',
            'type.in' => 'Choose either Passenger or Cargo for this aircraft type.',
            'weight_unit.in' => 'The airframe weight unit must be pounds (lbs) or kilograms (kg).',
            'range_nm.required' => 'Fetch the airframe variant from SimBrief to fill the range.',
            'range_nm.integer' => 'Fetch the airframe variant from SimBrief to fill the range.',
            'range_nm.min' => 'SimBrief returned a range that is too short. Choose another variant.',
            'range_nm.max' => 'SimBrief returned a range that is too long. Choose another variant.',
            'cruise_speed_kts.required' => 'Fetch the airframe variant from SimBrief to fill the cruise speed.',
            'cruise_speed_kts.integer' => 'Fetch the airframe variant from SimBrief to fill the cruise speed.',
            'cruise_speed_kts.min' => 'SimBrief returned a cruise speed that is too low. Choose another variant.',
            'cruise_speed_kts.max' => 'SimBrief returned a cruise speed that is too high. Choose another variant.',
        ], [
            'icao_code' => 'ICAO type code',
            'simbrief_airframe_id' => 'SimBrief variant ID',
            'manufacturer' => 'manufacturer',
            'name' => 'aircraft name',
            'type' => 'aircraft type',
            'weight_unit' => 'weight unit',
            'range_nm' => 'range',
            'cruise_speed_kts' => 'cruise speed',
        ]);

        return $data;
    }
}
