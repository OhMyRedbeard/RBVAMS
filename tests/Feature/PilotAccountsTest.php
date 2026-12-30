<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Pilot;
use App\Models\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PilotAccountsTest extends TestCase
{
    use RefreshDatabase;

    private function bookingFor(Pilot $pilot): Booking
    {
        $from = $this->airport('KDTW');
        $to = $this->airport('KDCA');
        $airframe = $this->airframe('B738', 160, 3000);
        $schedule = Schedule::query()->create([
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'distance_nm' => 360,
            'base_fare' => '59.00',
        ]);
        $class = $airframe->classesForType('passenger')->firstOrFail();

        return Booking::query()->create([
            'pilot_id' => $pilot->id,
            'flight_number' => $schedule->flight_number,
            'schedule_id' => $schedule->id,
            'airframe_type_id' => $airframe->id,
            'airframe_name' => $airframe->full_name,
            'airframe_class_id' => $class->id,
            'fare_code' => $class->code,
            'fare_name' => $class->name,
            'fare_price' => $class->price,
            'fare_type' => 'passenger',
            'fare_unit' => $class->unit(),
            'class_capacity' => $airframe->totalCapacity(),
        ]);
    }

    public function test_admin_can_create_and_edit_pilot_accounts(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.pilots.index'))->assertOk()->assertSee('Pilot accounts');
        $this->actingAs($admin)->get(route('admin.pilots.create'))->assertOk()->assertSee('Add pilot');

        $response = $this->actingAs($admin)->post(route('admin.pilots.store'), [
            'name' => 'Jamie Cole',
            'email' => ' Jamie@Example.Test ',
            'password' => 'Secret#123',
            'password_confirmation' => 'Secret#123',
            'is_active' => '1',
        ]);

        $pilot = Pilot::query()->where('email', 'jamie@example.test')->firstOrFail();
        $response->assertRedirect(route('admin.pilots.edit', $pilot))->assertSessionHas('success');

        $this->assertSame('Jamie Cole', $pilot->name);
        $this->assertTrue($pilot->is_active);
        $this->assertSame(64, strlen($pilot->api_key));
        $this->assertTrue(Hash::check('Secret#123', $pilot->password));
        $this->assertNotSame('Secret#123', $pilot->password);

        // Duplicate email and mismatched password confirmation are rejected.
        $this->actingAs($admin)->from(route('admin.pilots.create'))->post(route('admin.pilots.store'), [
            'name' => 'Someone Else',
            'email' => 'jamie@example.test',
            'password' => 'Secret#123',
            'password_confirmation' => 'Different#123',
            'is_active' => '1',
        ])->assertRedirect(route('admin.pilots.create'))->assertSessionHasErrors(['email', 'password']);

        $this->assertSame(2, Pilot::query()->count()); // the admin account plus Jamie

        // The edit page shows the pilot's WingACARS API key for copying.
        $this->actingAs($admin)
            ->get(route('admin.pilots.edit', $pilot))
            ->assertOk()
            ->assertSee('WingACARS API key')
            ->assertSee($pilot->api_key);

        // Search finds by name or email.
        $this->actingAs($admin)->get(route('admin.pilots.index', ['q' => 'jamie@example']))
            ->assertOk()
            ->assertSee('Jamie Cole')
            ->assertDontSee('No pilots match that search');
    }

    public function test_admin_can_update_pilot_without_replacing_password_and_toggle_active(): void
    {
        $admin = $this->admin();
        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');
        $originalHash = $pilot->password;

        $this->actingAs($admin)->from(route('admin.pilots.edit', $pilot))->put(route('admin.pilots.update', $pilot), [
            'name' => 'Jamie C.',
            'email' => 'Jamie.New@Example.test',
            'password' => '',
            'password_confirmation' => '',
            'is_active' => '1',
        ])->assertRedirect(route('admin.pilots.edit', $pilot))->assertSessionHas('success');

        $pilot->refresh();
        $this->assertSame('Jamie C.', $pilot->name);
        $this->assertSame('jamie.new@example.test', $pilot->email);
        $this->assertTrue($pilot->is_active);
        $this->assertSame($originalHash, $pilot->password);
        $this->assertTrue(Hash::check('password', $pilot->password));

        // A new password and inactive status are saved.
        $this->actingAs($admin)->put(route('admin.pilots.update', $pilot), [
            'name' => 'Jamie C.',
            'email' => 'jamie.new@example.test',
            'password' => 'NewPass#123',
            'password_confirmation' => 'NewPass#123',
            'is_active' => '0',
        ])->assertRedirect(route('admin.pilots.edit', $pilot))->assertSessionHas('success');

        $pilot->refresh();
        $this->assertFalse($pilot->is_active);
        $this->assertTrue(Hash::check('NewPass#123', $pilot->password));

        // Duplicate email on update is rejected, ignoring the pilot's own email.
        $other = $this->pilot('Riley Chen', 'riley@example.test');
        $this->actingAs($admin)->from(route('admin.pilots.edit', $pilot))->put(route('admin.pilots.update', $pilot), [
            'name' => 'Jamie C.',
            'email' => 'riley@example.test',
            'password' => '',
            'password_confirmation' => '',
            'is_active' => '1',
        ])->assertSessionHasErrors('email');
        $this->assertSame('jamie.new@example.test', $pilot->fresh()->email);

        $this->actingAs($admin)->put(route('admin.pilots.update', $pilot), [
            'name' => 'Jamie C.',
            'email' => 'jamie.new@example.test',
            'password' => '',
            'password_confirmation' => '',
            'is_active' => '1',
        ])->assertSessionHas('success');
        $this->assertTrue($pilot->fresh()->is_active);
        $this->assertNotNull($other->fresh());
    }

    public function test_admin_can_regenerate_api_key_and_delete_pilot_keeping_history(): void
    {
        $admin = $this->admin();
        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');
        $oldKey = $pilot->api_key;

        $this->actingAs($admin)
            ->from(route('admin.pilots.edit', $pilot))
            ->post(route('admin.pilots.api-key', $pilot))
            ->assertRedirect(route('admin.pilots.edit', $pilot))
            ->assertSessionHas('success');

        $pilot->refresh();
        $this->assertNotSame($oldKey, $pilot->api_key);
        $this->assertSame(64, strlen($pilot->api_key));
        $this->assertNull(Pilot::findByApiKey($oldKey));
        $this->assertSame($pilot->id, Pilot::findByApiKey($pilot->api_key)?->id);

        // Deleting the account keeps PIREPs and bookings with their snapshots.
        $from = $this->airport('KDTW');
        $to = $this->airport('KDCA');
        $booking = $this->bookingFor($pilot);
        $pirep = $this->pirep($from, $to, [
            'pilot_id' => $pilot->id,
            'pilot_name' => $pilot->name,
            'pilot_email' => $pilot->email,
        ]);
        $booking->forceFill(['pirep_id' => $pirep->id])->save();

        $this->actingAs($admin)
            ->delete(route('admin.pilots.destroy', $pilot))
            ->assertRedirect(route('admin.pilots.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('pilots', ['id' => $pilot->id]);
        $this->assertDatabaseHas('pireps', [
            'id' => $pirep->id,
            'pilot_id' => null,
            'pilot_name' => 'Jamie Cole',
            'pilot_email' => 'jamie@example.test',
        ]);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'pilot_id' => null]);
    }

    public function test_pilot_login_and_logout_flow_handles_inactive_and_wrong_credentials(): void
    {
        $active = $this->pilot('Jamie Cole', 'jamie@example.test');
        $inactive = $this->pilot('Inactive Pilot', 'inactive@example.test', ['is_active' => false]);

        $this->get(route('pilot.login'))->assertOk()->assertSee('Pilot sign in');

        $this->from(route('pilot.login'))->post(route('pilot.login.attempt'), [
            'email' => 'inactive@example.test',
            'password' => 'password',
        ])->assertRedirect(route('pilot.login'))->assertSessionHasErrors([
            'email' => 'This pilot account is inactive. Contact an airline administrator.',
        ]);
        $this->assertGuest('pilot');

        $this->from(route('pilot.login'))->post(route('pilot.login.attempt'), [
            'email' => 'jamie@example.test',
            'password' => 'wrong-password',
        ])->assertRedirect(route('pilot.login'))->assertSessionHasErrors([
            'email' => 'Those credentials do not match our records.',
        ]);
        $this->assertGuest('pilot');

        $this->post(route('pilot.login.attempt'), [
            'email' => ' Jamie@Example.Test ',
            'password' => 'password',
            'remember' => '1',
        ])->assertRedirect(route('pilot.dashboard'));
        $this->assertAuthenticatedAs($active, 'pilot');

        // A signed-in pilot visiting the login page goes to the pilot center.
        $this->get(route('pilot.login'))->assertRedirect(route('pilot.dashboard'));

        $this->post(route('pilot.logout'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('success');
        $this->assertGuest('pilot');

        $this->assertNotNull($inactive);
    }

    public function test_pilot_login_is_throttled_after_repeated_failures(): void
    {
        $this->pilot('Jamie Cole', 'jamie@example.test');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from(route('pilot.login'))->post(route('pilot.login.attempt'), [
                'email' => 'jamie@example.test',
                'password' => 'wrong-password',
            ])->assertRedirect(route('pilot.login'))->assertSessionHasErrors([
                'email' => 'Those credentials do not match our records.',
            ]);
        }

        $this->from(route('pilot.login'))->post(route('pilot.login.attempt'), [
            'email' => 'jamie@example.test',
            'password' => 'password',
        ])->assertRedirect(route('pilot.login'))->assertSessionHasErrors('email');

        $this->assertGuest('pilot');
        $this->assertStringContainsString(
            'Too many login attempts.',
            (string) session('errors')->first('email'),
        );
    }

    public function test_deactivating_a_pilot_ends_their_existing_web_session(): void
    {
        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');

        $this->actingAsPilot($pilot)->get(route('pilot.dashboard'))->assertOk();

        $pilot->forceFill(['is_active' => false])->save();
        $fresh = $pilot->fresh();

        $this->actingAs($fresh, 'pilot')
            ->get(route('pilot.dashboard'))
            ->assertRedirect(route('pilot.login'))
            ->assertSessionHasErrors([
                'email' => 'This pilot account is inactive. Contact an airline administrator.',
            ]);

        $this->assertGuest('pilot');

        $this->actingAs($fresh, 'pilot')->get(route('book.index'))->assertRedirect(route('pilot.login'));
        $this->assertGuest('pilot');
    }

    public function test_pilot_portal_pages_require_sign_in_and_dashboard_shows_key_and_stats(): void
    {
        foreach ([
            route('pilot.dashboard'),
            route('pilot.bookings.index'),
            route('pilot.profile.edit'),
            route('book.index'),
            route('pireps.create'),
        ] as $url) {
            $this->get($url)->assertRedirect(route('pilot.login'));
        }

        $this->post(route('book.store'), [])->assertRedirect(route('pilot.login'));
        $this->post(route('pireps.store'), [])->assertRedirect(route('pilot.login'));

        // Admin routes still send guests to the administrator login.
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));

        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');
        $from = $this->airport('KDTW');
        $to = $this->airport('KDCA');
        $this->pirep($from, $to, [
            'pilot_id' => $pilot->id,
            'pilot_name' => $pilot->name,
            'pilot_email' => $pilot->email,
            'flight_time_minutes' => 95,
            'distance_nm' => 360,
        ]);

        $dashboard = $this->actingAsPilot($pilot)->get(route('pilot.dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('Welcome back, Jamie Cole.');
        $dashboard->assertSee('WingACARS connection');
        $dashboard->assertSee($pilot->api_key);
        $dashboard->assertSee('Regenerate API key');
        $dashboard->assertSee(route('pilot.bookings.index'), false);
        $dashboard->assertSee(route('pilot.profile.edit'), false);

        $this->actingAsPilot($pilot)->get(route('pilot.bookings.index'))
            ->assertOk()
            ->assertSee('My bookings');
        $this->actingAsPilot($pilot)->get(route('pilot.profile.edit'))
            ->assertOk()
            ->assertSee('Account details')
            ->assertSee('jamie@example.test');
    }

    public function test_pilot_can_regenerate_api_key_and_update_profile(): void
    {
        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');
        $oldKey = $pilot->api_key;

        $this->actingAsPilot($pilot)
            ->from(route('pilot.dashboard'))
            ->post(route('pilot.api-key.regenerate'))
            ->assertRedirect(route('pilot.dashboard'))
            ->assertSessionHas('success');

        $pilot->refresh();
        $this->assertNotSame($oldKey, $pilot->api_key);
        $this->assertSame(64, strlen($pilot->api_key));
        $this->assertNull(Pilot::findByApiKey($oldKey));
        $this->assertSame($pilot->id, Pilot::findByApiKey($pilot->api_key)?->id);

        // Update name and email without changing the password.
        $this->actingAsPilot($pilot)->put(route('pilot.profile.update'), [
            'name' => 'Jamie Updated',
            'email' => 'Jamie.Updated@Example.test',
        ])->assertRedirect(route('pilot.profile.edit'))->assertSessionHas('success');

        $pilot->refresh();
        $this->assertSame('Jamie Updated', $pilot->name);
        $this->assertSame('jamie.updated@example.test', $pilot->email);
        $this->assertTrue(Hash::check('password', $pilot->password));

        // A new password needs the correct current password.
        $this->actingAsPilot($pilot)->from(route('pilot.profile.edit'))->put(route('pilot.profile.update'), [
            'name' => 'Jamie Updated',
            'email' => 'jamie.updated@example.test',
            'current_password' => 'wrong-password',
            'password' => 'NewPass#123',
            'password_confirmation' => 'NewPass#123',
        ])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('password', $pilot->fresh()->password));

        // Omitting the current password when setting a new one fails too.
        $this->actingAsPilot($pilot)->from(route('pilot.profile.edit'))->put(route('pilot.profile.update'), [
            'name' => 'Jamie Updated',
            'email' => 'jamie.updated@example.test',
            'password' => 'NewPass#123',
            'password_confirmation' => 'NewPass#123',
        ])->assertSessionHasErrors('current_password');

        $this->actingAsPilot($pilot)->put(route('pilot.profile.update'), [
            'name' => 'Jamie Updated',
            'email' => 'jamie.updated@example.test',
            'current_password' => 'password',
            'password' => 'NewPass#123',
            'password_confirmation' => 'NewPass#123',
        ])->assertRedirect(route('pilot.profile.edit'))->assertSessionHas('success');

        $pilot->refresh();
        $this->assertTrue(Hash::check('NewPass#123', $pilot->password));

        // The new password signs in after signing out.
        $this->post(route('pilot.logout'))->assertRedirect(route('home'));
        $this->assertGuest('pilot');

        $this->post(route('pilot.login.attempt'), [
            'email' => 'jamie.updated@example.test',
            'password' => 'NewPass#123',
        ])->assertRedirect(route('pilot.dashboard'));
        $this->assertAuthenticatedAs($pilot, 'pilot');
    }

    public function test_pilot_cannot_view_another_pilots_booking_and_public_roster_hides_inactive_pilots(): void
    {
        $jamie = $this->pilot('Jamie Cole', 'jamie@example.test');
        $riley = $this->pilot('Riley Chen', 'riley@example.test');
        $hidden = $this->pilot('Hidden Pilot', 'hidden@example.test', ['is_active' => false]);
        $booking = $this->bookingFor($jamie);

        $this->actingAsPilot($jamie)->get(route('book.show', $booking->reference))
            ->assertOk()
            ->assertSee($booking->reference);

        $this->actingAsPilot($riley)->get(route('book.show', $booking->reference))->assertNotFound();

        $this->actingAsPilot($riley)->get(route('pilot.bookings.index'))
            ->assertOk()
            ->assertDontSee($booking->reference);

        // Public roster shows active accounts only and never leaks emails or API keys.
        $roster = $this->get('/pilots');
        $roster->assertOk();
        $roster->assertSee('Jamie Cole');
        $roster->assertSee('Riley Chen');
        $roster->assertDontSee('Hidden Pilot');
        $roster->assertDontSee('jamie@example.test');
        $roster->assertDontSee('riley@example.test');
        $roster->assertDontSee($jamie->api_key);
        $roster->assertDontSee($hidden->api_key);
        $roster->assertDontSee('name="pilot"', false);
    }
}
