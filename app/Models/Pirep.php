<?php

namespace App\Models;

use App\Support\Weight;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'reference',
    'pilot_id',
    'pilot_name',
    'pilot_email',
    'booking_id',
    'schedule_id',
    'schedule_fare_id',
    'airframe_class_id',
    'fare_code',
    'fare_name',
    'fare_price',
    'fare_unit',
    'class_capacity',
    'flight_type',
    'cargo_lbs',
    'flight_number',
    'airframe_type_id',
    'airframe_name',
    'departure_airport_id',
    'arrival_airport_id',
    'flight_date',
    'flight_time_minutes',
    'distance_nm',
    'passengers',
    'cruise_altitude_ft',
    'remarks',
    'status',
    'admin_note',
    'reviewed_at',
    'reviewed_by',
    'source',
    'source_name',
    'acars_status',
    'route',
    'planned_distance_nm',
    'planned_flight_time_minutes',
    'block_fuel',
    'fuel_used',
    'block_off_time',
    'block_on_time',
    'landing_rate',
    'submitted_at',
])]
class Pirep extends Model
{
    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * WingACARS-compatible numeric PIREP states.
     */
    public const STATE_CODES = [
        self::STATUS_IN_PROGRESS => 0,
        self::STATUS_PENDING => 1,
        self::STATUS_APPROVED => 2,
        self::STATUS_REJECTED => 3,
        self::STATUS_CANCELLED => 4,
    ];

    protected $attributes = [
        'flight_type' => Schedule::TYPE_PASSENGER,
        'source' => 'manual',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'flight_date' => 'date',
            'reviewed_at' => 'datetime',
            'submitted_at' => 'datetime',
            'flight_time_minutes' => 'integer',
            'distance_nm' => 'integer',
            'passengers' => 'integer',
            'cruise_altitude_ft' => 'integer',
            'cargo_lbs' => 'integer',
            'fare_price' => 'decimal:2',
            'class_capacity' => 'integer',
            'planned_distance_nm' => 'integer',
            'planned_flight_time_minutes' => 'integer',
            'block_fuel' => 'integer',
            'fuel_used' => 'integer',
            'landing_rate' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Pirep $pirep): void {
            if (empty($pirep->reference)) {
                do {
                    $reference = 'P-'.Str::upper(Str::random(8));
                } while (static::query()->where('reference', $reference)->exists());

                $pirep->reference = $reference;
            }

            if (empty($pirep->airframe_name) && $pirep->airframe_type_id !== null) {
                $pirep->airframe_name = AirframeType::query()->find($pirep->airframe_type_id)?->full_name ?? 'Unknown aircraft';
            }

            if ($pirep->pilot_id !== null && (empty($pirep->pilot_name) || empty($pirep->pilot_email))) {
                $pilot = Pilot::query()->find($pirep->pilot_id);

                if ($pilot !== null) {
                    $pirep->pilot_name = $pirep->pilot_name ?: $pilot->name;
                    $pirep->pilot_email = $pirep->pilot_email ?: $pilot->email;
                }
            }

            if (empty($pirep->flight_type)) {
                $pirep->flight_type = Schedule::TYPE_PASSENGER;
            }

            if (empty($pirep->source)) {
                $pirep->source = 'manual';
            }
        });
    }

    public function pilot(): BelongsTo
    {
        return $this->belongsTo(Pilot::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function scheduleFare(): BelongsTo
    {
        return $this->belongsTo(ScheduleFare::class);
    }

    public function airframeClass(): BelongsTo
    {
        return $this->belongsTo(AirframeClass::class);
    }

    public function airframeType(): BelongsTo
    {
        return $this->belongsTo(AirframeType::class);
    }

    public function departureAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'departure_airport_id');
    }

    public function arrivalAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'arrival_airport_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Pilot::class, 'reviewed_by');
    }

    public function positions(): HasMany
    {
        return $this->hasMany(PirepPosition::class)->orderBy('sequence')->orderBy('id');
    }

    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isCargo(): bool
    {
        return $this->flight_type === Schedule::TYPE_CARGO;
    }

    public function stateCode(): int
    {
        return self::STATE_CODES[$this->status] ?? 0;
    }

    public static function stateForStatus(string $status): int
    {
        return self::STATE_CODES[$status] ?? 0;
    }

    /**
     * Flight time formatted as "2h 35m".
     */
    public function getFormattedDurationAttribute(): string
    {
        $hours = intdiv($this->flight_time_minutes, 60);
        $minutes = $this->flight_time_minutes % 60;

        if ($hours === 0) {
            return $minutes.'m';
        }

        return $hours.'h'.($minutes > 0 ? ' '.$minutes.'m' : '');
    }

    public function fareUnitLabel(): string
    {
        if ($this->fare_unit) {
            return fare_unit_label($this->fare_unit);
        }

        return $this->isCargo() ? 'per 100 lb' : 'per seat';
    }

    /**
     * Weight unit used when this PIREP shows a cargo weight. Saved fare
     * snapshots keep their original unit; reports without one use the
     * airframe's saved weight unit.
     */
    public function cargoDisplayUnit(): string
    {
        return match ($this->fare_unit) {
            'kg' => 'kg',
            'lbs', '100lbs' => 'lbs',
            default => $this->airframeType?->weightUnit() ?? Weight::UNIT_LBS,
        };
    }

    public function cargoDisplayWeight(): int
    {
        return Weight::fromLbs((int) $this->cargo_lbs, $this->cargoDisplayUnit());
    }

    public function getPayloadLabelAttribute(): string
    {
        if ($this->isCargo()) {
            return weight($this->cargo_lbs, $this->cargoDisplayUnit()).' cargo';
        }

        return number_format((int) $this->passengers).' pax';
    }

    public function getFlightTypeLabelAttribute(): string
    {
        return $this->isCargo() ? 'Cargo' : 'Passenger';
    }

    public function getSourceLabelAttribute(): string
    {
        if ($this->source === 'acars') {
            return $this->source_name ?: 'WingACARS';
        }

        return 'Manual';
    }
}
