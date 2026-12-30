<?php

namespace App\Models;

use App\Support\Weight;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['airframe_type_id', 'code', 'price', 'sort_order'])]
class AirframeClass extends Model
{
    public const CODE_FIRST = 'F';

    public const CODE_BUSINESS = 'J';

    public const CODE_PREMIUM_ECONOMY = 'W';

    public const CODE_ECONOMY = 'Y';

    public const CODE_CARGO = 'C';

    /**
     * Standard fare basis codes. Passenger codes come first in cabin order.
     *
     * @var array<string, array{name: string, type: string, sort: int}>
     */
    public const CODES = [
        self::CODE_FIRST => ['name' => 'First', 'type' => Schedule::TYPE_PASSENGER, 'sort' => 0],
        self::CODE_BUSINESS => ['name' => 'Business', 'type' => Schedule::TYPE_PASSENGER, 'sort' => 1],
        self::CODE_PREMIUM_ECONOMY => ['name' => 'Premium Economy', 'type' => Schedule::TYPE_PASSENGER, 'sort' => 2],
        self::CODE_ECONOMY => ['name' => 'Economy', 'type' => Schedule::TYPE_PASSENGER, 'sort' => 3],
        self::CODE_CARGO => ['name' => 'Cargo', 'type' => Schedule::TYPE_CARGO, 'sort' => 4],
    ];

    /**
     * @var array<int, string>
     */
    public const PASSENGER_CODES = [
        self::CODE_FIRST,
        self::CODE_BUSINESS,
        self::CODE_PREMIUM_ECONOMY,
        self::CODE_ECONOMY,
    ];

    /**
     * @var array<int, string>
     */
    public const CARGO_CODES = [
        self::CODE_CARGO,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (AirframeClass $class): void {
            $class->code = static::normalizeCode($class->code);
            $class->sort_order = static::CODES[$class->code]['sort'] ?? 99;
        });

        static::saving(function (AirframeClass $class): void {
            $class->code = static::normalizeCode($class->code);
            $class->sort_order = static::CODES[$class->code]['sort'] ?? 99;
        });

        static::deleting(function (AirframeClass $class): void {
            Booking::query()->where('airframe_class_id', $class->id)->update(['airframe_class_id' => null]);
            Pirep::query()->where('airframe_class_id', $class->id)->update(['airframe_class_id' => null]);
        });
    }

    public static function normalizeCode(?string $code): string
    {
        return strtoupper(trim((string) $code));
    }

    /**
     * @return array<int, string>
     */
    public static function codesForType(string $type): array
    {
        return $type === Schedule::TYPE_CARGO ? self::CARGO_CODES : self::PASSENGER_CODES;
    }

    /**
     * Standard class prices filled silently when an airframe is added.
     *
     * SimBrief has no ticket price fields, so passenger fares scale with the
     * SimBrief seat count and cargo uses a standard per-pound rate converted
     * to the airframe's weight unit.
     *
     * @return array<string, string>
     */
    public static function standardPrices(string $type, int $seats = 0, ?string $weightUnit = null): array
    {
        if ($type === Schedule::TYPE_CARGO) {
            $ratePerLb = 2.50;
            $rate = Weight::normalize($weightUnit) === Weight::UNIT_KG
                ? $ratePerLb * Weight::LBS_PER_KG
                : $ratePerLb;

            return [self::CODE_CARGO => number_format(round($rate, 2), 2, '.', '')];
        }

        $economy = max(49.0, round(max(1, $seats) * 0.35, 2));

        return [
            self::CODE_FIRST => number_format(round($economy * 4.5, 2), 2, '.', ''),
            self::CODE_BUSINESS => number_format(round($economy * 2.8, 2), 2, '.', ''),
            self::CODE_PREMIUM_ECONOMY => number_format(round($economy * 1.4, 2), 2, '.', ''),
            self::CODE_ECONOMY => number_format($economy, 2, '.', ''),
        ];
    }

    public function airframeType(): BelongsTo
    {
        return $this->belongsTo(AirframeType::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function pireps(): HasMany
    {
        return $this->hasMany(Pirep::class);
    }

    public function scopeForType(Builder $query, string $type): Builder
    {
        return $query->whereIn('code', static::codesForType($type));
    }

    protected function code(): Attribute
    {
        return Attribute::set(fn (?string $value): string => static::normalizeCode($value));
    }

    protected function name(): Attribute
    {
        return Attribute::get(fn (): string => self::CODES[$this->code]['name'] ?? $this->code);
    }

    /**
     * Passenger or cargo, derived from the standard code.
     */
    protected function type(): Attribute
    {
        return Attribute::get(fn (): string => self::CODES[$this->code]['type'] ?? Schedule::TYPE_PASSENGER);
    }

    public function isCargo(): bool
    {
        return $this->type === Schedule::TYPE_CARGO;
    }

    /**
     * Pricing unit: "seat" for passenger classes, or the airframe's saved
     * weight unit ("kg" or "lbs") for the cargo class.
     */
    public function unit(): string
    {
        if (! $this->isCargo()) {
            return 'seat';
        }

        return $this->airframeType?->weightUnit() ?? Weight::UNIT_LBS;
    }

    public function unitLabel(): string
    {
        return fare_unit_label($this->unit());
    }

    public function formattedPrice(): string
    {
        return money($this->price).' '.$this->unitLabel();
    }
}
