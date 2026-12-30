<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AirframeClass;
use App\Models\AirframeType;
use App\Models\Booking;
use App\Models\Pilot;
use App\Models\Pirep;
use App\Models\Schedule;
use App\Models\ScheduleFare;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Throwable;

class PirepController extends Controller
{
    public function prefile(Request $request): JsonResponse
    {
        /** @var Pilot $pilot */
        $pilot = $request->attributes->get('api_pilot');

        $data = Validator::make($request->all(), [
            'airline_id' => ['nullable', 'integer'],
            'aircraft_id' => ['required', 'integer', 'exists:airframe_types,id'],
            'flight_id' => ['required'],
            'flight_number' => ['nullable', 'string', 'max:16'],
            'dpt_airport_id' => ['required', 'string', 'max:8'],
            'arr_airport_id' => ['required', 'string', 'max:8'],
            'block_fuel' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'source_name' => ['nullable', 'string', 'max:64'],
            'level' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'planned_distance' => ['nullable', 'numeric', 'min:0', 'max:30000'],
            'planned_flight_time' => ['nullable', 'numeric', 'min:0', 'max:5000'],
            'route' => ['nullable', 'string', 'max:5000'],
            'flight_type' => ['nullable', 'string', 'max:24'],
        ])->validate();

        if (! is_numeric($data['flight_id'])) {
            return ApiResponse::error('That bid was not found for your pilot account.', 422);
        }

        $booking = Booking::query()
            ->where('id', (int) $data['flight_id'])
            ->where('pilot_id', $pilot->id)
            ->with(['schedule.departureAirport', 'schedule.arrivalAirport', 'scheduleFare', 'airframeType', 'airframeClass'])
            ->first();

        if ($booking === null) {
            return ApiResponse::error('That bid was not found for your pilot account.', 422);
        }

        if ($booking->pirep_id !== null) {
            $linked = Pirep::query()->find($booking->pirep_id);

            if ($linked !== null && $linked->status === Pirep::STATUS_IN_PROGRESS && (int) $linked->pilot_id === (int) $pilot->id) {
                return ApiResponse::data(['id' => $linked->id]);
            }

            if ($linked !== null && $linked->status === Pirep::STATUS_CANCELLED) {
                $booking->forceFill(['pirep_id' => null])->save();
                $booking->pirep_id = null;
            } elseif ($linked !== null) {
                return ApiResponse::error('This flight has already been filed.', 422);
            } else {
                $booking->forceFill(['pirep_id' => null])->save();
                $booking->pirep_id = null;
            }
        }

        $schedule = $booking->schedule;

        if ($schedule === null || $schedule->departureAirport === null || $schedule->arrivalAirport === null) {
            return ApiResponse::error('This bid is missing its route.', 422);
        }

        $aircraft = AirframeType::query()->find((int) $data['aircraft_id']);

        if ($aircraft === null) {
            return ApiResponse::error('That aircraft is not in the fleet.', 422);
        }

        if ($booking->airframe_type_id !== null && (int) $booking->airframe_type_id !== (int) $aircraft->id) {
            return ApiResponse::error('That aircraft is not allowed for this bid.', 422);
        }

        $departureIcao = strtoupper(trim((string) $data['dpt_airport_id']));
        $arrivalIcao = strtoupper(trim((string) $data['arr_airport_id']));

        if ($departureIcao !== strtoupper($schedule->departureAirport->icao) || $arrivalIcao !== strtoupper($schedule->arrivalAirport->icao)) {
            return ApiResponse::error('The airports do not match the booked flight.', 422);
        }

        $isCargo = ($schedule->flight_type ?: 'passenger') === Schedule::TYPE_CARGO;
        $type = $isCargo ? Schedule::TYPE_CARGO : Schedule::TYPE_PASSENGER;

        $fare = null;
        $fareName = null;
        $fareCode = null;
        $farePrice = null;
        $fareUnit = null;
        $airframeClassId = $booking->airframe_class_id;
        $classCapacity = $booking->class_capacity ?: $aircraft->totalCapacity();
        $class = $booking->airframeClass;

        if ($class !== null && $class->type === $type) {
            $airframeClassId = $class->id;
            $fareName = $booking->fare_name ?: $class->name;
            $fareCode = $booking->fare_code ?: $class->code;
            $farePrice = $booking->fare_price ?? (string) $class->price;
            $fareUnit = $booking->fare_unit ?: $class->unit();
            $classCapacity = $booking->class_capacity ?: $aircraft->totalCapacity();
        } elseif ($booking->fare_price !== null && ($booking->fare_type ?: $type) === $type) {
            // Keep the fare snapshot on the booking if its class was deleted.
            $fareName = $booking->fare_name ?: ($isCargo ? 'Cargo' : 'Economy');
            $fareCode = $booking->fare_code;
            $farePrice = (string) $booking->fare_price;
            $fareUnit = $booking->fare_unit ?: ($isCargo ? '100lbs' : 'seat');
        }

        if ($farePrice === null) {
            // Legacy booking created before airframe classes existed.
            if ($booking->schedule_fare_id !== null) {
                $candidate = $booking->scheduleFare ?? ScheduleFare::query()->find($booking->schedule_fare_id);

                if ($candidate !== null && (int) $candidate->schedule_id === (int) $schedule->id && $candidate->type === $type) {
                    $fare = $candidate;
                    $fareName = $candidate->name;
                    $farePrice = (string) $candidate->price;
                    $fareUnit = $isCargo ? '100lbs' : 'seat';
                }
            }

            if ($farePrice === null) {
                $defaultClass = AirframeClass::query()
                    ->where('airframe_type_id', $aircraft->id)
                    ->whereIn('code', AirframeClass::codesForType($type))
                    ->orderBy('price')
                    ->first();

                if ($defaultClass !== null) {
                    $airframeClassId = $defaultClass->id;
                    $fareName = $defaultClass->name;
                    $fareCode = $defaultClass->code;
                    $farePrice = (string) $defaultClass->price;
                    $fareUnit = $defaultClass->unit();
                    $classCapacity = $booking->class_capacity ?: $aircraft->totalCapacity();
                } elseif ($isCargo) {
                    $fareName = 'Cargo';
                    $fareCode = AirframeClass::CODE_CARGO;
                    $farePrice = Schedule::defaultCargoRateFor((int) $schedule->distance_nm);
                    $fareUnit = '100lbs';
                    $classCapacity = $aircraft->totalCapacity();
                } else {
                    $fareName = 'Economy';
                    $fareCode = AirframeClass::CODE_ECONOMY;
                    $farePrice = (string) ($schedule->base_fare ?: Schedule::defaultFareFor((int) $schedule->distance_nm));
                    $fareUnit = 'seat';
                    $classCapacity = $aircraft->totalCapacity();
                }
            }
        }

        if ($fareUnit === null) {
            $fareUnit = $isCargo ? '100lbs' : 'seat';
        }

        if (! $classCapacity) {
            $classCapacity = $aircraft->totalCapacity();
        }

        $pirepCargoLbs = $isCargo ? max(0, (int) $classCapacity) : null;
        $pirepPassengers = $isCargo ? 0 : max(0, (int) $classCapacity);

        $plannedTime = isset($data['planned_flight_time']) && (float) $data['planned_flight_time'] > 0
            ? (int) round((float) $data['planned_flight_time'])
            : $schedule->estimatedFlightTimeMinutes($aircraft);
        $plannedDistance = isset($data['planned_distance']) && (float) $data['planned_distance'] > 0
            ? (int) round((float) $data['planned_distance'])
            : (int) $schedule->distance_nm;

        $level = isset($data['level']) && (float) $data['level'] > 0
            ? (int) round((float) $data['level'])
            : null;

        $pirep = DB::transaction(function () use ($booking, $pilot, $schedule, $aircraft, $data, $type, $isCargo, $fare, $airframeClassId, $fareCode, $fareName, $farePrice, $fareUnit, $classCapacity, $pirepCargoLbs, $pirepPassengers, $plannedTime, $plannedDistance, $level): Pirep {
            $pirep = Pirep::query()->create([
                'pilot_id' => $pilot->id,
                'pilot_name' => $pilot->name,
                'pilot_email' => $pilot->email,
                'booking_id' => $booking->id,
                'schedule_id' => $schedule->id,
                'schedule_fare_id' => $fare?->id,
                'airframe_class_id' => $airframeClassId,
                'fare_code' => $fareCode,
                'fare_name' => $fareName,
                'fare_price' => $farePrice,
                'fare_unit' => $fareUnit,
                'class_capacity' => $classCapacity,
                'flight_type' => $type,
                'cargo_lbs' => $pirepCargoLbs,
                'flight_number' => $booking->flight_number,
                'airframe_type_id' => $aircraft->id,
                'airframe_name' => $aircraft->full_name,
                'departure_airport_id' => $schedule->departure_airport_id,
                'arrival_airport_id' => $schedule->arrival_airport_id,
                'flight_date' => now()->toDateString(),
                'flight_time_minutes' => max(1, $plannedTime),
                'distance_nm' => max(1, $plannedDistance),
                'passengers' => $pirepPassengers,
                'cruise_altitude_ft' => $level,
                'route' => $data['route'] ?? null,
                'planned_distance_nm' => max(1, $plannedDistance),
                'planned_flight_time_minutes' => max(1, $plannedTime),
                'block_fuel' => array_key_exists('block_fuel', $data) && $data['block_fuel'] !== null ? (int) $data['block_fuel'] : null,
                'source' => 'acars',
                'source_name' => $data['source_name'] ?? null,
                'acars_status' => null,
                'status' => Pirep::STATUS_IN_PROGRESS,
                'submitted_at' => null,
            ]);

            $booking->forceFill(['pirep_id' => $pirep->id])->save();

            return $pirep;
        });

        return ApiResponse::data(['id' => $pirep->id], 201);
    }

