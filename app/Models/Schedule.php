<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['departure_airport_id', 'arrival_airport_id', 'distance_nm', 'flight_type'])]
class Schedule extends Model
{
    public const TYPE_PASSENGER = 'passenger';

    public const TYPE_CARGO = 'cargo';

    public const FLIGHT_TYPES = [
        self::TYPE_PASSENGER => 'Passenger',
        self::TYPE_CARGO => 'Cargo',
    ];

    protected $attributes = [
        'flight_type' => self::TYPE_PASSENGER,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'distance_nm' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Schedule $schedule): void {
            if (! array_key_exists((string) $schedule->flight_type, self::FLIGHT_TYPES)) {
                $schedule->flight_type = self::TYPE_PASSENGER;
            }
        });
    }

    public function departureAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'departure_airport_id');
    }

    public function arrivalAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'arrival_airport_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function pireps(): HasMany
    {
        return $this->hasMany(Pirep::class);
    }

    public function isCargo(): bool
    {
        return $this->flight_type === self::TYPE_CARGO;
    }

    public function getFlightTypeLabelAttribute(): string
    {
        return self::FLIGHT_TYPES[$this->flight_type] ?? 'Passenger';
    }

    /**
     * Passenger-facing flight number, generated from the airline code and route.
     * The numeric suffix is also what WingACARS expects as flight_number.
     */
    protected function flightNumber(): Attribute
    {
        return Attribute::get(function (): string {
            $code = strtoupper((string) setting('airline.icao', 'RBV'));

            return $code.(100 + (int) $this->id);
        });
    }

    public function getNumericFlightNumberAttribute(): string
    {
        return (string) (100 + (int) $this->id);
    }

    /**
     * Estimated flight time in minutes using the booked airframe's cruise
     * speed, or a 450 kt default.
     */
    public function estimatedFlightTimeMinutes(?AirframeType $airframe = null): int
    {
        $speed = (int) ($airframe?->cruise_speed_kts ?: 450);

        return max(1, (int) round($this->distance_nm / max(50, $speed) * 60));
    }
}
