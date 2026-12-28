<?php

namespace Modules\Tours\Models;

use App\Models\Airport;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TourLeg extends Model
{
    protected $fillable = [
        'tour_id',
        'position',
        'departure_airport_id',
        'arrival_airport_id',
        'note',
    ];

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function departureAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'departure_airport_id');
    }

    public function arrivalAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'arrival_airport_id');
    }

    public function routeKey(): string
    {
        return $this->departure_airport_id.'-'.$this->arrival_airport_id;
    }
}
