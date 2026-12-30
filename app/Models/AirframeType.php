<?php

namespace App\Models;

use App\Support\Weight;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['icao_code', 'simbrief_airframe_id', 'manufacturer', 'name', 'type', 'weight_unit', 'range_nm', 'cruise_speed_kts'])]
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

}
