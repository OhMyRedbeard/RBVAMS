<?php

namespace Modules\Destinations\Models;

use App\Models\Airport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class DestinationMonth extends Model
{
    public const MONTHS = [
        1 => 'January',
        2 => 'February',
        3 => 'March',
        4 => 'April',
        5 => 'May',
        6 => 'June',
        7 => 'July',
        8 => 'August',
        9 => 'September',
        10 => 'October',
        11 => 'November',
        12 => 'December',
    ];

    protected $fillable = [
        'year',
        'month',
        'airport_id',
        'note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
        ];
    }

    public function airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class);
    }

    public function scopeForYear(Builder $query, int $year): Builder
    {
        return $query->where('year', $year);
    }

    public function monthName(): string
    {
        return self::MONTHS[$this->month] ?? (string) $this->month;
    }

    public function monthLabel(): string
    {
        return $this->monthName().' '.$this->year;
    }

    public function startsAt(): Carbon
    {
        return Carbon::create($this->year, $this->month, 1)->startOfDay();
    }

    public function endsAt(): Carbon
    {
        return Carbon::create($this->year, $this->month, 1)->endOfMonth()->endOfDay();
    }

    public function isCurrentMonth(): bool
    {
        return $this->year === (int) now()->year && $this->month === (int) now()->month;
    }

    public function isPast(): bool
    {
        return $this->endsAt()->isPast();
    }
}
