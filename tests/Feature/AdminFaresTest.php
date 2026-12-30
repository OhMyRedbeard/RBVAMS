<?php

namespace Tests\Feature;

use App\Models\AirframeClass;
use App\Models\AirframeType;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\Pirep;
use App\Models\Schedule;
use App\Models\ScheduleFare;
use App\Services\Settings;
use App\Support\Weight;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminFaresTest extends TestCase
{
    use RefreshDatabase;

    private function routeSchedule(): Schedule
    {
        $from = $this->airport('KDTW');
        $to = $this->airport('KDCA');

        return Schedule::query()->create([
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'distance_nm' => 360,
            'base_fare' => '59.00',
        ]);
    }

    public function test_admin_schedule_index_and_edit_use_fleet_classes_total_capacity_and_airframe_units(): void
    {
        $admin = $this->admin();
        $this->airframe('B738', 160, 3000, null, ['Y' => '59.00', 'J' => '120.00']);
        $this->cargoAirframe('B77F', 0, 9000, 88185, '2.50', [], 'kg');
        $schedule = $this->routeSchedule();

        $this->actingAs($admin)->get(route('admin.schedules.index'))
            ->assertOk()
            ->assertSee('Cheapest class')
            ->assertSee('$59.00')
            ->assertSee('Economy')
            ->assertSee('B738')
            ->assertSee('Passenger')
            ->assertSee('total capacity')
            ->assertDontSee('$2.50');

        $this->actingAs($admin)->get(route('admin.schedules.edit', $schedule))
            ->assertOk()
            ->assertSee('Passenger classes available for this route')
            ->assertSee('$59.00')
            ->assertSee('$120.00')
            ->assertSee('Economy')
            ->assertSee('Business')
            ->assertSee('160 seats')
            ->assertDontSee('$2.50');

        $this->actingAs($admin)
            ->put(route('admin.schedules.update', $schedule), ['flight_type' => 'cargo'])
            ->assertRedirect(route('admin.schedules.edit', $schedule))
            ->assertSessionHas('success');

        $this->assertSame('cargo', $schedule->fresh()->flight_type);
        $this->assertSame(0, ScheduleFare::query()->count());

        $this->actingAs($admin)->get(route('admin.schedules.edit', $schedule->fresh()))
            ->assertOk()
            ->assertSee('Cargo classes available for this route')
            ->assertSee('$2.50')
            ->assertSee('per kg')
            ->assertSee('Cargo')
            ->assertSee('40,000 kg')
            ->assertDontSee('$59.00');

        $this->actingAs($admin)->get(route('admin.schedules.index'))
            ->assertOk()
            ->assertSee('$2.50')
            ->assertSee('Cargo')
            ->assertSee('B77F');

        $this->actingAs($admin)
            ->put(route('admin.schedules.update', $schedule), ['flight_type' => 'mail'])
            ->assertSessionHasErrors('flight_type');
        $this->assertSame('cargo', $schedule->fresh()->flight_type);
    }

    public function test_admin_can_add_edit_and_validate_airframe_with_total_capacity_and_class_prices(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.fleet.store'), [
                'icao_code' => 'a320',
                'manufacturer' => 'Airbus',
                'name' => 'A320neo',
                'type' => 'passenger',
                'weight_unit' => 'kg',
                'passenger_capacity' => 186,
                'range_nm' => 3300,
                'cruise_speed_kts' => 450,
                'classes' => [
                    'F' => ['price' => ''],
                    'J' => ['price' => '180.00'],
                    'W' => ['price' => '95.00'],
                    'Y' => ['price' => '65.00'],
                    'C' => ['price' => '1.00'],
                ],
            ])
            ->assertRedirect(route('admin.fleet.index'))
            ->assertSessionHas('success');

        $airframe = AirframeType::query()->where('icao_code', 'A320')->firstOrFail();
        $this->assertSame('passenger', $airframe->type);
        $this->assertSame('kg', $airframe->weight_unit);
        $this->assertSame(186, (int) $airframe->passenger_capacity);
        $this->assertNull($airframe->cargo_capacity_lbs);
        $this->assertSame(['J', 'W', 'Y'], $airframe->classes()->orderBy('sort_order')->pluck('code')->all());
        $this->assertSame('180.00', (string) $airframe->classes()->where('code', 'J')->value('price'));
        $this->assertFalse(Schema::hasColumn('airframe_classes', 'capacity'));
        $this->assertDatabaseMissing('airframe_classes', [
            'airframe_type_id' => $airframe->id,
            'code' => 'C',
        ]);
        $this->assertDatabaseMissing('airframe_classes', [
            'airframe_type_id' => $airframe->id,
            'code' => 'F',
        ]);

        $this->actingAs($admin)->get(route('admin.fleet.index'))
            ->assertOk()
            ->assertSee('A320neo')
            ->assertSeeText('Weight unit: kg')
            ->assertSee('186 seats')
            ->assertSee('$65.00 per seat')
            ->assertDontSee('per class');

        $this->actingAs($admin)->get(route('admin.fleet.edit', $airframe))
            ->assertOk()
            ->assertSee('A320neo')
            ->assertSee('Airbus')
            ->assertSee('65.00')
            ->assertSee('Fetch from SimBrief')
            ->assertSee('type="hidden" name="weight_unit"', false)
            ->assertDontSee('classes[Y][capacity]', false);

        // Updating without weight_unit keeps the airframe's recorded SimBrief unit.
        $this->actingAs($admin)
            ->put(route('admin.fleet.update', $airframe), [
                'icao_code' => 'A320',
                'manufacturer' => 'Airbus',
                'name' => 'A320neo',
                'type' => 'passenger',
                'passenger_capacity' => 190,
                'range_nm' => 3300,
                'cruise_speed_kts' => 450,
                'classes' => [
                    'F' => ['price' => '320.00'],
                    'J' => ['price' => ''],
                    'W' => ['price' => '99.00'],
                    'Y' => ['price' => '70.00'],
                ],
            ])
            ->assertRedirect(route('admin.fleet.index'))
            ->assertSessionHas('success');

        $airframe->refresh();
        $this->assertSame('kg', $airframe->weight_unit);
        $this->assertSame(190, (int) $airframe->passenger_capacity);
        $this->assertSame('F', $airframe->classes()->orderBy('sort_order')->first()->code);
        $this->assertDatabaseMissing('airframe_classes', [
            'airframe_type_id' => $airframe->id,
            'code' => 'J',
        ]);
        $this->assertSame('320.00', (string) $airframe->classes()->where('code', 'F')->value('price'));
        $this->assertSame('99.00', (string) $airframe->classes()->where('code', 'W')->value('price'));
        $this->assertSame('70.00', (string) $airframe->classes()->where('code', 'Y')->value('price'));

        $validBase = [
            'manufacturer' => 'Airbus',
            'type' => 'passenger',
            'passenger_capacity' => 150,
            'weight_unit' => 'lbs',
            'range_nm' => 3000,
            'cruise_speed_kts' => 450,
        ];

        $this->actingAs($admin)->post(route('admin.fleet.store'), $validBase + [
            'icao_code' => 'A321',
            'name' => 'A321neo',
            'classes' => [
                'F' => ['price' => ''],
                'J' => ['price' => ''],
                'W' => ['price' => ''],
                'Y' => ['price' => ''],
            ],
        ])->assertSessionHasErrors('classes');
        $this->assertDatabaseMissing('airframe_types', ['icao_code' => 'A321']);

        $this->actingAs($admin)->post(route('admin.fleet.store'), $validBase + [
            'icao_code' => 'A321',
            'name' => 'A321neo',
            'classes' => ['F' => ['price' => '']],
        ])->assertSessionHasErrors('classes');

        $this->actingAs($admin)->post(route('admin.fleet.store'), $validBase + [
            'icao_code' => 'A321',
            'name' => 'A321neo',
            'classes' => ['Y' => ['price' => '0']],
        ])->assertSessionHasErrors('classes.Y.price');

        $this->actingAs($admin)->post(route('admin.fleet.store'), array_merge($validBase, ['passenger_capacity' => '']) + [
            'icao_code' => 'A321',
            'name' => 'A321neo',
            'classes' => ['Y' => ['price' => '60.00']],
        ])->assertSessionHasErrors('passenger_capacity');

        $this->actingAs($admin)->post(route('admin.fleet.store'), array_merge($validBase, ['passenger_capacity' => 1001]) + [
            'icao_code' => 'A321',
            'name' => 'A321neo',
            'classes' => ['Y' => ['price' => '60.00']],
        ])->assertSessionHasErrors('passenger_capacity');

        $this->actingAs($admin)->post(route('admin.fleet.store'), $validBase + [
            'icao_code' => 'A320',
            'name' => 'A320neo',
            'classes' => ['Y' => ['price' => '60.00']],
        ])->assertSessionHasErrors('icao_code');

        $this->actingAs($admin)->post(route('admin.fleet.store'), array_merge($validBase, ['weight_unit' => 'stone']) + [
            'icao_code' => 'A321',
            'name' => 'A321neo',
            'classes' => ['Y' => ['price' => '60.00']],
        ])->assertSessionHasErrors('weight_unit');

        $this->actingAs($admin)->post(route('admin.fleet.store'), array_merge($validBase, ['type' => 'helicopter']) + [
            'icao_code' => 'A321',
            'name' => 'A321neo',
            'classes' => ['Y' => ['price' => '60.00']],
        ])->assertSessionHasErrors('type');

        $this->assertSame(1, AirframeType::query()->count());
    }

    public function test_admin_fleet_cargo_aircraft_uses_kg_unit_stores_pounds_and_has_no_seats(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.fleet.store'), [
                'icao_code' => 'B77F',
                'manufacturer' => 'Boeing',
                'name' => '777F',
                'type' => 'cargo',
                'weight_unit' => 'kg',
                'cargo_capacity' => 180000,
                'range_nm' => 9000,
                'cruise_speed_kts' => 490,
                'classes' => [
                    'C' => ['price' => '2.50'],
                    'Y' => ['price' => '50.00'],
                ],
            ])
            ->assertRedirect(route('admin.fleet.index'))
            ->assertSessionHas('success');

        $cargo = AirframeType::query()->where('icao_code', 'B77F')->firstOrFail();
        $this->assertSame('cargo', $cargo->type);
        $this->assertSame('kg', $cargo->weight_unit);
        $this->assertSame(0, (int) $cargo->passenger_capacity);
        $this->assertSame(Weight::toLbs(180000, 'kg'), (int) $cargo->cargo_capacity_lbs);
        $this->assertSame('180,000 kg', $cargo->capacityLabel());
        $this->assertSame(['C'], $cargo->classes()->pluck('code')->all());
        $this->assertSame('2.50', (string) $cargo->classes()->where('code', 'C')->value('price'));
        $this->assertSame('per kg', $cargo->classes()->first()->unitLabel());

        $this->actingAs($admin)->get(route('admin.fleet.index'))
            ->assertOk()
            ->assertSee('777F')
            ->assertSee('Cargo')
            ->assertSee('$2.50')
            ->assertSee('per kg')
            ->assertSee('180,000 kg');

        $cargoBase = [
            'manufacturer' => 'Boeing',
            'type' => 'cargo',
            'weight_unit' => 'kg',
            'range_nm' => 9000,
            'cruise_speed_kts' => 490,
        ];

        $this->actingAs($admin)->post(route('admin.fleet.store'), $cargoBase + [
            'icao_code' => 'B744',
            'name' => '747-400F',
            'cargo_capacity' => 110000,
            'classes' => ['C' => ['price' => '']],
        ])->assertSessionHasErrors('classes');

        $this->actingAs($admin)->post(route('admin.fleet.store'), $cargoBase + [
            'icao_code' => 'B744',
            'name' => '747-400F',
            'classes' => ['C' => ['price' => '2.50']],
        ])->assertSessionHasErrors('cargo_capacity');

        $this->actingAs($admin)->post(route('admin.fleet.store'), $cargoBase + [
            'icao_code' => 'B744',
            'name' => '747-400F',
            'cargo_capacity' => 0,
            'classes' => ['C' => ['price' => '2.50']],
        ])->assertSessionHasErrors('cargo_capacity');

        $this->actingAs($admin)->post(route('admin.fleet.store'), array_merge($cargoBase, ['weight_unit' => 'lbs']) + [
            'icao_code' => 'B744',
            'name' => '747-400F',
            'cargo_capacity' => 2000001,
            'classes' => ['C' => ['price' => '2.50']],
        ])->assertSessionHasErrors('cargo_capacity');

        $this->actingAs($admin)->post(route('admin.fleet.store'), array_merge($cargoBase, ['weight_unit' => 'kg']) + [
            'icao_code' => 'B744',
            'name' => '747-400F',
            'cargo_capacity' => 907185,
            'classes' => ['C' => ['price' => '2.50']],
        ])->assertSessionHasErrors('cargo_capacity');

        $this->actingAs($admin)->post(route('admin.fleet.store'), $cargoBase + [
            'icao_code' => 'B744',
            'name' => '747-400F',
            'cargo_capacity' => 110000,
            'classes' => ['Y' => ['price' => '70.00']],
        ])->assertSessionHasErrors('classes');

        $this->assertDatabaseMissing('airframe_types', ['icao_code' => 'B744']);

        // Switching an existing cargo airframe to passenger removes the cargo class and total cargo capacity.
        $this->actingAs($admin)
            ->put(route('admin.fleet.update', $cargo), [
                'icao_code' => 'B77F',
                'manufacturer' => 'Boeing',
                'name' => '777F',
                'type' => 'passenger',
                'weight_unit' => 'kg',
                'passenger_capacity' => 150,
                'range_nm' => 9000,
                'cruise_speed_kts' => 490,
                'classes' => ['Y' => ['price' => '60.00']],
            ])
            ->assertRedirect(route('admin.fleet.index'))
            ->assertSessionHas('success');

        $cargo->refresh();
        $this->assertSame('passenger', $cargo->type);
        $this->assertSame('kg', $cargo->weight_unit);
        $this->assertSame(150, (int) $cargo->passenger_capacity);
        $this->assertNull($cargo->cargo_capacity_lbs);
        $this->assertSame(['Y'], $cargo->classes()->pluck('code')->all());
    }

    public function test_cargo_pirep_preview_and_bookings_index_show_total_capacity_and_no_money_totals(): void
    {
        $admin = $this->admin();
        $pilot = $this->pilot('Riley Chen', 'riley@example.test');
        $passengerPlane = $this->airframe('B738', 160, 3000, null, ['Y' => '59.00']);
        $cargoPlane = $this->cargoAirframe('B77F', 0, 9000, Weight::toLbs(40000, 'kg'), '2.50', [], 'kg');
        $cargoClass = $cargoPlane->classes()->where('code', 'C')->firstOrFail();
        $economy = $passengerPlane->classes()->where('code', 'Y')->firstOrFail();

        $from = $this->airport('KDTW', 'Detroit Metropolitan Wayne County Airport', 'Detroit');
        $to = $this->airport('KDCA', 'Ronald Reagan Washington National Airport', 'Arlington');

        $cargoSchedule = Schedule::query()->create([
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'distance_nm' => 360,
            'base_fare' => '59.00',
            'flight_type' => 'cargo',
        ]);

        $cargoPirep = $this->pirep($from, $to, [
            'pilot_id' => $pilot->id,
            'airframe_type_id' => $cargoPlane->id,
            'airframe_class_id' => $cargoClass->id,
            'fare_code' => 'C',
            'fare_name' => 'Cargo',
            'fare_price' => '2.50',
            'fare_unit' => 'kg',
            'class_capacity' => $cargoPlane->cargo_capacity_lbs,
            'flight_type' => 'cargo',
            'passengers' => 0,
            'cargo_lbs' => Weight::toLbs(10000, 'kg'),
            'status' => Pirep::STATUS_PENDING,
            'reviewed_at' => null,
            'schedule_id' => $cargoSchedule->id,
        ]);

        $this->actingAs($admin)->get(route('admin.pireps.show', $cargoPirep))
            ->assertOk()
            ->assertSee('C · Cargo')
            ->assertSee('Fare class')
            ->assertSee('$2.50 per kg')
            ->assertSee('10,000 kg')
            ->assertSee('Cheapest class in fleet')
            ->assertDontSee('$25,000.00')
            ->assertDontSee('Cargo revenue')
            ->assertDontSee('recorded as');

        $passengerSchedule = Schedule::query()->create([
            'departure_airport_id' => $to->id,
            'arrival_airport_id' => $from->id,
            'distance_nm' => 360,
            'base_fare' => '59.00',
        ]);

        Booking::query()->create([
            'pilot_id' => $pilot->id,
            'flight_number' => $passengerSchedule->flight_number,
            'schedule_id' => $passengerSchedule->id,
            'airframe_type_id' => $passengerPlane->id,
            'airframe_name' => $passengerPlane->full_name,
            'airframe_class_id' => $economy->id,
            'fare_code' => 'Y',
            'fare_name' => 'Economy',
            'fare_price' => '59.00',
            'fare_type' => 'passenger',
            'fare_unit' => 'seat',
            'class_capacity' => 160,
        ]);

        $this->actingAs($admin)->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSee('Y · Economy')
            ->assertSee('$59.00 per seat')
            ->assertSee('160 total seats');
    }

    public function test_deleted_class_keeps_saved_snapshot_without_creating_finance_entries(): void
    {
        $admin = $this->admin();
        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');
        $airframe = $this->airframe('B738', 160, 3000, null, ['Y' => '59.00', 'J' => '200.00']);
        $business = $airframe->classes()->where('code', 'J')->firstOrFail();

        $from = $this->airport('KDTW', 'Detroit Metropolitan Wayne County Airport', 'Detroit');
        $to = $this->airport('KDCA', 'Ronald Reagan Washington National Airport', 'Arlington');
        $schedule = Schedule::query()->create([
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'distance_nm' => 360,
            'base_fare' => '59.00',
        ]);

        $pirep = $this->pirep($from, $to, [
            'pilot_id' => $pilot->id,
            'airframe_type_id' => $airframe->id,
            'airframe_class_id' => $business->id,
            'fare_code' => 'J',
            'fare_name' => 'Business',
            'fare_price' => '200.00',
            'fare_unit' => 'seat',
            'class_capacity' => 160,
            'flight_type' => 'passenger',
            'passengers' => 10,
            'status' => Pirep::STATUS_PENDING,
            'reviewed_at' => null,
            'schedule_id' => $schedule->id,
        ]);

        $business->delete();

        $this->assertNull($pirep->fresh()->airframe_class_id);
        $this->assertSame(0, ScheduleFare::query()->count());
        $this->assertFalse(Schema::hasTable('finance_entries'));

        $this->actingAs($admin)->get(route('admin.pireps.show', $pirep))
            ->assertOk()
            ->assertSee('J · Business')
            ->assertSee('$200.00 per seat')
            ->assertDontSee('$2,000.00')
            ->assertDontSee('Fare revenue');

        $response = $this->actingAs($admin)->post(route('admin.pireps.approve', $pirep));
        $response->assertRedirect(route('admin.pireps.show', $pirep))->assertSessionHas('success');
        $this->assertStringContainsString('Fare class: J · Business.', (string) session('success'));
        $this->assertStringNotContainsString('$2,000.00', (string) session('success'));
        $this->assertSame(0, ScheduleFare::query()->count());

        $pirep->refresh();
        $this->assertSame(Pirep::STATUS_APPROVED, $pirep->status);
        $this->assertSame('J', $pirep->fare_code);
        $this->assertSame('200.00', (string) $pirep->fare_price);
        $this->assertSame(160, (int) $pirep->class_capacity);
    }

    public function test_deleted_cargo_class_keeps_booking_snapshot_when_wingacars_prefiles(): void
    {
        $pilot = $this->pilot('Riley Chen', 'riley@example.test');
        $from = $this->airport('KLAX', 'Los Angeles International Airport', 'Los Angeles');
        $to = $this->airport('KJFK', 'John F. Kennedy International Airport', 'New York');
        $airframe = $this->cargoAirframe('B77F', 0, 9000, 40000, '2.50');
        $cargoClass = $airframe->classes()->where('code', 'C')->firstOrFail();

        $schedule = Schedule::query()->create([
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'distance_nm' => 2150,
            'base_fare' => '500.00',
            'flight_type' => 'cargo',
        ]);

        $booking = Booking::query()->create([
            'pilot_id' => $pilot->id,
            'flight_number' => $schedule->flight_number,
            'schedule_id' => $schedule->id,
            'airframe_type_id' => $airframe->id,
            'airframe_name' => $airframe->full_name,
            'airframe_class_id' => $cargoClass->id,
            'fare_code' => 'C',
            'fare_name' => 'Cargo',
            'fare_price' => '2.50',
            'fare_type' => 'cargo',
            'fare_unit' => 'lbs',
            'class_capacity' => 40000,
        ]);

        $cargoClass->delete();
        $this->assertNull($booking->fresh()->airframe_class_id);
        $this->assertSame('2.50', (string) $booking->fresh()->fare_price);

        $this->withHeader('X-API-Key', $pilot->api_key)
            ->postJson('/api/pireps/prefile', [
                'aircraft_id' => $airframe->id,
                'flight_id' => (string) $booking->id,
                'flight_number' => $schedule->numeric_flight_number,
                'dpt_airport_id' => 'KLAX',
                'arr_airport_id' => 'KJFK',
                'flight_type' => 'cargo',
            ])
            ->assertCreated();

        $pirep = Pirep::query()->where('booking_id', $booking->id)->firstOrFail();
        $this->assertNull($pirep->airframe_class_id);
        $this->assertNull($pirep->schedule_fare_id);
        $this->assertSame('C', $pirep->fare_code);
        $this->assertSame('Cargo', $pirep->fare_name);
        $this->assertSame('2.50', (string) $pirep->fare_price);
        $this->assertSame('lbs', $pirep->fare_unit);
        $this->assertSame(40000, (int) $pirep->class_capacity);
        $this->assertSame(40000, (int) $pirep->cargo_lbs);
        $this->assertSame('cargo', $pirep->flight_type);
    }

    public function test_financial_features_currency_and_manual_weight_unit_settings_are_removed(): void
    {
        $admin = $this->admin();

        $this->assertFalse(Schema::hasTable('finance_entries'));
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

        $this->actingAs($admin)->get(route('admin.fleet.create'))
            ->assertOk()
            ->assertSee('Fetch from SimBrief')
            ->assertSee('type="hidden" name="weight_unit"', false)
            ->assertDontSee('<select name="weight_unit"', false)
            ->assertDontSee('classes[Y][capacity]', false);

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
        $this->assertSame('$1,234.50', money(1234.5));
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
