<?php

namespace App\Models;

use App\Support\Weight;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'reference',
    'flight_number',
    'schedule_id',
    'airframe_type_id',
    'airframe_name',
    'pilot_id',
    'schedule_fare_id',
    'airframe_class_id',
    'fare_code',
    'fare_name',
    'fare_price',
    'fare_type',
    'fare_unit',
    'class_capacity',
    'pirep_id',
    'simbrief_id',
    'simbrief_url',
    'simbrief_generated_at',
])]
class Booking extends Model
{
    protected $attributes = [
        'fare_type' => 'passenger',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fare_price' => 'decimal:2',
            'class_capacity' => 'integer',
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

            if (empty($booking->airframe_name) && $booking->airframe_type_id !== null) {
                $booking->airframe_name = AirframeType::query()->find($booking->airframe_type_id)?->full_name ?? 'Unknown aircraft';
            }
        });
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function airframeType(): BelongsTo
    {
        return $this->belongsTo(AirframeType::class);
    }

    public function pilot(): BelongsTo
    {
        return $this->belongsTo(Pilot::class);
    }

    public function scheduleFare(): BelongsTo
    {
        return $this->belongsTo(ScheduleFare::class);
    }

    public function airframeClass(): BelongsTo
    {
        return $this->belongsTo(AirframeClass::class);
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

    public function isCargo(): bool
    {
        return ($this->fare_type ?: $this->schedule?->flight_type) === Schedule::TYPE_CARGO;
    }

    public function fareUnitLabel(): string
    {
        if ($this->fare_unit) {
            return fare_unit_label($this->fare_unit);
        }

        return ($this->fare_type ?: Schedule::TYPE_PASSENGER) === Schedule::TYPE_CARGO ? 'per 100 lb' : 'per seat';
    }

    /**
     * Weight unit for displaying this booking's class capacity.
     */
    public function capacityWeightUnit(): string
    {
        if (in_array($this->fare_unit, ['kg', 'lbs'], true)) {
            return $this->fare_unit;
        }

        if ($this->fare_unit === '100lbs') {
            return Weight::UNIT_LBS;
        }

        return $this->airframeType?->weightUnit() ?? Weight::UNIT_LBS;
    }

    public function classLabel(): string
    {
        $code = $this->fare_code ?: $this->airframeClass?->code;

        return ($code ? $code.' · ' : '').($this->fare_name ?: 'Standard fare');
    }

    public function simbriefStaticId(): string
    {
        return 'RBV'.$this->id;
    }
}
