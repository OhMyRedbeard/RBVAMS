<?php

namespace Tests\Feature;

use App\Models\Airport;
use App\Models\Pilot;
use App\Models\Schedule;
use App\Modules\ModuleManager;
use App\Services\PilotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Awards\Models\Award;
use Modules\Events\Models\Event;
use Modules\Events\Models\EventRsvp;
use Modules\Tours\Models\Tour;
use Modules\Tours\Models\TourLeg;
use Tests\TestCase;

class PilotModulesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: Airport, 1: Airport, 2: Airport, 3: Airport, 4: Pilot, 5: Pilot, 6: Pilot}
     */
    private function seedPilots(): array
    {
        $dtw = $this->airport('KDTW', 'Detroit Metropolitan Wayne County Airport', 'Detroit');
        $dca = $this->airport('KDCA', 'Ronald Reagan Washington National Airport', 'Arlington');
        $lax = $this->airport('KLAX', 'Los Angeles International Airport', 'Los Angeles');
        $hnl = $this->airport('PHNL', 'Daniel K. Inouye International Airport', 'Honolulu');

        $jamie = $this->pilot('Jamie Cole', 'jamie@example.test');
        $riley = $this->pilot('Riley Chen', 'riley@example.test');
        $casey = $this->pilot('Casey Smith', 'casey@example.test');

        // Jamie: one approved DTW-DCA flight and one pending DCA-DTW flight.
        $this->pirep($dtw, $dca, [
            'pilot_id' => $jamie->id,
            'pilot_name' => 'Jamie Cole',
            'pilot_email' => 'jamie@example.test',
            'flight_time_minutes' => 95,
            'distance_nm' => 360,
            'passengers' => 100,
            'flight_date' => '2026-12-20',
        ]);
        $this->pirep($dca, $dtw, [
            'pilot_id' => $jamie->id,
            'pilot_name' => 'Jamie Cole',
            'pilot_email' => 'jamie@example.test',
            'flight_time_minutes' => 100,
            'flight_date' => '2026-12-27',
            'status' => 'pending',
            'reviewed_at' => null,
        ]);

        // Riley: one long approved flight.
        $this->pirep($lax, $hnl, [
            'pilot_id' => $riley->id,
            'pilot_name' => 'Riley Chen',
            'pilot_email' => 'riley@example.test',
            'flight_time_minutes' => 330,
            'distance_nm' => 2230,
            'passengers' => 120,
            'flight_date' => '2026-12-26',
        ]);

        // Casey: a rejected report never counts, but the pilot is still on the roster.
        $this->pirep($dtw, $dca, [
            'pilot_id' => $casey->id,
            'pilot_name' => 'Casey Smith',
            'pilot_email' => 'casey@example.test',
            'status' => 'rejected',
            'reviewed_at' => null,
        ]);

        return [$dtw, $dca, $lax, $hnl, $jamie, $riley, $casey];
    }

    private function makeAward(string $title, string $slug, string $criteria, int $threshold, array $overrides = []): Award
    {
        return Award::query()->create(array_merge([
            'title' => $title,
            'slug' => $slug,
            'description' => $title.' description.',
            'icon' => 'bi-trophy-fill',
            'criteria' => $criteria,
            'threshold' => $threshold,
            'sort_order' => 0,
            'is_active' => true,
        ], $overrides));
    }

    private function makeTour(string $title, string $slug, Airport $from, Airport $to, array $overrides = []): Tour
    {
        $tour = Tour::query()->create(array_merge([
            'title' => $title,
            'slug' => $slug,
            'summary' => 'A test tour.',
            'description' => 'Fly the legs.',
            'difficulty' => 'standard',
            'is_featured' => false,
            'is_active' => true,
        ], $overrides));

        TourLeg::query()->create([
            'tour_id' => $tour->id,
            'position' => 0,
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'note' => 'First leg',
        ]);

        return $tour;
    }

    public function test_pilot_service_summarises_only_approved_pireps_by_pilot_account(): void
    {
        [$dtw, $dca, $lax, $hnl, $jamie, $riley, $casey] = $this->seedPilots();
        $inactive = $this->pilot('Inactive Pilot', 'inactive@example.test', ['is_active' => false]);

        $service = app(PilotService::class);

        $roster = $service->roster();
        $this->assertCount(3, $roster);
        $this->assertSame($riley->id, $roster[0]['pilot_id']);
        $this->assertSame('riley@example.test', $roster[0]['email']);
        $this->assertSame('Riley Chen', $roster[0]['name']);
        $this->assertSame(1, $roster[0]['flights']);
        $this->assertSame(330, $roster[0]['minutes']);
        $this->assertSame(5.5, $roster[0]['hours']);
        $this->assertSame(2230, $roster[0]['distance_nm']);
        $this->assertSame(1, $roster[0]['rank']);
        $this->assertSame($jamie->id, $roster[1]['pilot_id']);
        $this->assertSame(2, $roster[1]['rank']);
        $this->assertSame($casey->id, $roster[2]['pilot_id']);
        $this->assertSame(0, $roster[2]['flights']);
        $this->assertSame(3, $roster[2]['rank']);

        $jamieStats = $service->statsForPilot($jamie);
        $this->assertSame('Jamie Cole', $jamieStats['name']);
        $this->assertSame(1, $jamieStats['flights']);
        $this->assertSame(95, $jamieStats['minutes']);
        $this->assertSame(1.6, $jamieStats['hours']);
        $this->assertSame(360, $jamieStats['distance_nm']);
        $this->assertSame(100, $jamieStats['passengers']);
        $this->assertSame(2, $jamieStats['rank']);

        $this->assertSame($jamie->id, $service->find($jamie->id)['pilot_id']);
        $this->assertSame($jamie->id, $service->find((string) $jamie->id)['pilot_id']);
        $this->assertNull($service->find(null));
        $this->assertNull($service->find(''));
        $this->assertNull($service->find(999999));
        // Email lookup is gone: an email string is not a pilot ID.
        $this->assertNull($service->find('jamie@example.test'));
        $this->assertNull($service->find($inactive->id));

        $inactiveStats = $service->statsForPilot($inactive);
        $this->assertSame(0, $inactiveStats['flights']);
        $this->assertNull($inactiveStats['rank']);

        $this->assertSame([$dtw->id.'-'.$dca->id => 1], $service->routeCountsFor($jamie));
        $this->assertSame([$dtw->id.'-'.$dca->id => 1], $service->routeCountsFor($jamie->id));
        $this->assertSame([$lax->id.'-'.$hnl->id => 1], $service->routeCountsFor($riley));
        $this->assertSame([], $service->routeCountsFor('jamie@example.test'));
    }

    public function test_pilots_page_shows_account_roster_and_signed_in_record_without_email_lookup(): void
    {
        [$dtw, $dca, , , $jamie, $riley, $casey] = $this->seedPilots();
        $this->pilot('Hidden Pilot', 'hidden@example.test', ['is_active' => false]);
        $this->makeAward('First Flight', 'first-flight', 'flights', 1);
        $this->makeTour('Great Lakes Loop', 'great-lakes-loop', $dtw, $dca);

        $page = $this->get('/pilots');
        $page->assertOk();
        $page->assertSee('Jamie Cole');
        $page->assertSee('Riley Chen');
        $page->assertSee('Casey Smith');
        $page->assertDontSee('Hidden Pilot');
        $page->assertSee('3 pilots');
        $page->assertSee('Pilot roster');
        $page->assertSee('Pilot sign in');
        $page->assertSee(route('pilot.login'), false);
        $page->assertViewHas('selected', null);
        $page->assertDontSee('name="pilot"', false);
        $page->assertDontSee('Pilot email');
        $page->assertDontSee('Look up');
        // Emails and API keys never leak on the public roster.
        $page->assertDontSee('jamie@example.test');
        $page->assertDontSee('riley@example.test');
        $page->assertDontSee($jamie->api_key);
        $page->assertDontSee('Hidden Pilot');

        // Old email query strings do nothing.
        $oldQuery = $this->get('/pilots?pilot=JAMIE@example.test');
        $oldQuery->assertOk();
        $oldQuery->assertViewHas('selected', null);
        $oldQuery->assertDontSee('@example.test');

        $profile = $this->actingAsPilot($jamie)->get('/pilots');
        $profile->assertOk();
        $profile->assertSee('Your pilot record');
        $profile->assertSee('Jamie Cole');
        $profile->assertSee('Rank #2 of 3');
        $profile->assertSee('1.6');
        $profile->assertSee('360');
        $profile->assertViewHas('selected', fn ($pilot) => $pilot['pilot_id'] === $jamie->id
            && $pilot['flights'] === 1
            && $pilot['hours'] === 1.6);
        $profile->assertSee('First Flight');
        $profile->assertSee('Earned');
        $profile->assertSee('Great Lakes Loop');
        $profile->assertSee('Complete');
        $profile->assertSee('Every leg flown');
        $profile->assertDontSee('name="pilot"', false);

        // Another pilot sees their own record, not Jamie's.
        $rileyPage = $this->actingAsPilot($riley)->get('/pilots');
        $rileyPage->assertOk();
        $rileyPage->assertSee('Riley Chen');
        $rileyPage->assertSee('Rank #1 of 3');
        $rileyPage->assertViewHas('selected', fn ($pilot) => $pilot['pilot_id'] === $riley->id);

        // Disabled modules remove their sections from the signed-in record.
        $modules = app(ModuleManager::class);
        $modules->disable('awards');
        $modules->disable('tours');

        $withoutModules = $this->actingAsPilot($jamie)->get('/pilots');
        $withoutModules->assertOk();
        $withoutModules->assertViewHas('awards', null);
        $withoutModules->assertViewHas('tours', null);
        $withoutModules->assertDontSee('First Flight');
        $withoutModules->assertDontSee('Great Lakes Loop');
        $withoutModules->assertSee('Jamie Cole');
    }

    public function test_admin_can_manage_events_and_signed_in_pilots_can_rsvp(): void
    {
        [$dtw, $dca] = $this->seedPilots();
        $admin = $this->admin();
        $alex = $this->pilot('Alex Rivera', 'alex@example.test');
        $plane = $this->airframe('B738');
        $start = now()->addDays(3)->setTime(19, 0);
        $end = (clone $start)->addHours(3);

        $payload = [
            'title' => 'Winter Lights Fly-In',
            'slug' => '',
            'location' => 'VATSIM · Detroit Approach',
            'summary' => 'A night flight from Detroit to Washington.',
            'description' => "Join the crew for an evening hop.\nBring your best landing.",
            'departure_airport_id' => $dtw->id,
            'arrival_airport_id' => $dca->id,
            'airframe_type_id' => $plane->id,
            'starts_at' => $start->format('Y-m-d\TH:i'),
            'ends_at' => $end->format('Y-m-d\TH:i'),
            'is_published' => '1',
        ];

        // The event form offers an optional aircraft from the fleet.
        $this->actingAs($admin)->get(route('admin.events.create'))
            ->assertOk()
            ->assertSee('name="airframe_type_id"', false)
            ->assertSee('Any aircraft from the fleet')
            ->assertSee($plane->full_name);

        $this->actingAs($admin)
            ->post(route('admin.events.store'), $payload)
            ->assertRedirect(route('admin.events.index'))
            ->assertSessionHas('success');

        $event = Event::query()->where('slug', 'winter-lights-fly-in')->firstOrFail();
        $this->assertTrue($event->is_published);
        $this->assertSame($dtw->id, $event->departure_airport_id);
        $this->assertTrue($event->isUpcoming());
        $this->assertSame($plane->id, (int) $event->airframe_type_id);
        $this->assertSame($plane->id, (int) $event->airframeType?->id);

        // A second event with the same title gets a unique slug, and the aircraft stays optional.
        $this->actingAs($admin)->post(route('admin.events.store'), array_merge($payload, [
            'airframe_type_id' => null,
        ]))->assertSessionHas('success');
        $this->assertDatabaseHas('events', ['slug' => 'winter-lights-fly-in-2', 'airframe_type_id' => null]);

        // A schedule makes the event page offer the booking shortcut with the event aircraft.
        Schedule::query()->create([
            'departure_airport_id' => $dtw->id,
            'arrival_airport_id' => $dca->id,
            'distance_nm' => 360,
        ]);

        $this->logout();

        $public = $this->get('/events');
        $public->assertOk();
        $public->assertSee('Winter Lights Fly-In');
        $public->assertSee('KDTW');
        $public->assertSee('KDCA');
        $public->assertSee($plane->full_name);

        $guestShow = $this->get('/events/winter-lights-fly-in');
        $guestShow->assertOk();
        $guestShow->assertSee('Winter Lights Fly-In');
        $guestShow->assertSee('Aircraft');
        $guestShow->assertSee($plane->full_name);
        $guestShow->assertSee('Book this route');
        $guestShow->assertSee(route('book.index', [
            'airframe_type_id' => $plane->id,
            'departure' => 'KDTW',
            'arrival' => 'KDCA',
        ]));
        $guestShow->assertSee('File a PIREP for this route');
        $guestShow->assertSee('Sign in to RSVP');
        $guestShow->assertSee(route('pilot.login'), false);
        $guestShow->assertDontSee('name="pilot_email"', false);
        $guestShow->assertDontSee('name="pilot_name"', false);

        // Guests cannot RSVP.
        $this->post(route('events.rsvp', $event))->assertRedirect(route('pilot.login'));
        $this->assertSame(0, EventRsvp::query()->where('event_id', $event->id)->count());

        // Signed-in pilots RSVP without typing a name or email.
        $this->actingAsPilot($alex)
            ->get('/events/winter-lights-fly-in')
            ->assertOk()
            ->assertSee('Count me in')
            ->assertDontSee('name="pilot_email"', false);

        $this->actingAsPilot($alex)
            ->post(route('events.rsvp', $event))
            ->assertRedirect(route('events.show', $event))
            ->assertSessionHas('rsvp_success');
        $this->assertDatabaseHas('event_rsvps', [
            'event_id' => $event->id,
            'pilot_id' => $alex->id,
            'pilot_email' => 'alex@example.test',
            'pilot_name' => 'Alex Rivera',
        ]);
        $this->assertSame(1, EventRsvp::query()->where('event_id', $event->id)->count());

        // A repeat RSVP updates the same row, not a duplicate.
        $this->actingAsPilot($alex)
            ->post(route('events.rsvp', $event))
            ->assertSessionHas('rsvp_success');
        $this->assertSame(1, EventRsvp::query()->where('event_id', $event->id)->count());
        $this->assertSame($alex->id, (int) EventRsvp::query()->firstOrFail()->pilot_id);

        $this->actingAsPilot($alex)
            ->get('/events/winter-lights-fly-in')
            ->assertOk()
            ->assertSee('on the list as')
            ->assertSee('Alex Rivera');

        // Draft events are hidden from the public.
        $draft = Event::query()->create([
            'title' => 'Secret Draft Event',
            'slug' => 'secret-draft-event',
            'starts_at' => now()->addDay(),
            'is_published' => false,
        ]);
        $this->get('/events')->assertOk()->assertDontSee('Secret Draft Event');
        $this->get('/events/secret-draft-event')->assertNotFound();
        $this->actingAsPilot($alex)->post(route('events.rsvp', $draft))->assertNotFound();

        // Past events are listed but closed for RSVPs.
        $past = Event::query()->create([
            'title' => 'Old Fly-In',
            'slug' => 'old-fly-in',
            'starts_at' => now()->subDays(3),
            'ends_at' => now()->subDays(3)->addHour(),
            'is_published' => true,
        ]);
        $this->get('/events')->assertOk()->assertSee('Old Fly-In')->assertSee('Past events');
        $this->get('/events/old-fly-in')->assertOk()->assertSee('RSVPs are closed');
        $this->actingAsPilot($alex)
            ->post(route('events.rsvp', $past))
            ->assertSessionHasErrors('rsvp');
        $this->assertSame(0, EventRsvp::query()->where('event_id', $past->id)->count());

        // Validation: end before start, identical airports and unknown aircraft.
        $beforeCount = Event::query()->count();
        $this->actingAs($admin)
            ->from(route('admin.events.create'))
            ->post(route('admin.events.store'), array_merge($payload, [
                'title' => 'Bad Event',
                'ends_at' => (clone $start)->subHour()->format('Y-m-d\TH:i'),
                'arrival_airport_id' => $dtw->id,
                'airframe_type_id' => 999999,
            ]))
            ->assertRedirect(route('admin.events.create'))
            ->assertSessionHasErrors(['ends_at', 'arrival_airport_id', 'airframe_type_id']);
        $this->assertSame($beforeCount, Event::query()->count());

        // Admin edit, update and delete.
        $this->actingAs($admin)->get(route('admin.events.edit', $event))
            ->assertOk()
            ->assertSee('Alex Rivera')
            ->assertSee($plane->full_name);
        $this->actingAs($admin)
            ->put(route('admin.events.update', $event), array_merge($payload, [
                'title' => 'Winter Lights Fly-In Updated',
                'slug' => 'winter-lights-fly-in',
                'is_published' => '0',
                'airframe_type_id' => '',
            ]))
            ->assertRedirect(route('admin.events.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'title' => 'Winter Lights Fly-In Updated',
            'is_published' => false,
            'airframe_type_id' => null,
        ]);
        $this->get('/events/winter-lights-fly-in')->assertNotFound();

        $this->actingAs($admin)->delete(route('admin.events.destroy', $draft))->assertSessionHas('success');
        $this->assertDatabaseMissing('events', ['id' => $draft->id]);
    }

    public function test_event_rsvps_match_pilot_accounts_not_email_addresses(): void
    {
        $this->seedPilots();
        $alex = $this->pilot('Alex Rivera', 'alex@example.test');
        $event = Event::query()->create([
            'title' => 'Legacy RSVP Fly-In',
            'slug' => 'legacy-rsvp-fly-in',
            'starts_at' => now()->addDays(2),
            'is_published' => true,
        ]);

        // A legacy RSVP with the same email but no pilot account link.
        EventRsvp::query()->create([
            'event_id' => $event->id,
            'pilot_id' => null,
            'pilot_name' => 'Legacy Alex',
            'pilot_email' => 'alex@example.test',
        ]);

        $this->actingAsPilot($alex)->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('Legacy Alex')
            ->assertDontSee('on the list as');

        $this->actingAsPilot($alex)->post(route('events.rsvp', $event))
            ->assertRedirect(route('events.show', $event))
            ->assertSessionHas('rsvp_success');

        $this->assertDatabaseHas('event_rsvps', [
            'event_id' => $event->id,
            'pilot_id' => $alex->id,
            'pilot_name' => 'Alex Rivera',
        ]);
        $this->assertSame(2, EventRsvp::query()->where('event_id', $event->id)->count());

        $this->actingAsPilot($alex)->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('on the list as');
    }

    public function test_admin_can_manage_tours_and_signed_in_pilots_track_progress(): void
    {
        [$dtw, $dca, $lax, $hnl, $jamie] = $this->seedPilots();
        $admin = $this->admin();

        $payload = [
            'title' => 'Great Lakes Loop',
            'slug' => '',
            'summary' => 'Two legs around the lakes.',
            'description' => 'Fly each leg in your own time.',
            'difficulty' => 'expert',
            'is_featured' => '1',
            'is_active' => '1',
            'legs' => [
                ['departure_airport_id' => $dtw->id, 'arrival_airport_id' => $dca->id, 'note' => 'First leg'],
                ['departure_airport_id' => $dca->id, 'arrival_airport_id' => $dtw->id, 'note' => ''],
            ],
        ];

        $this->actingAs($admin)
            ->post(route('admin.tours.store'), $payload)
            ->assertRedirect(route('admin.tours.index'))
            ->assertSessionHas('success');

        $tour = Tour::query()->where('slug', 'great-lakes-loop')->with('legs')->firstOrFail();
        $this->assertSame(2, $tour->legs->count());
        $this->assertSame('expert', $tour->difficulty);
        $this->assertTrue($tour->is_featured);
        $this->assertTrue($tour->is_active);
        $this->assertSame([0, 1], $tour->legs->pluck('position')->all());
        $this->assertSame('First leg', $tour->legs[0]->note);
        $this->assertNull($tour->legs[1]->note);

        $this->logout();

        $this->get('/tours')->assertOk()->assertSee('Great Lakes Loop')->assertSee('Expert')->assertSee('Featured');

        // Guests see a sign-in prompt instead of an email lookup.
        $guest = $this->get('/tours/great-lakes-loop');
        $guest->assertOk();
        $guest->assertSee('Sign in to track progress');
        $guest->assertSee(route('pilot.login'), false);
        $guest->assertViewHas('pilot', null);
        $guest->assertViewHas('progress', null);
        $guest->assertDontSee('name="pilot"', false);
        $guest->assertDontSee('Pilot email');

        // Jamie's approved DTW-DCA flight marks leg 1; the pending DCA-DTW flight does not mark leg 2.
        $progress = $this->actingAsPilot($jamie)->get('/tours/great-lakes-loop');
        $progress->assertOk();
        $progress->assertViewHas('pilot', fn ($pilot) => $pilot['name'] === 'Jamie Cole');
        $progress->assertViewHas('progress', fn ($progress) => $progress['completed'] === 1 && $progress['total'] === 2);
        $progress->assertViewHas('progress', fn ($progress) => $progress['legs'][0]['done'] === true && $progress['legs'][1]['done'] === false);
        $progress->assertSee('Jamie Cole');
        $progress->assertSee('1 / 2');
        $progress->assertSee('Flown');
        $progress->assertSee('Not flown yet');

        // Email query parameters do nothing anymore.
        $this->actingAsPilot($jamie)
            ->get('/tours/great-lakes-loop?pilot=riley@example.test')
            ->assertOk()
            ->assertViewHas('pilot', fn ($pilot) => $pilot['name'] === 'Jamie Cole');

        // A repeated city pair needs one approved flight per leg occurrence.
        $doubleHop = $this->makeTour('Double Hop', 'double-hop', $dtw, $dca, ['description' => '']);
        TourLeg::query()->create([
            'tour_id' => $doubleHop->id,
            'position' => 1,
            'departure_airport_id' => $dtw->id,
            'arrival_airport_id' => $dca->id,
            'note' => 'Repeat the hop',
        ]);
        $doubleProgress = $this->actingAsPilot($jamie)->get('/tours/double-hop');
        $doubleProgress->assertOk();
        $doubleProgress->assertSee('Fly each leg in any order');
        $doubleProgress->assertViewHas('progress', fn ($progress) => $progress['completed'] === 1
            && $progress['total'] === 2
            && $progress['legs'][0]['done'] === true
            && $progress['legs'][1]['done'] === false);
        TourLeg::query()->where('tour_id', $doubleHop->id)->delete();
        $doubleHop->delete();

        // Validation: at least one leg, and each leg needs two different airports.
        $this->actingAs($admin)
            ->from(route('admin.tours.create'))
            ->post(route('admin.tours.store'), array_merge($payload, ['title' => 'No Legs Tour', 'legs' => []]))
            ->assertRedirect(route('admin.tours.create'))
            ->assertSessionHasErrors('legs');

        $this->actingAs($admin)
            ->from(route('admin.tours.create'))
            ->post(route('admin.tours.store'), array_merge($payload, [
                'title' => 'Same Airport Tour',
                'legs' => [['departure_airport_id' => $dtw->id, 'arrival_airport_id' => $dtw->id, 'note' => '']],
            ]))
            ->assertRedirect(route('admin.tours.create'))
            ->assertSessionHasErrors('legs.0.arrival_airport_id');

        $this->assertSame(1, Tour::query()->count());

        // Updating replaces the legs and can hide the tour from pilots.
        $this->flushSession();
        $this->actingAs($admin)->get(route('admin.tours.edit', $tour))->assertOk()->assertSee('First leg');
        $this->actingAs($admin)
            ->put(route('admin.tours.update', $tour), [
                'title' => 'Great Lakes Loop',
                'slug' => 'great-lakes-loop',
                'summary' => 'Now a single long-haul leg.',
                'description' => '',
                'difficulty' => 'easy',
                'is_featured' => '0',
                'is_active' => '0',
                'legs' => [['departure_airport_id' => $lax->id, 'arrival_airport_id' => $hnl->id, 'note' => 'Pacific crossing']],
            ])
            ->assertRedirect(route('admin.tours.index'))
            ->assertSessionHas('success');

        $tour->refresh()->load('legs');
        $this->assertFalse($tour->is_active);
        $this->assertFalse($tour->is_featured);
        $this->assertSame('easy', $tour->difficulty);
        $this->assertCount(1, $tour->legs);
        $this->assertSame($lax->id, $tour->legs[0]->departure_airport_id);
        $this->assertSame('Pacific crossing', $tour->legs[0]->note);

        $this->get('/tours/great-lakes-loop')->assertNotFound();
        $this->get('/tours')->assertOk()->assertDontSee('Great Lakes Loop');
        $this->actingAs($admin)->get(route('admin.tours.index'))->assertOk()->assertSee('Great Lakes Loop');

        $this->actingAs($admin)->delete(route('admin.tours.destroy', $tour))->assertSessionHas('success');
        $this->assertDatabaseMissing('tours', ['id' => $tour->id]);
        $this->assertSame(0, TourLeg::query()->where('tour_id', $tour->id)->count());
    }

    public function test_airport_used_by_a_tour_leg_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $from = $this->airport('KBOI', 'Boise Air Terminal', 'Boise');
        $to = $this->airport('KPDX', 'Portland International Airport', 'Portland');
        $unused = $this->airport('KSEA', 'Seattle-Tacoma International Airport', 'Seattle');
        $this->makeTour('Northwest Hop', 'northwest-hop', $from, $to);

        $this->actingAs($admin)
            ->delete(route('admin.airports.destroy', $from))
            ->assertRedirect(route('admin.airports.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('airports', ['id' => $from->id]);

        $this->actingAs($admin)
            ->delete(route('admin.airports.destroy', $unused))
            ->assertRedirect(route('admin.airports.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('airports', ['id' => $unused->id]);
    }

    public function test_admin_can_manage_awards_and_signed_in_pilots_see_progress(): void
    {
        [, , , , $jamie, $riley] = $this->seedPilots();
        $admin = $this->admin();

        $make = function (array $overrides) use ($admin) {
            return $this->actingAs($admin)->post(route('admin.awards.store'), array_merge([
                'title' => 'Award',
                'slug' => '',
                'description' => 'Award description.',
                'icon' => 'bi-trophy-fill',
                'criteria' => 'flights',
                'threshold' => 1,
                'sort_order' => 0,
                'is_active' => '1',
            ], $overrides));
        };

        $make(['title' => 'First Flight', 'icon' => 'bi-star-fill', 'criteria' => 'flights', 'threshold' => 1, 'sort_order' => 10])
            ->assertRedirect(route('admin.awards.index'))->assertSessionHas('success');
        $make(['title' => 'Regular', 'criteria' => 'flights', 'threshold' => 5, 'sort_order' => 20])->assertSessionHas('success');
        $make(['title' => 'Century Club', 'criteria' => 'hours', 'threshold' => 100, 'icon' => 'bi-clock-fill', 'sort_order' => 30])->assertSessionHas('success');
        $make(['title' => 'Globe Trotter', 'criteria' => 'distance', 'threshold' => 5000, 'icon' => 'bi-globe-americas', 'sort_order' => 40])->assertSessionHas('success');
        $make(['title' => 'Hidden Award', 'threshold' => 1, 'is_active' => '0'])->assertSessionHas('success');

        $this->assertDatabaseHas('awards', ['slug' => 'first-flight', 'criteria' => 'flights', 'threshold' => 1]);
        $this->assertDatabaseHas('awards', ['slug' => 'hidden-award', 'is_active' => false]);
        $this->assertSame(5, Award::query()->count());

        // Guests see the catalogue and a sign-in prompt, not an email lookup.
        $this->logout();
        $catalogue = $this->get('/awards');
        $catalogue->assertOk();
        $catalogue->assertSeeInOrder(['First Flight', 'Regular', 'Century Club', 'Globe Trotter']);
        $catalogue->assertDontSee('Hidden Award');
        $catalogue->assertSee('Sign in to see your awards');
        $catalogue->assertSee(route('pilot.login'), false);
        $catalogue->assertDontSee('name="pilot"', false);
        $catalogue->assertDontSee('Pilot email');
        $catalogue->assertViewHas('pilot', null);

        // The old email query string has no effect for guests.
        $oldQuery = $this->get('/awards?pilot=riley@example.test');
        $oldQuery->assertOk();
        $oldQuery->assertViewHas('pilot', null);
        $oldQuery->assertSee('Sign in to see your awards');

        // Riley's signed-in award progress.
        $progress = $this->actingAsPilot($riley)->get('/awards');
        $progress->assertOk();
        $progress->assertSee('Riley Chen');
        $progress->assertSee('1 of 4 earned');
        $progress->assertSee('Earned');
        $progress->assertSee('20% complete');
        $progress->assertDontSee('% to go');
        $progress->assertSee('Your total: 2,230 nm');
        $progress->assertSee('5.5 h');

        $pilots = app(PilotService::class);
        $jamieStats = $pilots->statsForPilot($jamie);
        $rileyStats = $pilots->statsForPilot($riley);

        $first = Award::query()->where('slug', 'first-flight')->firstOrFail();
        $regular = Award::query()->where('slug', 'regular')->firstOrFail();
        $century = Award::query()->where('slug', 'century-club')->firstOrFail();
        $globe = Award::query()->where('slug', 'globe-trotter')->firstOrFail();

        $this->assertTrue($first->isEarnedBy($jamieStats));
        $this->assertSame(100, $first->progressPercent($jamieStats));
        $this->assertFalse($regular->isEarnedBy($jamieStats));
        $this->assertSame(20, $regular->progressPercent($jamieStats));
        $this->assertFalse($century->isEarnedBy($jamieStats));
        $this->assertSame(1, $century->progressPercent($jamieStats));
        $this->assertSame('1.6 h', $century->valueLabel($jamieStats));
        $this->assertFalse($globe->isEarnedBy($jamieStats));
        $this->assertSame(7, $globe->progressPercent($jamieStats));
        $this->assertSame('360 nm', $globe->valueLabel($jamieStats));
        $this->assertSame('1 approved flight', $first->thresholdLabel());
        $this->assertSame('100 flight hours', $century->thresholdLabel());
        $this->assertSame('5,000 nm flown', $globe->thresholdLabel());
        $this->assertTrue($first->isEarnedBy($rileyStats));
        $this->assertSame(44, $globe->progressPercent($rileyStats));
        $this->assertSame('2,230 nm', $globe->valueLabel($rileyStats));

        // Validation.
        $this->actingAs($admin)
            ->from(route('admin.awards.create'))
            ->post(route('admin.awards.store'), [
                'title' => 'Broken Award',
                'icon' => 'bi-not-an-icon',
                'criteria' => 'steps',
                'threshold' => 0,
                'sort_order' => '',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.awards.create'))
            ->assertSessionHasErrors(['icon', 'criteria', 'threshold']);
        $this->assertDatabaseMissing('awards', ['title' => 'Broken Award']);

        // Edit, update and delete.
        $this->flushSession();
        $this->actingAs($admin)->get(route('admin.awards.edit', $regular))->assertOk()->assertSee('Regular');
        $this->actingAs($admin)
            ->put(route('admin.awards.update', $regular), [
                'title' => 'Frequent Flyer',
                'slug' => 'frequent-flyer',
                'description' => 'Updated description.',
                'icon' => 'bi-award-fill',
                'criteria' => 'flights',
                'threshold' => 3,
                'sort_order' => 15,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.awards.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('awards', ['id' => $regular->id, 'title' => 'Frequent Flyer', 'slug' => 'frequent-flyer', 'threshold' => 3, 'icon' => 'bi-award-fill']);

        $hidden = Award::query()->where('slug', 'hidden-award')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.awards.destroy', $hidden))->assertSessionHas('success');
        $this->assertDatabaseMissing('awards', ['id' => $hidden->id]);
    }
}
