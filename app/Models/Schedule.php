<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use App\Support\Weight;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['departure_airport_id', 'arrival_airport_id', 'distance_nm', 'base_fare', 'flight_type'])]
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
            'base_fare' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Schedule $schedule): void {
            if (! array_key_exists($schedule->flight_type, self::FLIGHT_TYPES)) {
                $schedule->flight_type = self::TYPE_PASSENGER;
            }

            if ($schedule->base_fare === null || $schedule->base_fare === '') {
                $schedule->base_fare = static::defaultFareFor((int) $schedule->distance_nm);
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

    public function fares(): HasMany
    {
        return $this->hasMany(ScheduleFare::class)->orderBy('sort_order')->orderBy('id');
    }

    public function pireps(): HasMany
    {
        return $this->hasMany(Pirep::class);
    }

    /**
     * Starting per-seat fare for a newly discovered city pair.
     */
    public static function defaultFareFor(int $distanceNm): string
    {
        return number_format(max(49, round($distanceNm * 0.12, 2)), 2, '.', '');
    }

    /**
     * Suggested cargo rate per 100 lb for a newly discovered city pair.
     */
    public static function defaultCargoRateFor(int $distanceNm): string
    {
        return number_format(max(250, round($distanceNm * 0.45, 2)), 2, '.', '');
    }

    /**
     * Cheapest class across the fleet for the type this schedule sells.
     */
    public function cheapestClass(?string $type = null): ?AirframeClass
    {
        $type = $type ?: ($this->flight_type ?: self::TYPE_PASSENGER);
        $type = $type === self::TYPE_CARGO ? self::TYPE_CARGO : self::TYPE_PASSENGER;

        $classes = AirframeClass::query()
            ->whereIn('code', AirframeClass::codesForType($type))
            ->whereHas('airframeType', fn ($query) => $query->where('type', $type))
            ->with('airframeType')
            ->get();

        if ($type === self::TYPE_CARGO) {
            // Cargo prices use each airframe's own weight unit. Compare them
            // as a common per-pound rate to find the true lowest rate.
            $classes = $classes->sortBy(fn (AirframeClass $class): float => (float) $class->price
                * ($class->airframeType?->weightUnit() === Weight::UNIT_KG ? 1 / Weight::LBS_PER_KG : 1));
        } else {
            $classes = $classes->sortBy('price');
        }

        return $classes->first();
    }

    public function isCargo(): bool
    {
        return $this->flight_type === self::TYPE_CARGO;
    }

    public function getFlightTypeLabelAttribute(): string
    {
        return self::FLIGHT_TYPES[$this->flight_type] ?? 'Passenger';
    }

    public function defaultFareForType(?string $type = null): ?ScheduleFare
    {
        $type = $type ?: ($this->flight_type ?: self::TYPE_PASSENGER);

        return $this->fares()
            ->where('type', $type)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();
    }

    /**
     * The fare classes a pilot can choose from for this schedule.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, ScheduleFare>
     */
    public function faresForType(?string $type = null)
    {
        $type = $type ?: ($this->flight_type ?: self::TYPE_PASSENGER);

        return $this->fares()->where('type', $type)->get();
    }

    /**
     * Return the first fare of the given type, creating the airline default
     * when none exist yet.
     */
    public function ensureDefaultFare(?string $type = null): ScheduleFare
    {
        $type = array_key_exists((string) $type, self::FLIGHT_TYPES) ? $type : ($this->flight_type ?: self::TYPE_PASSENGER);

        $existing = $this->defaultFareForType($type);

        if ($existing !== null) {
            return $existing;
        }

        $isCargo = $type === self::TYPE_CARGO;

        return $this->fares()->create([
            'code' => $isCargo ? 'CARGO' : 'ECON',
            'name' => $isCargo ? 'Cargo' : 'Economy',
            'type' => $type,
            'price' => $isCargo
                ? static::defaultCargoRateFor((int) $this->distance_nm)
                : number_format((float) ($this->base_fare ?: static::defaultFareFor((int) $this->distance_nm)), 2, '.', ''),
            'sort_order' => 0,
        ]);
    }

    /**
     * Keep the legacy base_fare column aligned with the default Economy fare.
     */
    public function syncBaseFareFromFares(): void
    {
        $fare = $this->defaultFareForType(self::TYPE_PASSENGER);

        if ($fare === null) {
            return;
        }

        if ((string) $this->base_fare !== (string) $fare->price) {
            $this->forceFill(['base_fare' => $fare->price])->saveQuietly();
        }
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
