<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\FinanceEntry;
use App\Models\Pilot;
use App\Models\Pirep;
use App\Models\Schedule;
use App\Models\ScheduleFare;
use App\Services\Finance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoreFlowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_pireps_build_unique_schedules_and_company_revenue(): void
    {
        $dtw = $this->airport('KDTW', 'Detroit Metropolitan Wayne County Airport', 'Detroit');
        $dca = $this->airport('KDCA', 'Ronald Reagan Washington National Airport', 'Arlington');
        $ord = $this->airport('KORD', "O'Hare International Airport", 'Chicago');
        $airframe = $this->airframe('B738', 160, 3000);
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
        $this->assertSame(0, FinanceEntry::query()->count());

        $first = Pirep::query()->firstOrFail();
        $this->assertNotNull($first->submitted_at);

        // 2. Approve it: schedule created once with a default Economy fare; fare revenue recorded.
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

        $economy = $schedule->defaultFareForType('passenger');
        $this->assertNotNull($economy);
        $this->assertSame('Economy', $economy->name);
        $this->assertSame('49.00', (string) $economy->price);
        $this->assertSame($economy->id, (int) $first->fresh()->schedule_fare_id);
        $this->assertSame('Economy', $first->fresh()->fare_name);

        $this->assertDatabaseHas('finance_entries', [
            'type' => FinanceEntry::TYPE_INCOME,
            'category' => 'Fare revenue',
            'source' => FinanceEntry::SOURCE_PIREP,
            'pirep_id' => $first->id,
            'amount' => '4900.00',
        ]);

        // 3. A second approved PIREP for the same pair adds revenue, not another schedule.
        $this->actingAsPilot($pilot)
            ->post(route('pireps.store'), array_merge($payload, ['passengers' => 50]))
            ->assertSessionHas('pirep_submitted');
        $second = Pirep::query()->where('id', '!=', $first->id)->firstOrFail();
        $this->assertSame($pilot->id, (int) $second->pilot_id);
        $this->actingAs($admin)->post(route('admin.pireps.approve', $second))->assertSessionHas('success');

        $this->assertSame(1, Schedule::query()->count());
        $this->assertSame(2, FinanceEntry::query()->count());
        $this->assertDatabaseHas('finance_entries', ['pirep_id' => $second->id, 'amount' => '2450.00']);

        $totals = app(Finance::class)->totals();
        $this->assertSame('7350.00', $totals['income']);
        $this->assertSame('0.00', $totals['expenses']);
        $this->assertSame('7350.00', $totals['balance']);

        // 4. A rejected PIREP never creates a schedule or revenue.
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
        $this->assertSame(2, FinanceEntry::query()->count());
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
        $longRange = $this->airframe('B738', 160, 3000);
        $shortRange = $this->airframe('E75L', 76, 100);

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

        $economy = $schedule->defaultFareForType('passenger');
        $this->assertNotNull($economy);

        $business = ScheduleFare::query()->create([
            'schedule_id' => $schedule->id,
            'code' => 'BUSN',
            'name' => 'Business',
            'type' => 'passenger',
            'price' => '120.00',
            'sort_order' => 1,
        ]);

        $cargoFare = ScheduleFare::query()->create([
            'schedule_id' => $schedule->id,
            'code' => 'CRGO',
            'name' => 'Cargo',
            'type' => 'cargo',
            'price' => '125.00',
            'sort_order' => 0,
        ]);

        $foreignFare = $otherSchedule->defaultFareForType('passenger');
        $this->assertNotNull($foreignFare);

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

        // Valid booking without a fare class uses the default Economy fare.
        $response = $this->actingAsPilot($pilot)->post(route('book.store'), [
            'airframe_type_id' => $longRange->id,
            'departure' => 'kdtw',
            'arrival' => 'kdca',
        ]);
        $booking = Booking::query()->firstOrFail();
        $response->assertRedirect(route('book.show', $booking->reference))->assertSessionHas('success');
        $this->assertSame($pilot->id, (int) $booking->pilot_id);
        $this->assertSame('59.00', (string) $booking->schedule->base_fare);
        $this->assertSame($economy->id, (int) $booking->schedule_fare_id);
        $this->assertSame('Economy', $booking->fare_name);
        $this->assertSame('59.00', (string) $booking->fare_price);
        $this->assertSame('passenger', $booking->fare_type);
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

        // Booking a selected fare class stores a fare snapshot.
        $this->actingAsPilot($pilot)->post(route('book.store'), [
            'airframe_type_id' => $longRange->id,
            'departure' => 'KDTW',
            'arrival' => 'KDCA',
            'schedule_fare_id' => $business->id,
        ])->assertRedirect();
        $businessBooking = Booking::query()->latest('id')->firstOrFail();
        $this->assertSame($business->id, (int) $businessBooking->schedule_fare_id);
        $this->assertSame('Business', $businessBooking->fare_name);
        $this->assertSame('120.00', (string) $businessBooking->fare_price);
        $this->assertSame($pilot->id, (int) $businessBooking->pilot_id);

        // The search results show the available passenger fare classes.
        $this->actingAsPilot($pilot)
            ->get(route('book.index', ['airframe_type_id' => $longRange->id, 'departure' => 'KDTW', 'arrival' => 'KDCA']))
            ->assertOk()
            ->assertSee('Economy')
            ->assertSee('Business')
            ->assertDontSee('CRGO');

        // A fare class from another schedule or the wrong type is rejected.
        $before = Booking::query()->count();
        $this->actingAsPilot($pilot)->post(route('book.store'), [
            'airframe_type_id' => $longRange->id,
            'departure' => 'KDTW',
            'arrival' => 'KDCA',
            'schedule_fare_id' => $foreignFare->id,
        ])->assertSessionHasErrors('schedule_fare_id');
        $this->actingAsPilot($pilot)->post(route('book.store'), [
            'airframe_type_id' => $longRange->id,
            'departure' => 'KDTW',
            'arrival' => 'KDCA',
            'schedule_fare_id' => $cargoFare->id,
        ])->assertSessionHasErrors('schedule_fare_id');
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
        $cargoPlane = $this->cargoAirframe('B77F', 2, 9000, 180000);
        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');

        $schedule = Schedule::query()->create([
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'distance_nm' => 320,
            'base_fare' => '500.00',
            'flight_type' => 'cargo',
        ]);

        $defaultCargo = $schedule->defaultFareForType('cargo');
        $this->assertNotNull($defaultCargo);
        $this->assertSame('Cargo', $defaultCargo->name);
        $this->assertSame(Schedule::defaultCargoRateFor(320), (string) $defaultCargo->price);
        $this->assertSame('per 100 lb', $defaultCargo->unitLabel());

        $priority = ScheduleFare::query()->create([
            'schedule_id' => $schedule->id,
            'code' => 'PRIO',
            'name' => 'Priority Cargo',
            'type' => 'cargo',
            'price' => '125.00',
            'sort_order' => 1,
        ]);

        // A passenger-only airframe cannot book a cargo schedule.
        $this->actingAsPilot($pilot)->post(route('book.store'), [
            'airframe_type_id' => $passengerPlane->id,
            'departure' => 'KLAX',
            'arrival' => 'KPHX',
        ])->assertSessionHasErrors('booking');
        $this->assertSame(0, Booking::query()->count());

        // Cargo aircraft with a selected rate class.
        $this->actingAsPilot($pilot)->post(route('book.store'), [
            'airframe_type_id' => $cargoPlane->id,
            'departure' => 'KLAX',
            'arrival' => 'KPHX',
            'schedule_fare_id' => $priority->id,
        ])->assertRedirect();

        $booking = Booking::query()->firstOrFail();
        $this->assertSame($pilot->id, (int) $booking->pilot_id);
        $this->assertSame('cargo', $booking->fare_type);
        $this->assertSame('Priority Cargo', $booking->fare_name);
        $this->assertSame('125.00', (string) $booking->fare_price);
        $this->assertTrue($booking->isCargo());

        $this->actingAsPilot($pilot)
            ->get(route('book.show', $booking->reference))
            ->assertOk()
            ->assertSee('Priority Cargo')
            ->assertSee('Cargo rate')
            ->assertSee('per 100 lb')
            ->assertSee('180,000 lb capacity')
            ->assertSee('Cargo');
    }

    public function test_manual_pireps_use_account_identity_and_selected_fare_classes(): void
    {
        $dtw = $this->airport('KDTW', 'Detroit Metropolitan Wayne County Airport', 'Detroit');
        $dca = $this->airport('KDCA', 'Ronald Reagan Washington National Airport', 'Arlington');
        $airframe = $this->airframe('B738', 160, 3000);
        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');
        $admin = $this->admin();

        $schedule = Schedule::query()->create([
            'departure_airport_id' => $dtw->id,
            'arrival_airport_id' => $dca->id,
            'distance_nm' => 360,
            'base_fare' => '59.00',
        ]);

        $business = ScheduleFare::query()->create([
            'schedule_id' => $schedule->id,
            'code' => 'BUSN',
            'name' => 'Business',
            'type' => 'passenger',
            'price' => '200.00',
            'sort_order' => 1,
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
            'schedule_fare_id' => $business->id,
            'remarks' => 'Business cabin full.',
        ])->assertRedirect(route('pireps.create'))->assertSessionHas('pirep_submitted');

        $pirep = Pirep::query()->firstOrFail();
        $this->assertSame($pilot->id, (int) $pirep->pilot_id);
        $this->assertSame('Jamie Cole', $pirep->pilot_name);
        $this->assertSame('jamie@example.test', $pirep->pilot_email);
        $this->assertSame($schedule->id, (int) $pirep->schedule_id);
        $this->assertSame($business->id, (int) $pirep->schedule_fare_id);
        $this->assertSame('Business', $pirep->fare_name);
        $this->assertSame('200.00', (string) $pirep->fare_price);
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
            ->assertSee('$2,000.00')
            ->assertSee('Fare revenue');

        $this->actingAs($admin)
            ->post(route('admin.pireps.approve', $pirep))
            ->assertRedirect(route('admin.pireps.show', $pirep))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('finance_entries', [
            'pirep_id' => $pirep->id,
            'category' => 'Fare revenue',
            'amount' => '2000.00',
            'source' => FinanceEntry::SOURCE_PIREP,
        ]);

        // Manual PIREP validation stays tied to the selected airframe and payload.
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
        ])->assertSessionHasErrors('passengers');
    }

    public function test_cargo_manual_pireps_validate_payload_and_record_cargo_revenue(): void
    {
        $lax = $this->airport('KLAX', 'Los Angeles International Airport', 'Los Angeles');
        $hnl = $this->airport('PHNL', 'Daniel K. Inouye International Airport', 'Honolulu');
        $cargoPlane = $this->cargoAirframe('B77F', 2, 9000, 40000);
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

        $rate = ScheduleFare::query()->create([
            'schedule_id' => $schedule->id,
            'code' => 'CRGO',
            'name' => 'Cargo Priority',
            'type' => 'cargo',
            'price' => '125.00',
            'sort_order' => 1,
        ]);

        $payload = [
            'flight_number' => 'RBV777',
            'airframe_type_id' => $cargoPlane->id,
            'departure' => 'KLAX',
            'arrival' => 'PHNL',
            'flight_date' => '2026-12-20',
            'flight_time_minutes' => 330,
            'distance_nm' => 2230,
            'cargo_lbs' => 10000,
            'schedule_fare_id' => $rate->id,
            'remarks' => 'Priority pallets loaded.',
        ];

        // Payload validation for cargo: missing, zero and over-capacity weights fail.
        $this->actingAsPilot($pilot)->post(route('pireps.store'), array_merge($payload, ['cargo_lbs' => null]))
            ->assertSessionHasErrors('cargo_lbs');
        $this->actingAsPilot($pilot)->post(route('pireps.store'), array_merge($payload, ['cargo_lbs' => 0]))
            ->assertSessionHasErrors('cargo_lbs');
        $this->actingAsPilot($pilot)->post(route('pireps.store'), array_merge($payload, ['cargo_lbs' => 40001]))
            ->assertSessionHasErrors('cargo_lbs');
        $this->actingAsPilot($pilot)->post(route('pireps.store'), array_merge($payload, [
            'airframe_type_id' => $passengerPlane->id,
        ]))->assertSessionHasErrors('cargo_lbs');
        $this->assertSame(0, Pirep::query()->count());

        $this->actingAsPilot($pilot)->post(route('pireps.store'), $payload)
            ->assertRedirect(route('pireps.create'))
            ->assertSessionHas('pirep_submitted');

        $pirep = Pirep::query()->firstOrFail();
        $this->assertSame('cargo', $pirep->flight_type);
        $this->assertSame(10000, (int) $pirep->cargo_lbs);
        $this->assertSame(0, (int) $pirep->passengers);
        $this->assertSame($rate->id, (int) $pirep->schedule_fare_id);
        $this->assertSame('Cargo Priority', $pirep->fare_name);
        $this->assertSame('125.00', (string) $pirep->fare_price);
        $this->assertSame('10,000 lb cargo', $pirep->payload_label);
        $this->assertSame($pilot->id, (int) $pirep->pilot_id);

        // Preview and approval: $125 per 100 lb x 10,000 lb = $12,500.
        $this->actingAs($admin)
            ->get(route('admin.pireps.show', $pirep))
            ->assertOk()
            ->assertSee('Cargo Priority')
            ->assertSee('10,000 lb')
            ->assertSee('$125.00 per 100 lb')
            ->assertSee('$12,500.00')
            ->assertSee('Cargo revenue');

        $this->actingAs($admin)
            ->post(route('admin.pireps.approve', $pirep))
            ->assertRedirect(route('admin.pireps.show', $pirep))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('finance_entries', [
            'pirep_id' => $pirep->id,
            'category' => 'Cargo revenue',
            'amount' => '12500.00',
            'source' => FinanceEntry::SOURCE_PIREP,
        ]);
        $entry = FinanceEntry::query()->where('pirep_id', $pirep->id)->firstOrFail();
        $this->assertStringContainsString('Cargo revenue', $entry->description);
        $this->assertStringContainsString('10,000 lb', $entry->description);
        $this->assertStringContainsString('Cargo Priority', $entry->description);
        $this->assertSame('cargo', $pirep->fresh()->flight_type);
    }

    public function test_manual_pirep_can_be_filed_from_a_booking_and_marks_it_flown(): void
    {
        $dtw = $this->airport('KDTW');
        $dca = $this->airport('KDCA');
        $airframe = $this->airframe('B738', 160, 3000);
        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');
        $otherPilot = $this->pilot('Riley Chen', 'riley@example.test');

        $schedule = Schedule::query()->create([
            'departure_airport_id' => $dtw->id,
            'arrival_airport_id' => $dca->id,
            'distance_nm' => 360,
            'base_fare' => '59.00',
        ]);

        $business = ScheduleFare::query()->create([
            'schedule_id' => $schedule->id,
            'code' => 'BUSN',
            'name' => 'Business',
            'type' => 'passenger',
            'price' => '149.00',
            'sort_order' => 1,
        ]);

        $booking = Booking::query()->create([
            'pilot_id' => $pilot->id,
            'flight_number' => $schedule->flight_number,
            'schedule_id' => $schedule->id,
            'airframe_type_id' => $airframe->id,
            'airframe_name' => $airframe->full_name,
            'schedule_fare_id' => $business->id,
            'fare_name' => $business->name,
            'fare_price' => $business->price,
            'fare_type' => 'passenger',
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
        $this->assertSame($business->id, (int) $pirep->schedule_fare_id);
        $this->assertSame('Business', $pirep->fare_name);
        $this->assertSame('149.00', (string) $pirep->fare_price);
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
}
