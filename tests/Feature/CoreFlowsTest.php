<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Pilot;
use App\Models\Pirep;
use App\Models\Schedule;
use App\Support\Weight;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoreFlowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_pireps_build_unique_schedules_and_keep_fare_snapshots(): void
    {
        $dtw = $this->airport('KDTW', 'Detroit Metropolitan Wayne County Airport', 'Detroit');
        $dca = $this->airport('KDCA', 'Ronald Reagan Washington National Airport', 'Arlington');
        $ord = $this->airport('KORD', "O'Hare International Airport", 'Chicago');
        $airframe = $this->airframe('B738', 160, 3000);
        $economy = $airframe->classes()->where('code', 'Y')->firstOrFail();
        $admin = $this->admin();
        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');

        // Pilot identity comes from the signed-in account, not from form fields.
        $payload = [
            'pilot_name' => 'Someone Else',
            'pilot_email' => 'someone-else@example.test',
            'flight_number' => 'RBV101',
            'airframe_type_id' => $airframe->id,
            'airframe_class_id' => $economy->id,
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

        // 2. Approve it: schedule created once; airframe class fare snapshot saved.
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
        $this->assertSame('49.00', $schedule->base_fare);
        $this->assertSame('passenger', $schedule->flight_type);

        $first->refresh();
        $this->assertSame($economy->id, (int) $first->airframe_class_id);
        $this->assertNull($first->schedule_fare_id);
        $this->assertSame('Y', $first->fare_code);
        $this->assertSame('Economy', $first->fare_name);
        $this->assertSame('49.00', (string) $first->fare_price);
        $this->assertSame('seat', $first->fare_unit);
        $this->assertSame(160, (int) $first->class_capacity);
        $this->assertSame(0, \App\Models\ScheduleFare::query()->count());

        // 3. A second approved PIREP for the same pair keeps one schedule and saves its own snapshot.
        $this->actingAsPilot($pilot)
            ->post(route('pireps.store'), array_merge($payload, ['passengers' => 50]))
            ->assertSessionHas('pirep_submitted');
        $second = Pirep::query()->where('id', '!=', $first->id)->firstOrFail();
        $this->assertSame($pilot->id, (int) $second->pilot_id);
        $this->actingAs($admin)->post(route('admin.pireps.approve', $second))->assertSessionHas('success');

        $this->assertSame(1, Schedule::query()->count());
        $second->refresh();
        $this->assertSame(Pirep::STATUS_APPROVED, $second->status);
        $this->assertSame('49.00', (string) $second->fare_price);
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

    public function test_booking_requires_a_pilot_account_and_checks_schedule_range_and_fares(): void
    {
        $dtw = $this->airport('KDTW', 'Detroit Metropolitan Wayne County Airport', 'Detroit');
        $dca = $this->airport('KDCA', 'Ronald Reagan Washington National Airport', 'Arlington');
        $ord = $this->airport('KORD', "O'Hare International Airport", 'Chicago');
        $longRange = $this->airframe('B738', 160, 3000, null, ['Y' => '59.00', 'J' => '120.00']);
        $shortRange = $this->airframe('E75L', 76, 100, null, ['Y' => '49.00']);
        $otherPlane = $this->airframe('A320', 150, 3500, null, ['Y' => '39.00']);
        $cargoPlane = $this->cargoAirframe('B77F', 0, 9000, 180000, '2.50');

        $schedule = Schedule::query()->create([
            'departure_airport_id' => $dtw->id,
            'arrival_airport_id' => $dca->id,
            'distance_nm' => 360,
            'base_fare' => '59.00',
        ]);

        $otherSchedule = Schedule::query()->create([
            'departure_airport_id' => $dtw->id,
            'arrival_airport_id' => $ord->id,
            'distance_nm' => 200,
            'base_fare' => '49.00',
        ]);

        $economy = $longRange->classes()->where('code', 'Y')->firstOrFail();
        $business = $longRange->classes()->where('code', 'J')->firstOrFail();
        $foreignClass = $otherPlane->classes()->where('code', 'Y')->firstOrFail();
        $cargoClass = $cargoPlane->classes()->where('code', 'C')->firstOrFail();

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

        // Valid booking without a class uses the airframe's default Economy class.
        $response = $this->actingAsPilot($pilot)->post(route('book.store'), [
            'airframe_type_id' => $longRange->id,
            'departure' => 'kdtw',
            'arrival' => 'kdca',
        ]);
        $booking = Booking::query()->firstOrFail();
        $response->assertRedirect(route('book.show', $booking->reference))->assertSessionHas('success');
        $this->assertSame($pilot->id, (int) $booking->pilot_id);
        $this->assertNull($booking->schedule_fare_id);
        $this->assertSame($economy->id, (int) $booking->airframe_class_id);
        $this->assertSame('Y', $booking->fare_code);
        $this->assertSame('Economy', $booking->fare_name);
        $this->assertSame('59.00', (string) $booking->fare_price);
        $this->assertSame('passenger', $booking->fare_type);
        $this->assertSame('seat', $booking->fare_unit);
        $this->assertSame(160, (int) $booking->class_capacity);
        $this->assertFalse($booking->isFlown());

        $page = $this->actingAsPilot($pilot)->get(route('book.show', $booking->reference));
        $page->assertOk();
        $page->assertSee($booking->reference);
        $page->assertSee('Economy');
        $page->assertSee('$59.00');
        // No SimBrief key is configured yet.
        $page->assertViewHas('simbrief', null);
        $page->assertDontSee('Generate SimBrief flight plan');
        $page->assertDontSee('SimBrief flight plan');

        // Booking confirmation is private to the pilot who booked it.
        $this->actingAsPilot($otherPilot)->get(route('book.show', $booking->reference))->assertNotFound();

        // Booking a selected class stores a class snapshot.
        $this->actingAsPilot($pilot)->post(route('book.store'), [
            'airframe_type_id' => $longRange->id,
            'departure' => 'KDTW',
            'arrival' => 'KDCA',
            'airframe_class_id' => $business->id,
        ])->assertRedirect();
        $businessBooking = Booking::query()->latest('id')->firstOrFail();
        $this->assertSame($business->id, (int) $businessBooking->airframe_class_id);
        $this->assertSame('J', $businessBooking->fare_code);
        $this->assertSame('Business', $businessBooking->fare_name);
        $this->assertSame('120.00', (string) $businessBooking->fare_price);
        $this->assertSame(160, (int) $businessBooking->class_capacity);
        $this->assertSame($pilot->id, (int) $businessBooking->pilot_id);

        // The search results show the classes set on this airframe type.
        $this->actingAsPilot($pilot)
            ->get(route('book.index', ['airframe_type_id' => $longRange->id, 'departure' => 'KDTW', 'arrival' => 'KDCA']))
            ->assertOk()
            ->assertSee('Economy')
            ->assertSee('Business')
            ->assertDontSee('C &middot; Cargo', false);

        // A class from another airframe is rejected; a cargo aircraft cannot book a passenger route.
        $before = Booking::query()->count();
        $this->actingAsPilot($pilot)->post(route('book.store'), [
            'airframe_type_id' => $longRange->id,
            'departure' => 'KDTW',
            'arrival' => 'KDCA',
            'airframe_class_id' => $foreignClass->id,
        ])->assertSessionHasErrors('airframe_class_id');
        $this->actingAsPilot($pilot)->post(route('book.store'), [
            'airframe_type_id' => $cargoPlane->id,
            'departure' => 'KDTW',
            'arrival' => 'KDCA',
            'airframe_class_id' => $cargoClass->id,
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

    public function test_cargo_flights_require_cargo_capacity_and_use_cargo_rates(): void
    {
        $from = $this->airport('KLAX', 'Los Angeles International Airport', 'Los Angeles');
        $to = $this->airport('KPHX', 'Phoenix Sky Harbor International Airport', 'Phoenix');
        $passengerPlane = $this->airframe('B738', 160, 3000);
        $cargoPlane = $this->cargoAirframe('B77F', 0, 9000, 180000, '2.50');
        $cargoClass = $cargoPlane->classes()->where('code', 'C')->firstOrFail();
        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');

        $schedule = Schedule::query()->create([
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'distance_nm' => 320,
            'base_fare' => '500.00',
            'flight_type' => 'cargo',
        ]);

        // A passenger airframe cannot book a cargo schedule.
        $this->actingAsPilot($pilot)->post(route('book.store'), [
            'airframe_type_id' => $passengerPlane->id,
            'departure' => 'KLAX',
            'arrival' => 'KPHX',
        ])->assertSessionHasErrors('booking');
        $this->assertSame(0, Booking::query()->count());

        // Cargo aircraft books its C class at the per-pound rate.
        $this->actingAsPilot($pilot)->post(route('book.store'), [
            'airframe_type_id' => $cargoPlane->id,
            'departure' => 'KLAX',
            'arrival' => 'KPHX',
            'airframe_class_id' => $cargoClass->id,
        ])->assertRedirect();

        $booking = Booking::query()->firstOrFail();
        $this->assertSame($pilot->id, (int) $booking->pilot_id);
        $this->assertSame('cargo', $booking->fare_type);
        $this->assertSame($cargoClass->id, (int) $booking->airframe_class_id);
        $this->assertSame('C', $booking->fare_code);
        $this->assertSame('Cargo', $booking->fare_name);
        $this->assertSame('2.50', (string) $booking->fare_price);
        $this->assertSame('lbs', $booking->fare_unit);
        $this->assertSame(180000, (int) $booking->class_capacity);
        $this->assertTrue($booking->isCargo());

        $this->actingAsPilot($pilot)
            ->get(route('book.show', $booking->reference))
            ->assertOk()
            ->assertSee('C · Cargo')
            ->assertSee('Cargo rate')
            ->assertSee('per lb')
            ->assertSee('$2.50')
            ->assertSee('180,000 lb total cargo capacity')
            ->assertSee('Cargo');
    }

    public function test_manual_pireps_use_account_identity_and_selected_fare_classes(): void
    {
        $dtw = $this->airport('KDTW', 'Detroit Metropolitan Wayne County Airport', 'Detroit');
        $dca = $this->airport('KDCA', 'Ronald Reagan Washington National Airport', 'Arlington');
        $airframe = $this->airframe('B738', 160, 3000, null, ['Y' => '59.00', 'J' => '200.00']);
        $business = $airframe->classes()->where('code', 'J')->firstOrFail();
        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');
        $admin = $this->admin();

        $schedule = Schedule::query()->create([
            'departure_airport_id' => $dtw->id,
            'arrival_airport_id' => $dca->id,
            'distance_nm' => 360,
            'base_fare' => '59.00',
        ]);

        $this->actingAsPilot($pilot)->post(route('pireps.store'), [
            'flight_number' => 'RBV101',
            'airframe_type_id' => $airframe->id,
            'airframe_class_id' => $business->id,
            'departure' => 'KDTW',
            'arrival' => 'KDCA',
            'flight_date' => '2026-12-20',
            'flight_time_minutes' => 95,
            'distance_nm' => 360,
            'passengers' => 10,
            'remarks' => 'Business cabin full.',
        ])->assertRedirect(route('pireps.create'))->assertSessionHas('pirep_submitted');

        $pirep = Pirep::query()->firstOrFail();
        $this->assertSame($pilot->id, (int) $pirep->pilot_id);
        $this->assertSame('Jamie Cole', $pirep->pilot_name);
        $this->assertSame('jamie@example.test', $pirep->pilot_email);
        $this->assertSame($schedule->id, (int) $pirep->schedule_id);
        $this->assertNull($pirep->schedule_fare_id);
        $this->assertSame($business->id, (int) $pirep->airframe_class_id);
        $this->assertSame('J', $pirep->fare_code);
        $this->assertSame('Business', $pirep->fare_name);
        $this->assertSame('200.00', (string) $pirep->fare_price);
        $this->assertSame('seat', $pirep->fare_unit);
        $this->assertSame(160, (int) $pirep->class_capacity);
        $this->assertSame('passenger', $pirep->flight_type);
        $this->assertSame(10, (int) $pirep->passengers);
        $this->assertNull($pirep->cargo_lbs);
        $this->assertSame(Pirep::STATUS_PENDING, $pirep->status);

        // The admin preview and approval use the selected Business fare.
        $this->actingAs($admin)
            ->get(route('admin.pireps.show', $pirep))
            ->assertOk()
            ->assertSee('Business')
            ->assertSee('$200.00 per seat')
            ->assertSee('Passengers carried:')
            ->assertDontSee('$2,000.00')
            ->assertDontSee('Fare revenue');

        $this->actingAs($admin)
            ->post(route('admin.pireps.approve', $pirep))
            ->assertRedirect(route('admin.pireps.show', $pirep))
            ->assertSessionHas('success');

        $pirep->refresh();
        $this->assertSame(Pirep::STATUS_APPROVED, $pirep->status);
        $this->assertSame('200.00', (string) $pirep->fare_price);
        $this->assertSame(160, (int) $pirep->class_capacity);

        // Manual PIREP validation stays tied to the selected class and payload.
        $this->actingAsPilot($pilot)->post(route('pireps.store'), [
            'flight_number' => 'RBV102',
            'airframe_type_id' => $airframe->id,
            'airframe_class_id' => $business->id,
            'departure' => 'KDTW',
            'arrival' => 'KDCA',
            'flight_date' => '2026-12-20',
            'flight_time_minutes' => 95,
            'distance_nm' => 360,
        ])->assertSessionHasErrors('passengers');

        $this->actingAsPilot($pilot)->post(route('pireps.store'), [
            'flight_number' => 'RBV103',
            'airframe_type_id' => $airframe->id,
            'airframe_class_id' => $business->id,
            'departure' => 'KDTW',
            'arrival' => 'KDCA',
            'flight_date' => '2026-12-20',
            'flight_time_minutes' => 95,
            'distance_nm' => 360,
            'passengers' => 200,
        ])->assertSessionHasErrors('passengers');

        // A class must belong to the selected airframe.
        $this->actingAsPilot($pilot)->post(route('pireps.store'), [
            'flight_number' => 'RBV104',
            'airframe_type_id' => $airframe->id,
            'departure' => 'KDTW',
            'arrival' => 'KDCA',
            'flight_date' => '2026-12-20',
            'flight_time_minutes' => 95,
            'distance_nm' => 360,
            'passengers' => 10,
        ])->assertSessionHasErrors('airframe_class_id');
    }

    public function test_cargo_manual_pireps_validate_payload_and_keep_cargo_snapshot(): void
    {
        $lax = $this->airport('KLAX', 'Los Angeles International Airport', 'Los Angeles');
        $hnl = $this->airport('PHNL', 'Daniel K. Inouye International Airport', 'Honolulu');
        $cargoPlane = $this->cargoAirframe('B77F', 0, 9000, 40000, '2.50');
        $cargoClass = $cargoPlane->classes()->where('code', 'C')->firstOrFail();
        $passengerPlane = $this->airframe('B738', 160, 3000);
        $pilot = $this->pilot('Riley Chen', 'riley@example.test');
        $admin = $this->admin();

        $schedule = Schedule::query()->create([
            'departure_airport_id' => $lax->id,
            'arrival_airport_id' => $hnl->id,
            'distance_nm' => 2230,
            'base_fare' => '500.00',
            'flight_type' => 'cargo',
        ]);

        $payload = [
            'flight_number' => 'RBV777',
            'airframe_type_id' => $cargoPlane->id,
            'airframe_class_id' => $cargoClass->id,
            'departure' => 'KLAX',
            'arrival' => 'PHNL',
            'flight_date' => '2026-12-20',
            'flight_time_minutes' => 330,
            'distance_nm' => 2230,
            'cargo_weight' => 10000,
            'remarks' => 'Priority pallets loaded.',
        ];

        // Payload validation for cargo: missing, zero and over-capacity weights fail.
        $this->actingAsPilot($pilot)->post(route('pireps.store'), array_merge($payload, ['cargo_weight' => null]))
            ->assertSessionHasErrors('cargo_weight');
        $this->actingAsPilot($pilot)->post(route('pireps.store'), array_merge($payload, ['cargo_weight' => 0]))
            ->assertSessionHasErrors('cargo_weight');
        $this->actingAsPilot($pilot)->post(route('pireps.store'), array_merge($payload, ['cargo_weight' => 40001]))
            ->assertSessionHasErrors('cargo_weight');
        $this->actingAsPilot($pilot)->post(route('pireps.store'), array_merge($payload, [
            'airframe_type_id' => $passengerPlane->id,
        ]))->assertSessionHasErrors('airframe_type_id');
        $this->assertSame(0, Pirep::query()->count());

        $this->actingAsPilot($pilot)->post(route('pireps.store'), $payload)
            ->assertRedirect(route('pireps.create'))
            ->assertSessionHas('pirep_submitted');

        $pirep = Pirep::query()->firstOrFail();
        $this->assertSame('cargo', $pirep->flight_type);
        $this->assertSame(10000, (int) $pirep->cargo_lbs);
        $this->assertSame(0, (int) $pirep->passengers);
        $this->assertNull($pirep->schedule_fare_id);
        $this->assertSame($cargoClass->id, (int) $pirep->airframe_class_id);
        $this->assertSame('C', $pirep->fare_code);
        $this->assertSame('Cargo', $pirep->fare_name);
        $this->assertSame('2.50', (string) $pirep->fare_price);
        $this->assertSame('lbs', $pirep->fare_unit);
        $this->assertSame(40000, (int) $pirep->class_capacity);
        $this->assertSame('10,000 lb cargo', $pirep->payload_label);
        $this->assertSame($pilot->id, (int) $pirep->pilot_id);

        // Preview and approval keep the fare snapshot without a money total.
        $this->actingAs($admin)
            ->get(route('admin.pireps.show', $pirep))
            ->assertOk()
            ->assertSee('C · Cargo')
            ->assertSee('10,000 lb')
            ->assertSee('$2.50 per lb')
            ->assertDontSee('$25,000.00')
            ->assertDontSee('Cargo revenue');

        $this->actingAs($admin)
            ->post(route('admin.pireps.approve', $pirep))
            ->assertRedirect(route('admin.pireps.show', $pirep))
            ->assertSessionHas('success');

        $pirep->refresh();
        $this->assertSame(Pirep::STATUS_APPROVED, $pirep->status);
        $this->assertSame('cargo', $pirep->flight_type);
        $this->assertSame('2.50', (string) $pirep->fare_price);
        $this->assertSame(40000, (int) $pirep->class_capacity);
    }

    public function test_manual_pirep_can_be_filed_from_a_booking_and_marks_it_flown(): void
    {
        $dtw = $this->airport('KDTW');
        $dca = $this->airport('KDCA');
        $airframe = $this->airframe('B738', 160, 3000, null, ['Y' => '59.00', 'J' => '149.00']);
        $business = $airframe->classes()->where('code', 'J')->firstOrFail();
        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');
        $otherPilot = $this->pilot('Riley Chen', 'riley@example.test');

        $schedule = Schedule::query()->create([
            'departure_airport_id' => $dtw->id,
            'arrival_airport_id' => $dca->id,
            'distance_nm' => 360,
            'base_fare' => '59.00',
        ]);

        $booking = Booking::query()->create([
            'pilot_id' => $pilot->id,
            'flight_number' => $schedule->flight_number,
            'schedule_id' => $schedule->id,
            'airframe_type_id' => $airframe->id,
            'airframe_name' => $airframe->full_name,
            'airframe_class_id' => $business->id,
            'fare_code' => $business->code,
            'fare_name' => $business->name,
            'fare_price' => $business->price,
            'fare_type' => 'passenger',
            'fare_unit' => 'seat',
            'class_capacity' => 160,
        ]);

        // The PIREP form prefills the booking's flight, fare class and payload type.
        $this->actingAsPilot($pilot)
            ->get(route('pireps.create', ['booking' => $booking->reference]))
            ->assertOk()
            ->assertSee($booking->flight_number)
            ->assertSee('Business')
            ->assertSee('KDTW')
            ->assertSee('KDCA');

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
        $this->assertNull($pirep->schedule_fare_id);
        $this->assertSame($business->id, (int) $pirep->airframe_class_id);
        $this->assertSame('J', $pirep->fare_code);
        $this->assertSame('Business', $pirep->fare_name);
        $this->assertSame('149.00', (string) $pirep->fare_price);
        $this->assertSame('seat', $pirep->fare_unit);
        $this->assertSame(160, (int) $pirep->class_capacity);
        $this->assertSame($booking->id, (int) $booking->fresh()->pirep_id);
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
        $storedLbs = Weight::toLbs(40000, 'kg');
        $cargoPlane = $this->cargoAirframe('B77F', 0, 9000, $storedLbs, '2.50', [], 'kg');
        $cargoClass = $cargoPlane->classes()->where('code', 'C')->firstOrFail();
        $pilot = $this->pilot('Casey Kim', 'casey@example.test');

        $schedule = Schedule::query()->create([
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'distance_nm' => 320,
            'base_fare' => '500.00',
            'flight_type' => 'cargo',
        ]);

        $this->actingAsPilot($pilot)->post(route('book.store'), [
            'airframe_type_id' => $cargoPlane->id,
            'departure' => 'KLAX',
            'arrival' => 'KPHX',
            'airframe_class_id' => $cargoClass->id,
        ])->assertRedirect();

        $booking = Booking::query()->firstOrFail();
        $this->assertSame('kg', $booking->fare_unit);
        $this->assertSame($storedLbs, (int) $booking->class_capacity);

        $this->actingAsPilot($pilot)
            ->get(route('book.index', [
                'airframe_type_id' => $cargoPlane->id,
                'departure' => 'KLAX',
                'arrival' => 'KPHX',
            ]))
            ->assertOk()
            ->assertSee('40,000 kg cargo')
            ->assertDontSee('88,185 lb cargo');

        $this->actingAsPilot($pilot)
            ->get(route('book.show', $booking->reference))
            ->assertOk()
            ->assertSee('per kg')
            ->assertSee('40,000 kg total cargo capacity');

        $this->actingAsPilot($pilot)
            ->get(route('pireps.create', ['booking' => $booking->reference]))
            ->assertOk()
            ->assertSee('40,000 kg')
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

        $this->actingAsPilot($pilot)->post(route('pireps.store'), array_merge($payload, ['cargo_weight' => 40001]))
            ->assertSessionHasErrors('cargo_weight');

        $this->actingAsPilot($pilot)->post(route('pireps.store'), $payload)
            ->assertRedirect(route('pireps.create', ['booking' => $booking->reference]))
            ->assertSessionHas('pirep_submitted');

        $pirep = Pirep::query()->firstOrFail();
        $this->assertSame('cargo', $pirep->flight_type);
        $this->assertSame('kg', $pirep->fare_unit);
        $this->assertSame($storedLbs, (int) $pirep->class_capacity);
        $this->assertSame(Weight::toLbs(30000, 'kg'), (int) $pirep->cargo_lbs);
        $this->assertSame('30,000 kg cargo', $pirep->payload_label);

        // Kilo inputs must never convert to more pounds than the stored limit.
        $this->assertSame(453, Weight::maxInputForLbs(1000, 'kg'));
        $this->assertLessThanOrEqual(1000, Weight::toLbs(453, 'kg'));
        $this->assertGreaterThan(1000, Weight::toLbs(454, 'kg'));
    }
}
