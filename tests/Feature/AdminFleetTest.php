<?php

namespace Tests\Feature;

use App\Models\AirframeType;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\Pirep;
use App\Models\Schedule;
use App\Services\Settings;
use App\Support\Weight;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminFleetTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_no_longer_has_fare_class_finance_or_capacity_columns(): void
    {
        $this->assertFalse(Schema::hasTable('airframe_classes'));
        $this->assertFalse(Schema::hasTable('schedule_fares'));
        $this->assertFalse(Schema::hasTable('finance_entries'));

        foreach (['airframe_class_id', 'schedule_fare_id', 'fare_code', 'fare_name', 'fare_price', 'fare_unit', 'class_capacity', 'fare_type', 'capacity', 'capacity_unit'] as $column) {
            $this->assertFalse(Schema::hasColumn('bookings', $column), "bookings.{$column} still exists");
            $this->assertFalse(Schema::hasColumn('pireps', $column), "pireps.{$column} still exists");
        }

        foreach (['passenger_capacity', 'cargo_capacity_lbs'] as $column) {
            $this->assertFalse(Schema::hasColumn('airframe_types', $column), "airframe_types.{$column} still exists");
        }

        $this->assertTrue(Schema::hasColumn('airframe_types', 'simbrief_airframe_id'));
        $this->assertTrue(Schema::hasColumn('bookings', 'flight_type'));
        $this->assertTrue(Schema::hasColumn('pireps', 'flight_type'));
        $this->assertFalse(Schema::hasColumn('schedules', 'base_fare'));

        $this->assertFalse(function_exists('money'));
        $this->assertFalse(function_exists('fare_unit_label'));
        $this->assertFalse(function_exists('weight_value'));
    }

    public function test_admin_can_add_and_update_a_passenger_airframe_with_hidden_simbrief_fields(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.fleet.create'))
            ->assertOk()
            ->assertSee('Fetch from SimBrief')
            ->assertSee('simbrief-variant', false)
            ->assertSee('type="hidden" name="simbrief_airframe_id"', false)
            ->assertSee('type="hidden" name="weight_unit"', false)
            ->assertSee('type="hidden" name="range_nm"', false)
            ->assertSee('type="hidden" name="cruise_speed_kts"', false)
            ->assertDontSee('passenger_capacity', false)
            ->assertDontSee('cargo_capacity', false)
            ->assertDontSee('Total capacity')
            ->assertDontSee('type="number" name="range_nm"', false)
            ->assertDontSee('type="number" name="cruise_speed_kts"', false)
            ->assertDontSee('Range (nm)')
            ->assertDontSee('Cruise speed (kts)')
            ->assertDontSee('classes[Y][price]', false)
            ->assertDontSee('class-Y-price', false)
            ->assertDontSee('Passenger class ticket prices')
            ->assertDontSee('Class prices');

        $this->actingAs($admin)
            ->post(route('admin.fleet.store'), [
                'icao_code' => 'a320',
                'manufacturer' => 'Airbus',
                'name' => 'A320neo',
                'type' => 'passenger',
                'weight_unit' => 'kg',
                'simbrief_airframe_id' => '746599_1761165451022',
                'range_nm' => 3300,
                'cruise_speed_kts' => 450,
            ])
            ->assertRedirect(route('admin.fleet.index'))
            ->assertSessionHas('success');

        $airframe = AirframeType::query()->where('icao_code', 'A320')->firstOrFail();
        $this->assertSame('passenger', $airframe->type);
        $this->assertSame('kg', $airframe->weight_unit);
        $this->assertSame('746599_1761165451022', $airframe->simbrief_airframe_id);
        $this->assertSame(3300, (int) $airframe->range_nm);
        $this->assertSame(450, (int) $airframe->cruise_speed_kts);

        $this->actingAs($admin)->get(route('admin.fleet.index'))
            ->assertOk()
            ->assertSee('A320neo')
            ->assertSeeText('Weight unit: kg')
            ->assertSee('746599_1761165451022')
            ->assertDontSee('seats')
            ->assertDontSee('total cargo')
            ->assertDontSee('$65.10')
            ->assertDontSee('$182.28')
            ->assertDontSee('Class prices')
            ->assertDontSee('Range')
            ->assertDontSee('Cruise');

        $this->actingAs($admin)->get(route('admin.fleet.edit', $airframe))
            ->assertOk()
            ->assertSee('A320neo')
            ->assertSee('Airbus')
            ->assertSee('746599_1761165451022')
            ->assertSee('type="hidden" name="simbrief_airframe_id" id="simbrief_airframe_id" value="746599_1761165451022"', false)
            ->assertSee('type="hidden" name="range_nm" id="range_nm" value="3300"', false)
            ->assertSee('type="hidden" name="cruise_speed_kts" id="cruise_speed_kts" value="450"', false)
            ->assertSee('Fetch from SimBrief')
            ->assertSee('type="hidden" name="weight_unit"', false)
            ->assertDontSee('passenger_capacity', false)
            ->assertDontSee('classes[Y][price]', false)
            ->assertDontSee('class-Y-price', false);

        // Updating without weight_unit keeps the airframe's recorded SimBrief unit.
        $this->actingAs($admin)
            ->put(route('admin.fleet.update', $airframe), [
                'icao_code' => 'A320',
                'manufacturer' => 'Airbus',
                'name' => 'A320neo',
                'type' => 'passenger',
                'simbrief_airframe_id' => '746599_1761165330356',
                'range_nm' => 3500,
                'cruise_speed_kts' => 455,
            ])
            ->assertRedirect(route('admin.fleet.index'))
            ->assertSessionHas('success');

        $airframe->refresh();
        $this->assertSame('kg', $airframe->weight_unit);
        $this->assertSame('746599_1761165330356', $airframe->simbrief_airframe_id);
        $this->assertSame(3500, (int) $airframe->range_nm);
        $this->assertSame(455, (int) $airframe->cruise_speed_kts);

        $validBase = [
            'manufacturer' => 'Airbus',
            'type' => 'passenger',
            'simbrief_airframe_id' => '100_200',
            'weight_unit' => 'lbs',
            'range_nm' => 3000,
            'cruise_speed_kts' => 450,
        ];

        $this->actingAs($admin)->post(route('admin.fleet.store'), array_merge($validBase, ['simbrief_airframe_id' => 'bad id!']) + ['icao_code' => 'A321', 'name' => 'A321neo'])->assertSessionHasErrors('simbrief_airframe_id');
        $this->actingAs($admin)->post(route('admin.fleet.store'), array_merge($validBase, ['range_nm' => null]) + ['icao_code' => 'A321', 'name' => 'A321neo'])->assertSessionHasErrors('range_nm');
        $this->actingAs($admin)->post(route('admin.fleet.store'), array_merge($validBase, ['cruise_speed_kts' => 2000]) + ['icao_code' => 'A321', 'name' => 'A321neo'])->assertSessionHasErrors('cruise_speed_kts');
        $this->actingAs($admin)->post(route('admin.fleet.store'), $validBase + ['icao_code' => 'A320', 'name' => 'A320neo'])->assertSessionHasErrors('icao_code');
        $this->actingAs($admin)->post(route('admin.fleet.store'), array_merge($validBase, ['weight_unit' => 'stone']) + ['icao_code' => 'A321', 'name' => 'A321neo'])->assertSessionHasErrors('weight_unit');
        $this->actingAs($admin)->post(route('admin.fleet.store'), array_merge($validBase, ['type' => 'helicopter']) + ['icao_code' => 'A321', 'name' => 'A321neo'])->assertSessionHasErrors('type');

        $this->assertSame(1, AirframeType::query()->count());
    }

    public function test_admin_fleet_cargo_aircraft_uses_kg_unit_and_simbrief_variant_id(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.fleet.store'), [
                'icao_code' => 'B77F',
                'manufacturer' => 'Boeing',
                'name' => '777F',
                'type' => 'cargo',
                'weight_unit' => 'kg',
                'simbrief_airframe_id' => '700_777',
                'range_nm' => 9000,
                'cruise_speed_kts' => 490,
            ])
            ->assertRedirect(route('admin.fleet.index'))
            ->assertSessionHas('success');

        $cargo = AirframeType::query()->where('icao_code', 'B77F')->firstOrFail();
        $this->assertSame('cargo', $cargo->type);
        $this->assertSame('kg', $cargo->weight_unit);
        $this->assertSame('700_777', $cargo->simbrief_airframe_id);
        $this->assertSame(9000, (int) $cargo->range_nm);
        $this->assertSame(490, (int) $cargo->cruise_speed_kts);

        $this->actingAs($admin)->get(route('admin.fleet.index'))
            ->assertOk()
            ->assertSee('777F')
            ->assertSee('Cargo')
            ->assertSee('700_777')
            ->assertDontSee('total cargo')
            ->assertDontSee('180,000 kg')
            ->assertDontSee('$5.51')
            ->assertDontSee('per kg');

        $this->actingAs($admin)->get(route('admin.fleet.edit', $cargo))
            ->assertOk()
            ->assertSee('700_777')
            ->assertSee('type="hidden" name="simbrief_airframe_id" id="simbrief_airframe_id" value="700_777"', false)
            ->assertSee('type="hidden" name="range_nm" id="range_nm" value="9000"', false)
            ->assertDontSee('cargo_capacity', false)
            ->assertDontSee('type="number" name="range_nm"', false)
            ->assertDontSee('class-C-price', false);

        // Switching an existing cargo airframe to passenger changes its role.
        $this->actingAs($admin)
            ->put(route('admin.fleet.update', $cargo), [
                'icao_code' => 'B77F',
                'manufacturer' => 'Boeing',
                'name' => '777F',
                'type' => 'passenger',
                'weight_unit' => 'kg',
                'simbrief_airframe_id' => '700_778',
                'range_nm' => 9000,
                'cruise_speed_kts' => 490,
            ])
            ->assertRedirect(route('admin.fleet.index'))
            ->assertSessionHas('success');

        $cargo->refresh();
        $this->assertSame('passenger', $cargo->type);
        $this->assertSame('kg', $cargo->weight_unit);
        $this->assertSame('700_778', $cargo->simbrief_airframe_id);
    }

    public function test_admin_schedules_show_flight_types_without_fares_and_update_flight_type(): void
    {
        $admin = $this->admin();
        $this->airframe('B738');
        $this->cargoAirframe('B77F', 9000, 'kg');
        $from = $this->airport('KDTW');
        $to = $this->airport('KDCA');
        $schedule = Schedule::query()->create([
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'distance_nm' => 360,
        ]);

        $this->actingAs($admin)->get(route('admin.schedules.index'))
            ->assertOk()
            ->assertSee('KDTW')
            ->assertSee('KDCA')
            ->assertSee('Passenger')
            ->assertSee('Weight unit and SimBrief variant')
            ->assertDontSee('total capacity')
            ->assertDontSee('Cheapest class')
            ->assertDontSee('$59.00')
            ->assertDontSee('$2.50');

        $this->actingAs($admin)->get(route('admin.schedules.edit', $schedule))
            ->assertOk()
            ->assertSee('Passenger')
            ->assertDontSee('total seat capacity')
            ->assertDontSee('total cargo capacity')
            ->assertDontSee('Passenger classes available for this route')
            ->assertDontSee('$59.00');

        $this->actingAs($admin)
            ->put(route('admin.schedules.update', $schedule), ['flight_type' => 'cargo'])
            ->assertRedirect(route('admin.schedules.edit', $schedule))
            ->assertSessionHas('success');

        $this->assertSame('cargo', $schedule->fresh()->flight_type);

        $this->actingAs($admin)->get(route('admin.schedules.index'))
            ->assertOk()
            ->assertSee('Cargo');

        $this->actingAs($admin)
            ->put(route('admin.schedules.update', $schedule), ['flight_type' => 'mail'])
            ->assertSessionHasErrors('flight_type');
        $this->assertSame('cargo', $schedule->fresh()->flight_type);
    }

    public function test_pirep_preview_and_bookings_index_show_payload_and_flight_type(): void
    {
        $admin = $this->admin();
        $pilot = $this->pilot('Riley Chen', 'riley@example.test');
        $passengerPlane = $this->airframe('B738');
        $cargoPlane = $this->cargoAirframe('B77F', 9000, 'kg');

        $from = $this->airport('KDTW', 'Detroit Metropolitan Wayne County Airport', 'Detroit');
        $to = $this->airport('KDCA', 'Ronald Reagan Washington National Airport', 'Arlington');

        $cargoSchedule = Schedule::query()->create([
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'distance_nm' => 360,
            'flight_type' => 'cargo',
        ]);

        $cargoPirep = $this->pirep($from, $to, [
            'pilot_id' => $pilot->id,
            'airframe_type_id' => $cargoPlane->id,
            'flight_type' => 'cargo',
            'passengers' => 0,
            'cargo_lbs' => Weight::toLbs(10000, 'kg'),
            'status' => Pirep::STATUS_PENDING,
            'reviewed_at' => null,
            'schedule_id' => $cargoSchedule->id,
        ]);

        $this->actingAs($admin)->get(route('admin.pireps.show', $cargoPirep))
            ->assertOk()
            ->assertSee('Cargo')
            ->assertDontSee('Capacity snapshot')
            ->assertDontSee('40,000 kg cargo')
            ->assertSee('10,000 kg')
            ->assertDontSee('Fare class')
            ->assertDontSee('$2.50')
            ->assertDontSee('$25,000.00')
            ->assertDontSee('Cargo revenue');

        $passengerSchedule = Schedule::query()->create([
            'departure_airport_id' => $to->id,
            'arrival_airport_id' => $from->id,
            'distance_nm' => 360,
        ]);

        Booking::query()->create([
            'pilot_id' => $pilot->id,
            'flight_number' => $passengerSchedule->flight_number,
            'schedule_id' => $passengerSchedule->id,
            'airframe_type_id' => $passengerPlane->id,
            'airframe_name' => $passengerPlane->full_name,
            'flight_type' => 'passenger',
        ]);

        $this->actingAs($admin)->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSee('Passenger')
            ->assertDontSee('160 seats')
            ->assertDontSee('$59.00')
            ->assertDontSee('per seat');
    }

    public function test_financial_features_currency_and_manual_weight_unit_settings_remain_removed(): void
    {
        $admin = $this->admin();

        $this->assertFalse(Route::has('admin.finances.index'));
        $this->assertFalse(Route::has('admin.finances.store'));
        $this->assertFalse(Route::has('admin.finances.destroy'));

        $this->actingAs($admin)->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Airline settings')
            ->assertSee('SimBrief integration')
            ->assertDontSee('Currency symbol')
            ->assertDontSee('Airline weight unit')
            ->assertDontSee('name="currency_symbol"', false)
            ->assertDontSee('name="weight_unit"', false);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Airframe types')
            ->assertSee('Pending PIREP queue')
            ->assertDontSee('Finances')
            ->assertDontSee('Company ledger')
            ->assertDontSee('Income')
            ->assertDontSee('Expenses');

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'airline_name' => 'Test Virtual',
            'airline_icao' => 'tst',
            'contact_email' => 'crew@test.example',
            'simbrief_api_key' => 'test-simbrief-key',
            'currency_symbol' => '€',
            'weight_unit' => 'kg',
        ])->assertRedirect(route('admin.settings.edit'))->assertSessionHas('success');

        $settings = app(Settings::class);
        $this->assertSame('Test Virtual', $settings->get('airline.name'));
        $this->assertSame('TST', $settings->get('airline.icao'));
        $this->assertSame('test-simbrief-key', $settings->get('simbrief.api_key'));
        $this->assertNull($settings->get('currency.symbol'));
        $this->assertNull($settings->get('weight.unit'));
    }

    public function test_admin_airport_coordinates_are_validated_and_saved(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.airports.store'), [
                'icao' => 'KBOI',
                'iata' => 'BOI',
                'name' => 'Boise Air Terminal',
                'city' => 'Boise',
                'country' => 'United States',
                'latitude' => '43.5644',
                'longitude' => '-116.2228',
            ])
            ->assertRedirect(route('admin.airports.index'))
            ->assertSessionHas('success');

        $boise = Airport::query()->where('icao', 'KBOI')->firstOrFail();
        $this->assertEqualsWithDelta(43.5644, $boise->latitude, 0.0001);
        $this->assertEqualsWithDelta(-116.2228, $boise->longitude, 0.0001);

        $this->actingAs($admin)->from(route('admin.airports.create'))
            ->post(route('admin.airports.store'), [
                'icao' => 'KSEA',
                'name' => 'Seattle-Tacoma International Airport',
                'latitude' => '91',
                'longitude' => '-181',
            ])
            ->assertSessionHasErrors(['latitude', 'longitude']);
        $this->assertDatabaseMissing('airports', ['icao' => 'KSEA']);

        $airport = $this->airport('KPDX');
        $this->actingAs($admin)
            ->put(route('admin.airports.update', $airport), [
                'icao' => 'KPDX',
                'iata' => 'PDX',
                'name' => 'Portland International Airport',
                'city' => 'Portland',
                'country' => 'United States',
                'latitude' => '45.5887',
                'longitude' => '-122.5975',
            ])
            ->assertRedirect(route('admin.airports.index'))
            ->assertSessionHas('success');

        $airport->refresh();
        $this->assertEqualsWithDelta(45.5887, $airport->latitude, 0.0001);
        $this->assertEqualsWithDelta(-122.5975, $airport->longitude, 0.0001);
    }
}
