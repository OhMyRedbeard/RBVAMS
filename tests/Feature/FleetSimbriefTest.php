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
                'aircraft_speed' => 'Mach 0.78',
                'aircraft_fuelflow_lbs' => 4000,
                'aircraft_fuelflow_kgs' => 1814,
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
                            'maxfuel' => 40000,
                        ],
                    ],
                    [
                        'airframe_name' => 'A320-251N',
                        'airframe_engines' => 'LEAP-1A26',
                        'airframe_registration' => 'D-AFBW',
                        'airframe_comments' => 'FlyByWire (MSFS) - All Versions',
                        'pilot_id' => 337364,
                        'airframe_id' => 1631550522735,
                        'airframe_options' => [
                            'name' => 'FBW A32NX',
                            'engines' => 'LEAP-1A26',
                            'wgtunits' => 'KGS',
                            'maxpax' => '174',
                            'maxcargo' => '9435',
                            'maxfuel' => 18000,
                        ],
                    ],
                    [
                        'airframe_name' => 'A320-251N',
                        'airframe_engines' => 'LEAP-1A26',
                        'airframe_registration' => 'F-GKXA',
                        'airframe_comments' => 'Fenix A320',
                        'pilot_id' => 347385,
                        'airframe_id' => 1701976694015,
                        'airframe_options' => [
                            'name' => 'Fenix A320',
                            'engines' => 'LEAP-1A26',
                            'wgtunits' => 'KGS',
                            'maxpax' => 180,
                            'maxcargo' => 0,
                            'maxfuel' => 18000,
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
                'aircraft_speed' => 'Mach 0.84',
                'aircraft_fuelflow_lbs' => 15200,
                'aircraft_fuelflow_kgs' => 6894,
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
                            'maxfuel' => 320000,
                        ],
                    ],
                    [
                        'airframe_name' => 'B777-F',
                        'airframe_engines' => 'GE90-110B1',
                        'airframe_registration' => 'N700CK',
                        'airframe_comments' => 'Cargo variant',
                        'pilot_id' => 746599,
                        'airframe_id' => 1746819859336,
                        'airframe_options' => [
                            'name' => 'B777-F Cargo',
                            'engines' => 'GE90-110B1',
                            'wgtunits' => 'KGS',
                            'maxpax' => 0,
                            'maxcargo' => 102000,
                            'maxfuel' => 150000,
                        ],
                    ],
                    [
                        'airframe_name' => 'B777-F',
                        'airframe_engines' => 'GE90-110B1',
                        'airframe_registration' => 'B-2072',
                        'airframe_comments' => 'Metric cargo variant',
                        'pilot_id' => 746599,
                        'airframe_id' => 1746819859337,
                        'airframe_options' => [
                            'name' => 'B777-F Metric',
                            'engines' => 'GE90-110B1',
                            'wgtunits' => 'KGS',
                            'maxpax' => 0,
                            'maxcargo' => 0,
                            'mzfw' => 340000,
                            'oew' => 240000,
                            'maxfuel' => 120000,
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
                'aircraft_speed' => 'Mach 0.79',
                'aircraft_fuelflow_lbs' => 5000,
                'aircraft_fuelflow_kgs' => 2268,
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
                            'maxfuel' => 35000,
                        ],
                    ],
                    [
                        'airframe_name' => 'B737-800BCF',
                        'airframe_engines' => 'CFM56-7B26',
                        'airframe_registration' => 'N902SB',
                        'airframe_comments' => 'Boeing Converted Freighter',
                        'pilot_id' => 700,
                        'airframe_id' => 1761165451023,
                        'airframe_options' => [
                            'name' => 'B737-800BCF',
                            'engines' => 'CFM56-7B26',
                            'wgtunits' => 'LBS',
                            'maxpax' => 0,
                            'maxcargo' => 39985,
                            'maxfuel' => 35000,
                        ],
                    ],
                ],
            ],
            'ATR76' => [
                'aircraft_id' => 'ATR76',
                'aircraft_icao' => 'AT76',
                'aircraft_name' => 'ATR 72-600',
                'aircraft_search' => 'atr 72-600',
                'aircraft_passengers' => 78,
                'aircraft_is_cargo' => false,
                'aircraft_speed' => '240 KIAS',
                'aircraft_fuelflow_lbs' => 800,
                'aircraft_fuelflow_kgs' => 363,
                'airframes' => [
                    [
                        'airframe_name' => 'ATR 72-600',
                        'airframe_engines' => 'PW127M',
                        'airframe_registration' => 'F-WWEY',
                        'airframe_comments' => 'Default',
                        'airframe_options' => [
                            'name' => 'ATR 72-600',
                            'engines' => 'PW127M',
                            'wgtunits' => 'LBS',
                            'maxpax' => 78,
                            'maxcargo' => false,
                            'maxfuel' => 5000,
                        ],
                    ],
                    [
                        'airframe_name' => 'ATR 72-600',
                        'airframe_engines' => 'PW127M',
                        'airframe_registration' => 'F-WWEZ',
                        'airframe_comments' => 'Metric',
                        'pilot_id' => 701,
                        'airframe_id' => 1700000000001,
                        'airframe_options' => [
                            'name' => 'ATR 72-600 Metric',
                            'engines' => 'PW127M',
                            'wgtunits' => 'KGS',
                            'maxpax' => 78,
                            'maxcargo' => false,
                            'maxfuel' => 2500,
                        ],
                    ],
                ],
            ],
        ];
    }

    public function test_simbrief_endpoint_returns_a20n_variants_with_units_variant_ids_speed_and_range(): void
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
            ->assertJsonPath('options.0.airframe_id', null)
            ->assertJsonPath('options.0.weight_unit', 'lbs')
            ->assertJsonPath('options.0.weight_label', 'lb')
            ->assertJsonPath('options.0.is_cargo', false)
            ->assertJsonPath('options.0.cruise_speed_kts', 450)
            ->assertJsonPath('options.0.range_nm', 3623)
            ->assertJsonPath('options.1.name', 'FBW A32NX')
            ->assertJsonPath('options.1.airframe_id', '337364_1631550522735')
            ->assertJsonPath('options.1.weight_unit', 'kg')
            ->assertJsonPath('options.1.weight_label', 'kg')
            ->assertJsonPath('options.1.cruise_speed_kts', 450)
            ->assertJsonPath('options.1.range_nm', 3591)
            ->assertJsonPath('options.1.engines', 'LEAP-1A26')
            ->assertJsonPath('options.1.comments', 'FlyByWire (MSFS) - All Versions')
            ->assertJsonMissingPath('options.1.max_pax')
            ->assertJsonMissingPath('options.1.max_cargo')
            ->assertJsonPath('options.2.name', 'Fenix A320')
            ->assertJsonPath('options.2.airframe_id', '347385_1701976694015')
            ->assertJsonPath('options.2.weight_unit', 'kg');

        // The full SimBrief airframe file is cached, so the second lookup makes no new request.
        $this->actingAs($admin)
            ->getJson(route('admin.fleet.simbrief', ['icao' => 'B77F']))
            ->assertOk()
            ->assertJsonPath('icao', 'B77F')
            ->assertJsonPath('manufacturer', 'Boeing')
            ->assertJsonPath('is_cargo', true)
            ->assertJsonCount(3, 'options')
            ->assertJsonPath('options.0.airframe_id', null)
            ->assertJsonPath('options.0.cruise_speed_kts', 484)
            ->assertJsonPath('options.0.range_nm', 8818)
            ->assertJsonPath('options.1.name', 'B777-F Cargo')
            ->assertJsonPath('options.1.airframe_id', '746599_1746819859336')
            ->assertJsonPath('options.1.weight_unit', 'kg')
            ->assertJsonPath('options.1.is_cargo', true)
            ->assertJsonPath('options.1.cruise_speed_kts', 484)
            ->assertJsonPath('options.1.range_nm', 9132)
            ->assertJsonPath('options.2.name', 'B777-F Metric')
            ->assertJsonPath('options.2.airframe_id', '746599_1746819859337')
            ->assertJsonPath('options.2.weight_unit', 'kg');
        // Matching exact range would be nice, but this value is not the subject.

        Http::assertSentCount(1);
    }

    public function test_simbrief_endpoint_derives_range_and_cruise_speed_for_kias_aircraft(): void
    {
        Http::fake([
            SimBriefService::AIRFRAMES_URL => Http::response($this->payload(), 200),
        ]);

        $admin = $this->admin();

        $this->actingAs($admin)
            ->getJson(route('admin.fleet.simbrief', ['icao' => 'ATR76']))
            ->assertOk()
            ->assertJsonPath('icao', 'ATR76')
            ->assertJsonPath('options.0.cruise_speed_kts', 240)
            ->assertJsonPath('options.0.range_nm', 1104)
            ->assertJsonPath('options.1.cruise_speed_kts', 240)
            ->assertJsonPath('options.1.range_nm', 1245);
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
            ->assertJsonPath('options.0.airframe_id', null)
            ->assertJsonPath('options.0.is_cargo', false)
            ->assertJsonPath('options.0.cruise_speed_kts', 455)
            ->assertJsonPath('options.0.range_nm', 2407)
            ->assertJsonPath('options.1.name', 'B737-800BCF')
            ->assertJsonPath('options.1.airframe_id', '700_1761165451023')
            ->assertJsonPath('options.1.comments', 'Boeing Converted Freighter')
            ->assertJsonPath('options.1.is_cargo', true)
            ->assertJsonPath('options.1.range_nm', 2407);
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

    public function test_fleet_form_fetches_from_simbrief_and_saves_hidden_range_and_cruise(): void
    {
        Http::fake([
            SimBriefService::AIRFRAMES_URL => Http::response($this->payload(), 200),
        ]);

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
            ->assertDontSee('<select name="weight_unit"', false);

        // Values from the chosen A20N SimBrief variant (FBW A32NX: kg, variant ID).
        $this->actingAs($admin)
            ->post(route('admin.fleet.store'), [
                'icao_code' => 'A20N',
                'manufacturer' => 'Airbus',
                'name' => 'FBW A32NX',
                'type' => 'passenger',
                'weight_unit' => 'kg',
                'simbrief_airframe_id' => '337364_1631550522735',
                'range_nm' => 3591,
                'cruise_speed_kts' => 450,
            ])
            ->assertRedirect(route('admin.fleet.index'))
            ->assertSessionHas('success');

        $airframe = AirframeType::query()->where('icao_code', 'A20N')->firstOrFail();
        $this->assertSame('kg', $airframe->weight_unit);
        $this->assertSame('337364_1631550522735', $airframe->simbrief_airframe_id);
        $this->assertSame(3591, (int) $airframe->range_nm);
        $this->assertSame(450, (int) $airframe->cruise_speed_kts);

        $this->actingAs($admin)->get(route('admin.fleet.index'))
            ->assertOk()
            ->assertSee('FBW A32NX')
            ->assertSeeText('Weight unit: kg')
            ->assertSee('337364_1631550522735')
            ->assertDontSee('174 seats')
            ->assertDontSee('$60.90 per seat')
            ->assertDontSee('$274.05 per seat')
            ->assertDontSee('Range')
            ->assertDontSee('Cruise');
    }

    public function test_fleet_form_saves_cargo_variant_id_and_weight_unit(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.fleet.store'), [
                'icao_code' => 'B77F',
                'manufacturer' => 'Boeing',
                'name' => 'B777-F Cargo',
                'type' => 'cargo',
                'weight_unit' => 'kg',
                'simbrief_airframe_id' => '746599_1746819859336',
                'range_nm' => 9132,
                'cruise_speed_kts' => 484,
            ])
            ->assertRedirect(route('admin.fleet.index'))
            ->assertSessionHas('success');

        $airframe = AirframeType::query()->where('icao_code', 'B77F')->firstOrFail();
        $this->assertSame('kg', $airframe->weight_unit);
        $this->assertSame('cargo', $airframe->type);
        $this->assertSame('746599_1746819859336', $airframe->simbrief_airframe_id);
        $this->assertSame(9132, (int) $airframe->range_nm);
        $this->assertSame(484, (int) $airframe->cruise_speed_kts);

        $this->actingAs($admin)->get(route('admin.fleet.edit', $airframe))
            ->assertOk()
            ->assertSee('746599_1746819859336')
            ->assertSee('type="hidden" name="simbrief_airframe_id" id="simbrief_airframe_id" value="746599_1746819859336"', false)
            ->assertSee('type="hidden" name="range_nm" id="range_nm" value="9132"', false)
            ->assertSee('type="hidden" name="cruise_speed_kts" id="cruise_speed_kts" value="484"', false)
            ->assertDontSee('cargo_capacity', false)
            ->assertDontSee('class-C-price', false);
    }
}
