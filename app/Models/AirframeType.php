<?php

namespace App\Models;

use App\Support\Weight;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['icao_code', 'manufacturer', 'name', 'type', 'weight_unit', 'passenger_capacity', 'cargo_capacity_lbs', 'range_nm', 'cruise_speed_kts'])]
class AirframeType extends Model
{
    public const TYPE_PASSENGER = 'passenger';

    public const TYPE_CARGO = 'cargo';

    /**
     * @var array<string, string>
     */
    public const TYPES = [
        self::TYPE_PASSENGER => 'Passenger',
        self::TYPE_CARGO => 'Cargo',
    ];

    protected $attributes = [
        'type' => self::TYPE_PASSENGER,
        'weight_unit' => Weight::UNIT_LBS,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'passenger_capacity' => 'integer',
            'cargo_capacity_lbs' => 'integer',
            'range_nm' => 'integer',
            'cruise_speed_kts' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        $normalize = static function (AirframeType $airframe): void {
            if (! array_key_exists((string) $airframe->type, self::TYPES)) {
                $airframe->type = self::TYPE_PASSENGER;
            }

            $airframe->weight_unit = Weight::normalize($airframe->weight_unit);

            if ($airframe->type === self::TYPE_CARGO) {
                $airframe->passenger_capacity = 0;
            } else {
                $airframe->cargo_capacity_lbs = null;
            }
        };

        static::creating($normalize);
        static::updating($normalize);
    }

    public function pireps(): HasMany
    {
        return $this->hasMany(Pirep::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function liveries(): HasMany
    {
        return $this->hasMany(Livery::class);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(AirframeClass::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Full display name, for example "Boeing 737-800 (B738)".
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => trim($this->manufacturer.' '.$this->name).' ('.$this->icao_code.')');
    }

    /**
     * Short aircraft name without the ICAO type code, for example "Boeing 737-800".
     */
    protected function shortName(): Attribute
    {
        return Attribute::get(fn (): string => trim($this->manufacturer.' '.$this->name));
    }

    public function isCargo(): bool
    {
        return $this->type === self::TYPE_CARGO;
    }

    public function isPassenger(): bool
    {
        return ! $this->isCargo();
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? 'Passenger';
    }

    /**
     * Saved weight unit for this airframe: "lbs" or "kg".
     */
    public function weightUnit(): string
    {
        return Weight::normalize($this->weight_unit ?? Weight::UNIT_LBS);
    }

    public function weightLabel(): string
    {
        return Weight::label($this->weight_unit);
    }

    public function hasCargoCapacity(): bool
    {
        return $this->isCargo() && (int) $this->cargo_capacity_lbs > 0;
    }

    /**
     * Total capacity in its canonical stored form: seats for passenger aircraft,
     * or pounds for cargo aircraft.
     */
    public function totalCapacity(): int
    {
        return $this->isCargo()
            ? (int) ($this->cargo_capacity_lbs ?? 0)
            : (int) ($this->passenger_capacity ?? 0);
    }

    public function hasPassengerCapacity(): bool
    {
        return $this->isPassenger() && (int) $this->passenger_capacity > 0;
    }

    /**
     * Total capacity in the airframe's own unit: seats for passenger aircraft,
     * or weight in its saved weight unit for cargo aircraft.
     */
    public function capacityLabel(): string
    {
        if ($this->isCargo()) {
            return $this->hasCargoCapacity()
                ? Weight::format($this->cargo_capacity_lbs, $this->weightUnit())
                : 'Not set';
        }

        return number_format((int) $this->passenger_capacity).' seats';
    }

    /**
     * Classes this airframe sells for a passenger or cargo schedule.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, AirframeClass>
     */
    public function classesForType(?string $type = null): \Illuminate\Database\Eloquent\Collection
    {
        $type = $type === self::TYPE_CARGO ? self::TYPE_CARGO : self::TYPE_PASSENGER;
        $codes = AirframeClass::codesForType($type);

        if ($this->relationLoaded('classes')) {
            return $this->classes
                ->filter(fn (AirframeClass $class): bool => in_array($class->code, $codes, true))
                ->values();
        }

        return $this->classes()->whereIn('code', $codes)->get();
    }
}
