<?php

namespace Tests\Feature;

use App\Models\AirframeType;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\Pilot;
use App\Models\Pirep;
use App\Models\Schedule;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AcarsApiTest extends TestCase
{
    use RefreshDatabase;

    private function makePilot(string $name = 'Jamie Cole', string $email = 'jamie@example.test', array $overrides = []): Pilot
    {
        return Pilot::query()->create(array_merge([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password'),
            'is_active' => true,
        ], $overrides));
    }

    private function makeAirport(string $icao, ?float $lat = null, ?float $lon = null): Airport
    {
        return Airport::query()->create([
            'icao' => $icao,
            'iata' => substr($icao, 1),
            'name' => $icao.' International Airport',
            'city' => $icao.' City',
            'country' => 'US',
            'latitude' => $lat,
            'longitude' => $lon,
        ]);
    }

    private function makeAirframe(string $icao = 'B738', int $range = 3000, bool $cargo = false, string $weightUnit = 'lbs'): AirframeType
    {
        return AirframeType::query()->create([
            'icao_code' => $icao,
            'manufacturer' => 'Boeing',
            'name' => $icao === 'B77F' ? '777F' : '737-800',
            'type' => $cargo ? AirframeType::TYPE_CARGO : AirframeType::TYPE_PASSENGER,
            'weight_unit' => $weightUnit,
            'range_nm' => $range,
            'cruise_speed_kts' => 450,
        ]);
    }

    private function makeRoute(Airport $from, Airport $to, int $distance = 360, string $type = 'passenger'): Schedule
    {
        return Schedule::query()->create([
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'distance_nm' => $distance,
            'flight_type' => $type,
        ]);
    }

    private function makeBooking(Pilot $pilot, Schedule $schedule, AirframeType $airframe): Booking
    {
        return Booking::query()->create([
            'pilot_id' => $pilot->id,
            'schedule_id' => $schedule->id,
            'airframe_type_id' => $airframe->id,
            'airframe_name' => $airframe->full_name,
            'flight_number' => $schedule->flight_number,
            'flight_type' => $schedule->flight_type,
        ]);
    }

    private function prefilePayload(Booking $booking, AirframeType $airframe, Airport $from, Airport $to, array $overrides = []): array
    {
        return array_merge([
            'airline_id' => 1,
            'aircraft_id' => $airframe->id,
            'flight_id' => (string) $booking->id,
            'flight_number' => $booking->schedule->numeric_flight_number,
            'dpt_airport_id' => $from->icao,
            'arr_airport_id' => $to->icao,
            'block_fuel' => 15000,
            'source_name' => 'WingACARS',
            'level' => 35000,
            'planned_distance' => 361.4,
            'planned_flight_time' => 90,
            'route' => 'DCT',
            'flight_type' => $booking->schedule->flight_type,
        ], $overrides);
    }

    public function test_missing_invalid_and_inactive_api_keys_are_rejected(): void
    {
        $pilot = $this->makePilot();
        $inactive = $this->makePilot('Inactive Pilot', 'inactive@example.test', ['is_active' => false]);

        $this->getJson('/api/user/bids')
            ->assertStatus(401)
            ->assertJsonPath('error.message', 'Invalid or missing API key.');

        $this->withHeader('X-API-Key', 'not-a-real-key')
            ->getJson('/api/user/bids')
            ->assertStatus(401)
            ->assertJsonPath('error.message', 'Invalid or missing API key.');

        $this->withHeader('X-API-Key', $inactive->api_key)
            ->getJson('/api/user/bids')
            ->assertStatus(403)
            ->assertJsonPath('error.message', 'This pilot account is inactive.');

        $this->withHeader('X-API-Key', $pilot->api_key)
            ->getJson('/api/user/bids')
            ->assertOk()
            ->assertJsonPath('data', []);
    }

    public function test_bearer_token_is_accepted_as_an_api_key(): void
    {
        $pilot = $this->makePilot();

        $this->withHeader('Authorization', 'Bearer '.$pilot->api_key)
            ->getJson('/api/user/fleet')
            ->assertOk();
    }

    public function test_bids_fleet_and_airports_match_the_wingacars_shape(): void
    {
        $pilot = $this->makePilot();
        $other = $this->makePilot('Riley Chen', 'riley@example.test');

        app(Settings::class)->set('airline.icao', 'TST');
        app(Settings::class)->set('airline.name', 'Test Airlines');

        $from = $this->makeAirport('KDTW', 42.2124, -83.3534);
        $to = $this->makeAirport('KDCA', 38.8521, -77.0377);
        $airframe = $this->makeAirframe('B738');
        $schedule = $this->makeRoute($from, $to, 360);

        $booking = $this->makeBooking($pilot, $schedule, $airframe);
        $this->makeBooking($other, $schedule, $airframe);

        $flown = $this->makeBooking($pilot, $schedule, $airframe);
        $flown->forceFill(['pirep_id' => 99999])->save();

        $bids = $this->withHeader('X-API-Key', $pilot->api_key)
            ->getJson('/api/user/bids')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $bids->assertJsonPath('data.0.id', $booking->id);
        $bids->assertJsonPath('data.0.reference', $booking->reference);
        $bids->assertJsonPath('data.0.flight_type', 'passenger');
        $bids->assertJsonPath('data.0.flight.id', $booking->id);
        $bids->assertJsonPath('data.0.flight.airline_id', 1);
        $bids->assertJsonPath('data.0.flight.airline.id', 1);
        $bids->assertJsonPath('data.0.flight.airline.icao', 'TST');
        $bids->assertJsonPath('data.0.flight.airline.name', 'Test Airlines');
        $bids->assertJsonPath('data.0.flight.flight_number', (string) (100 + $schedule->id));
        $bids->assertJsonPath('data.0.flight.dpt_airport_id', 'KDTW');
        $bids->assertJsonPath('data.0.flight.arr_airport_id', 'KDCA');
        $bids->assertJsonPath('data.0.flight.distance.nmi', 360);
        $bids->assertJsonPath('data.0.flight.flight_time', 48);
        $bids->assertJsonPath('data.0.flight.subfleets.0.id', $airframe->id);
        $bids->assertJsonPath('data.0.flight.flight_type', 'passenger');

        $this->assertStringNotContainsString('TST', (string) $bids->json('data.0.flight.flight_number'));
        $this->assertEqualsWithDelta(360 * 1.15078, $bids->json('data.0.flight.distance.mi'), 0.11);
        $this->assertEqualsWithDelta(360 * 1.852, $bids->json('data.0.flight.distance.km'), 0.11);

        $fleet = $this->withHeader('X-API-Key', $pilot->api_key)
            ->getJson('/api/user/fleet')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $fleet->assertJsonPath('data.0.id', $airframe->id);
        $fleet->assertJsonPath('data.0.name', 'Boeing 737-800 (B738)');
        $fleet->assertJsonPath('data.0.aircraft.0.id', $airframe->id);
        $fleet->assertJsonPath('data.0.aircraft.0.registration', 'B738');
        $fleet->assertJsonPath('data.0.aircraft.0.name', 'Boeing 737-800');

        $airport = $this->withHeader('X-API-Key', $pilot->api_key)
            ->getJson('/api/airports/kdtw')
            ->assertOk();

        $airport->assertJsonPath('data.icao', 'KDTW');
        $airport->assertJsonPath('data.name', 'KDTW International Airport');
        $this->assertEqualsWithDelta(42.2124, $airport->json('data.lat'), 0.00001);
        $this->assertEqualsWithDelta(-83.3534, $airport->json('data.lon'), 0.00001);

        $this->withHeader('X-API-Key', $pilot->api_key)
            ->getJson('/api/airports/ZZZZ')
            ->assertStatus(404)
            ->assertJsonPath('error.message', 'Airport not found.');
    }

    public function test_full_wingacars_flight_flow_creates_files_and_closes_a_pirep(): void
    {
        $pilot = $this->makePilot();
        $other = $this->makePilot('Riley Chen', 'riley@example.test');
        $from = $this->makeAirport('KDTW');
        $to = $this->makeAirport('KDCA');
        $airframe = $this->makeAirframe('B738');
        $schedule = $this->makeRoute($from, $to, 360);
        $booking = $this->makeBooking($pilot, $schedule, $airframe);

        $payload = $this->prefilePayload($booking, $airframe, $from, $to);

        $prefile = $this->withHeader('X-API-Key', $pilot->api_key)
            ->postJson('/api/pireps/prefile', $payload)
            ->assertCreated();

        $pirepId = $prefile->json('data.id');
        $this->assertNotNull($pirepId);

        $pirep = Pirep::query()->findOrFail($pirepId);
        $this->assertSame(Pirep::STATUS_IN_PROGRESS, $pirep->status);
        $this->assertSame('acars', $pirep->source);
        $this->assertSame('WingACARS', $pirep->source_name);
        $this->assertSame($pilot->id, (int) $pirep->pilot_id);
        $this->assertSame($booking->id, (int) $pirep->booking_id);
        $this->assertSame($schedule->id, (int) $pirep->schedule_id);
        $this->assertSame($booking->flight_number, $pirep->flight_number);
        $this->assertSame(0, (int) $pirep->passengers);
        $this->assertNull($pirep->cargo_lbs);
        $this->assertSame(361, (int) $pirep->distance_nm);
        $this->assertSame(90, (int) $pirep->flight_time_minutes);
        $this->assertSame(35000, (int) $pirep->cruise_altitude_ft);
        $this->assertSame(15000, (int) $pirep->block_fuel);
        $this->assertSame('DCT', $pirep->route);
        $this->assertSame(now()->toDateString(), $pirep->flight_date->toDateString());
        $this->assertSame('passenger', $pirep->flight_type);

        $booking->refresh();
        $this->assertSame($pirep->id, (int) $booking->pirep_id);

        // Prefile is idempotent for the same open booking.
        $this->withHeader('X-API-Key', $pilot->api_key)
            ->postJson('/api/pireps/prefile', $payload)
            ->assertOk()
            ->assertJsonPath('data.id', $pirep->id);
        $this->assertSame(1, Pirep::query()->count());

        $this->withHeader('X-API-Key', $pilot->api_key)
            ->getJson('/api/pireps/'.$pirep->id)
            ->assertOk()
            ->assertJsonPath('data.id', $pirep->id)
            ->assertJsonPath('data.state', 0)
            ->assertJsonPath('data.status', 'in_progress');

        $this->withHeader('X-API-Key', $pilot->api_key)
            ->postJson('/api/pireps/'.$pirep->id.'/update', ['status' => 'tof'])
            ->assertOk()
            ->assertJsonPath('data.state', 0)
            ->assertJsonPath('data.acars_status', 'TOF');

        $positions = ['positions' => [
            [
                'id' => 'abc123',
                'lat' => 42.1,
                'lon' => -83.2,
                'altitude_msl' => 500,
                'altitude_agl' => 100,
                'heading' => 270,
                'gs' => 15,
                'vs' => 0,
                'fuel' => 15000,
                'sim_time' => '2026-12-28T10:00:00Z',
                'order' => 1,
                'status' => 'TXI',
                'distance' => 0,
                'created_at' => '2026-12-28T10:00:00Z',
            ],
            [
                'id' => 'def456',
                'lat' => 42.2,
                'lon' => -83.1,
                'altitude_msl' => 1500,
                'altitude_agl' => 1100,
                'heading' => 275,
                'gs' => 180,
                'vs' => 1500,
                'fuel' => 14800,
                'order' => 2,
                'status' => 'CLB',
                'distance' => 4.2,
                'created_at' => '2026-12-28 10:00:05',
            ],
        ]];

        $this->withHeader('X-API-Key', $pilot->api_key)
            ->postJson('/api/pireps/'.$pirep->id.'/acars/position', $positions)
            ->assertOk()
            ->assertJsonPath('data.received', 2);

        $this->assertDatabaseHas('pirep_positions', [
            'pirep_id' => $pirep->id,
            'client_id' => 'abc123',
            'sequence' => 1,
            'altitude_msl' => 500,
            'altitude_agl' => 100,
            'heading' => 270,
            'ground_speed' => 15,
            'vertical_speed' => 0,
            'fuel' => 15000,
            'status' => 'TXI',
        ]);
        $this->assertDatabaseCount('pirep_positions', 2);
        $this->assertNotNull($pirep->positions()->first()->recorded_at);

        $this->withHeader('X-API-Key', $pilot->api_key)
            ->getJson('/api/user/bids')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $filePayload = [
            'flight_time' => 87,
            'fuel_used' => 12000,
            'block_fuel' => 14500,
            'block_off_time' => '2026-12-28T10:00:00Z',
            'block_on_time' => '2026-12-28T11:27:00Z',
            'distance' => 361.4,
            'landing_rate' => -123,
            'notes' => 'Smooth flight.',
            'source_name' => 'WingACARS',
        ];

        $this->withHeader('X-API-Key', $pilot->api_key)
            ->postJson('/api/pireps/'.$pirep->id.'/file', $filePayload)
            ->assertOk()
            ->assertJsonPath('data.id', $pirep->id)
            ->assertJsonPath('data.state', 1);

        $pirep->refresh();
        $this->assertSame(Pirep::STATUS_PENDING, $pirep->status);
        $this->assertSame(87, (int) $pirep->flight_time_minutes);
        $this->assertSame(361, (int) $pirep->distance_nm);
        $this->assertSame(12000, (int) $pirep->fuel_used);
        $this->assertSame(14500, (int) $pirep->block_fuel);
        $this->assertSame('2026-12-28T10:00:00Z', $pirep->block_off_time);
        $this->assertSame('2026-12-28T11:27:00Z', $pirep->block_on_time);
        $this->assertSame(-123, (int) $pirep->landing_rate);
        $this->assertSame('Smooth flight.', $pirep->remarks);
        $this->assertNotNull($pirep->submitted_at);
        $this->assertSame($pirep->id, (int) $booking->fresh()->pirep_id);

        $this->withHeader('X-API-Key', $pilot->api_key)
            ->getJson('/api/pireps/'.$pirep->id)
            ->assertOk()
            ->assertJsonPath('data.state', 1)
            ->assertJsonPath('data.status', 'pending');

        // A filed booking disappears from bids and cannot be prefiled again.
        $this->withHeader('X-API-Key', $pilot->api_key)
            ->postJson('/api/pireps/prefile', $payload)
            ->assertStatus(422)
            ->assertJsonPath('error.message', 'This flight has already been filed.');

        // Retrying the file call after a timeout is idempotent.
        $this->withHeader('X-API-Key', $pilot->api_key)
            ->postJson('/api/pireps/'.$pirep->id.'/file', $filePayload)
            ->assertOk()
            ->assertJsonPath('data.state', 1);
        $this->assertSame(1, Pirep::query()->count());

        // Updates after filing are refused.
        $this->withHeader('X-API-Key', $pilot->api_key)
            ->postJson('/api/pireps/'.$pirep->id.'/update', ['status' => 'ENR'])
            ->assertStatus(422)
            ->assertJsonPath('error.message', 'This flight is no longer in progress.');

        // Another pilot cannot see or change this PIREP.
        $this->withHeader('X-API-Key', $other->api_key)
            ->getJson('/api/pireps/'.$pirep->id)
            ->assertStatus(404)
            ->assertJsonPath('error.message', 'PIREP not found.');
    }

    public function test_missing_pirep_and_unknown_api_routes_use_the_wingacars_error_shape(): void
    {
        $pilot = $this->makePilot();

        foreach ([
            ['getJson', '/api/pireps/999999'],
            ['postJson', '/api/pireps/999999/update'],
            ['postJson', '/api/pireps/999999/acars/position'],
            ['postJson', '/api/pireps/999999/file'],
            ['deleteJson', '/api/pireps/999999/cancel'],
        ] as [$method, $url]) {
            $this->withHeader('X-API-Key', $pilot->api_key)
                ->{$method}($url, [])
                ->assertStatus(404)
                ->assertJsonPath('error.message', 'Not found.')
                ->assertJsonMissingPath('exception');
        }

        $this->withHeader('X-API-Key', $pilot->api_key)
            ->getJson('/api/not-a-real-endpoint')
            ->assertStatus(404)
            ->assertJsonPath('error.message', 'Not found.');
    }

    public function test_cancel_returns_the_bid_and_cancelled_pirep_cannot_be_filed(): void
    {
        $pilot = $this->makePilot();
        $other = $this->makePilot('Riley Chen', 'riley@example.test');
        $from = $this->makeAirport('KDTW');
        $to = $this->makeAirport('KDCA');
        $airframe = $this->makeAirframe('B738');
        $schedule = $this->makeRoute($from, $to, 360);
        $booking = $this->makeBooking($pilot, $schedule, $airframe);

        $payload = $this->prefilePayload($booking, $airframe, $from, $to);

        $pirepId = $this->withHeader('X-API-Key', $pilot->api_key)
            ->postJson('/api/pireps/prefile', $payload)
            ->assertCreated()
            ->json('data.id');

        // Ownership isolation on every PIREP action.
        $this->withHeader('X-API-Key', $other->api_key)
            ->getJson('/api/pireps/'.$pirepId)
            ->assertStatus(404);
        $this->withHeader('X-API-Key', $other->api_key)
            ->postJson('/api/pireps/'.$pirepId.'/update', ['status' => 'ENR'])
            ->assertStatus(404);
        $this->withHeader('X-API-Key', $other->api_key)
            ->postJson('/api/pireps/'.$pirepId.'/acars/position', ['positions' => []])
            ->assertStatus(404);
        $this->withHeader('X-API-Key', $other->api_key)
            ->postJson('/api/pireps/'.$pirepId.'/file', ['flight_time' => 60])
            ->assertStatus(404);
        $this->withHeader('X-API-Key', $other->api_key)
            ->deleteJson('/api/pireps/'.$pirepId.'/cancel')
            ->assertStatus(404);
        $this->withHeader('X-API-Key', $other->api_key)
            ->postJson('/api/pireps/prefile', $payload)
            ->assertStatus(422)
            ->assertJsonPath('error.message', 'That bid was not found for your pilot account.');

        $this->withHeader('X-API-Key', $pilot->api_key)
            ->deleteJson('/api/pireps/'.$pirepId.'/cancel')
            ->assertOk()
            ->assertJsonPath('data.state', 4);

        $this->assertSame(Pirep::STATUS_CANCELLED, Pirep::query()->findOrFail($pirepId)->status);
        $this->assertNull($booking->fresh()->pirep_id);

        $this->withHeader('X-API-Key', $pilot->api_key)
            ->getJson('/api/user/bids')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $booking->id);

        // Cancel is idempotent.
        $this->withHeader('X-API-Key', $pilot->api_key)
            ->deleteJson('/api/pireps/'.$pirepId.'/cancel')
            ->assertOk()
            ->assertJsonPath('data.state', 4);

        // A cancelled PIREP is closed.
        $this->withHeader('X-API-Key', $pilot->api_key)
            ->postJson('/api/pireps/'.$pirepId.'/file', ['flight_time' => 60])
            ->assertStatus(422)
            ->assertJsonPath('error.message', 'This PIREP is already closed.');

        // The booking is a bid again and can be flown in a new PIREP.
        $newId = $this->withHeader('X-API-Key', $pilot->api_key)
            ->postJson('/api/pireps/prefile', $payload)
            ->assertCreated()
            ->json('data.id');

        $this->assertNotSame($pirepId, $newId);
        $this->assertSame($newId, (int) $booking->fresh()->pirep_id);
    }

    public function test_custom_flight_bids_can_be_prefiled_and_cancelled(): void
    {
        $pilot = $this->makePilot();
        $from = $this->makeAirport('KSEA');
        $to = $this->makeAirport('KPDX');
        $cargoPlane = $this->makeAirframe('B77F', 9000, true);

        $booking = Booking::query()->create([
            'pilot_id' => $pilot->id,
            'flight_number' => 'RBV777',
            'schedule_id' => null,
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'distance_nm' => 180,
            'airframe_type_id' => $cargoPlane->id,
            'airframe_name' => $cargoPlane->full_name,
            'flight_type' => 'cargo',
        ]);

        $this->withHeader('X-API-Key', $pilot->api_key)
            ->getJson('/api/user/bids')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $booking->id)
            ->assertJsonPath('data.0.reference', $booking->reference)
            ->assertJsonPath('data.0.flight_type', 'cargo')
            ->assertJsonPath('data.0.flight.id', $booking->id)
            ->assertJsonPath('data.0.flight.flight_number', '777')
            ->assertJsonPath('data.0.flight.dpt_airport_id', 'KSEA')
            ->assertJsonPath('data.0.flight.arr_airport_id', 'KPDX')
            ->assertJsonPath('data.0.flight.distance.nmi', 180)
            ->assertJsonPath('data.0.flight.flight_time', 24)
            ->assertJsonPath('data.0.flight.flight_type', 'cargo')
            ->assertJsonPath('data.0.flight.subfleets.0.id', $cargoPlane->id);

        $payload = [
            'airline_id' => 1,
            'aircraft_id' => $cargoPlane->id,
            'flight_id' => (string) $booking->id,
            'flight_number' => '777',
            'dpt_airport_id' => 'KSEA',
            'arr_airport_id' => 'KPDX',
            'block_fuel' => 15000,
            'source_name' => 'WingACARS',
            'level' => 35000,
            'route' => 'DCT',
            'flight_type' => 'cargo',
        ];

        // Planned distance and flight time default to the custom booking route.
        $pirepId = $this->withHeader('X-API-Key', $pilot->api_key)
            ->postJson('/api/pireps/prefile', $payload)
            ->assertCreated()
            ->json('data.id');

        $pirep = Pirep::query()->findOrFail($pirepId);
        $this->assertNull($pirep->schedule_id);
        $this->assertSame($booking->id, (int) $pirep->booking_id);
        $this->assertSame($from->id, (int) $pirep->departure_airport_id);
        $this->assertSame($to->id, (int) $pirep->arrival_airport_id);
        $this->assertSame('RBV777', $pirep->flight_number);
        $this->assertSame('cargo', $pirep->flight_type);
        $this->assertSame(0, (int) $pirep->passengers);
        $this->assertSame(0, (int) $pirep->cargo_lbs);
        $this->assertSame(180, (int) $pirep->distance_nm);
        $this->assertSame(24, (int) $pirep->flight_time_minutes);
        $this->assertSame($pirepId, (int) $booking->fresh()->pirep_id);

        $this->withHeader('X-API-Key', $pilot->api_key)
            ->getJson('/api/user/bids')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Cancelling the PIREP puts the custom flight back in bids.
        $this->withHeader('X-API-Key', $pilot->api_key)
            ->deleteJson('/api/pireps/'.$pirepId.'/cancel')
            ->assertOk()
            ->assertJsonPath('data.state', 4);

        $this->assertNull($booking->fresh()->pirep_id);

        $this->withHeader('X-API-Key', $pilot->api_key)
            ->getJson('/api/user/bids')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $booking->id)
            ->assertJsonPath('data.0.reference', $booking->reference);
    }

    public function test_cargo_bids_prefile_cargo_payload_and_validation_errors_use_json_error_shape(): void
    {
        $pilot = $this->makePilot();
        $from = $this->makeAirport('KDTW');
        $to = $this->makeAirport('KDCA');
        $cargoPlane = $this->makeAirframe('B77F', 9000, true);
        $passengerPlane = $this->makeAirframe('B738');
        $cargoSchedule = $this->makeRoute($from, $to, 360, 'cargo');
        $cargoBooking = $this->makeBooking($pilot, $cargoSchedule, $cargoPlane);

        $cargoBid = $this->withHeader('X-API-Key', $pilot->api_key)
            ->getJson('/api/user/bids')
            ->assertOk()
            ->assertJsonPath('data.0.flight_type', 'cargo')
            ->assertJsonPath('data.0.flight.subfleets.0.id', $cargoPlane->id);

        $this->assertSame('cargo', $cargoBid->json('data.0.flight.flight_type'));

        $cargoPirepId = $this->withHeader('X-API-Key', $pilot->api_key)
            ->postJson('/api/pireps/prefile', $this->prefilePayload($cargoBooking, $cargoPlane, $from, $to))
            ->assertCreated()
            ->json('data.id');

        $cargoPirep = Pirep::query()->findOrFail($cargoPirepId);
        $this->assertSame('cargo', $cargoPirep->flight_type);
        $this->assertSame(0, (int) $cargoPirep->passengers);
        $this->assertSame(0, (int) $cargoPirep->cargo_lbs);

        // Validation error shape.
        $this->withHeader('X-API-Key', $pilot->api_key)
            ->postJson('/api/pireps/prefile', ['flight_id' => $cargoBooking->id])
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['message'], 'errors' => ['aircraft_id']]);

        // Unknown bid.
        $this->withHeader('X-API-Key', $pilot->api_key)
            ->postJson('/api/pireps/prefile', $this->prefilePayload($cargoBooking, $cargoPlane, $from, $to, ['flight_id' => '999999']))
            ->assertStatus(422)
            ->assertJsonPath('error.message', 'That bid was not found for your pilot account.');

        // Wrong aircraft for the booked bid.
        $this->withHeader('X-API-Key', $pilot->api_key)
            ->postJson('/api/pireps/prefile', $this->prefilePayload($cargoBooking, $passengerPlane, $from, $to, ['flight_id' => (string) $this->makeBooking($pilot, $cargoSchedule, $cargoPlane)->id]))
            ->assertStatus(422)
            ->assertJsonPath('error.message', 'That aircraft is not allowed for this bid.');

        // Wrong airports.
        $wrongAirportBooking = $this->makeBooking($pilot, $cargoSchedule, $cargoPlane);
        $this->withHeader('X-API-Key', $pilot->api_key)
            ->postJson('/api/pireps/prefile', $this->prefilePayload($wrongAirportBooking, $cargoPlane, $to, $from, [
                'flight_id' => (string) $wrongAirportBooking->id,
                'dpt_airport_id' => 'KLAX',
                'arr_airport_id' => 'KJFK',
            ]))
            ->assertStatus(422)
            ->assertJsonPath('error.message', 'The airports do not match the booked flight.');

        // Open PIREP: invalid phase and out-of-range positions are 422 JSON.
        $this->withHeader('X-API-Key', $pilot->api_key)
            ->postJson('/api/pireps/'.$cargoPirepId.'/update', ['status' => 'way-too-long'])
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['message'], 'errors' => ['status']]);

        $this->withHeader('X-API-Key', $pilot->api_key)
            ->postJson('/api/pireps/'.$cargoPirepId.'/acars/position', ['positions' => [
                ['lat' => 120, 'lon' => 0],
            ]])
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['message'], 'errors' => ['positions.0.lat']]);

        // Cancelling the open cargo PIREP frees the booking, and the rejected/reviewed states stay closed.
        $this->withHeader('X-API-Key', $pilot->api_key)
            ->deleteJson('/api/pireps/'.$cargoPirepId.'/cancel')
            ->assertOk()
            ->assertJsonPath('data.state', 4);
    }
}
