<?php

namespace Tests\Feature;

use App\Models\Airport;
use App\Modules\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Destinations\Models\DestinationMonth;
use Modules\Destinations\Services\DestinationProgress;
use Tests\TestCase;

class DestinationOfTheMonthTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function makeDestination(int $year, int $month, Airport $airport, ?string $note = null): DestinationMonth
    {
        return DestinationMonth::query()->create([
            'year' => $year,
            'month' => $month,
            'airport_id' => $airport->id,
            'note' => $note,
        ]);
    }

    public function test_admin_can_manage_monthly_destinations(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 15, 12, 0, 0));

        $admin = $this->admin();
        $lax = $this->airport('KLAX', 'Los Angeles International Airport', 'Los Angeles');
        $hnl = $this->airport('PHNL', 'Daniel K. Inouye International Airport', 'Honolulu');
        $dtw = $this->airport('KDTW', 'Detroit Metropolitan Wayne County Airport', 'Detroit');
        $unused = $this->airport('KBOI', 'Boise Air Terminal', 'Boise');

        // Admin pages require an administrator.
        $this->get('/admin/destinations')->assertRedirect(route('admin.login'));

        $this->actingAs($admin)
            ->get(route('admin.destinations.index'))
            ->assertOk()
            ->assertSee('No destinations yet');

        // Create the first destination.
        $this->actingAs($admin)
            ->post(route('admin.destinations.store'), [
                'year' => '2026',
                'month' => '1',
                'airport_id' => $lax->id,
                'note' => 'New year, new coast.',
            ])
            ->assertRedirect(route('admin.destinations.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('destination_months', [
            'year' => 2026,
            'month' => 1,
            'airport_id' => $lax->id,
            'note' => 'New year, new coast.',
        ]);

        // One destination per calendar month.
        $this->actingAs($admin)
            ->from(route('admin.destinations.create'))
            ->post(route('admin.destinations.store'), [
                'year' => '2026',
                'month' => '1',
                'airport_id' => $hnl->id,
                'note' => '',
            ])
            ->assertRedirect(route('admin.destinations.create'))
            ->assertSessionHasErrors('month');
        $this->assertSame(1, DestinationMonth::query()->count());

        // Validation for the year, month, airport and note.
        $this->actingAs($admin)
            ->from(route('admin.destinations.create'))
            ->post(route('admin.destinations.store'), [
                'year' => '1999',
                'month' => '13',
                'airport_id' => 999999,
                'note' => str_repeat('a', 300),
            ])
            ->assertRedirect(route('admin.destinations.create'))
            ->assertSessionHasErrors(['year', 'month', 'airport_id', 'note']);
        $this->assertSame(1, DestinationMonth::query()->count());

        // Create a second destination and check the admin list.
        $this->actingAs($admin)
            ->post(route('admin.destinations.store'), [
                'year' => '2026',
                'month' => '12',
                'airport_id' => $dtw->id,
                'note' => '',
            ])
            ->assertRedirect(route('admin.destinations.index'))
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->get(route('admin.destinations.index'))
            ->assertOk()
            ->assertSee('January 2026')
            ->assertSee('December 2026')
            ->assertSee('KLAX')
            ->assertSee('KDTW')
            ->assertSee('This month');

        $december = DestinationMonth::query()->where('year', 2026)->where('month', 12)->firstOrFail();

        // Edit: keeping the same month is allowed for the same record.
        $this->actingAs($admin)
            ->get(route('admin.destinations.edit', $december))
            ->assertOk()
            ->assertSee('December')
            ->assertSee('Detroit Metropolitan Wayne County Airport');

        $this->actingAs($admin)
            ->put(route('admin.destinations.update', $december), [
                'year' => '2026',
                'month' => '12',
                'airport_id' => $hnl->id,
                'note' => 'Hawaiian holiday',
            ])
            ->assertRedirect(route('admin.destinations.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('destination_months', [
            'id' => $december->id,
            'year' => 2026,
            'month' => 12,
            'airport_id' => $hnl->id,
            'note' => 'Hawaiian holiday',
        ]);

        // Moving onto an occupied month is refused.
        $this->actingAs($admin)
            ->from(route('admin.destinations.edit', $december))
            ->put(route('admin.destinations.update', $december), [
                'year' => '2026',
                'month' => '1',
                'airport_id' => $hnl->id,
                'note' => '',
            ])
            ->assertRedirect(route('admin.destinations.edit', $december))
            ->assertSessionHasErrors('month');
        $this->assertDatabaseHas('destination_months', ['id' => $december->id, 'month' => 12]);

        // An airport used as a destination cannot be deleted.
        $this->actingAs($admin)
            ->delete(route('admin.airports.destroy', $hnl))
            ->assertRedirect(route('admin.airports.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('airports', ['id' => $hnl->id]);

        $this->actingAs($admin)
            ->delete(route('admin.airports.destroy', $unused))
            ->assertRedirect(route('admin.airports.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('airports', ['id' => $unused->id]);

        // Delete a destination.
        $this->actingAs($admin)
            ->delete(route('admin.destinations.destroy', $december))
            ->assertRedirect(route('admin.destinations.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('destination_months', ['id' => $december->id]);
    }

    public function test_public_page_shows_monthly_destinations_and_annual_awards(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 15, 12, 0, 0));

        $lax = $this->airport('KLAX', 'Los Angeles International Airport', 'Los Angeles');
        $hnl = $this->airport('PHNL', 'Daniel K. Inouye International Airport', 'Honolulu');
        $dtw = $this->airport('KDTW', 'Detroit Metropolitan Wayne County Airport', 'Detroit');

        $this->makeDestination(2026, 1, $lax, 'New year on the West Coast.');
        $this->makeDestination(2026, 2, $hnl, 'Escape to the islands.');
        $this->makeDestination(2026, 12, $dtw, 'Home for the holidays.');
        $this->makeDestination(2025, 1, $lax, "Last year's opener.");

        $guest = $this->get('/destinations');
        $guest->assertOk();
        $guest->assertSee('Destination of the Month');
        $guest->assertSee('December 2026');
        $guest->assertSee("This month's destination", false);
        $guest->assertSee('KDTW');
        $guest->assertSee('Home for the holidays.');
        $guest->assertSee('2026 destination calendar');
        $guest->assertSee('January');
        $guest->assertSee('KLAX');
        $guest->assertSee('PHNL');
        $guest->assertSee('2026 Destination of the Month Award');
        $guest->assertSee('2025 Destination of the Month Award');
        $guest->assertSee('Complete all 3 destinations published for 2026 within that calendar year.');
        $guest->assertSee('Sign in to track progress');
        $guest->assertSee(route('pilot.login'), false);
        $guest->assertDontSee('name="pilot"', false);
        $guest->assertDontSee('Pilot email');
        $guest->assertViewHas('pilot', null);
        $guest->assertViewHas('currentRow', fn ($row) => $row !== null
            && $row['destination']->airport->icao === 'KDTW'
            && $row['done'] === false);
        $guest->assertViewHas('yearProgress', fn ($progress) => $progress['total'] === 3
            && $progress['completed'] === 0
            && $progress['earned'] === false);

        // Old email lookup query strings do nothing.
        $oldQuery = $this->get('/destinations?pilot=someone@example.test');
        $oldQuery->assertOk();
        $oldQuery->assertViewHas('pilot', null);
        $oldQuery->assertSee('Sign in to track progress');

        // Another calendar year has its own calendar and no live featured card.
        $previous = $this->get('/destinations?year=2025');
        $previous->assertOk();
        $previous->assertSee('2025 destination calendar');
        $previous->assertSee("Last year's opener.");
        $previous->assertDontSee("This month's destination", false);
        $previous->assertViewHas('year', 2025);

        // An unknown year falls back to the current calendar.
        $fallback = $this->get('/destinations?year=1999');
        $fallback->assertOk();
        $fallback->assertViewHas('year', 2026);
        $fallback->assertSee('2026 destination calendar');
        $fallback->assertDontSee('1999 destination calendar');

        // No destinations at all shows the empty state.
        DestinationMonth::query()->delete();
        $empty = $this->get('/destinations');
        $empty->assertOk();
        $empty->assertSee('No destinations have been published yet');
        $empty->assertViewHas('hasDestinations', false);
    }

    public function test_pilot_progress_and_annual_award_come_from_approved_landings_in_the_calendar_year(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 15, 12, 0, 0));

        $dtw = $this->airport('KDTW', 'Detroit Metropolitan Wayne County Airport', 'Detroit');
        $lax = $this->airport('KLAX', 'Los Angeles International Airport', 'Los Angeles');
        $hnl = $this->airport('PHNL', 'Daniel K. Inouye International Airport', 'Honolulu');

        $this->makeDestination(2026, 1, $lax);
        $this->makeDestination(2026, 2, $hnl);
        $this->makeDestination(2026, 12, $dtw);
        $this->makeDestination(2025, 1, $lax);

        $jamie = $this->pilot('Jamie Cole', 'jamie@example.test');
        $riley = $this->pilot('Riley Chen', 'riley@example.test');

        // Jamie lands at LAX in January 2026: January 2026 is complete.
        $this->pirep($dtw, $lax, [
            'pilot_id' => $jamie->id,
            'flight_date' => '2026-01-12',
        ]);

        // Pending and rejected reports never complete a month.
        $this->pirep($dtw, $hnl, [
            'pilot_id' => $jamie->id,
            'flight_date' => '2026-02-10',
            'status' => 'pending',
            'reviewed_at' => null,
        ]);
        $this->pirep($dtw, $hnl, [
            'pilot_id' => $jamie->id,
            'flight_date' => '2026-02-11',
            'status' => 'rejected',
            'reviewed_at' => null,
        ]);

        // Jamie lands at Detroit in December 2026: two of three destinations are done.
        $this->pirep($lax, $dtw, [
            'pilot_id' => $jamie->id,
            'flight_date' => '2026-12-03',
        ]);

        // Riley landed at LAX in January 2025: that earns the 2025 award only.
        $this->pirep($dtw, $lax, [
            'pilot_id' => $riley->id,
            'flight_date' => '2025-01-20',
        ]);

        // Reports with no pilot account never belong to a pilot.
        $this->pirep($dtw, $hnl, [
            'flight_date' => '2026-02-14',
        ]);

        $progress = app(DestinationProgress::class);

        $jamie2026 = $progress->forPilot($jamie, 2026);
        $this->assertSame(3, $jamie2026['total']);
        $this->assertSame(2, $jamie2026['completed']);
        $this->assertSame(1, $jamie2026['remaining']);
        $this->assertSame(66, $jamie2026['percent']);
        $this->assertFalse($jamie2026['earned']);
        $this->assertTrue($jamie2026['destinations'][0]['done']);
        $this->assertSame('2026-01-12', $jamie2026['destinations'][0]['flight_date']);
        $this->assertFalse($jamie2026['destinations'][1]['done']);
        $this->assertTrue($jamie2026['destinations'][2]['done']);

        $jamie2025 = $progress->forPilot($jamie, 2025);
        $this->assertSame(1, $jamie2025['total']);
        $this->assertSame(0, $jamie2025['completed']);
        $this->assertFalse($jamie2025['earned']);

        $rileyAwards = $progress->awardsForPilot($riley);
        $this->assertSame([2026, 2025], array_column($rileyAwards, 'year'));
        $this->assertSame(0, $rileyAwards[0]['completed']);
        $this->assertFalse($rileyAwards[0]['earned']);
        $this->assertSame(1, $rileyAwards[1]['completed']);
        $this->assertTrue($rileyAwards[1]['earned']);

        // Signed in, Jamie sees progress on the 2026 calendar and no award yet.
        $page = $this->actingAsPilot($jamie)->get('/destinations');
        $page->assertOk();
        $page->assertSee('Jamie Cole');
        $page->assertSee('2 of 3 destinations landed');
        $page->assertSee('1 to go');
        $page->assertSee('2 / 3 landed');
        $page->assertSee('Landed Jan 12');
        $page->assertSee('Not yet');
        $page->assertSee('1 destination left to complete the 2026 award.');
        $page->assertSee('0 / 1 landed');
        $page->assertDontSee('Earned');
        $page->assertDontSee('award earned');
        $page->assertViewHas('yearProgress', fn ($p) => $p['completed'] === 2 && $p['total'] === 3 && $p['earned'] === false);

        // A March landing at Honolulu does not complete February...
        $march = $this->pirep($dtw, $hnl, [
            'pilot_id' => $jamie->id,
            'flight_date' => '2026-03-01',
        ]);
        $this->assertFalse($progress->forPilot($jamie, 2026)['destinations'][1]['done']);
        $march->delete();

        // ...but an approved February landing does, completing all 2026 destinations.
        $this->pirep($dtw, $hnl, [
            'pilot_id' => $jamie->id,
            'flight_date' => '2026-02-18',
        ]);

        $complete = $progress->forPilot($jamie, 2026);
        $this->assertSame(3, $complete['completed']);
        $this->assertTrue($complete['earned']);
        $this->assertSame(100, $complete['percent']);

        $earnedPage = $this->actingAsPilot($jamie)->get('/destinations');
        $earnedPage->assertOk();
        $earnedPage->assertSee('3 of 3 destinations landed');
        $earnedPage->assertSee('2026 award earned');
        $earnedPage->assertSee('Earned');
        $earnedPage->assertSee('Unlocked by landing at every 2026 destination. Congratulations!');
        $earnedPage->assertSee('Landed Feb 18');
        $earnedPage->assertViewHas('yearProgress', fn ($p) => $p['completed'] === 3 && $p['earned'] === true);

        // The signed-in pilot record on /pilots shows the annual awards too.
        $record = $this->actingAsPilot($jamie)->get('/pilots');
        $record->assertOk();
        $record->assertSee('Destination of the Month awards');
        $record->assertSee('2026 Destination of the Month Award');
        $record->assertSee('2025 Destination of the Month Award');
        $record->assertSee('Unlocked by landing at every 2026 destination.');
        $record->assertSee('0 / 1 landed');
        $record->assertViewHas('destinationAwards', fn ($awards) => count($awards) === 2
            && $awards[0]['year'] === 2026
            && $awards[0]['earned'] === true
            && $awards[1]['year'] === 2025
            && $awards[1]['earned'] === false);

        // Another pilot sees their own record, not Jamie's.
        $rileyRecord = $this->actingAsPilot($riley)->get('/pilots');
        $rileyRecord->assertOk();
        $rileyRecord->assertSee('Riley Chen');
        $rileyRecord->assertViewHas('destinationAwards', fn ($awards) => $awards[0]['year'] === 2026
            && $awards[0]['earned'] === false
            && $awards[1]['year'] === 2025
            && $awards[1]['earned'] === true);
    }

    public function test_disabling_the_destination_module_hides_its_pages_navigation_and_pilot_record_section(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 15, 12, 0, 0));

        $admin = $this->admin();
        $dtw = $this->airport('KDTW', 'Detroit Metropolitan Wayne County Airport', 'Detroit');
        $lax = $this->airport('KLAX', 'Los Angeles International Airport', 'Los Angeles');
        $this->makeDestination(2026, 12, $lax);

        $jamie = $this->pilot('Jamie Cole', 'jamie@example.test');
        $this->pirep($dtw, $lax, [
            'pilot_id' => $jamie->id,
            'flight_date' => '2026-12-05',
        ]);

        // While enabled, the module is live in navigation and on the pilot record.
        $this->get('/destinations')->assertOk();
        $this->get('/')->assertOk()->assertSee(route('destinations.index'), false);
        $this->actingAsPilot($jamie)->get('/pilot')->assertOk()->assertSee(route('destinations.index'), false);
        $this->actingAsPilot($jamie)->get('/pilots')->assertOk()->assertSee('Destination of the Month awards');

        $this->actingAs($admin, 'web')
            ->post(route('admin.modules.disable', 'destinations'))
            ->assertRedirect(route('admin.modules.index'))
            ->assertSessionHas('success');

        $manager = app(ModuleManager::class);
        $this->assertFalse($manager->isEnabled('destinations'));

        // Public page, admin page and navigation links are gated.
        $this->get('/destinations')->assertNotFound();
        $this->actingAs($admin, 'web')->get('/admin/destinations')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee(route('destinations.index'), false);
        $this->actingAsPilot($jamie)->get('/pilot')->assertOk()->assertDontSee(route('destinations.index'), false);
        $this->actingAsPilot($jamie)
            ->get('/pilots')
            ->assertOk()
            ->assertDontSee('Destination of the Month awards')
            ->assertViewHas('destinationAwards', null);

        // Data is kept while the module is disabled.
        $this->assertDatabaseHas('destination_months', ['year' => 2026, 'month' => 12, 'airport_id' => $lax->id]);

        $this->actingAs($admin, 'web')
            ->post(route('admin.modules.enable', 'destinations'))
            ->assertRedirect(route('admin.modules.index'))
            ->assertSessionHas('success');

        $this->assertTrue($manager->isEnabled('destinations'));
        $this->get('/destinations')->assertOk()->assertSee('KLAX');
        $this->actingAs($admin, 'web')->get('/admin/destinations')->assertOk()->assertSee('KLAX');
    }
}