    public function show(Request $request, Pirep $pirep): JsonResponse
    {
        if (($denied = $this->denyUnlessOwned($request, $pirep)) !== null) {
            return $denied;
        }

        return ApiResponse::data([
            'id' => $pirep->id,
            'state' => $pirep->stateCode(),
            'status' => $pirep->status,
            'reference' => $pirep->reference,
        ]);
    }

    public function update(Request $request, Pirep $pirep): JsonResponse
    {
        if (($denied = $this->denyUnlessOwned($request, $pirep)) !== null) {
            return $denied;
        }

        if (! $pirep->isInProgress()) {
            return ApiResponse::error('This flight is no longer in progress.', 422);
        }

        $request->merge([
            'status' => strtoupper(trim((string) $request->input('status'))),
        ]);

        $data = $request->validate([
            'status' => ['required', 'string', 'max:8', 'regex:/^[A-Z0-9]{2,8}$/'],
        ]);

        $pirep->forceFill(['acars_status' => $data['status']])->save();

        return ApiResponse::data([
            'id' => $pirep->id,
            'state' => 0,
            'acars_status' => $data['status'],
        ]);
    }

    public function positions(Request $request, Pirep $pirep): JsonResponse
    {
        if (($denied = $this->denyUnlessOwned($request, $pirep)) !== null) {
            return $denied;
        }

        if (! $pirep->isInProgress()) {
            return ApiResponse::error('This flight is no longer in progress.', 422);
        }

        $data = $request->validate([
            'positions' => ['required', 'array', 'max:50'],
            'positions.*' => ['array'],
            'positions.*.lat' => ['required', 'numeric', 'between:-90,90'],
            'positions.*.lon' => ['required', 'numeric', 'between:-180,180'],
            'positions.*.id' => ['nullable', 'string', 'max:40'],
            'positions.*.altitude_msl' => ['nullable', 'integer'],
            'positions.*.altitude_agl' => ['nullable', 'integer'],
            'positions.*.heading' => ['nullable', 'integer'],
            'positions.*.gs' => ['nullable', 'integer'],
            'positions.*.vs' => ['nullable', 'integer'],
            'positions.*.fuel' => ['nullable', 'integer'],
            'positions.*.order' => ['nullable', 'integer'],
            'positions.*.sim_time' => ['nullable', 'string', 'max:40'],
            'positions.*.status' => ['nullable', 'string', 'max:12'],
            'positions.*.distance' => ['nullable', 'numeric'],
            'positions.*.created_at' => ['nullable', 'string', 'max:64'],
        ]);

        $rows = [];

        foreach ($data['positions'] as $position) {
            $rows[] = [
                'client_id' => isset($position['id']) ? (string) $position['id'] : null,
                'sequence' => isset($position['order']) ? (int) $position['order'] : null,
                'latitude' => (float) $position['lat'],
                'longitude' => (float) $position['lon'],
                'altitude_msl' => $this->intOrNull($position['altitude_msl'] ?? null),
                'altitude_agl' => $this->intOrNull($position['altitude_agl'] ?? null),
                'heading' => $this->intOrNull($position['heading'] ?? null),
                'ground_speed' => $this->intOrNull($position['gs'] ?? null),
                'vertical_speed' => $this->intOrNull($position['vs'] ?? null),
                'fuel' => $this->intOrNull($position['fuel'] ?? null),
                'sim_time' => $position['sim_time'] ?? null,
                'status' => $position['status'] ?? null,
                'distance_nm' => isset($position['distance']) && $position['distance'] !== null ? (float) $position['distance'] : null,
                'recorded_at' => $this->parseTimestamp($position['created_at'] ?? null),
            ];
        }

        DB::transaction(function () use ($pirep, $rows): void {
            foreach ($rows as $row) {
                $pirep->positions()->create($row);
            }
        });

        return ApiResponse::data(['received' => count($rows)]);
    }

