<?php

namespace Modules\Tours\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tour extends Model
{
    public const DIFFICULTIES = [
        'easy' => 'Easy',
        'standard' => 'Standard',
        'expert' => 'Expert',
    ];

    protected $fillable = [
        'title',
        'slug',
        'summary',
        'description',
        'difficulty',
        'is_featured',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function legs(): HasMany
    {
        return $this->hasMany(TourLeg::class)->orderBy('position')->orderBy('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function difficultyLabel(): string
    {
        return self::DIFFICULTIES[$this->difficulty] ?? 'Standard';
    }
}
