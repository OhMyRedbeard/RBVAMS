<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['icao_code', 'manufacturer', 'name', 'passenger_capacity', 'cargo_capacity_lbs', 'range_nm', 'cruise_speed_kts'])]
class AirframeType extends Model
{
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

    public function hasCargoCapacity(): bool
    {
        return (int) $this->cargo_capacity_lbs > 0;
    }
}