    public function file(Request $request, Pirep $pirep): JsonResponse
    {
        if (($denied = $this->denyUnlessOwned($request, $pirep)) !== null) {
            return $denied;
        }

        if (in_array($pirep->status, [Pirep::STATUS_PENDING, Pirep::STATUS_APPROVED], true)) {
            return ApiResponse::data([
                'id' => $pirep->id,
                'state' => $pirep->stateCode(),
            ]);
        }

        if (in_array($pirep->status, [Pirep::STATUS_REJECTED, Pirep::STATUS_CANCELLED], true)) {
            return ApiResponse::error('This PIREP is already closed.', 422);
        }

        if (! $pirep->isInProgress()) {
            return ApiResponse::error('This PIREP cannot be filed.', 422);
        }

        $data = $request->validate([
            'flight_time' => ['required', 'integer', 'min:1', 'max:5000'],
            'fuel_used' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'block_fuel' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'block_off_time' => ['nullable', 'string', 'max:40'],
            'block_on_time' => ['nullable', 'string', 'max:40'],
            'distance' => ['nullable', 'numeric', 'min:0', 'max:30000'],
            'landing_rate' => ['nullable', 'integer', 'min:-100000', 'max:100000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'source_name' => ['nullable', 'string', 'max:64'],
        ]);

        $updates = [
            'flight_time_minutes' => (int) $data['flight_time'],
            'status' => Pirep::STATUS_PENDING,
            'submitted_at' => now(),
        ];

        if (isset($data['distance']) && (float) $data['distance'] > 0) {
            $updates['distance_nm'] = max(1, (int) round((float) $data['distance']));
        }

        if (array_key_exists('fuel_used', $data)) {
            $updates['fuel_used'] = $this->intOrNull($data['fuel_used']);
        }

        if (array_key_exists('block_fuel', $data)) {
            $updates['block_fuel'] = $this->intOrNull($data['block_fuel']);
        }

        if (array_key_exists('block_off_time', $data)) {
            $updates['block_off_time'] = $data['block_off_time'];
        }

        if (array_key_exists('block_on_time', $data)) {
            $updates['block_on_time'] = $data['block_on_time'];
        }

        if (array_key_exists('landing_rate', $data)) {
            $updates['landing_rate'] = $this->intOrNull($data['landing_rate']);
        }

        if (isset($data['source_name']) && trim((string) $data['source_name']) !== '') {
            $updates['source_name'] = trim((string) $data['source_name']);
        }

        if (isset($data['notes']) && trim((string) $data['notes']) !== '') {
            $existing = trim((string) $pirep->remarks);
            $notes = trim((string) $data['notes']);
            $updates['remarks'] = $existing !== '' ? $existing."\n".$notes : $notes;
        }

        if ($pirep->flight_date === null) {
            $updates['flight_date'] = now()->toDateString();
        }

        $pirep->forceFill($updates)->save();

        return ApiResponse::data([
            'id' => $pirep->id,
            'state' => Pirep::STATUS_PENDING === $pirep->status ? 1 : $pirep->stateCode(),
        ]);
    }

    public function cancel(Request $request, Pirep $pirep): JsonResponse
    {
        if (($denied = $this->denyUnlessOwned($request, $pirep)) !== null) {
            return $denied;
        }

        if ($pirep->status === Pirep::STATUS_CANCELLED) {
            return ApiResponse::data(['id' => $pirep->id, 'state' => 4]);
        }

        if (in_array($pirep->status, [Pirep::STATUS_APPROVED, Pirep::STATUS_REJECTED], true)) {
            return ApiResponse::error('This PIREP is already closed.', 422);
        }

        DB::transaction(function () use ($pirep): void {
            $pirep->forceFill(['status' => Pirep::STATUS_CANCELLED])->save();

            if ($pirep->booking_id !== null) {
                $booking = Booking::query()->find($pirep->booking_id);

                if ($booking !== null && (int) $booking->pirep_id === (int) $pirep->id) {
                    $booking->forceFill(['pirep_id' => null])->save();
                }
            }
        });

        return ApiResponse::data(['id' => $pirep->id, 'state' => 4]);
    }

    private function denyUnlessOwned(Request $request, Pirep $pirep): ?JsonResponse
    {
        /** @var Pilot $pilot */
        $pilot = $request->attributes->get('api_pilot');

        if ((int) $pirep->pilot_id !== (int) $pilot->id) {
            return ApiResponse::error('PIREP not found.', 404);
        }

        return null;
    }

    private function intOrNull(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function parseTimestamp(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}
