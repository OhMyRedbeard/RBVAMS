<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'type',
    'category',
    'description',
    'amount',
    'occurred_on',
    'source',
    'pirep_id',
    'created_by',
])]
class FinanceEntry extends Model
{
    public const TYPE_INCOME = 'income';

    public const TYPE_EXPENSE = 'expense';

    public const SOURCE_PIREP = 'pirep';

    public const SOURCE_MANUAL = 'manual';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'occurred_on' => 'date',
        ];
    }

    /**
     * Categories available for manual entries, grouped by type.
     *
     * @return array<string, array<int, string>>
     */
    public static function categories(): array
    {
        return [
            self::TYPE_EXPENSE => [
                'Fuel',
                'Maintenance',
                'Airport & handling',
                'Crew',
                'Marketing',
                'Aircraft lease',
                'Insurance',
                'Other',
            ],
            self::TYPE_INCOME => [
                'Charter',
                'Cargo',
                'Other income',
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function categoriesFor(string $type): array
    {
        return self::categories()[$type] ?? [];
    }

    public function pirep(): BelongsTo
    {
        return $this->belongsTo(Pirep::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Pilot::class, 'created_by');
    }

    public function isManual(): bool
    {
        return $this->source === self::SOURCE_MANUAL;
    }
}
