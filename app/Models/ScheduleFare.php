<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['schedule_id', 'code', 'name', 'type', 'price', 'sort_order'])]
class ScheduleFare extends Model
{
    protected $attributes = [
        'type' => 'passenger',
        'sort_order' => 0,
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
        static::saved(function (ScheduleFare $fare): void {
            $fare->schedule?->syncBaseFareFromFares();
        });

        static::deleted(function (ScheduleFare $fare): void {
            $fare->schedule?->syncBaseFareFromFares();
        });
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function isCargo(): bool
    {
        return $this->type === 'cargo';
    }

    public function unitLabel(): string
    {
        return $this->isCargo() ? 'per 100 lb' : 'per seat';
    }

    public function formattedPrice(): string
    {
        return money($this->price).' '.$this->unitLabel();
    }

    protected function code(): Attribute
    {
        return Attribute::set(fn (?string $value): string => strtoupper(trim((string) $value)));
    }
}
