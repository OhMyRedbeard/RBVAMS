<?php

namespace Tests\Feature;

use App\Models\Airport;
use App\Models\Booking;
use App\Models\Pirep;
use App\Models\Schedule;
use App\Models\ScheduleFare;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_admin_schedule_index_and_flight_type_switching_creates_default_cargo_fare(): void
    {
        $admin = $this->admin();
        $schedule = $this->routeSchedule();

        $this->actingAs($admin)->get(route('admin.schedules.index'))
            ->assertOk()
            ->assertSee('Fares')
            ->assertSee(route('admin.schedules.fares.edit', $schedule), false)
            ->assertSee('Passenger')
            ->assertSee('Economy');

        // Switch the schedule to cargo: a default Cargo fare is created.
        $this->actingAs($admin)
            ->put(route('admin.schedules.update', $schedule), ['flight_type' => 'cargo'])
            ->assertRedirect(route('admin.schedules.fares.edit', $schedule))
            ->assertSessionHas('success');

        $schedule->refresh();
        $this->assertSame('cargo', $schedule->flight_type);
        $this->assertTrue($schedule->isCargo());

        $cargoFare = $schedule->defaultFareForType('cargo');
        $this->assertNotNull($cargoFare);
        $this->assertSame('Cargo', $cargoFare->name);
        $this->assertSame('CARGO', $cargoFare->code);
        $this->assertSame(Schedule::defaultCargoRateFor(360), (string) $cargoFare->price);
        $this->assertSame('per 100 lb', $cargoFare->unitLabel());

        // The existing Economy class stays on file while the schedule sells cargo.
        $economy = $schedule->defaultFareForType('passenger');
        $this->assertNotNull($economy);
        $this->assertSame('Economy', $economy->name);

        $this->actingAs($admin)->get(route('admin.schedules.fares.edit', $schedule))
            ->assertOk()
            ->assertSee('Fares')
            ->assertSee('Economy')
            ->assertSee('Cargo')
            ->assertSee('Default cargo fare');

        // Switching back to passenger reuses Economy and does not duplicate Cargo.
        $this->actingAs($admin)
            ->put(route('admin.schedules.update', $schedule), ['flight_type' => 'passenger'])
            ->assertRedirect(route('admin.schedules.fares.edit', $schedule))
            ->assertSessionHas('success');

        $schedule->refresh();
        $this->assertSame('passenger', $schedule->flight_type);
        $this->assertSame(1, ScheduleFare::query()->where('schedule_id', $schedule->id)->where('type', 'cargo')->count());
        $this->assertSame(1, ScheduleFare::query()->where('schedule_id', $schedule->id)->where('type', 'passenger')->count());

        // Invalid flight types are rejected.
        $this->actingAs($admin)->from(route('admin.schedules.fares.edit', $schedule))
            ->put(route('admin.schedules.update', $schedule), ['flight_type' => 'freight'])
            ->assertSessionHasErrors('flight_type');
        $this->assertSame('passenger', $schedule->fresh()->flight_type);
    }

    public function test_admin_can_add_edit_and_validate_fare_classes(): void
    {
        $admin = $this->admin();
        $schedule = $this->routeSchedule();

        $this->actingAs($admin)
            ->post(route('admin.schedules.fares.store', $schedule), [
                'code' => ' busn ',
                'name' => 'Business',
                'type' => 'passenger',
                'price' => '120.00',
                'sort_order' => '5',
            ])
            ->assertRedirect(route('admin.schedules.fares.edit', $schedule))
            ->assertSessionHas('success');

        $business = ScheduleFare::query()->where('schedule_id', $schedule->id)->where('code', 'BUSN')->firstOrFail();
        $this->assertSame('Business', $business->name);
        $this->assertSame('passenger', $business->type);
        $this->assertSame('120.00', (string) $business->price);
        $this->assertSame(5, $business->sort_order);

        // Duplicate codes on the same schedule are rejected.
        $this->actingAs($admin)->from(route('admin.schedules.fares.edit', $schedule))
            ->post(route('admin.schedules.fares.store', $schedule), [
                'code' => 'BUSN',
                'name' => 'Business Plus',
                'type' => 'passenger',
                'price' => '150.00',
                'sort_order' => '6',
            ])
            ->assertSessionHasErrors('code');
        $this->assertSame(1, ScheduleFare::query()->where('schedule_id', $schedule->id)->where('code', 'BUSN')->count());

        // The same code is allowed on a different schedule.
        $lax = $this->airport('KLAX');
        $phx = $this->airport('KPHX');
        $otherSchedule = Schedule::query()->create([
            'departure_airport_id' => $lax->id,
            'arrival_airport_id' => $phx->id,
            'distance_nm' => 320,
            'base_fare' => '59.00',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.schedules.fares.store', $otherSchedule), [
                'code' => 'BUSN',
                'name' => 'Business',
                'type' => 'passenger',
                'price' => '110.00',
                'sort_order' => '1',
            ])
            ->assertRedirect(route('admin.schedules.fares.edit', $otherSchedule))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('schedule_fares', ['schedule_id' => $otherSchedule->id, 'code' => 'BUSN']);

        // Store validation: required fields, type and price limits.
        $this->actingAs($admin)->from(route('admin.schedules.fares.edit', $schedule))
            ->post(route('admin.schedules.fares.store', $schedule), [
                'code' => 'BAD',
                'name' => '',
                'type' => 'freight',
                'price' => '0',
                'sort_order' => 'abc',
            ])
            ->assertSessionHasErrors(['name', 'type', 'price', 'sort_order']);

        $this->assertSame(2, ScheduleFare::query()->where('schedule_id', $schedule->id)->count());

        // Editing a fare updates its details; a fare from another schedule is 404.
        $this->actingAs($admin)
            ->put(route('admin.schedules.fares.update', [$schedule, $business]), [
                'code' => 'BIZ',
                'name' => 'Business Saver',
                'type' => 'passenger',
                'price' => '99.50',
                'sort_order' => '2',
            ])
            ->assertRedirect(route('admin.schedules.fares.edit', $schedule))
            ->assertSessionHas('success');

        $business->refresh();
        $this->assertSame('BIZ', $business->code);
        $this->assertSame('Business Saver', $business->name);
        $this->assertSame('99.50', (string) $business->price);
        $this->assertSame(2, $business->sort_order);

        $foreignFare = ScheduleFare::query()->where('schedule_id', $otherSchedule->id)->where('code', 'BUSN')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.schedules.fares.update', [$schedule, $foreignFare]), [
            'code' => 'HACK',
            'name' => 'Wrong schedule',
            'type' => 'passenger',
            'price' => '10.00',
            'sort_order' => '0',
        ])->assertNotFound();
        $this->actingAs($admin)->delete(route('admin.schedules.fares.destroy', [$schedule, $foreignFare]))->assertNotFound();
        $this->assertDatabaseHas('schedule_fares', ['id' => $foreignFare->id, 'code' => 'BUSN']);
    }

    public function test_updating_default_economy_fare_syncs_base_fare_and_delete_rules_are_enforced(): void
    {
        $admin = $this->admin();
        $schedule = $this->routeSchedule();
        $economy = $schedule->defaultFareForType('passenger');
        $this->assertNotNull($economy);
        $this->assertSame('59.00', (string) $schedule->fresh()->base_fare);

        // Changing the default passenger fare syncs the legacy base_fare column.
        $this->actingAs($admin)
            ->put(route('admin.schedules.fares.update', [$schedule, $economy]), [
                'code' => 'ECON',
                'name' => 'Economy',
                'type' => 'passenger',
                'price' => '75.50',
                'sort_order' => '0',
            ])
            ->assertRedirect(route('admin.schedules.fares.edit', $schedule))
            ->assertSessionHas('success');

        $this->assertSame('75.50', (string) $economy->fresh()->price);
        $this->assertSame('75.50', (string) $schedule->fresh()->base_fare);

        // Add a second passenger fare and delete it.
        $extra = ScheduleFare::query()->create([
            'schedule_id' => $schedule->id,
            'code' => 'FIRST',
            'name' => 'First',
            'type' => 'passenger',
            'price' => '250.00',
            'sort_order' => '1',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.schedules.fares.destroy', [$schedule, $extra]))
            ->assertRedirect(route('admin.schedules.fares.edit', $schedule))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('schedule_fares', ['id' => $extra->id]);

        // The last fare of the type the schedule currently sells cannot be deleted.
        $this->actingAs($admin)
            ->delete(route('admin.schedules.fares.destroy', [$schedule, $economy]))
            ->assertRedirect(route('admin.schedules.fares.edit', $schedule))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('schedule_fares', ['id' => $economy->id]);

        // After switching the schedule to cargo, the last passenger fare can be deleted.
        $this->actingAs($admin)
            ->put(route('admin.schedules.update', $schedule), ['flight_type' => 'cargo'])
            ->assertSessionHas('success');

        $cargoFare = $schedule->fresh()->defaultFareForType('cargo');
        $this->assertNotNull($cargoFare);

        $this->actingAs($admin)
            ->delete(route('admin.schedules.fares.destroy', [$schedule, $economy]))
            ->assertRedirect(route('admin.schedules.fares.edit', $schedule))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('schedule_fares', ['id' => $economy->id]);

        // The last cargo fare is protected while the schedule sells cargo.
        $this->actingAs($admin)
            ->delete(route('admin.schedules.fares.destroy', [$schedule, $cargoFare]))
            ->assertRedirect(route('admin.schedules.fares.edit', $schedule))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('schedule_fares', ['id' => $cargoFare->id]);
    }

    public function test_cargo_pirep_preview_and_bookings_index_show_new_details(): void
    {
        $admin = $this->admin();
        $lax = $this->airport('KLAX', 'Los Angeles International Airport', 'Los Angeles');
        $hnl = $this->airport('PHNL', 'Daniel K. Inouye International Airport', 'Honolulu');
        $cargoPlane = $this->cargoAirframe('B77F', 2, 9000, 40000);
        $pilot = $this->pilot('Riley Chen', 'riley@example.test');

        $cargoSchedule = Schedule::query()->create([
            'departure_airport_id' => $lax->id,
            'arrival_airport_id' => $hnl->id,
            'distance_nm' => 2230,
            'base_fare' => '500.00',
            'flight_type' => 'cargo',
        ]);

        $rate = ScheduleFare::query()->create([
            'schedule_id' => $cargoSchedule->id,
            'code' => 'PRIO',
            'name' => 'Priority Cargo',
            'type' => 'cargo',
            'price' => '125.00',
            'sort_order' => '1',
        ]);

        $cargoPirep = Pirep::query()->create([
            'pilot_id' => $pilot->id,
            'pilot_name' => $pilot->name,
            'pilot_email' => $pilot->email,
            'flight_number' => $cargoSchedule->flight_number,
            'airframe_type_id' => $cargoPlane->id,
            'airframe_name' => $cargoPlane->full_name,
            'departure_airport_id' => $lax->id,
            'arrival_airport_id' => $hnl->id,
            'flight_date' => '2026-12-20',
            'flight_time_minutes' => 330,
            'distance_nm' => 2230,
            'passengers' => 0,
            'cargo_lbs' => 10000,
            'flight_type' => 'cargo',
            'schedule_id' => $cargoSchedule->id,
            'schedule_fare_id' => $rate->id,
            'fare_name' => $rate->name,
            'fare_price' => $rate->price,
            'status' => Pirep::STATUS_PENDING,
            'source' => 'manual',
            'submitted_at' => now(),
        ]);

        $this->actingAs($admin)->get(route('admin.pireps.show', $cargoPirep))
            ->assertOk()
            ->assertSee('Riley Chen')
            ->assertSee('riley@example.test')
            ->assertSee('Cargo carried')
            ->assertSee('10,000 lb')
            ->assertSee('Priority Cargo')
            ->assertSee('Cargo fare class')
            ->assertSee('$125.00 per 100 lb')
            ->assertSee('$12,500.00')
            ->assertSee('Cargo revenue');

        // Bookings index shows the pilot, fare snapshot and WingACARS bid status.
        $dtw = $this->airport('KDTW');
        $dca = $this->airport('KDCA');
        $airframe = $this->airframe('B738', 160, 3000);
        $passengerSchedule = Schedule::query()->create([
            'departure_airport_id' => $dtw->id,
            'arrival_airport_id' => $dca->id,
            'distance_nm' => 360,
            'base_fare' => '59.00',
        ]);
        $economy = $passengerSchedule->defaultFareForType('passenger');

        $booking = Booking::query()->create([
            'pilot_id' => $pilot->id,
            'flight_number' => $passengerSchedule->flight_number,
            'schedule_id' => $passengerSchedule->id,
            'airframe_type_id' => $airframe->id,
            'airframe_name' => $airframe->full_name,
            'schedule_fare_id' => $economy?->id,
            'fare_name' => $economy?->name,
            'fare_price' => $economy?->price,
            'fare_type' => 'passenger',
        ]);

        $this->actingAs($admin)->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSee($booking->reference)
            ->assertSee('Riley Chen')
            ->assertSee('riley@example.test')
            ->assertSee('Economy')
            ->assertSee('$59.00 per seat')
            ->assertSee('Bid ready')
            ->assertSee('Waiting for WingACARS');

        $pirep = $this->pirep($dtw, $dca, [
            'pilot_id' => $pilot->id,
            'pilot_name' => $pilot->name,
            'pilot_email' => $pilot->email,
            'booking_id' => $booking->id,
            'status' => Pirep::STATUS_PENDING,
            'reviewed_at' => null,
        ]);
        $booking->forceFill(['pirep_id' => $pirep->id])->save();

        $this->actingAs($admin)->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSee('Flown')
            ->assertSee($pirep->reference)
            ->assertDontSee('Waiting for WingACARS');
    }

    public function test_deleted_fare_class_keeps_saved_snapshot_for_preview_and_approval(): void
    {
        $admin = $this->admin();
        $pilot = $this->pilot('Riley Chen', 'riley@example.test');
        $from = $this->airport('KDTW');
        $to = $this->airport('KDCA');
        $airframe = $this->airframe('B738', 160, 3000);
        $schedule = $this->routeSchedule();

        $business = ScheduleFare::query()->create([
            'schedule_id' => $schedule->id,
            'code' => 'BUSN',
            'name' => 'Business',
            'type' => 'passenger',
            'price' => '200.00',
            'sort_order' => 5,
        ]);

        $pirep = Pirep::query()->create([
            'pilot_id' => $pilot->id,
            'pilot_name' => $pilot->name,
            'pilot_email' => $pilot->email,
            'flight_number' => $schedule->flight_number,
            'airframe_type_id' => $airframe->id,
            'airframe_name' => $airframe->full_name,
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'flight_date' => '2026-12-20',
            'flight_time_minutes' => 60,
            'distance_nm' => 360,
            'passengers' => 100,
            'flight_type' => 'passenger',
            'schedule_id' => $schedule->id,
            'schedule_fare_id' => $business->id,
            'fare_name' => 'Business',
            'fare_price' => '200.00',
            'status' => Pirep::STATUS_PENDING,
            'source' => 'manual',
            'submitted_at' => now(),
        ]);

        // The admin deletes the Business class before reviewing the PIREP.
        $business->delete();

        $this->actingAs($admin)->get(route('admin.pireps.show', $pirep))
            ->assertOk()
            ->assertSee('Business')
            ->assertSee('$200.00 per seat')
            ->assertSee('$20,000.00');

        $this->actingAs($admin)
            ->post(route('admin.pireps.approve', $pirep))
            ->assertRedirect(route('admin.pireps.show', $pirep))
            ->assertSessionHas('success', fn (string $message): bool => str_contains($message, 'Fare class: Business.')
                && str_contains($message, '$20,000.00'));

        $pirep->refresh();
        $this->assertSame(Pirep::STATUS_APPROVED, $pirep->status);
        $this->assertSame('Business', $pirep->fare_name);
        $this->assertSame('200.00', (string) $pirep->fare_price);
        $this->assertNull($pirep->schedule_fare_id);

        $this->assertDatabaseHas('finance_entries', [
            'pirep_id' => $pirep->id,
            'category' => 'Fare revenue',
            'amount' => '20000.00',
        ]);
    }

    public function test_deleted_cargo_fare_keeps_booking_snapshot_when_wingacars_prefiles(): void
    {
        $pilot = $this->pilot('Riley Chen', 'riley@example.test');
        $from = $this->airport('KLAX', 'Los Angeles International Airport', 'Los Angeles');
        $to = $this->airport('KJFK', 'John F. Kennedy International Airport', 'New York');
        $airframe = $this->cargoAirframe('B77F', 2, 9000, 40000);
        $schedule = Schedule::query()->create([
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'distance_nm' => 2150,
            'base_fare' => '500.00',
            'flight_type' => 'cargo',
        ]);

        $rate = ScheduleFare::query()->create([
            'schedule_id' => $schedule->id,
            'code' => 'PRIO',
            'name' => 'Priority Cargo',
            'type' => 'cargo',
            'price' => '125.00',
            'sort_order' => 1,
        ]);

        $booking = Booking::query()->create([
            'pilot_id' => $pilot->id,
            'flight_number' => $schedule->flight_number,
            'schedule_id' => $schedule->id,
            'airframe_type_id' => $airframe->id,
            'airframe_name' => $airframe->full_name,
            'schedule_fare_id' => $rate->id,
            'fare_name' => 'Priority Cargo',
            'fare_price' => '125.00',
            'fare_type' => 'cargo',
        ]);

        $rate->delete();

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
        $this->assertSame('Priority Cargo', $pirep->fare_name);
        $this->assertSame('125.00', (string) $pirep->fare_price);
        $this->assertNull($pirep->schedule_fare_id);
        $this->assertSame('cargo', $pirep->flight_type);
    }

    public function test_admin_fleet_cargo_capacity_and_airport_coordinates_are_validated_and_saved(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.fleet.store'), [
                'icao_code' => 'B77F',
                'manufacturer' => 'Boeing',
                'name' => '777F',
                'passenger_capacity' => 2,
                'cargo_capacity_lbs' => 180000,
                'range_nm' => 9000,
                'cruise_speed_kts' => 490,
            ])
            ->assertRedirect(route('admin.fleet.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('airframe_types', [
            'icao_code' => 'B77F',
            'cargo_capacity_lbs' => 180000,
        ]);

        $this->actingAs($admin)->from(route('admin.fleet.create'))
            ->post(route('admin.fleet.store'), [
                'icao_code' => 'B744',
                'manufacturer' => 'Boeing',
                'name' => '747-400',
                'passenger_capacity' => 400,
                'cargo_capacity_lbs' => -5,
                'range_nm' => 7000,
                'cruise_speed_kts' => 480,
            ])
            ->assertSessionHasErrors('cargo_capacity_lbs');
        $this->assertDatabaseMissing('airframe_types', ['icao_code' => 'B744']);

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
