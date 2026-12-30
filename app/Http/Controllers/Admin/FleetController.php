<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AirframeClass;
use App\Models\AirframeType;
use App\Services\SimBriefService;
use App\Support\Weight;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class FleetController extends Controller
{
    public function index(): View
    {
        $airframes = AirframeType::query()
            ->with('classes')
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

        $airframe = DB::transaction(function () use ($data): AirframeType {
            $airframe = AirframeType::query()->create($data);
            $this->syncClasses($airframe, true);

            return $airframe;
        });

        $classCount = $airframe->classes()->count();

        return redirect()
            ->route('admin.fleet.index')
            ->with('success', "{$airframe->icao_code} was added to the fleet with {$classCount} ".Str::plural('class', $classCount).'. It is available for bookings now.');
    }

    public function edit(AirframeType $airframeType): View
    {
        return view('admin::fleet.form', ['airframe' => $airframeType]);
    }

    public function update(Request $request, AirframeType $airframeType): RedirectResponse
    {
        $data = $this->validated($request, $airframeType);
        $typeChanged = $airframeType->type !== $data['type'];

        DB::transaction(function () use ($airframeType, $data, $typeChanged): void {
            $airframeType->update($data);
            $this->syncClasses($airframeType, $typeChanged);
        });

        $airframeType->refresh();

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
            ->with('success', "{$name} was removed from the fleet. Past PIREPs and bookings keep the aircraft name and fare details.");
    }

    /**
     * Create the standard class set with automatic prices. Existing airframes
     * keep their saved classes and prices when edited without a role change.
     */
    private function syncClasses(AirframeType $airframe, bool $replace): void
    {
        if (! $replace) {
            return;
        }

        $airframe->classes()->get()->each->delete();

        $prices = AirframeClass::standardPrices(
            $airframe->type,
            (int) $airframe->passenger_capacity,
            $airframe->weightUnit(),
        );

        foreach (AirframeClass::codesForType($airframe->type) as $code) {
            $airframe->classes()->create([
                'code' => $code,
                'price' => $prices[$code],
                'sort_order' => AirframeClass::CODES[$code]['sort'] ?? 99,
            ]);
        }
    }

    /**
     * Validate the airframe and the total capacity supplied by SimBrief.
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
            'manufacturer' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(array_keys(AirframeType::TYPES))],
            'weight_unit' => ['required', Rule::in(array_keys(Weight::UNITS))],
            'range_nm' => ['required', 'integer', 'min:50', 'max:20000'],
            'cruise_speed_kts' => ['required', 'integer', 'min:50', 'max:1000'],
        ], [
            'icao_code.regex' => 'Use 2 to 8 letters or numbers for the ICAO type code (for example B738).',
            'icao_code.unique' => 'That ICAO type code is already in the fleet.',
            'type.in' => 'Choose either Passenger or Cargo for this aircraft type.',
            'weight_unit.in' => 'The airframe weight unit must be pounds (lbs) or kilograms (kg).',
            'range_nm.min' => 'Enter a range of at least 50 nautical miles.',
            'cruise_speed_kts.min' => 'Enter a cruise speed of at least 50 knots.',
        ], [
            'icao_code' => 'ICAO type code',
            'manufacturer' => 'manufacturer',
            'name' => 'aircraft name',
            'type' => 'aircraft type',
            'weight_unit' => 'weight unit',
            'range_nm' => 'range',
            'cruise_speed_kts' => 'cruise speed',
        ]);

        $type = $data['type'];
        $isCargo = $type === AirframeType::TYPE_CARGO;
        $weightUnit = $data['weight_unit'];
        $weightLabel = Weight::label($weightUnit);

        if ($isCargo) {
            $capacity = $request->validate([
                'cargo_capacity' => ['required', 'integer', 'min:1', 'max:'.Weight::maxInput($weightUnit)],
            ], [
                'cargo_capacity.required' => 'SimBrief did not provide a cargo capacity for this variant. Choose another variant.',
                'cargo_capacity.integer' => "The total cargo capacity must be a whole number of {$weightLabel}.",
                'cargo_capacity.min' => 'The total cargo capacity must be at least 1 '.$weightLabel.'.',
                'cargo_capacity.max' => 'Cargo capacity cannot be more than '.number_format(Weight::maxInput($weightUnit)).' '.$weightLabel.'.',
            ], [
                'cargo_capacity' => 'total cargo capacity',
            ]);

            $data['passenger_capacity'] = 0;
            $data['cargo_capacity_lbs'] = Weight::toLbs((int) $capacity['cargo_capacity'], $weightUnit);
        } else {
            $capacity = $request->validate([
                'passenger_capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            ], [
                'passenger_capacity.required' => 'SimBrief did not provide a seat capacity for this variant. Choose another variant.',
                'passenger_capacity.integer' => 'The total seat capacity must be a whole number.',
                'passenger_capacity.min' => 'The total seat capacity must be at least 1 seat.',
                'passenger_capacity.max' => 'Seat capacity cannot be more than 1,000.',
            ], [
                'passenger_capacity' => 'total seat capacity',
            ]);

            $data['passenger_capacity'] = (int) $capacity['passenger_capacity'];
            $data['cargo_capacity_lbs'] = null;
        }

        return $data;
    }
}
