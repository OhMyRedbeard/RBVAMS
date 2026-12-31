<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'reference',
    'flight_number',
    'schedule_id',
    'departure_airport_id',
    'arrival_airport_id',
    'distance_nm',
    'airframe_type_id',
    'airframe_name',
    'pilot_id',
    'flight_type',
    'pirep_id',
    'simbrief_id',
    'simbrief_url',
    'simbrief_generated_at',
])]
class Booking extends Model
{
    protected $attributes = [
        'flight_type' => 'passenger',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'distance_nm' => 'integer',
            'simbrief_generated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Booking $booking): void {
            if (empty($booking->reference)) {
                do {
                    $reference = 'RBV-'.Str::upper(Str::random(6));
                } while (static::query()->where('reference', $reference)->exists());

                $booking->reference = $reference;
            }

            if (empty($booking->flight_number) && $booking->schedule_id === null) {
                $booking->flight_number = static::nextCustomFlightNumber();
            }

            if (empty($booking->airframe_name) && $booking->airframe_type_id !== null) {
                $booking->airframe_name = AirframeType::query()->find($booking->airframe_type_id)?->full_name ?? 'Unknown aircraft';
            }

            if ($booking->schedule_id !== null) {
                $schedule = Schedule::query()->find($booking->schedule_id);

                if ($schedule !== null) {
                    $booking->departure_airport_id ??= $schedule->departure_airport_id;
                    $booking->arrival_airport_id ??= $schedule->arrival_airport_id;
                    $booking->distance_nm ??= $schedule->distance_nm;
                }
            }
        });
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function departureAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'departure_airport_id');
    }

    public function arrivalAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'arrival_airport_id');
    }

    public function airframeType(): BelongsTo
    {
        return $this->belongsTo(AirframeType::class);
    }

    public function pilot(): BelongsTo
    {
        return $this->belongsTo(Pilot::class);
    }

    public function pirep(): BelongsTo
    {
        return $this->belongsTo(Pirep::class);
    }

    public function scopeUnflown(Builder $query): Builder
    {
        return $query->whereNull('pirep_id');
    }

    public function isFlown(): bool
    {
        return $this->pirep_id !== null;
    }

    /**
     * Next number for a custom flight: the airline ICAO code plus the next
     * custom-flight position (for example RBV1, RBV2), skipping any number
     * already used by a booking or a scheduled route.
     */
    public static function nextCustomFlightNumber(): string
    {
        $code = strtoupper(trim((string) setting('airline.icao', 'RBV')));
        $code = $code !== '' ? $code : 'RBV';

        $customCount = 0;
        $used = [];

        $bookings = static::query()
            ->lockForUpdate()
            ->get(['schedule_id', 'flight_number']);

        foreach ($bookings as $booking) {
            $number = (string) $booking->flight_number;

            if ($number !== '') {
                $used[$number] = true;
            }

            if ($booking->schedule_id === null) {
                $customCount++;
            }
        }

        foreach (Schedule::query()->pluck('id') as $scheduleId) {
            $used[$code.(100 + (int) $scheduleId)] = true;
        }

        $next = $customCount + 1;

        while (isset($used[$code.$next])) {
            $next++;
        }

        return $code.$next;
    }

    public function numericFlightNumber(): string
    {
        if (preg_match('/(\d+)$/', (string) $this->flight_number, $matches)) {
            return $matches[1];
        }

        return (string) (100 + (int) $this->id);
    }

    public function estimatedFlightTimeMinutes(?AirframeType $airframe = null): int
    {
        $speed = (int) ($airframe?->cruise_speed_kts ?: $this->airframeType?->cruise_speed_kts ?: 450);

        return max(1, (int) round(((int) $this->distance_nm) / max(50, $speed) * 60));
    }

    public function isCargo(): bool
    {
        return ($this->flight_type ?: Schedule::TYPE_PASSENGER) === Schedule::TYPE_CARGO;
    }

    public function simbriefStaticId(): string
    {
        return 'RBV'.$this->id;
    }
}
