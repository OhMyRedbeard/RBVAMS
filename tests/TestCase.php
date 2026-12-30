<?php

namespace Tests;

use App\Models\AirframeType;
use App\Models\Airport;
use App\Models\Pilot;
use App\Models\Pirep;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected function admin(): Pilot
    {
        return Pilot::query()->firstOrCreate(
            ['email' => 'admin@example.test'],
            [
                'name' => 'Test Admin',
                'password' => Hash::make('password'),
                'is_active' => true,
                'is_admin' => true,
            ],
        );
    }

    protected function pilot(string $name = 'Jamie Cole', ?string $email = null, array $overrides = []): Pilot
    {
        $email = mb_strtolower(trim($email ?? Str::slug($name, '.').'@example.test'));

        return Pilot::query()->firstOrCreate(
            ['email' => $email],
            array_merge([
                'name' => $name,
                'password' => 'password',
                'is_active' => true,
            ], $overrides),
        );
    }

    protected function actingAsPilot(Pilot $pilot): static
    {
        return $this->actingAs($pilot, 'pilot');
    }

    /**
     * Sign out the current test user. Admin and pilot sessions share one guard.
     */
    protected function logout(): static
    {
        Auth::guard('pilot')->logout();

        return $this;
    }

    protected function airport(string $icao, ?string $name = null, ?string $city = null, ?float $latitude = null, ?float $longitude = null): Airport
    {
        return Airport::query()->firstOrCreate(
            ['icao' => $icao],
            [
                'iata' => null,
                'name' => $name ?? $icao.' International Airport',
                'city' => $city ?? $icao.' City',
                'country' => 'US',
                'latitude' => $latitude,
                'longitude' => $longitude,
            ],
        );
    }

    protected function airframe(string $icao = 'B738', int $range = 3000, string $weightUnit = 'lbs', ?string $simbriefAirframeId = null): AirframeType
    {
        return AirframeType::query()->firstOrCreate(
            ['icao_code' => $icao],
            [
                'manufacturer' => 'Boeing',
                'name' => $icao === 'B77F' ? '777F' : ($icao === 'A20N' ? 'A320-200N' : '737-800'),
                'type' => AirframeType::TYPE_PASSENGER,
                'weight_unit' => $weightUnit,
                'simbrief_airframe_id' => $simbriefAirframeId,
                'range_nm' => $range,
                'cruise_speed_kts' => 450,
            ],
        );
    }

    protected function cargoAirframe(string $icao = 'B77F', int $range = 9000, string $weightUnit = 'lbs', ?string $simbriefAirframeId = null): AirframeType
    {
        return AirframeType::query()->firstOrCreate(
            ['icao_code' => $icao],
            [
                'manufacturer' => 'Boeing',
                'name' => $icao === 'B77F' ? '777F' : $icao,
                'type' => AirframeType::TYPE_CARGO,
                'weight_unit' => $weightUnit,
                'simbrief_airframe_id' => $simbriefAirframeId,
                'range_nm' => $range,
                'cruise_speed_kts' => 450,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function pirep(Airport $departure, Airport $arrival, array $overrides = []): Pirep
    {
        $airframe = $overrides['airframe_type_id'] ?? null;
        unset($overrides['airframe_type_id']);

        $airframe = $airframe !== null ? AirframeType::query()->findOrFail($airframe) : $this->airframe();

        $defaults = [
            'pilot_name' => 'Jamie Cole',
            'pilot_email' => 'jamie@example.test',
            'flight_number' => 'RBV101',
            'airframe_type_id' => $airframe->id,
            'airframe_name' => $airframe->full_name,
            'departure_airport_id' => $departure->id,
            'arrival_airport_id' => $arrival->id,
            'flight_date' => '2026-12-20',
            'flight_time_minutes' => 90,
            'distance_nm' => 360,
            'passengers' => 100,
            'status' => Pirep::STATUS_APPROVED,
            'reviewed_at' => now(),
        ];

        if (! empty($overrides['pilot_id'])) {
            $pilot = Pilot::query()->find($overrides['pilot_id']);

            if ($pilot !== null) {
                $defaults['pilot_name'] = $overrides['pilot_name'] ?? $pilot->name;
                $defaults['pilot_email'] = $overrides['pilot_email'] ?? $pilot->email;
            }
        }

        return Pirep::query()->create(array_merge($defaults, $overrides));
    }
}
