<?php

namespace App\Services;

use App\Models\FinanceEntry;
use App\Models\Pirep;
use App\Models\Schedule;
use App\Models\ScheduleFare;
use App\Models\Pilot;
use App\Support\Money;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PirepReviewer
{
    /**
     * Approve a PIREP.
     *
     * The PIREP's city pair is added to the schedules once. Revenue uses the
     * PIREP's fare class: fare per seat times passengers, or cargo rate per
     * 100 lb times cargo pounds. If the chosen fare class was deleted after
     * filing, the fare snapshot saved on the PIREP is honored.
     *
     * @return array{schedule: Schedule, created: bool, revenue: string, fare: ScheduleFare|null, fare_name: string, category: string}
     */
    public function approve(Pirep $pirep, Pilot $reviewer): array
    {
        return DB::transaction(function () use ($pirep, $reviewer): array {
            $locked = Pirep::query()
                ->with(['departureAirport', 'arrivalAirport'])
                ->lockForUpdate()
                ->findOrFail($pirep->getKey());

            if ($locked->status !== Pirep::STATUS_PENDING) {
                throw new DomainException('This PIREP has already been reviewed.');
            }

            $type = $locked->isCargo() ? Schedule::TYPE_CARGO : Schedule::TYPE_PASSENGER;

            $schedule = Schedule::query()->firstOrCreate(
                [
                    'departure_airport_id' => $locked->departure_airport_id,
                    'arrival_airport_id' => $locked->arrival_airport_id,
                ],
                [
                    'distance_nm' => $locked->distance_nm,
                    'base_fare' => $type === Schedule::TYPE_CARGO
                        ? Schedule::defaultCargoRateFor((int) $locked->distance_nm)
                        : Schedule::defaultFareFor((int) $locked->distance_nm),
                    'flight_type' => $type,
                ],
            );

            $created = $schedule->wasRecentlyCreated;
            $resolved = $this->resolveFare($locked, $schedule, true);
            $fare = $resolved['fare'];
            $unitPrice = $resolved['price'];

            if ($type === Schedule::TYPE_CARGO) {
                $payload = max(0, (int) $locked->cargo_lbs);
                $revenueCents = (int) round(Money::toCents($unitPrice) * $payload / 100);
                $category = 'Cargo revenue';
                $description = sprintf(
                    'Cargo revenue · %s · %s → %s · %s lb · %s',
                    $locked->flight_number,
                    $locked->departureAirport->icao,
                    $locked->arrivalAirport->icao,
                    number_format($payload),
                    $resolved['name'],
                );
            } else {
                $payload = max(0, (int) $locked->passengers);
                $revenueCents = Money::toCents($unitPrice) * $payload;
                $category = 'Fare revenue';
                $description = sprintf(
                    'Fare revenue · %s · %s → %s · %d passengers · %s',
                    $locked->flight_number,
                    $locked->departureAirport->icao,
                    $locked->arrivalAirport->icao,
                    $payload,
                    $resolved['name'],
                );
            }

            $revenue = Money::fromCents($revenueCents);

            FinanceEntry::query()->create([
                'type' => FinanceEntry::TYPE_INCOME,
                'category' => $category,
                'description' => Str::limit($description, 252, ''),
                'amount' => $revenue,
                'occurred_on' => $locked->flight_date->toDateString(),
                'source' => FinanceEntry::SOURCE_PIREP,
                'pirep_id' => $locked->id,
                'created_by' => $reviewer->getKey(),
            ]);

            $locked->forceFill([
                'status' => Pirep::STATUS_APPROVED,
                'schedule_id' => $schedule->id,
                'schedule_fare_id' => $fare?->id,
                'fare_name' => $resolved['name'],
                'fare_price' => $unitPrice,
                'flight_type' => $type,
                'reviewed_at' => now(),
                'reviewed_by' => $reviewer->getKey(),
            ])->save();

            return [
                'schedule' => $schedule,
                'created' => $created,
                'revenue' => $revenue,
                'fare' => $fare,
                'fare_name' => $resolved['name'],
                'category' => $category,
            ];
        });
    }

    /**
     * Preview the fare and revenue that approving this PIREP would record.
     * Does not create a schedule or fare.
     *
     * @return array{schedule: Schedule|null, fare: ScheduleFare|null, fare_name: string, unit_price: string, unit_label: string, revenue: string, is_cargo: bool, payload: int, category: string}
     */
    public function preview(Pirep $pirep): array
    {
        $pirep->loadMissing(['departureAirport', 'arrivalAirport', 'scheduleFare']);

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

        $resolved = $this->resolveFare($pirep, $schedule, false);
        $isCargo = $resolved['type'] === Schedule::TYPE_CARGO;
        $unitPrice = $resolved['price'];
        $payload = $isCargo ? max(0, (int) $pirep->cargo_lbs) : max(0, (int) $pirep->passengers);
        $revenueCents = $isCargo
            ? (int) round(Money::toCents($unitPrice) * $payload / 100)
            : Money::toCents($unitPrice) * $payload;

        return [
            'schedule' => $schedule,
            'fare' => $resolved['fare'],
            'fare_name' => $resolved['name'],
            'unit_price' => $unitPrice,
            'unit_label' => Schedule::fareUnitLabel($resolved['type']),
            'revenue' => Money::fromCents($revenueCents),
            'is_cargo' => $isCargo,
            'payload' => $payload,
            'category' => $isCargo ? 'Cargo revenue' : 'Fare revenue',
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
     * Choose the fare used for a PIREP in one place for preview and approval.
     *
     * Preference order: the saved fare class when that row still exists for
     * this schedule and type, then the PIREP's own fare snapshot (so deleting
     * a class never changes an existing report), then the schedule default.
     *
     * @return array{fare: ScheduleFare|null, name: string, price: string, type: string}
     */
    private function resolveFare(Pirep $pirep, ?Schedule $schedule, bool $createDefault): array
    {
        $type = $pirep->isCargo() ? Schedule::TYPE_CARGO : Schedule::TYPE_PASSENGER;
        $fallbackName = $type === Schedule::TYPE_CARGO ? 'Cargo' : 'Economy';

        if ($schedule !== null && $pirep->schedule_fare_id !== null) {
            $candidate = $pirep->scheduleFare ?? ScheduleFare::query()->find($pirep->schedule_fare_id);

            if ($candidate !== null
                && (int) $candidate->schedule_id === (int) $schedule->id
                && $candidate->type === $type) {
                return [
                    'fare' => $candidate,
                    'name' => $candidate->name,
                    'price' => (string) $candidate->price,
                    'type' => $type,
                ];
            }
        }

        if ($pirep->fare_price !== null) {
            return [
                'fare' => null,
                'name' => $pirep->fare_name ?: $fallbackName,
                'price' => (string) $pirep->fare_price,
                'type' => $type,
            ];
        }

        if ($schedule !== null) {
            $fare = $createDefault
                ? $schedule->ensureDefaultFare($type)
                : $schedule->defaultFareForType($type);

            if ($fare !== null) {
                return [
                    'fare' => $fare,
                    'name' => $fare->name,
                    'price' => (string) $fare->price,
                    'type' => $type,
                ];
            }

            $price = $type === Schedule::TYPE_CARGO
                ? Schedule::defaultCargoRateFor((int) $schedule->distance_nm)
                : number_format((float) ($schedule->base_fare ?: Schedule::defaultFareFor((int) $schedule->distance_nm)), 2, '.', '');

            return [
                'fare' => null,
                'name' => $fallbackName,
                'price' => $price,
                'type' => $type,
            ];
        }

        return [
            'fare' => null,
            'name' => $fallbackName,
            'price' => $type === Schedule::TYPE_CARGO
                ? Schedule::defaultCargoRateFor((int) $pirep->distance_nm)
                : Schedule::defaultFareFor((int) $pirep->distance_nm),
            'type' => $type,
        ];
    }
}
