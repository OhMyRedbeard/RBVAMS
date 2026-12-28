<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pirep_id',
    'client_id',
    'sequence',
    'latitude',
    'longitude',
    'altitude_msl',
    'altitude_agl',
    'heading',
    'ground_speed',
    'vertical_speed',
    'fuel',
    'sim_time',
    'status',
    'distance_nm',
    'recorded_at',
])]
class PirepPosition extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'altitude_msl' => 'integer',
            'altitude_agl' => 'integer',
            'heading' => 'integer',
            'ground_speed' => 'integer',
            'vertical_speed' => 'integer',
            'fuel' => 'integer',
            'distance_nm' => 'float',
            'recorded_at' => 'datetime',
        ];
    }

    public function pirep(): BelongsTo
    {
        return $this->belongsTo(Pirep::class);
    }
}
