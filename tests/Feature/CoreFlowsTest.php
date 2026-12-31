<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Pirep;
use App\Models\Schedule;
use App\Support\Weight;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoreFlowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_pireps_build_unique_schedules_and_keep_passenger_counts(): void
    {
        $dtw = $this->airport('KDTW', 'Detroit Metropolitan Wayne County Airport', 'Detroit');
        $dca = $this->airport('KDCA', 'Ronald Reagan Washington National Airport', 'Arlington');
        $ord = $this->airport('KORD', "O'Hare International Airport", 'Chicago');
        $airframe = $this->airframe('B738');
        $admin = $this->admin();
        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');

        // Pilot identity comes from the signed-in account, not from form fields.
        $payload = [
            'pilot_name' => 'Someone Else',
            'pilot_email' => 'someone-else@example.test',
            'flight_number' => 'RBV101',
            'airframe_type_id' => $airframe->id,
            'departure' => 'KDTW',
            'arrival' => 'KDCA',
            'flight_date' => '2026-12-20',
            'flight_time_minutes' => 95,
            'distance_nm' => 360,
            'passengers' => 100,
            'cruise_altitude_ft' => 35000,
            'remarks' => 'Smooth flight.',
        ];

        // 1. Submit a PIREP: it enters the queue and changes nothing yet.
        $this->actingAsPilot($pilot)
            ->post(route('pireps.store'), $payload)
            ->assertRedirect(route('pireps.create'))
            ->assertSessionHas('pirep_submitted');

        $this->assertDatabaseHas('pireps', [
            'pilot_id' => $pilot->id,
            'pilot_name' => 'Jamie Cole',
            'pilot_email' => 'jamie@example.test',
            'status' => Pirep::STATUS_PENDING,
            'flight_number' => 'RBV101',
            'source' => 'manual',
        ]);
        $this->assertSame(0, Schedule::query()->count());
        $this->assertSame(0, Pirep::query()->where('status', Pirep::STATUS_APPROVED)->count());

        $first = Pirep::query()->firstOrFail();
        $this->assertNotNull($first->submitted_at);

        // 2. Approve it: schedule created once; passenger count saved.
        $this->actingAs($admin)
            ->post(route('admin.pireps.approve', $first))
            ->assertRedirect(route('admin.pireps.show', $first))
            ->assertSessionHas('success');

        $first->refresh();
        $this->assertSame(Pirep::STATUS_APPROVED, $first->status);
        $this->assertSame($admin->id, $first->reviewed_by);
        $this->assertNotNull($first->reviewed_at);

        $schedule = Schedule::query()->firstOrFail();
        $this->assertSame($dtw->id, $schedule->departure_airport_id);
        $this->assertSame($dca->id, $schedule->arrival_airport_id);
        $this->assertSame('passenger', $schedule->flight_type);

        $first->refresh();
        $this->assertSame(100, (int) $first->passengers);
        $this->assertSame('passenger', $first->flight_type);

        // 3. A second approved PIREP for the same pair keeps one schedule and its payload.
        $this->actingAsPilot($pilot)
            ->post(route('pireps.store'), array_merge($payload, ['passengers' => 50]))
            ->assertSessionHas('pirep_submitted');
        $second = Pirep::query()->where('id', '!=', $first->id)->firstOrFail();
        $this->assertSame($pilot->id, (int) $second->pilot_id);
        $this->actingAs($admin)->post(route('admin.pireps.approve', $second))->assertSessionHas('success');

        $this->assertSame(1, Schedule::query()->count());
        $second->refresh();
        $this->assertSame(Pirep::STATUS_APPROVED, $second->status);
        $this->assertSame(50, (int) $second->passengers);
        $this->assertSame(2, Pirep::query()->where('status', Pirep::STATUS_APPROVED)->count());

        // 4. A rejected PIREP never creates a schedule.
        $this->actingAsPilot($pilot)
            ->post(route('pireps.store'), array_merge($payload, ['departure' => 'KDTW', 'arrival' => 'KORD', 'flight_number' => 'RBV900']))
            ->assertSessionHas('pirep_submitted');
        $third = Pirep::query()->where('flight_number', 'RBV900')->firstOrFail();
        $this->actingAs($admin)
            ->post(route('admin.pireps.reject', $third), ['admin_note' => 'Distance does not match the route.'])
            ->assertSessionHas('success');

        $third->refresh();
        $this->assertSame(Pirep::STATUS_REJECTED, $third->status);
        $this->assertSame('Distance does not match the route.', $third->admin_note);
        $this->assertSame(1, Schedule::query()->count());
        $this->assertSame(2, Pirep::query()->where('status', Pirep::STATUS_APPROVED)->count());
        $this->assertDatabaseMissing('schedules', ['departure_airport_id' => $dtw->id, 'arrival_airport_id' => $ord->id]);

        // Reviewed PIREPs cannot be reviewed twice.
        $this->actingAs($admin)->post(route('admin.pireps.approve', $third))->assertSessionHas('error');
        $this->assertSame(Pirep::STATUS_REJECTED, $third->fresh()->status);
    }

    public function test_booking_requires_a_pilot_account_and_checks_schedule_range_and_type(): void
    {
        $dtw = $this->airport('KDTW', 'Detroit Metropolitan Wayne County Airport', 'Detroit');
        $dca = $this->airport('KDCA', 'Ronald Reagan Washington National Airport', 'Arlington');
        $ord = $this->airport('KORD', "O'Hare International Airport", 'Chicago');
        $longRange = $this->airframe('B738');
        $shortRange = $this->airframe('E75L', 100);
        $cargoPlane = $this->cargoAirframe('B77F');

        $schedule = Schedule::query()->create([
            'departure_airport_id' => $dtw->id,
            'arrival_airport_id' => $dca->id,
            'distance_nm' => 360,
        ]);

        Schedule::query()->create([
            'departure_airport_id' => $dtw->id,
            'arrival_airport_id' => $ord->id,
            'distance_nm' => 200,
        ]);

        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');
        $otherPilot = $this->pilot('Riley Chen', 'riley@example.test');

        // Guests cannot book or open the booking search.
        $this->get(route('book.index'))->assertRedirect(route('pilot.login'));
        $this->post(route('book.store'), [
            'airframe_type_id' => $longRange->id,
            'departure' => 'KDTW',
            'arrival' => 'KDCA',
        ])->assertRedirect(route('pilot.login'));
        $this->assertSame(0, Booking::query()->count());

        // A valid booking saves the flight type.
        $response = $this->actingAsPilot($pilot)->post(route('book.store'), [
            'airframe_type_id' => $longRange->id,
            'departure' => 'kdtw',
            'arrival' => 'kdca',
        ]);
        $booking = Booking::query()->firstOrFail();
        $response->assertRedirect(route('book.show', $booking->reference))->assertSessionHas('success');
        $this->assertSame($pilot->id, (int) $booking->pilot_id);
        $this->assertSame('passenger', $booking->flight_type);
        $this->assertFalse($booking->isFlown());

        $page = $this->actingAsPilot($pilot)->get(route('book.show', $booking->reference));
        $page->assertOk();
        $page->assertSee($booking->reference);
        $page->assertSee('Passenger');
        $page->assertDontSee('160 total seats');
        $page->assertDontSee('Fare class');
        $page->assertDontSee('$59.00');
        // No SimBrief key is configured yet.
        $page->assertViewHas('simbrief', null);
        $page->assertDontSee('Generate SimBrief flight plan');
        $page->assertDontSee('SimBrief flight plan');

        // Booking confirmation is private to the pilot who booked it.
        $this->actingAsPilot($otherPilot)->get(route('book.show', $booking->reference))->assertNotFound();

        // The search result shows the airframe details and a booking action.
        $this->actingAsPilot($pilot)
            ->get(route('book.index', ['airframe_type_id' => $longRange->id, 'departure' => 'KDTW', 'arrival' => 'KDCA']))
            ->assertOk()
            ->assertSee('Book this flight')
            ->assertDontSee('Airframe range')
            ->assertDontSee('Weight unit')
            ->assertDontSee('3,067 nm')
            ->assertDontSee('total capacity')
            ->assertDontSee('160 seats')
            ->assertDontSee('Fare classes')
            ->assertDontSee('$59.00');

        // A cargo aircraft cannot book a passenger route.
        $before = Booking::query()->count();
        $this->actingAsPilot($pilot)->post(route('book.store'), [
            'airframe_type_id' => $cargoPlane->id,
            'departure' => 'KDTW',
            'arrival' => 'KDCA',
        ])->assertSessionHasErrors('booking');
        $this->assertSame($before, Booking::query()->count());

        // Airframe range too short.
        $this->actingAsPilot($pilot)->post(route('book.store'), [
            'airframe_type_id' => $shortRange->id,
            'departure' => 'KDTW',
            'arrival' => 'KDCA',
        ])->assertSessionHasErrors('booking');

        // No schedule exists for this city pair.
        $this->actingAsPilot($pilot)->post(route('book.store'), [
            'airframe_type_id' => $longRange->id,
            'departure' => 'KDCA',
            'arrival' => 'KORD',
        ])->assertSessionHasErrors('booking');

        // Departure and arrival must differ.
        $this->actingAsPilot($pilot)->post(route('book.store'), [
            'airframe_type_id' => $longRange->id,
            'departure' => 'KDTW',
            'arrival' => 'KDTW',
        ])->assertSessionHasErrors('arrival');
        $this->assertSame($before, Booking::query()->count());
    }

    public function test_pilots_can_create_custom_flights_and_link_manual_pireps(): void
    {
        $from = $this->airport('KSEA', 'Seattle-Tacoma International Airport', 'Seattle');
        $to = $this->airport('KPDX', 'Portland International Airport', 'Portland');
        $plane = $this->airframe('B738');
        $shortRangePlane = $this->airframe('E75L', 100);
        $cargoPlane = $this->cargoAirframe('B77F');
        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');
        $admin = $this->admin();

        $this->actingAsPilot($pilot)->get(route('book.index'))
            ->assertOk()
            ->assertSee('Create a custom flight')
            ->assertSee('The flight number is assigned automatically')
            ->assertDontSee('name="custom_flight_number"', false)
            ->assertSee('name="custom_distance_nm"', false)
            ->assertSee('name="custom_departure"', false)
            ->assertSee('name="custom_arrival"', false);

        $payload = [
            'custom_airframe_type_id' => $plane->id,
            'custom_departure' => 'ksea',
            'custom_arrival' => 'kpdx',
            'custom_distance_nm' => 130,
        ];

        // Guests cannot create a custom flight.
        $this->logout()->post(route('book.custom.store'), $payload)
            ->assertRedirect(route('pilot.login'));
        $this->assertSame(0, Booking::query()->count());

        // Same airports, missing distance and excessive distance fail.
        $this->actingAsPilot($pilot)->post(route('book.custom.store'), array_merge($payload, ['custom_arrival' => 'KSEA']))
            ->assertSessionHasErrors('custom_arrival');
        $this->actingAsPilot($pilot)->post(route('book.custom.store'), array_merge($payload, ['custom_distance_nm' => null]))
            ->assertSessionHasErrors('custom_distance_nm');
        $this->actingAsPilot($pilot)->post(route('book.custom.store'), array_merge($payload, [
            'custom_airframe_type_id' => $shortRangePlane->id,
        ]))->assertSessionHasErrors('custom_distance_nm');
        $this->assertSame(0, Booking::query()->count());

        // A valid custom flight gets the next sequential number and ignores any pilot-supplied number.
        $response = $this->actingAsPilot($pilot)->post(route('book.custom.store'), array_merge($payload, [
            'custom_flight_number' => 'rbv900',
        ]));
        $booking = Booking::query()->firstOrFail();

        $response->assertRedirect(route('book.show', $booking->reference))->assertSessionHas('success');
        $this->assertSame($pilot->id, (int) $booking->pilot_id);
        $this->assertNull($booking->schedule_id);
        $this->assertNull($booking->schedule);
        $this->assertSame($from->id, (int) $booking->departure_airport_id);
        $this->assertSame($to->id, (int) $booking->arrival_airport_id);
        $this->assertSame(130, (int) $booking->distance_nm);
        $this->assertSame('RBV1', $booking->flight_number);
        $this->assertSame('passenger', $booking->flight_type);
        $this->assertFalse($booking->isFlown());
        $this->assertSame('KSEA', $booking->departureAirport?->icao);
        $this->assertSame('KPDX', $booking->arrivalAirport?->icao);
        $this->assertSame('1', $booking->numericFlightNumber());
        $this->assertFalse($booking->isCargo());
        $this->assertSame(17, $booking->estimatedFlightTimeMinutes());

        // Confirmation, booking list and dashboard show the custom route.
        $this->actingAsPilot($pilot)->get(route('book.show', $booking->reference))
            ->assertOk()
            ->assertSee('Custom flight '.$booking->reference.' is confirmed')
            ->assertSee('KSEA')
            ->assertSee('KPDX')
            ->assertSee('130 nm')
            ->assertSee('RBV1')
            ->assertSee('Passenger');

        // An airport used by a custom booking cannot be deleted.
        $this->actingAs($admin)->delete(route('admin.airports.destroy', $to))
            ->assertRedirect(route('admin.airports.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('airports', ['id' => $to->id]);

        $this->actingAsPilot($pilot)->get(route('pilot.bookings.index'))
            ->assertOk()
            ->assertSee('KSEA')
            ->assertSee('KPDX')
            ->assertSee('RBV1');

        $this->actingAsPilot($pilot)->get(route('pilot.dashboard'))
            ->assertOk()
            ->assertSee('RBV1')
            ->assertSee('KSEA');

        // The manual PIREP form preloads the custom booking.
        $this->actingAsPilot($pilot)->get(route('pireps.create', ['booking' => $booking->reference]))
            ->assertOk()
            ->assertSee('RBV1')
            ->assertSee('KSEA')
            ->assertSee('KPDX');

        $pirepPayload = [
            'booking_id' => $booking->id,
            'flight_number' => 'RBV1',
            'airframe_type_id' => $plane->id,
            'departure' => 'KSEA',
            'arrival' => 'KPDX',
            'flight_date' => '2026-12-20',
            'flight_time_minutes' => 40,
            'distance_nm' => 130,
            'passengers' => 80,
        ];

        // A linked PIREP must match the custom route.
        $this->actingAsPilot($pilot)->post(route('pireps.store'), array_merge($pirepPayload, [
            'departure' => 'KPDX',
            'arrival' => 'KSEA',
        ]))->assertSessionHasErrors('booking_id');
        $this->assertSame(0, Pirep::query()->count());

        $this->actingAsPilot($pilot)->post(route('pireps.store'), $pirepPayload)
            ->assertRedirect(route('pireps.create', ['booking' => $booking->reference]))
            ->assertSessionHas('pirep_submitted');

        $pirep = Pirep::query()->firstOrFail();
        $this->assertSame($booking->id, (int) $pirep->booking_id);
        $this->assertNull($pirep->schedule_id);
        $this->assertSame($from->id, (int) $pirep->departure_airport_id);
        $this->assertSame($to->id, (int) $pirep->arrival_airport_id);
        $this->assertSame('RBV1', $pirep->flight_number);
        $this->assertSame('passenger', $pirep->flight_type);
        $this->assertSame(80, (int) $pirep->passengers);
        $this->assertSame(Pirep::STATUS_PENDING, $pirep->status);
        $this->assertSame($pirep->id, (int) $booking->fresh()->pirep_id);
        $this->assertSame(0, Schedule::query()->count());

        // A cargo aircraft makes a cargo custom flight with the next number.
        $this->actingAsPilot($pilot)->post(route('book.custom.store'), [
            'custom_airframe_type_id' => $cargoPlane->id,
            'custom_flight_number' => 'rbv777',
            'custom_departure' => 'kpdx',
            'custom_arrival' => 'ksea',
            'custom_distance_nm' => 130,
        ])->assertSessionHas('success');

        $cargoBooking = Booking::query()->where('flight_number', 'RBV2')->firstOrFail();
        $this->assertNull($cargoBooking->schedule_id);
        $this->assertSame('cargo', $cargoBooking->flight_type);
        $this->assertTrue($cargoBooking->isCargo());

        // The sequence continues with the next number and ignores the supplied number.
        $this->actingAsPilot($pilot)->post(route('book.custom.store'), array_merge($payload, [
            'custom_flight_number' => 'ZZZ999',
        ]))->assertSessionHas('success');
        $this->assertDatabaseHas('bookings', ['flight_number' => 'RBV3', 'schedule_id' => null]);

        // Admin pages show custom routes and bookings.
        $this->actingAs($admin)->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSee('KSEA')
            ->assertSee('KPDX')
            ->assertSee('RBV1')
            ->assertSee('RBV2')
            ->assertSee('RBV3')
            ->assertSee('Cargo');

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('RBV1')
            ->assertSee('KSEA');

        // Approval adds the custom route to the schedules.
        $this->actingAs($admin)->post(route('admin.pireps.approve', $pirep))
            ->assertRedirect(route('admin.pireps.show', $pirep))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('schedules', [
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'distance_nm' => 130,
            'flight_type' => 'passenger',
        ]);
        $this->assertNotNull($pirep->fresh()->schedule_id);
    }

    public function test_cargo_flights_require_matching_aircraft(): void
    {
        $from = $this->airport('KLAX', 'Los Angeles International Airport', 'Los Angeles');
        $to = $this->airport('KPHX', 'Phoenix Sky Harbor International Airport', 'Phoenix');
        $passengerPlane = $this->airframe('B738');
        $cargoPlane = $this->cargoAirframe('B77F');
        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');

        $schedule = Schedule::query()->create([
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'distance_nm' => 320,
            'flight_type' => 'cargo',
        ]);

        // A passenger airframe cannot book a cargo schedule.
        $this->actingAsPilot($pilot)->post(route('book.store'), [
            'airframe_type_id' => $passengerPlane->id,
            'departure' => 'KLAX',
            'arrival' => 'KPHX',
        ])->assertSessionHasErrors('booking');
        $this->assertSame(0, Booking::query()->count());

        // A cargo aircraft books the cargo route.
        $this->actingAsPilot($pilot)->post(route('book.store'), [
            'airframe_type_id' => $cargoPlane->id,
            'departure' => 'KLAX',
            'arrival' => 'KPHX',
        ])->assertRedirect();

        $booking = Booking::query()->firstOrFail();
        $this->assertSame($pilot->id, (int) $booking->pilot_id);
        $this->assertSame('cargo', $booking->flight_type);
        $this->assertTrue($booking->isCargo());

        $this->actingAsPilot($pilot)
            ->get(route('book.show', $booking->reference))
            ->assertOk()
            ->assertSee('Cargo')
            ->assertDontSee('total cargo capacity')
            ->assertDontSee('Cargo rate')
            ->assertDontSee('$2.50');
    }

    public function test_manual_pireps_use_account_identity_and_keep_passenger_count(): void
    {
        $dtw = $this->airport('KDTW', 'Detroit Metropolitan Wayne County Airport', 'Detroit');
        $dca = $this->airport('KDCA', 'Ronald Reagan Washington National Airport', 'Arlington');
        $airframe = $this->airframe('B738');
        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');
        $admin = $this->admin();

        $schedule = Schedule::query()->create([
            'departure_airport_id' => $dtw->id,
            'arrival_airport_id' => $dca->id,
            'distance_nm' => 360,
        ]);

        $this->actingAsPilot($pilot)->post(route('pireps.store'), [
            'flight_number' => 'RBV101',
            'airframe_type_id' => $airframe->id,
            'departure' => 'KDTW',
            'arrival' => 'KDCA',
            'flight_date' => '2026-12-20',
            'flight_time_minutes' => 95,
            'distance_nm' => 360,
            'passengers' => 10,
            'remarks' => 'Full cabin.',
        ])->assertRedirect(route('pireps.create'))->assertSessionHas('pirep_submitted');

        $pirep = Pirep::query()->firstOrFail();
        $this->assertSame($pilot->id, (int) $pirep->pilot_id);
        $this->assertSame('Jamie Cole', $pirep->pilot_name);
        $this->assertSame('jamie@example.test', $pirep->pilot_email);
        $this->assertSame($schedule->id, (int) $pirep->schedule_id);
        $this->assertSame('passenger', $pirep->flight_type);
        $this->assertSame(10, (int) $pirep->passengers);
        $this->assertNull($pirep->cargo_lbs);
        $this->assertSame(Pirep::STATUS_PENDING, $pirep->status);

        // The admin preview and approval show the payload.
        $this->actingAs($admin)
            ->get(route('admin.pireps.show', $pirep))
            ->assertOk()
            ->assertSee('Passenger')
            ->assertDontSee('Capacity snapshot')
            ->assertDontSee('160 seats')
            ->assertSee('Passengers carried:')
            ->assertDontSee('Fare class')
            ->assertDontSee('$2,000.00');

        $this->actingAs($admin)
            ->post(route('admin.pireps.approve', $pirep))
            ->assertRedirect(route('admin.pireps.show', $pirep))
            ->assertSessionHas('success');

        $pirep->refresh();
        $this->assertSame(Pirep::STATUS_APPROVED, $pirep->status);
        $this->assertSame(10, (int) $pirep->passengers);

        // A manual PIREP requires a passenger count, with no stored aircraft capacity limit.
        $this->actingAsPilot($pilot)->post(route('pireps.store'), [
            'flight_number' => 'RBV102',
            'airframe_type_id' => $airframe->id,
            'departure' => 'KDTW',
            'arrival' => 'KDCA',
            'flight_date' => '2026-12-20',
            'flight_time_minutes' => 95,
            'distance_nm' => 360,
        ])->assertSessionHasErrors('passengers');

        $this->actingAsPilot($pilot)->post(route('pireps.store'), [
            'flight_number' => 'RBV103',
            'airframe_type_id' => $airframe->id,
            'departure' => 'KDTW',
            'arrival' => 'KDCA',
            'flight_date' => '2026-12-20',
            'flight_time_minutes' => 95,
            'distance_nm' => 360,
            'passengers' => 200,
        ])->assertSessionHas('pirep_submitted');

        $this->assertSame(200, (int) Pirep::query()->where('flight_number', 'RBV103')->firstOrFail()->passengers);
    }

    public function test_cargo_manual_pireps_validate_payload_and_keep_cargo_carried(): void
    {
        $lax = $this->airport('KLAX', 'Los Angeles International Airport', 'Los Angeles');
        $hnl = $this->airport('PHNL', 'Daniel K. Inouye International Airport', 'Honolulu');
        $cargoPlane = $this->cargoAirframe('B77F');
        $passengerPlane = $this->airframe('B738');
        $pilot = $this->pilot('Riley Chen', 'riley@example.test');
        $admin = $this->admin();

        $schedule = Schedule::query()->create([
            'departure_airport_id' => $lax->id,
            'arrival_airport_id' => $hnl->id,
            'distance_nm' => 2230,
            'flight_type' => 'cargo',
        ]);

        $payload = [
            'flight_number' => 'RBV777',
            'airframe_type_id' => $cargoPlane->id,
            'departure' => 'KLAX',
            'arrival' => 'PHNL',
            'flight_date' => '2026-12-20',
            'flight_time_minutes' => 330,
            'distance_nm' => 2230,
            'cargo_weight' => 10000,
            'remarks' => 'Priority pallets loaded.',
        ];

        // Payload validation for cargo: missing, zero and over-limit weights fail.
        $this->actingAsPilot($pilot)->post(route('pireps.store'), array_merge($payload, ['cargo_weight' => null]))
            ->assertSessionHasErrors('cargo_weight');
        $this->actingAsPilot($pilot)->post(route('pireps.store'), array_merge($payload, ['cargo_weight' => 0]))
            ->assertSessionHasErrors('cargo_weight');
        $this->actingAsPilot($pilot)->post(route('pireps.store'), array_merge($payload, ['cargo_weight' => Weight::MAX_LBS + 1]))
            ->assertSessionHasErrors('cargo_weight');
        $this->actingAsPilot($pilot)->post(route('pireps.store'), array_merge($payload, [
            'airframe_type_id' => $passengerPlane->id,
        ]))->assertSessionHasErrors('airframe_type_id');
        $this->assertSame(0, Pirep::query()->count());

        // A cargo weight above the old airframe capacity is accepted; no capacity is stored.
        $this->actingAsPilot($pilot)->post(route('pireps.store'), array_merge($payload, ['cargo_weight' => 40001]))
            ->assertRedirect(route('pireps.create'))
            ->assertSessionHas('pirep_submitted');

        $pirep = Pirep::query()->firstOrFail();
        $this->assertSame('cargo', $pirep->flight_type);
        $this->assertSame(40001, (int) $pirep->cargo_lbs);
        $this->assertSame(0, (int) $pirep->passengers);
        $this->assertSame('40,001 lb cargo', $pirep->payload_label);
        $this->assertSame($pilot->id, (int) $pirep->pilot_id);

        // Preview and approval keep the cargo carried.
        $this->actingAs($admin)
            ->get(route('admin.pireps.show', $pirep))
            ->assertOk()
            ->assertSee('Cargo')
            ->assertSee('40,001 lb')
            ->assertDontSee('Capacity snapshot')
            ->assertDontSee('40,000 lb cargo')
            ->assertDontSee('$25,000.00')
            ->assertDontSee('Cargo revenue');

        $this->actingAs($admin)
            ->post(route('admin.pireps.approve', $pirep))
            ->assertRedirect(route('admin.pireps.show', $pirep))
            ->assertSessionHas('success');

        $pirep->refresh();
        $this->assertSame(Pirep::STATUS_APPROVED, $pirep->status);
        $this->assertSame('cargo', $pirep->flight_type);
        $this->assertSame(40001, (int) $pirep->cargo_lbs);
    }

    public function test_manual_pirep_can_be_filed_from_a_booking_and_marks_it_flown(): void
    {
        $dtw = $this->airport('KDTW');
        $dca = $this->airport('KDCA');
        $airframe = $this->airframe('B738');
        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');
        $otherPilot = $this->pilot('Riley Chen', 'riley@example.test');

        $schedule = Schedule::query()->create([
            'departure_airport_id' => $dtw->id,
            'arrival_airport_id' => $dca->id,
            'distance_nm' => 360,
        ]);

        $booking = Booking::query()->create([
            'pilot_id' => $pilot->id,
            'flight_number' => $schedule->flight_number,
            'schedule_id' => $schedule->id,
            'airframe_type_id' => $airframe->id,
            'airframe_name' => $airframe->full_name,
            'flight_type' => 'passenger',
        ]);

        // The PIREP form prefills the booking's flight and flight type.
        $this->actingAsPilot($pilot)
            ->get(route('pireps.create', ['booking' => $booking->reference]))
            ->assertOk()
            ->assertSee($booking->flight_number)
            ->assertSee('Passenger')
            ->assertSee('KDTW')
            ->assertDontSee('160 seats')
            ->assertDontSee('Fare class');

        $basePayload = [
            'booking_id' => $booking->id,
            'flight_number' => $schedule->flight_number,
            'airframe_type_id' => $airframe->id,
            'departure' => 'KDTW',
            'arrival' => 'KDCA',
            'flight_date' => '2026-12-20',
            'flight_time_minutes' => 95,
            'distance_nm' => 360,
            'passengers' => 42,
        ];

        // Another pilot cannot file against someone else's booking.
        $this->actingAsPilot($otherPilot)->post(route('pireps.store'), $basePayload)
            ->assertSessionHasErrors('booking_id');
        $this->assertSame(0, Pirep::query()->count());

        $this->actingAsPilot($pilot)
            ->post(route('pireps.store'), $basePayload)
            ->assertRedirect(route('pireps.create', ['booking' => $booking->reference]))
            ->assertSessionHas('pirep_submitted');

        $pirep = Pirep::query()->firstOrFail();
        $this->assertSame($booking->id, (int) $pirep->booking_id);
        $this->assertSame('passenger', $pirep->flight_type);
        $this->assertSame(42, (int) $pirep->passengers);
        $this->assertSame($pirep->id, (int) $booking->fresh()->pirep_id);
        $this->assertTrue($booking->fresh()->isFlown());

        // The booking page now shows the filed PIREP instead of a bid action.
        $this->actingAsPilot($pilot)
            ->get(route('book.show', $booking->reference))
            ->assertOk()
            ->assertSee('Flight report filed.')
            ->assertSee($pirep->reference)
            ->assertSee('Pending');

        // A booking can only have one PIREP.
        $this->actingAsPilot($pilot)->post(route('pireps.store'), $basePayload)
            ->assertSessionHasErrors('booking_id');
        $this->assertSame(1, Pirep::query()->count());

        // The pilot's booking list marks it as no longer an open bid.
        $this->actingAsPilot($pilot)
            ->get(route('pilot.bookings.index'))
            ->assertOk()
            ->assertSee($booking->reference)
            ->assertSee($pirep->reference)
            ->assertDontSee('Bid</span>', false);

        // Booking belongs to a real pilot account.
        $this->actingAsPilot($otherPilot)
            ->get(route('pilot.bookings.index'))
            ->assertOk()
            ->assertDontSee($booking->reference);
    }

    public function test_cargo_airframes_use_their_own_weight_unit_for_bookings_and_manual_pireps(): void
    {
        $from = $this->airport('KLAX', 'Los Angeles International Airport', 'Los Angeles');
        $to = $this->airport('KPHX', 'Phoenix Sky Harbor International Airport', 'Phoenix');
        $cargoPlane = $this->cargoAirframe('B77F', 9000, 'kg');
        $pilot = $this->pilot('Casey Kim', 'casey@example.test');

        $schedule = Schedule::query()->create([
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'distance_nm' => 320,
            'flight_type' => 'cargo',
        ]);

        $this->actingAsPilot($pilot)->post(route('book.store'), [
            'airframe_type_id' => $cargoPlane->id,
            'departure' => 'KLAX',
            'arrival' => 'KPHX',
        ])->assertRedirect();

        $booking = Booking::query()->firstOrFail();
        $this->assertSame('cargo', $booking->flight_type);

        $this->actingAsPilot($pilot)
            ->get(route('book.index', [
                'airframe_type_id' => $cargoPlane->id,
                'departure' => 'KLAX',
                'arrival' => 'KPHX',
            ]))
            ->assertOk()
            ->assertSee('B77F')
            ->assertDontSee('Weight unit')
            ->assertDontSee('9,000 nm')
            ->assertDontSee('6,700 lb')
            ->assertDontSee('total capacity')
            ->assertDontSee('88,185 lb cargo');

        $this->actingAsPilot($pilot)
            ->get(route('book.show', $booking->reference))
            ->assertOk()
            ->assertSee('Cargo')
            ->assertDontSee('total cargo capacity')
            ->assertDontSee('per kg');

        $this->actingAsPilot($pilot)
            ->get(route('pireps.create', ['booking' => $booking->reference]))
            ->assertOk()
            ->assertSee('Cargo')
            ->assertSee('kg');

        $payload = [
            'booking_id' => $booking->id,
            'flight_number' => $schedule->flight_number,
            'airframe_type_id' => $cargoPlane->id,
            'departure' => 'KLAX',
            'arrival' => 'KPHX',
            'flight_date' => '2026-12-20',
            'flight_time_minutes' => 60,
            'distance_nm' => 320,
            'cargo_weight' => 30000,
        ];

        $this->actingAsPilot($pilot)->post(route('pireps.store'), array_merge($payload, ['cargo_weight' => Weight::maxInput('kg') + 1]))
            ->assertSessionHasErrors('cargo_weight');

        $this->actingAsPilot($pilot)->post(route('pireps.store'), $payload)
            ->assertRedirect(route('pireps.create', ['booking' => $booking->reference]))
            ->assertSessionHas('pirep_submitted');

        $pirep = Pirep::query()->firstOrFail();
        $this->assertSame('cargo', $pirep->flight_type);
        $this->assertSame('kg', $pirep->cargoDisplayUnit());
        $this->assertSame(Weight::toLbs(30000, 'kg'), (int) $pirep->cargo_lbs);
        $this->assertSame('30,000 kg cargo', $pirep->payload_label);

        // Cargo display follows the airframe's current weight unit; no unit snapshot is kept.
        $cargoPlane->update(['weight_unit' => 'lbs']);
        $this->assertSame('lbs', $pirep->fresh()->cargoDisplayUnit());
    }
}
