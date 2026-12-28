<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['icao', 'iata', 'name', 'city', 'country', 'latitude', 'longitude'])]
class Airport extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function departures(): HasMany
    {
        return $this->hasMany(Schedule::class, 'departure_airport_id');
    }

    public function arrivals(): HasMany
    {
        return $this->hasMany(Schedule::class, 'arrival_airport_id');
    }

    /**
     * A compact label for select menus.
     */
    public function getLabelAttribute(): string
    {
        $place = collect([$this->city, $this->country])->filter()->implode(', ');

        return $this->icao.' · '.$this->name.($place !== '' ? ' — '.$place : '');
    }
}
