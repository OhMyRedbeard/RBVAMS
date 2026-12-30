<?php

namespace Tests\Feature;

use App\Models\AirframeType;
use App\Services\SimBriefService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FleetSimbriefTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::forget(SimBriefService::AIRFRAMES_CACHE_KEY);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'A20N' => [
                'aircraft_id' => 'A20N',
                'aircraft_icao' => 'A20N',
                'aircraft_name' => 'A320-200N',
                'aircraft_search' => 'airbus a-320neo acj-320neo',
                'aircraft_passengers' => 186,
                'aircraft_is_cargo' => false,
                'airframes' => [
                    [
                        'airframe_name' => 'A320-200N',
                        'airframe_engines' => 'LEAP-1A26',
                        'airframe_registration' => 'N251SB',
                        'airframe_comments' => 'Default',
                        'airframe_options' => [
                            'name' => 'A320-200N',
                            'engines' => 'LEAP-1A26',
                            'wgtunits' => 'LBS',
                            'maxpax' => 186,
                            'maxcargo' => false,
                        ],
                    ],
                    [
                        'airframe_name' => 'A320-251N',
                        'airframe_engines' => 'LEAP-1A26',
                        'airframe_registration' => 'D-AFBW',
                        'airframe_comments' => 'FlyByWire (MSFS) - All Versions',
                        'airframe_options' => [
                            'name' => 'FBW A32NX',
                            'engines' => 'LEAP-1A26',
                            'wgtunits' => 'KGS',
                            'maxpax' => '174',
                            'maxcargo' => '9435',
                        ],
                    ],
                    [
                        'airframe_name' => 'A320-251N',
                        'airframe_engines' => 'LEAP-1A26',
                        'airframe_registration' => 'F-GKXA',
                        'airframe_comments' => 'Fenix A320',
                        'airframe_options' => [
                            'name' => 'Fenix A320',
                            'engines' => 'LEAP-1A26',
                            'wgtunits' => 'KGS',
                            'maxpax' => 180,
                            'maxcargo' => 0,
                        ],
                    ],
                ],
            ],
            'B77F' => [
                'aircraft_id' => 'B77F',
                'aircraft_icao' => 'B77L',
                'aircraft_name' => 'B777-F',
                'aircraft_search' => 'boeing 777-200lr 777-f freighter',
                'aircraft_passengers' => 25,
                'aircraft_is_cargo' => true,
                'airframes' => [
                    [
                        'airframe_name' => 'B777-F',
                        'airframe_engines' => 'GE90-110B1',
                        'airframe_registration' => 'N715SB',
                        'airframe_comments' => 'Default',
                        'airframe_options' => [
                            'name' => 'B777-F',
                            'engines' => 'GE90-110B1',
                            'wgtunits' => 'LBS',
                            'maxpax' => 25,
                            'maxcargo' => false,
                            'mzfw' => 547000,
                            'oew' => 311800,
                        ],
                    ],
                    [
                        'airframe_name' => 'B777-F',
                        'airframe_engines' => 'GE90-110B1',
                        'airframe_registration' => 'N700CK',
                        'airframe_comments' => 'Cargo variant',
                        'airframe_options' => [
                            'name' => 'B777-F Cargo',
                            'engines' => 'GE90-110B1',
                            'wgtunits' => 'KGS',
                            'maxpax' => 0,
                            'maxcargo' => 102000,
                        ],
                    ],
                    [
                        'airframe_name' => 'B777-F',
                        'airframe_engines' => 'GE90-110B1',
                        'airframe_registration' => 'B-2072',
                        'airframe_comments' => 'Metric cargo variant',
                        'airframe_options' => [
                            'name' => 'B777-F Metric',
                            'engines' => 'GE90-110B1',
                            'wgtunits' => 'KGS',
                            'maxpax' => 0,
                            'maxcargo' => 0,
                            'mzfw' => 340000,
                            'oew' => 240000,
                        ],
                    ],
                ],
            ],
            'B738' => [
                'aircraft_id' => 'B738',
                'aircraft_icao' => 'B738',
                'aircraft_name' => 'B737-800',
                'aircraft_search' => 'boeing 737-800',
                'aircraft_passengers' => 184,
                'aircraft_is_cargo' => false,
                'airframes' => [
                    [
                        'airframe_name' => 'B737-800',
                        'airframe_engines' => 'CFM56-7B26',
                        'airframe_registration' => 'N901SB',
                        'airframe_comments' => 'Default',
                        'airframe_options' => [
                            'name' => 'B737-800',
                            'engines' => 'CFM56-7B26',
                            'wgtunits' => 'LBS',
                            'maxpax' => 184,
                            'maxcargo' => false,
                        ],
                    ],
                    [
                        'airframe_name' => 'B737-800BCF',
                        'airframe_engines' => 'CFM56-7B26',
                        'airframe_registration' => 'N902SB',
                        'airframe_comments' => 'Boeing Converted Freighter',
                        'airframe_options' => [
                            'name' => 'B737-800BCF',
                            'engines' => 'CFM56-7B26',
                            'wgtunits' => 'LBS',
                            'maxpax' => 0,
                            'maxcargo' => 39985,
                        ],
                    ],
                ],
            ],
        ];
    }

    public function test_simbrief_endpoint_returns_a20n_variants_with_units_and_capacities(): void
    {
        Http::fake([
            SimBriefService::AIRFRAMES_URL => Http::response($this->payload(), 200),
        ]);

        $admin = $this->admin();

        $this->actingAs($admin)
            ->getJson(route('admin.fleet.simbrief', ['icao' => 'a20n']))
            ->assertOk()
            ->assertJsonPath('icao', 'A20N')
            ->assertJsonPath('manufacturer', 'Airbus')
            ->assertJsonPath('name', 'A320-200N')
            ->assertJsonPath('is_cargo', false)
            ->assertJsonCount(3, 'options')
            ->assertJsonPath('options.0.index', 0)
            ->assertJsonPath('options.0.name', 'A320-200N')
            ->assertJsonPath('options.0.weight_unit', 'lbs')
            ->assertJsonPath('options.0.weight_label', 'lb')
            ->assertJsonPath('options.0.max_pax', 186)
            ->assertJsonPath('options.0.max_cargo', null)
            ->assertJsonPath('options.0.is_cargo', false)
            ->assertJsonPath('options.1.name', 'FBW A32NX')
            ->assertJsonPath('options.1.weight_unit', 'kg')
            ->assertJsonPath('options.1.weight_label', 'kg')
            ->assertJsonPath('options.1.max_pax', 174)
            ->assertJsonPath('options.1.engines', 'LEAP-1A26')
            ->assertJsonPath('options.1.comments', 'FlyByWire (MSFS) - All Versions')
            ->assertJsonPath('options.2.name', 'Fenix A320')
            ->assertJsonPath('options.2.weight_unit', 'kg');

        // The full SimBrief airframe file is cached, so the second lookup makes no new request.
        $this->actingAs($admin)
            ->getJson(route('admin.fleet.simbrief', ['icao' => 'B77F']))
            ->assertOk()
            ->assertJsonPath('icao', 'B77F')
            ->assertJsonPath('manufacturer', 'Boeing')
            ->assertJsonPath('is_cargo', true)
            ->assertJsonCount(3, 'options')
            ->assertJsonPath('options.0.max_cargo', 235200)
            ->assertJsonPath('options.1.name', 'B777-F Cargo')
            ->assertJsonPath('options.1.weight_unit', 'kg')
            ->assertJsonPath('options.1.max_pax', null)
            ->assertJsonPath('options.1.max_cargo', 102000)
            ->assertJsonPath('options.1.is_cargo', true)
            ->assertJsonPath('options.2.name', 'B777-F Metric')
            ->assertJsonPath('options.2.weight_unit', 'kg')
            ->assertJsonPath('options.2.max_cargo', 100000);

        Http::assertSentCount(1);
    }

    public function test_simbrief_endpoint_treats_a_seatless_payload_variant_as_cargo(): void
    {
        Http::fake([
            SimBriefService::AIRFRAMES_URL => Http::response($this->payload(), 200),
        ]);

        $admin = $this->admin();

        $this->actingAs($admin)
            ->getJson(route('admin.fleet.simbrief', ['icao' => 'B738']))
            ->assertOk()
            ->assertJsonPath('icao', 'B738')
            ->assertJsonPath('is_cargo', false)
            ->assertJsonCount(2, 'options')
            ->assertJsonPath('options.0.name', 'B737-800')
            ->assertJsonPath('options.0.is_cargo', false)
            ->assertJsonPath('options.0.max_pax', 184)
            ->assertJsonPath('options.0.max_cargo', null)
            ->assertJsonPath('options.1.name', 'B737-800BCF')
            ->assertJsonPath('options.1.comments', 'Boeing Converted Freighter')
            ->assertJsonPath('options.1.is_cargo', true)
            ->assertJsonPath('options.1.max_pax', null)
            ->assertJsonPath('options.1.max_cargo', 39985);
    }

    public function test_simbrief_endpoint_validates_icao_and_handles_unknown_types_and_failures(): void
    {
        Http::fake([
            SimBriefService::AIRFRAMES_URL => Http::response($this->payload(), 200),
        ]);

        $admin = $this->admin();

        $this->actingAs($admin)
            ->getJson(route('admin.fleet.simbrief', ['icao' => 'A']))
            ->assertStatus(422)
            ->assertJsonStructure(['message']);

        $this->actingAs($admin)
            ->getJson(route('admin.fleet.simbrief', ['icao' => 'ZZZZ']))
            ->assertNotFound()
            ->assertJsonPath('message', 'SimBrief has no airframe data for ZZZZ.');

    }

    public function test_simbrief_endpoint_returns_502_when_remote_data_fails(): void
    {
        Http::fake([
            SimBriefService::AIRFRAMES_URL => Http::response('unavailable', 503),
        ]);

        $admin = $this->admin();

        $this->actingAs($admin)
            ->getJson(route('admin.fleet.simbrief', ['icao' => 'A20N']))
            ->assertStatus(502)
            ->assertJsonStructure(['message']);
    }

    public function test_fleet_form_fetches_from_simbrief_and_records_the_variant_unit(): void
    {
        Http::fake([
            SimBriefService::AIRFRAMES_URL => Http::response($this->payload(), 200),
        ]);

        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.fleet.create'))
            ->assertOk()
            ->assertSee('Fetch from SimBrief')
            ->assertSee('simbrief-variant', false)
            ->assertSee('type="hidden" name="weight_unit"', false)
            ->assertSee('type="hidden" name="passenger_capacity"', false)
            ->assertSee('type="hidden" name="cargo_capacity"', false)
            ->assertSee('passenger-capacity-display', false)
            ->assertSee('cargo-capacity-display', false)
            ->assertSee('Total capacity')
            ->assertDontSee('type="number" name="passenger_capacity"', false)
            ->assertDontSee('type="number" name="cargo_capacity"', false)
            ->assertDontSee('classes[Y][price]', false)
            ->assertDontSee('class-Y-price', false)
            ->assertDontSee('<select name="weight_unit"', false);

        // Values from the chosen A20N SimBrief variant (FBW A32NX: kg, 174 seats).
        $this->actingAs($admin)
            ->post(route('admin.fleet.store'), [
                'icao_code' => 'A20N',
                'manufacturer' => 'Airbus',
                'name' => 'FBW A32NX',
                'type' => 'passenger',
                'weight_unit' => 'kg',
                'passenger_capacity' => 174,
                'range_nm' => 3500,
                'cruise_speed_kts' => 447,
            ])
            ->assertRedirect(route('admin.fleet.index'))
            ->assertSessionHas('success');

        $airframe = AirframeType::query()->where('icao_code', 'A20N')->firstOrFail();
        $this->assertSame('kg', $airframe->weight_unit);
        $this->assertSame(174, (int) $airframe->passenger_capacity);
        $this->assertSame(['F', 'J', 'W', 'Y'], $airframe->classes()->orderBy('sort_order')->pluck('code')->all());
        $this->assertSame('274.05', (string) $airframe->classes()->where('code', 'F')->value('price'));
        $this->assertSame('170.52', (string) $airframe->classes()->where('code', 'J')->value('price'));
        $this->assertSame('85.26', (string) $airframe->classes()->where('code', 'W')->value('price'));
        $this->assertSame('60.90', (string) $airframe->classes()->where('code', 'Y')->value('price'));

        $this->actingAs($admin)->get(route('admin.fleet.index'))
            ->assertOk()
            ->assertSee('FBW A32NX')
            ->assertSeeText('Weight unit: kg')
            ->assertSee('174 seats')
            ->assertSee('$60.90 per seat')
            ->assertSee('$274.05 per seat');
    }

    public function test_fleet_form_saves_cargo_capacity_from_simbrief_unit_as_pounds(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.fleet.store'), [
                'icao_code' => 'B77F',
                'manufacturer' => 'Boeing',
                'name' => 'B777-F Cargo',
                'type' => 'cargo',
                'weight_unit' => 'kg',
                'cargo_capacity' => 102000,
                'range_nm' => 9200,
                'cruise_speed_kts' => 490,
            ])
            ->assertRedirect(route('admin.fleet.index'))
            ->assertSessionHas('success');

        $airframe = AirframeType::query()->where('icao_code', 'B77F')->firstOrFail();
        $this->assertSame('kg', $airframe->weight_unit);
        $this->assertSame(0, (int) $airframe->passenger_capacity);
        $this->assertEquals(round(102000 * 2.2046226218), (int) $airframe->cargo_capacity_lbs);
        $this->assertSame('102,000 kg', $airframe->capacityLabel());
        $this->assertSame(['C'], $airframe->classes()->pluck('code')->all());
        $this->assertSame('5.51', (string) $airframe->classes()->firstOrFail()->price);
        $this->assertSame('per kg', $airframe->classes()->firstOrFail()->unitLabel());

        $this->actingAs($admin)->get(route('admin.fleet.edit', $airframe))
            ->assertOk()
            ->assertSee('102,000 kg')
            ->assertSee('type="hidden" name="cargo_capacity" id="cargo_capacity" value="102000"', false)
            ->assertDontSee('type="number" name="cargo_capacity"', false)
            ->assertDontSee('class-C-price', false);
    }
}
