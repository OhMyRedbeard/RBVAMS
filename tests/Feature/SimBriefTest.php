<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Pilot;
use App\Models\Schedule;
use App\Services\Settings;
use App\Services\SimBriefService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SimBriefTest extends TestCase
{
    use RefreshDatabase;

    private const TIMESTAMP = 1767225600;

    private const API_KEY = 'test-simbrief-key';

    /**
     * @return array{0: Pilot, 1: Booking}
     */
    private function booking(string $type = 'passenger'): array
    {
        if ($type === 'cargo') {
            $from = $this->airport('KLAX', 'Los Angeles International Airport', 'Los Angeles', 33.9425, -118.4081);
            $to = $this->airport('KPHX', 'Phoenix Sky Harbor International Airport', 'Phoenix', 33.4343, -112.0116);
            $airframe = $this->cargoAirframe('B77F', 9000, 'lbs', '746599_1746819859336');
        } else {
            $from = $this->airport('KDTW', 'Detroit Metropolitan Wayne County Airport', 'Detroit', 42.2124, -83.3534);
            $to = $this->airport('KDCA', 'Ronald Reagan Washington National Airport', 'Arlington', 38.8512, -77.0402);
            $airframe = $this->airframe('B738', 3000, 'lbs', '746599_1761165451022');
        }

        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');

        $schedule = Schedule::query()->create([
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'distance_nm' => $type === 'cargo' ? 320 : 360,
            'flight_type' => $type,
        ]);

        $booking = Booking::query()->create([
            'pilot_id' => $pilot->id,
            'flight_number' => $schedule->flight_number,
            'schedule_id' => $schedule->id,
            'airframe_type_id' => $airframe->id,
            'airframe_name' => $airframe->full_name,
            'flight_type' => $type,
        ]);

        return [$pilot, $booking];
    }

    private function settingsPayload(array $overrides = []): array
    {
        return array_merge([
            'airline_name' => 'Redbeard Virtual Airlines',
            'airline_icao' => 'RBV',
            'contact_email' => 'crew@example.test',
        ], $overrides);
    }

    private function enableSimBrief(string $key = self::API_KEY): void
    {
        app(Settings::class)->set('simbrief.api_key', $key);
    }

    public function test_admin_can_save_keep_and_clear_the_simbrief_api_key(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('SimBrief integration')
            ->assertSee('Not configured')
            ->assertDontSee(self::API_KEY);

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->settingsPayload(['simbrief_api_key' => self::API_KEY]))
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('settings', ['key' => 'simbrief.api_key', 'value' => self::API_KEY]);
        app(Settings::class)->flush();
        $this->assertTrue(app(SimBriefService::class)->enabled());

        // The key is never echoed back on the settings screen.
        $this->actingAs($admin)->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Configured')
            ->assertSee('Leave blank to keep the current key')
            ->assertDontSee(self::API_KEY);

        // Saving another setting with a blank key field keeps the existing key.
        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->settingsPayload([
                'airline_name' => 'Redbeard Virtual',
                'simbrief_api_key' => '',
            ]))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('settings', ['key' => 'simbrief.api_key', 'value' => self::API_KEY]);

        // The clear checkbox removes the saved key.
        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->settingsPayload(['clear_simbrief_api_key' => '1']))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('settings', ['key' => 'simbrief.api_key', 'value' => null]);
        app(Settings::class)->flush();
        $this->assertFalse(app(SimBriefService::class)->enabled());

        $this->actingAs($admin)->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Not configured');
    }

    public function test_booking_confirmation_shows_simbrief_only_when_an_admin_key_is_set(): void
    {
        [$pilot, $booking] = $this->booking();

        $withoutKey = $this->actingAsPilot($pilot)->get(route('book.show', $booking->reference));
        $withoutKey->assertOk();
        $withoutKey->assertViewHas('simbrief', null);
        $withoutKey->assertDontSee('Generate SimBrief flight plan');
        $withoutKey->assertDontSee('SimBrief flight plan');

        $this->enableSimBrief();

        $withKey = $this->actingAsPilot($pilot)->get(route('book.show', $booking->reference));
        $withKey->assertOk();
        $withKey->assertViewHas('simbrief', fn ($simbrief) => is_array($simbrief)
            && str_starts_with($simbrief['loader_url'], SimBriefService::LOADER_URL.'?')
            && str_contains($simbrief['callback_url'], $booking->reference));
        $withKey->assertSee('Generate SimBrief flight plan');
        $withKey->assertSee('Load the SimBrief briefing');
        $withKey->assertSee('ofp.loader.api.php', false);
    }

    public function test_dispatch_url_is_signed_and_prefilled_for_passenger_and_cargo_bookings(): void
    {
        [$pilot, $passengerBooking] = $this->booking('passenger');
        $service = app(SimBriefService::class);

        // Disabled until an admin saves a key.
        $this->assertNull($service->dispatchFor($passengerBooking, self::TIMESTAMP));

        $this->enableSimBrief();

        $dispatch = $service->dispatchFor($passengerBooking, self::TIMESTAMP);
        $this->assertNotNull($dispatch);

        $parts = parse_url($dispatch['loader_url']);
        $this->assertSame('https', $parts['scheme']);
        $this->assertSame('www.simbrief.com', $parts['host']);
        $this->assertSame('/ofp/ofp.loader.api.php', $parts['path']);

        parse_str($parts['query'], $query);

        $callbackUrl = route('book.simbrief.callback', ['booking' => $passengerBooking->reference]);
        $outputPage = preg_replace('#^https?://#i', '', $callbackUrl);
        $numeric = $passengerBooking->schedule->numeric_flight_number;
        $expectedCode = md5(self::API_KEY.'KDTW'.'KDCA'.'B738'.self::TIMESTAMP.$outputPage);
        $expectedOfpId = self::TIMESTAMP.'_'.strtoupper(substr(md5('KDTW'.'KDCA'.'B738'), 0, 10));

        $this->assertSame($callbackUrl, $dispatch['callback_url']);
        $this->assertSame($expectedOfpId, $dispatch['ofp_id']);
        $this->assertMatchesRegularExpression('/^\d{10}_[A-Z0-9]{10}$/', $dispatch['ofp_id']);
        $this->assertSame(self::TIMESTAMP, $dispatch['timestamp']);

        $this->assertSame('RBV', $query['airline']);
        $this->assertSame($numeric, $query['fltnum']);
        $this->assertSame('RBV'.$numeric, $query['callsign']);
        $this->assertSame('KDTW', $query['orig']);
        $this->assertSame('KDCA', $query['dest']);
        $this->assertSame('B738', $query['type']);
        $this->assertSame('RBV'.$passengerBooking->id, $query['static_id']);
        $this->assertSame('LBS', $query['units']);
        $this->assertSame('lido', $query['planformat']);
        $this->assertSame('746599_1761165451022', $query['airframe_id']);
        $this->assertArrayNotHasKey('pax', $query);
        $this->assertArrayNotHasKey('cargo', $query);
        $this->assertSame((string) self::TIMESTAMP, $query['timestamp']);
        $this->assertSame($outputPage, $query['outputpage']);
        $this->assertStringNotContainsString('://', $query['outputpage']);
        $this->assertSame($expectedCode, $query['apicode']);

        // Cargo bookings send a cargo load in thousands of pounds and no pax.
        [$cargoPilot, $cargoBooking] = $this->booking('cargo');
        $cargoDispatch = $service->dispatchFor($cargoBooking, self::TIMESTAMP);
        $this->assertNotNull($cargoDispatch);

        parse_str(parse_url($cargoDispatch['loader_url'], PHP_URL_QUERY), $cargoQuery);
        $this->assertSame('B77F', $cargoQuery['type']);
        $this->assertSame('746599_1746819859336', $cargoQuery['airframe_id']);
        $this->assertSame('LBS', $cargoQuery['units']);
        $this->assertArrayNotHasKey('cargo', $cargoQuery);
        $this->assertArrayNotHasKey('pax', $cargoQuery);
        $this->assertSame('Cargo', $cargoBooking->schedule->flight_type_label);
        $this->assertNotNull($cargoPilot);

        // A flown booking cannot generate a new SimBrief dispatch.
        $passengerBooking->forceFill(['pirep_id' => 999])->save();
        $this->assertNull($service->dispatchFor($passengerBooking->fresh(), self::TIMESTAMP));
    }

    public function test_callback_fetches_and_saves_the_simbrief_briefing(): void
    {
        [$pilot, $booking] = $this->booking();
        $this->enableSimBrief();

        $dispatch = app(SimBriefService::class)->dispatchFor($booking, self::TIMESTAMP);
        $ofpId = $dispatch['ofp_id'];
        $xmlUrl = 'https://www.simbrief.com/ofp/flightplans/xml/'.$ofpId.'.xml';
        $xml = '<OFP><files><directory>https://www.simbrief.com/ofp/flightplans/</directory>'
            .'<pdf><link>RBV-TEST.pdf</link></pdf></files></OFP>';

        Http::fake([$xmlUrl => Http::response($xml, 200)]);

        $response = $this->actingAsPilot($pilot)->get(route('book.simbrief.callback', [
            'booking' => $booking->reference,
            'ofp_id' => $ofpId,
        ]));

        $response->assertRedirect(route('book.show', $booking->reference))->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame($ofpId, $booking->simbrief_id);
        $this->assertSame('https://www.simbrief.com/ofp/flightplans/RBV-TEST.pdf', $booking->simbrief_url);
        $this->assertNotNull($booking->simbrief_generated_at);

        Http::assertSent(fn ($request) => $request->url() === $xmlUrl);

        // The booking page now shows the saved briefing link.
        $page = $this->actingAsPilot($pilot)->get(route('book.show', $booking->reference));
        $page->assertOk();
        $page->assertSee('Briefing saved');
        $page->assertSee('Open SimBrief briefing');
        $page->assertSee('https://www.simbrief.com/ofp/flightplans/RBV-TEST.pdf', false);
        $page->assertSee($ofpId);

        // Asking for the same briefing again reuses the saved record without another HTTP call.
        Http::fake();
        $this->actingAsPilot($pilot)->get(route('book.simbrief.callback', [
            'booking' => $booking->reference,
            'ofp_id' => $ofpId,
        ]))->assertRedirect(route('book.show', $booking->reference))->assertSessionHas('success');
        Http::assertNothingSent();
    }

    public function test_callback_validates_references_ownership_and_availability(): void
    {
        [$pilot, $booking] = $this->booking();
        $otherPilot = $this->pilot('Riley Chen', 'riley@example.test');
        $validOfpId = self::TIMESTAMP.'_ABCDEF1234';

        // Integration disabled.
        Http::fake();
        $this->actingAsPilot($pilot)->get(route('book.simbrief.callback', [
            'booking' => $booking->reference,
            'ofp_id' => $validOfpId,
        ]))->assertRedirect(route('book.show', $booking->reference))->assertSessionHas('error');
        $this->assertNull($booking->fresh()->simbrief_id);

        $this->enableSimBrief();

        // Invalid reference format.
        $this->actingAsPilot($pilot)->get(route('book.simbrief.callback', [
            'booking' => $booking->reference,
            'ofp_id' => 'not-an-ofp-id',
        ]))->assertRedirect(route('book.show', $booking->reference))->assertSessionHas('error');
        $this->assertNull($booking->fresh()->simbrief_id);

        // Another pilot cannot touch this booking.
        $this->actingAsPilot($otherPilot)->get(route('book.simbrief.callback', [
            'booking' => $booking->reference,
            'ofp_id' => $validOfpId,
        ]))->assertNotFound();

        Http::assertNothingSent();

        // When SimBrief does not have the XML yet, the reference is kept and a warning is shown.
        $xmlUrl = 'https://www.simbrief.com/ofp/flightplans/xml/'.$validOfpId.'.xml';
        Http::fake([$xmlUrl => Http::response('Not yet', 404)]);

        $this->actingAsPilot($pilot)->get(route('book.simbrief.callback', [
            'booking' => $booking->reference,
            'ofp_id' => $validOfpId,
        ]))->assertRedirect(route('book.show', $booking->reference))->assertSessionHas('warning');

        $booking->refresh();
        $this->assertSame($validOfpId, $booking->simbrief_id);
        $this->assertNull($booking->simbrief_url);
        $this->assertNotNull($booking->simbrief_generated_at);

        // The page shows a pending briefing (not a saved badge) with a retry link.
        $this->actingAsPilot($pilot)->get(route('book.show', $booking->reference))
            ->assertOk()
            ->assertSee($validOfpId)
            ->assertSee('Briefing pending')
            ->assertDontSee('Briefing saved')
            ->assertDontSee('Open SimBrief briefing')
            ->assertSee('Reload briefing link');

        // A network failure is handled gracefully too.
        $secondOfpId = self::TIMESTAMP.'_FFFFFFFFFF';
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('SimBrief is unreachable.'));

        $this->actingAsPilot($pilot)->get(route('book.simbrief.callback', [
            'booking' => $booking->reference,
            'ofp_id' => $secondOfpId,
        ]))->assertRedirect(route('book.show', $booking->reference))->assertSessionHas('warning');

        $booking->refresh();
        $this->assertSame($secondOfpId, $booking->simbrief_id);
        $this->assertNull($booking->simbrief_url);
        $this->assertNotNull($booking->simbrief_generated_at);
    }

    public function test_callback_ignores_non_http_briefing_links_from_the_xml(): void
    {
        [$pilot, $booking] = $this->booking();
        $this->enableSimBrief();
        $ofpId = self::TIMESTAMP.'_ABCDEF1234';
        $xmlUrl = 'https://www.simbrief.com/ofp/flightplans/xml/'.$ofpId.'.xml';
        $xml = '<OFP><files><pdf><link>javascript:alert(1)</link></pdf></files></OFP>';
        Http::fake([$xmlUrl => Http::response($xml, 200)]);

        $this->actingAsPilot($pilot)->get(route('book.simbrief.callback', [
            'booking' => $booking->reference,
            'ofp_id' => $ofpId,
        ]))->assertRedirect(route('book.show', $booking->reference))->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame($ofpId, $booking->simbrief_id);
        $this->assertSame($xmlUrl, $booking->simbrief_url);
    }

    public function test_cargo_dispatch_uses_the_airframe_weight_unit_and_variant_id(): void
    {
        $from = $this->airport('KLAX', 'Los Angeles International Airport', 'Los Angeles', 33.9425, -118.4081);
        $to = $this->airport('KPHX', 'Phoenix Sky Harbor International Airport', 'Phoenix', 33.4343, -112.0116);
        $airframe = $this->cargoAirframe('B77F', 9000, 'kg', '746599_1746819859336');
        $pilot = $this->pilot('Casey Kim', 'casey@example.test');

        $schedule = Schedule::query()->create([
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'distance_nm' => 320,
            'flight_type' => 'cargo',
        ]);

        $booking = Booking::query()->create([
            'pilot_id' => $pilot->id,
            'flight_number' => $schedule->flight_number,
            'schedule_id' => $schedule->id,
            'airframe_type_id' => $airframe->id,
            'airframe_name' => $airframe->full_name,
            'flight_type' => 'cargo',
        ]);

        $this->enableSimBrief();

        $dispatch = app(SimBriefService::class)->dispatchFor($booking, self::TIMESTAMP);
        $this->assertNotNull($dispatch);

        parse_str(parse_url($dispatch['loader_url'], PHP_URL_QUERY), $query);
        $this->assertSame('KGS', $query['units']);
        $this->assertSame('746599_1746819859336', $query['airframe_id']);
        $this->assertArrayNotHasKey('cargo', $query);
        $this->assertArrayNotHasKey('pax', $query);
        $this->assertSame('B77F', $query['type']);
    }

    public function test_custom_booking_dispatch_uses_booking_route_and_numeric_flight_number(): void
    {
        $from = $this->airport('KSEA', 'Seattle-Tacoma International Airport', 'Seattle', 47.4502, -122.3088);
        $to = $this->airport('KPDX', 'Portland International Airport', 'Portland', 45.5887, -122.5975);
        $airframe = $this->airframe('A20N', 3300, 'kg', '337364_1631550522735');
        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');

        $booking = Booking::query()->create([
            'pilot_id' => $pilot->id,
            'flight_number' => 'CUSTOM842',
            'schedule_id' => null,
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'distance_nm' => 130,
            'airframe_type_id' => $airframe->id,
            'airframe_name' => $airframe->full_name,
            'flight_type' => 'passenger',
        ]);

        $this->enableSimBrief();

        $dispatch = app(SimBriefService::class)->dispatchFor($booking, self::TIMESTAMP);
        $this->assertNotNull($dispatch);

        parse_str(parse_url($dispatch['loader_url'], PHP_URL_QUERY), $query);
        $this->assertSame('KSEA', $query['orig']);
        $this->assertSame('KPDX', $query['dest']);
        $this->assertSame('A20N', $query['type']);
        $this->assertSame('842', $query['fltnum']);
        $this->assertSame('RBV842', $query['callsign']);
        $this->assertSame('337364_1631550522735', $query['airframe_id']);
        $this->assertSame('KGS', $query['units']);
        $this->assertArrayNotHasKey('pax', $query);
        $this->assertArrayNotHasKey('cargo', $query);

        // The custom confirmation page offers the SimBrief plan.
        $this->actingAsPilot($pilot)->get(route('book.show', $booking->reference))
            ->assertOk()
            ->assertSee('KSEA')
            ->assertSee('KPDX')
            ->assertSee('Generate SimBrief flight plan');
    }

    public function test_dispatch_omits_airframe_id_when_the_airframe_uses_the_simbrief_type_default(): void
    {
        $from = $this->airport('KDTW');
        $to = $this->airport('KDCA');
        $airframe = $this->airframe('A20N');
        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');

        $schedule = Schedule::query()->create([
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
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

        $this->enableSimBrief();

        $dispatch = app(SimBriefService::class)->dispatchFor($booking, self::TIMESTAMP);
        $this->assertNotNull($dispatch);
        parse_str(parse_url($dispatch['loader_url'], PHP_URL_QUERY), $query);
        $this->assertSame('A20N', $query['type']);
        $this->assertArrayNotHasKey('airframe_id', $query);
    }
}
