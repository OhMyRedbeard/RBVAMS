<?php

namespace App\Services;

use App\Models\Pilot;
use App\Models\Pirep;
use App\Models\Schedule;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PirepReviewer
{
    /**
     * Approve a PIREP.
     *
     * The PIREP's city pair is added to the schedules once.
     *
     * @return array{schedule: Schedule, created: bool}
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
                    'flight_type' => $type,
                ],
            );

            $created = $schedule->wasRecentlyCreated;

            $locked->forceFill([
                'status' => Pirep::STATUS_APPROVED,
                'schedule_id' => $schedule->id,
                'flight_type' => $type,
                'reviewed_at' => now(),
                'reviewed_by' => $reviewer->getKey(),
            ])->save();

            return [
                'schedule' => $schedule,
                'created' => $created,
            ];
        });
    }

    /**
     * Preview the payload and schedule that approving this PIREP will use.
     * Does not create a schedule or any other record.
     *
     * @return array{schedule: Schedule|null, is_cargo: bool, payload: int, payload_label: string}
     */
    public function preview(Pirep $pirep): array
    {
        $pirep->loadMissing(['departureAirport', 'arrivalAirport', 'airframeType']);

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

        $isCargo = $pirep->isCargo();

        if ($isCargo) {
            $payload = max(0, $pirep->cargoDisplayWeight());
            $payloadLabel = weight(max(0, (int) $pirep->cargo_lbs), $pirep->cargoDisplayUnit());
        } else {
            $payload = max(0, (int) $pirep->passengers);
            $payloadLabel = number_format($payload).' '.Str::plural('passenger', $payload);
        }

        return [
            'schedule' => $schedule,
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
}
