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
use Illuminate\Validation\ValidationException;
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
        $classes = collect();

        return view('admin::fleet.form', compact('airframe', 'classes'));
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
        [$data, $classRows] = $this->validated($request);

        $airframe = DB::transaction(function () use ($data, $classRows): AirframeType {
            $airframe = AirframeType::query()->create($data);
            $this->syncClasses($airframe, $classRows);

            return $airframe;
        });

        $classCount = $airframe->classes()->count();

        return redirect()
            ->route('admin.fleet.index')
            ->with('success', "{$airframe->icao_code} was added to the fleet with {$classCount} ".Str::plural('class', $classCount).'. It is available for bookings now.');
    }

    public function edit(AirframeType $airframeType): View
    {
        $airframeType->load('classes');
        $classes = $airframeType->classes->keyBy('code');

        return view('admin::fleet.form', ['airframe' => $airframeType, 'classes' => $classes]);
    }

    public function update(Request $request, AirframeType $airframeType): RedirectResponse
    {
        [$data, $classRows] = $this->validated($request, $airframeType);

        DB::transaction(function () use ($airframeType, $data, $classRows): void {
            $airframeType->update($data);
            $this->syncClasses($airframeType, $classRows);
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
     * @param  array<string, array{price: string}|null>  $classRows
     */
    private function syncClasses(AirframeType $airframe, array $classRows): void
    {
        $allowedCodes = AirframeClass::codesForType($airframe->type);

        foreach ($classRows as $code => $row) {
            if ($row === null) {
                $airframe->classes()->where('code', $code)->get()->each->delete();

                continue;
            }

            $airframe->classes()->updateOrCreate(
                ['code' => $code],
                [
                    'price' => $row['price'],
                    'sort_order' => AirframeClass::CODES[$code]['sort'] ?? 99,
                ],
            );
        }

        // Remove classes that no longer belong to this aircraft type.
        $airframe->classes()->whereNotIn('code', $allowedCodes)->get()->each->delete();
    }

    /**
     * Validate the airframe, its total capacity and its class prices.
     *
     * @return array{0: array<string, mixed>, 1: array<string, array{price: string}|null>}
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
                'cargo_capacity.required' => "Enter the total cargo capacity in {$weightLabel}.",
                'cargo_capacity.integer' => "Enter the total cargo capacity as a whole number of {$weightLabel}.",
                'cargo_capacity.min' => 'Enter a cargo capacity of at least 1 '.$weightLabel.'.',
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
                'passenger_capacity.required' => 'Enter the total passenger seat capacity.',
                'passenger_capacity.integer' => 'Enter the total passenger seat capacity as a whole number.',
                'passenger_capacity.min' => 'Enter a seat capacity of at least 1.',
                'passenger_capacity.max' => 'Seat capacity cannot be more than 1,000.',
            ], [
                'passenger_capacity' => 'total seat capacity',
            ]);

            $data['passenger_capacity'] = (int) $capacity['passenger_capacity'];
            $data['cargo_capacity_lbs'] = null;
        }

        $allowedCodes = AirframeClass::codesForType($type);
        $submitted = $request->input('classes', []);
        $submitted = is_array($submitted) ? $submitted : [];
        $normalized = [];
        $rules = [];
        $messages = [];
        $attributes = [];
        $configured = 0;

        foreach ($allowedCodes as $code) {
            $row = $submitted[$code] ?? [];
            $row = is_array($row) ? $row : [];
            $price = trim((string) ($row['price'] ?? ''));
            $normalized[$code] = $price;

            if ($price === '') {
                continue;
            }

            $configured++;
            $classDef = AirframeClass::CODES[$code];
            $rules["classes.{$code}.price"] = ['required', 'numeric', 'min:0.01', 'max:999999.99'];
            $attributes["classes.{$code}.price"] = "{$classDef['name']} ({$code}) price";
            $messages["classes.{$code}.price.required"] = "Enter a price for {$classDef['name']} ({$code}) or leave it blank.";
            $messages["classes.{$code}.price.numeric"] = "Enter the {$classDef['name']} ({$code}) price as a number.";
            $messages["classes.{$code}.price.min"] = "The {$classDef['name']} ({$code}) price must be at least 0.01.";
            $messages["classes.{$code}.price.max"] = "The {$classDef['name']} ({$code}) price cannot be more than 999,999.99.";
        }

        if ($configured === 0) {
            $message = $isCargo
                ? "Set the Cargo (C) rate per {$weightLabel} for this cargo aircraft."
                : 'Set at least one passenger class price: First (F), Business (J), Premium Economy (W) or Economy (Y).';

            throw ValidationException::withMessages(['classes' => $message]);
        }

        if ($rules !== []) {
            $request->validate($rules, $messages, $attributes);
        }

        $classRows = [];

        foreach ($normalized as $code => $price) {
            $classRows[$code] = $price === ''
                ? null
                : ['price' => number_format((float) $price, 2, '.', '')];
        }

        return [$data, $classRows];
    }
}
