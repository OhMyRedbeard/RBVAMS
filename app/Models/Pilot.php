<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password', 'api_key', 'is_active', 'is_admin'])]
class Pilot extends Authenticatable
{
    protected $attributes = [
        'is_active' => true,
        'is_admin' => false,
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'api_key',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_admin' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Pilot $pilot): void {
            $pilot->email = mb_strtolower(trim((string) $pilot->email));

            if (empty($pilot->api_key)) {
                $pilot->api_key = static::generateApiKey();
            }

            if ($pilot->is_active === null) {
                $pilot->is_active = true;
            }
        });
    }

    public static function generateApiKey(): string
    {
        do {
            $key = Str::random(64);
        } while (static::query()->where('api_key', $key)->exists());

        return $key;
    }

    public static function findByApiKey(?string $key): ?self
    {
        $key = trim((string) $key);

        if ($key === '') {
            return null;
        }

        return static::query()->where('api_key', $key)->first();
    }

    public function regenerateApiKey(): string
    {
        $this->forceFill(['api_key' => static::generateApiKey()])->save();

        return $this->api_key;
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function pireps(): HasMany
    {
        return $this->hasMany(Pirep::class);
    }

    /**
     * First initials for avatar badges, for example "JC".
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->squish()
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => Str::upper(Str::substr($part, 0, 1)))
            ->implode('');
    }
}
