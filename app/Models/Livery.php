<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['title', 'airframe_type_id', 'version', 'description', 'url'])]
class Livery extends Model
{
    public function airframeType(): BelongsTo
    {
        return $this->belongsTo(AirframeType::class);
    }
}
