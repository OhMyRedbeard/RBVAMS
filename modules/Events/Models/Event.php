<?php

namespace Modules\Events\Models;

use App\Models\AirframeType;
use App\Models\Airport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'summary',
        'description',
        'location',
        'departure_airport_id',
        'arrival_airport_id',
        'airframe_type_id',
        'starts_at',
        'ends_at',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_published' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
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

    public function rsvps(): HasMany
    {
        return $this->hasMany(EventRsvp::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * True while the event has not finished yet. Events without an end time
     * count as finished once their start time passes.
     */
    public function isUpcoming(): bool
    {
        return ($this->ends_at ?? $this->starts_at)->isFuture();
    }

    public function hasRoute(): bool
    {
        return $this->departure_airport_id !== null && $this->arrival_airport_id !== null;
    }
}
