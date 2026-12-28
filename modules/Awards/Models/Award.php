<?php

namespace Modules\Awards\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Award extends Model
{
    public const CRITERIA = [
        'flights' => 'Approved flights',
        'hours' => 'Flight hours',
        'distance' => 'Distance flown (nm)',
    ];

    /**
     * Icons an award may use. Only these classes are rendered in views.
     */
    public const ICONS = [
        'bi-trophy-fill' => 'Trophy',
        'bi-award-fill' => 'Award rosette',
        'bi-star-fill' => 'Star',
        'bi-gem' => 'Gem',
        'bi-airplane-fill' => 'Aeroplane',
        'bi-globe-americas' => 'Globe',
        'bi-compass-fill' => 'Compass',
        'bi-fire' => 'Flame',
        'bi-rocket-takeoff-fill' => 'Rocket',
        'bi-shield-fill-check' => 'Shield',
        'bi-people-fill' => 'Crew',
        'bi-clock-fill' => 'Clock',
    ];

    protected $fillable = [
        'title',
        'slug',
        'description',
        'icon',
        'criteria',
        'threshold',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'threshold' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function iconClass(): string
    {
        return array_key_exists($this->icon, self::ICONS) ? $this->icon : 'bi-trophy-fill';
    }

    public function criteriaLabel(): string
    {
        return self::CRITERIA[$this->criteria] ?? 'Approved flights';
    }

    /**
     * A pilot record as returned by PilotService::statsForPilot().
     *
     * @param  array<string, mixed>  $pilot
     */
    public function valueFor(array $pilot): int|float
    {
        return match ($this->criteria) {
            'hours' => (float) ($pilot['hours'] ?? 0),
            'distance' => (int) ($pilot['distance_nm'] ?? 0),
            default => (int) ($pilot['flights'] ?? 0),
        };
    }

    /**
     * @param  array<string, mixed>  $pilot
     */
    public function isEarnedBy(array $pilot): bool
    {
        return $this->valueFor($pilot) >= max(1, (int) $this->threshold);
    }

    /**
     * @param  array<string, mixed>  $pilot
     */
    public function progressPercent(array $pilot): int
    {
        $threshold = max(1, (int) $this->threshold);

        return (int) min(100, floor($this->valueFor($pilot) / $threshold * 100));
    }

    /**
     * @param  array<string, mixed>  $pilot
     */
    public function valueLabel(array $pilot): string
    {
        $value = $this->valueFor($pilot);

        return match ($this->criteria) {
            'hours' => number_format((float) $value, 1).' h',
            'distance' => number_format((int) $value).' nm',
            default => number_format((int) $value),
        };
    }

    public function thresholdLabel(): string
    {
        return match ($this->criteria) {
            'hours' => number_format((int) $this->threshold).' flight hours',
            'distance' => number_format((int) $this->threshold).' nm flown',
            default => number_format((int) $this->threshold).' approved '.\Illuminate\Support\Str::plural('flight', (int) $this->threshold),
        };
    }
}
