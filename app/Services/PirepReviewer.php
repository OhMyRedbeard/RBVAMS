<?php

namespace App\Services;

use App\Models\AirframeClass;
use App\Models\Pilot;
use App\Models\Pirep;
use App\Models\Schedule;
use App\Models\ScheduleFare;
use App\Support\Weight;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PirepReviewer
{
    /**
     * Approve a PIREP.
     *
     * The PIREP's city pair is added to the schedules once. The report keeps
     * its class snapshot (fare code, name, price and unit) for later display.
     *
     * @return array{schedule: Schedule, created: bool, fare: AirframeClass|null, fare_name: string, fare_code: string|null}
     */
    public function approve(Pirep $pirep, Pilot $reviewer): array
    {
        return DB::transaction(function () use ($pirep, $reviewer): array {
            $locked = Pirep::query()
                ->with(['departureAirport', 'arrivalAirport', 'scheduleFare', 'airframeClass'])
                ->lockForUpdate()
                ->findOrFail($pirep->getKey());

            if ($locked->status !== Pirep::STATUS_PENDING) {
                throw new DomainException('This PIREP has already been reviewed.');
            }

            $type = $locked->isCargo() ? Schedule::TYPE_CARGO : Schedule::TYPE_PASSENGER;
            $isCargo = $type === Schedule::TYPE_CARGO;

            $schedule = Schedule::query()->firstOrCreate(
                [
                    'departure_airport_id' => $locked->departure_airport_id,
                    'arrival_airport_id' => $locked->arrival_airport_id,
                ],
                [
                    'distance_nm' => $locked->distance_nm,
                    'base_fare' => $isCargo
                        ? Schedule::defaultCargoRateFor((int) $locked->distance_nm)
                        : Schedule::defaultFareFor((int) $locked->distance_nm),
                    'flight_type' => $type,
                ],
            );

            $created = $schedule->wasRecentlyCreated;
            $resolved = $this->resolveFare($locked, $schedule);
            $class = $resolved['class'];

            $locked->forceFill([
                'status' => Pirep::STATUS_APPROVED,
                'schedule_id' => $schedule->id,
                'airframe_class_id' => $class?->id,
                'fare_code' => $resolved['code'],
                'fare_name' => $resolved['name'],
                'fare_price' => $resolved['price'],
                'fare_unit' => $resolved['unit'],
                'class_capacity' => $locked->class_capacity ?: $this->airframeCapacity($locked),
                'flight_type' => $type,
                'reviewed_at' => now(),
                'reviewed_by' => $reviewer->getKey(),
            ])->save();

            return [
                'schedule' => $schedule,
                'created' => $created,
                'fare' => $class,
                'fare_name' => $resolved['name'],
                'fare_code' => $resolved['code'],
            ];
        });
    }

    /**
     * Preview the class and payload that approving this PIREP will use.
     * Does not create a schedule, fare or any other record.
     *
     * @return array{schedule: Schedule|null, class: AirframeClass|null, fare: AirframeClass|null, fare_name: string, fare_code: string|null, unit_price: string, unit: string, unit_label: string, is_cargo: bool, payload: int, payload_label: string}
     */
    public function preview(Pirep $pirep): array
    {
        $pirep->loadMissing(['departureAirport', 'arrivalAirport', 'scheduleFare', 'airframeClass', 'airframeType']);

        $schedule = null;

        if ($pirep->schedule_id !== null) {
            $schedule = Schedule::query()->find($pirep->schedule_id);
        }

        if ($schedule === null) {
            $schedule = Schedule::query()
                ->where('departure_airport_id', $pirep->departure_airport_id)
                ->where('arrival_airport_id', $pirep->arrival_airport_id)
                ->first();
        }

        $resolved = $this->resolveFare($pirep, $schedule);
        $isCargo = $resolved['type'] === Schedule::TYPE_CARGO;
        $unit = $resolved['unit'];

        if ($isCargo) {
            $cargoLbs = max(0, (int) $pirep->cargo_lbs);
            [$payload, $payloadLabel] = $this->cargoPayload($cargoLbs, $unit);
        } else {
            $payload = max(0, (int) $pirep->passengers);
            $payloadLabel = number_format($payload).' '.Str::plural('passenger', $payload);
        }

        return [
            'schedule' => $schedule,
            'class' => $resolved['class'],
            'fare' => $resolved['class'],
            'fare_name' => $resolved['name'],
            'fare_code' => $resolved['code'],
            'unit_price' => $resolved['price'],
            'unit' => $unit,
            'unit_label' => fare_unit_label($unit),
            'is_cargo' => $isCargo,
            'payload' => $payload,
            'payload_label' => $payloadLabel,
        ];
    }

    public function reject(Pirep $pirep, Pilot $reviewer, ?string $note = null): Pirep
    {
        return DB::transaction(function () use ($pirep, $reviewer, $note): Pirep {
            $locked = Pirep::query()->lockForUpdate()->findOrFail($pirep->getKey());

            if ($locked->status !== Pirep::STATUS_PENDING) {
                throw new DomainException('This PIREP has already been reviewed.');
            }

            $locked->forceFill([
                'status' => Pirep::STATUS_REJECTED,
                'admin_note' => $note !== null && trim($note) !== '' ? trim($note) : null,
                'reviewed_at' => now(),
                'reviewed_by' => $reviewer->getKey(),
            ])->save();

            return $locked;
        });
    }

    /**
     * Resolve the fare snapshot used for preview and approval.
     *
     * Preference order: the PIREP's own fare snapshot, its saved airframe
     * class (when the snapshot has no price), the legacy schedule fare row,
     * the airframe class defaults, and finally a legacy route fallback.
     *
     * @return array{class: AirframeClass|null, name: string, code: string|null, price: string, unit: string, type: string}
     */
    private function resolveFare(Pirep $pirep, ?Schedule $schedule): array
    {
        $type = $pirep->isCargo() ? Schedule::TYPE_CARGO : Schedule::TYPE_PASSENGER;
        $fallbackName = $type === Schedule::TYPE_CARGO ? 'Cargo' : 'Economy';
        $fallbackCode = $type === Schedule::TYPE_CARGO ? AirframeClass::CODE_CARGO : AirframeClass::CODE_ECONOMY;
        $unit = $this->normalizeUnit($pirep->fare_unit, $type);
        $class = $pirep->airframeClass;

        if ($class !== null && $class->type !== $type) {
            $class = null;
        }

        if ($pirep->fare_price !== null) {
            return [
                'class' => $class,
                'name' => $pirep->fare_name ?: ($class?->name ?? $fallbackName),
                'code' => $pirep->fare_code ?: $class?->code,
                'price' => (string) $pirep->fare_price,
                'unit' => $unit,
                'type' => $type,
            ];
        }

        if ($class !== null) {
            return [
                'class' => $class,
                'name' => $class->name,
                'code' => $class->code,
                'price' => (string) $class->price,
                'unit' => $class->unit(),
                'type' => $type,
            ];
        }

        if ($schedule !== null && $pirep->schedule_fare_id !== null) {
            $candidate = $pirep->scheduleFare ?? ScheduleFare::query()->find($pirep->schedule_fare_id);

            if ($candidate !== null
                && (int) $candidate->schedule_id === (int) $schedule->id
                && $candidate->type === $type) {
                return [
                    'class' => null,
                    'name' => $candidate->name,
                    'code' => null,
                    'price' => (string) $candidate->price,
                    'unit' => $type === Schedule::TYPE_CARGO ? '100lbs' : 'seat',
                    'type' => $type,
                ];
            }
        }

        if ($pirep->airframe_type_id !== null) {
            $defaultClass = AirframeClass::query()
                ->where('airframe_type_id', $pirep->airframe_type_id)
                ->whereIn('code', AirframeClass::codesForType($type))
                ->orderBy('price')
                ->first();

            if ($defaultClass !== null) {
                return [
                    'class' => $defaultClass,
                    'name' => $defaultClass->name,
                    'code' => $defaultClass->code,
                    'price' => (string) $defaultClass->price,
                    'unit' => $defaultClass->unit(),
                    'type' => $type,
                ];
            }
        }

        if ($type === Schedule::TYPE_CARGO) {
            $price = $schedule?->fares()
                ->where('type', Schedule::TYPE_CARGO)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->value('price') ?? ($schedule !== null
                    ? Schedule::defaultCargoRateFor((int) $schedule->distance_nm)
                    : Schedule::defaultCargoRateFor((int) $pirep->distance_nm));

            return [
                'class' => null,
                'name' => $fallbackName,
                'code' => $fallbackCode,
                'price' => (string) $price,
                'unit' => '100lbs',
                'type' => $type,
            ];
        }

        $price = $schedule !== null
            ? (string) ($schedule->base_fare ?: Schedule::defaultFareFor((int) $schedule->distance_nm))
            : Schedule::defaultFareFor((int) $pirep->distance_nm);

        return [
            'class' => null,
            'name' => $fallbackName,
            'code' => $fallbackCode,
            'price' => $price,
            'unit' => 'seat',
            'type' => $type,
        ];
    }

    private function normalizeUnit(?string $unit, string $type): string
    {
        if ($type !== Schedule::TYPE_CARGO) {
            return 'seat';
        }

        return in_array($unit, ['kg', 'lbs', '100lbs'], true) ? $unit : '100lbs';
    }

    /**
     * Cargo weight expressed in the saved fare unit.
     *
     * @return array{0: int, 1: string} The amount and a display label.
     */
    private function cargoPayload(int $cargoLbs, string $unit): array
    {
        if ($unit === 'kg') {
            $amount = (int) round($cargoLbs / Weight::LBS_PER_KG);

            return [$amount, number_format($amount).' kg'];
        }

        return [$cargoLbs, number_format($cargoLbs).' lb'];
    }

    /**
     * Capacity snapshot for new approvals when the PIREP did not save one.
     */
    private function airframeCapacity(Pirep $pirep): ?int
    {
        $capacity = $pirep->airframeType?->totalCapacity();

        return $capacity ?: null;
    }
}
