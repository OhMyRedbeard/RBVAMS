<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Pilot;
use App\Models\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UnifiedAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_register_a_pilot_account_and_is_signed_in(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Create your pilot account')
            ->assertSee('Join the crew');

        $response = $this->post(route('register.store'), [
            'name' => '  Jamie Cole  ',
            'email' => ' Jamie@Example.Test ',
            'password' => 'Secret#123',
            'password_confirmation' => 'Secret#123',
            'is_admin' => '1',
        ]);

        $pilot = Pilot::query()->where('email', 'jamie@example.test')->firstOrFail();

        $response->assertRedirect(route('pilot.dashboard'))->assertSessionHas('success');
        $this->assertSame('Jamie Cole', $pilot->name);
        $this->assertTrue($pilot->is_active);
        $this->assertFalse($pilot->is_admin);
        $this->assertTrue(Hash::check('Secret#123', $pilot->password));
        $this->assertAuthenticatedAs($pilot, 'pilot');

        $this->get(route('pilot.dashboard'))->assertOk()->assertSee('Pilot tools');
        $this->get(route('register'))->assertRedirect(route('pilot.dashboard'));
    }

    public function test_registration_validates_input_and_blocks_duplicate_emails(): void
    {
        $admin = $this->admin();

        $this->from(route('register'))->post(route('register.store'), [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertRedirect(route('register'))->assertSessionHasErrors(['name', 'email', 'password']);

        $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Copy Cat',
            'email' => $admin->email,
            'password' => 'Secret#123',
            'password_confirmation' => 'Secret#123',
        ])->assertRedirect(route('register'))->assertSessionHasErrors('email');

        $this->assertSame(1, Pilot::query()->count());
        $this->assertGuest('pilot');
    }

    public function test_registration_is_throttled_after_repeated_attempts(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->from(route('register'))->post(route('register.store'), [
                'name' => '',
                'email' => 'not-an-email',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])->assertRedirect(route('register'));
        }

        $this->from(route('register'))->post(route('register.store'), [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertStatus(429);

        $this->assertSame(0, Pilot::query()->count());
    }

    public function test_guest_pages_link_to_registration_and_hide_the_admin_entry(): void
    {
        $this->get(route('pilot.login'))
            ->assertOk()
            ->assertSee('Create a pilot account')
            ->assertSee(route('register'), false);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Create pilot account')
            ->assertSee(route('register'), false)
            ->assertDontSee('rb-nav-admin', false)
            ->assertDontSee(route('admin.dashboard'), false);
    }

    public function test_admin_uses_the_same_login_for_the_pilot_center_and_booking(): void
    {
        $admin = $this->admin();

        $this->from(route('pilot.login'))->post(route('pilot.login.attempt'), [
            'email' => strtoupper($admin->email),
            'password' => 'password',
        ])->assertRedirect(route('pilot.dashboard'));

        $this->assertAuthenticatedAs($admin, 'pilot');

        $this->get(route('pilot.dashboard'))->assertOk()->assertSee('Pilot tools');
        $this->get(route('book.index'))->assertOk();

        $from = $this->airport('KDTW');
        $to = $this->airport('KDCA');
        $airframe = $this->airframe('B738', 160, 3000);

        Schedule::query()->create([
            'departure_airport_id' => $from->id,
            'arrival_airport_id' => $to->id,
            'distance_nm' => 360,
            'base_fare' => '59.00',
        ]);

        $this->post(route('book.store'), [
            'airframe_type_id' => $airframe->id,
            'departure' => 'KDTW',
            'arrival' => 'KDCA',
        ])->assertRedirect();

        $booking = Booking::query()->firstOrFail();
        $this->assertSame($admin->id, (int) $booking->pilot_id);
    }

    public function test_admin_login_requires_an_active_admin_and_pilots_get_403_on_admin_pages(): void
    {
        $admin = $this->admin();
        $pilot = $this->pilot('Jamie Cole', 'jamie@example.test');

        // A regular pilot cannot sign in through the admin form.
        $this->from(route('admin.login'))->post(route('admin.login.attempt'), [
            'email' => $pilot->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.login'))->assertSessionHasErrors('email');
        $this->assertGuest('pilot');

        // A signed-in pilot gets 403 on every admin page and admin action.
        $this->actingAsPilot($pilot);

        foreach ([
            '/admin',
            '/admin/pilots',
            '/admin/admins',
            '/admin/appearance',
            '/admin/settings',
            '/admin/tours',
            '/admin/events',
            '/admin/awards',
            '/admin/destinations',
        ] as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->post(route('admin.view-as-user.start'))->assertForbidden();
        $this->post(route('admin.modules.disable', 'tours'))->assertForbidden();

        $this->logout();

        // The same admin account signs in at the admin form and can also book.
        $this->post(route('admin.login.attempt'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'pilot');
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('book.index'))->assertOk();

        // Inactive admins cannot sign in at either form.
        $admin->forceFill(['is_active' => false])->save();
        $this->logout();

        $this->from(route('admin.login'))->post(route('admin.login.attempt'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.login'))->assertSessionHasErrors('email');
        $this->assertGuest('pilot');

        $this->from(route('pilot.login'))->post(route('pilot.login.attempt'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('pilot.login'))->assertSessionHasErrors('email');
        $this->assertGuest('pilot');

        // An inactive admin with an existing session is signed out of admin pages.
        $this->actingAsPilot($admin)->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->assertGuest('pilot');
    }

    public function test_admin_can_preview_the_site_as_a_regular_user_and_return_to_admin(): void
    {
        $admin = $this->admin();

        // The admin sees the admin entry points and the View As User button.
        $this->actingAs($admin)->get(route('home'))
            ->assertOk()
            ->assertSee('rb-nav-admin', false)
            ->assertSee(route('admin.dashboard'), false);
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('View As User')
            ->assertSee(route('admin.view-as-user.start'), false);

        // Start the preview: it redirects to the public home page with a preview bar.
        $this->actingAs($admin)->post(route('admin.view-as-user.start'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('admin.view_as_user', true);

        $preview = $this->actingAs($admin)->get(route('home'));
        $preview->assertOk();
        $preview->assertSee('Viewing as a user');
        $preview->assertSee('Return to admin');
        $preview->assertSee(route('admin.view-as-user.stop'), false);
        $preview->assertSee('Pilot sign in');
        $preview->assertSee(route('register'), false);
        $preview->assertDontSee('rb-nav-admin', false);
        $preview->assertDontSee('href="'.route('admin.dashboard').'"', false);
        $preview->assertDontSee('Sign out');
        $preview->assertDontSee('Pilot center');

        // Public pages and pilot-only pages treat the admin as a guest during preview.
        $this->actingAs($admin)->get(route('pilots.index'))
            ->assertOk()
            ->assertSee('Create account');
        $this->actingAs($admin)->get(route('pilot.dashboard'))->assertRedirect(route('pilot.login'));
        $this->actingAs($admin)->get(route('book.index'))->assertRedirect(route('pilot.login'));

        // Pilot-only redirects do not end the preview.
        $this->actingAs($admin)->get(route('home'))->assertSee('Viewing as a user');

        // Return to admin ends the preview.
        $this->actingAs($admin)->post(route('admin.view-as-user.stop'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionMissing('admin.view_as_user');

        $this->actingAs($admin)->get(route('home'))
            ->assertOk()
            ->assertDontSee('Viewing as a user')
            ->assertSee('rb-nav-admin', false);

        // Any admin page ends an active preview.
        $this->actingAs($admin)->post(route('admin.view-as-user.start'))->assertSessionHas('admin.view_as_user', true);
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSessionMissing('admin.view_as_user');
        $this->actingAs($admin)->get(route('home'))
            ->assertOk()
            ->assertDontSee('Viewing as a user');
    }

    public function test_administrators_page_manages_admin_access_without_deleting_accounts(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.admins.store'), [
            'name' => 'Morgan Lee',
            'email' => ' Morgan@Example.Test ',
            'password' => 'Secret#123',
            'password_confirmation' => 'Secret#123',
        ])->assertRedirect(route('admin.admins.index'))->assertSessionHas('success');

        $second = Pilot::query()->where('email', 'morgan@example.test')->firstOrFail();
        $this->assertTrue($second->is_admin);
        $this->assertTrue($second->is_active);

        $this->actingAs($admin)->get(route('admin.admins.index'))
            ->assertOk()
            ->assertSee('Morgan Lee')
            ->assertSee('Remove admin access')
            ->assertDontSee('Delete');

        // An admin cannot remove their own admin access.
        $this->actingAs($admin)->delete(route('admin.admins.destroy', $admin))
            ->assertRedirect(route('admin.admins.index'))
            ->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->is_admin);

        // Admins cannot be deleted from the Pilots page.
        $this->actingAs($admin)->delete(route('admin.pilots.destroy', $second))
            ->assertRedirect(route('admin.pilots.index'))
            ->assertSessionHas('error');
        $this->assertNotNull($second->fresh());

        // Removing admin access keeps the pilot account and its sign-in.
        $this->actingAs($admin)->delete(route('admin.admins.destroy', $second))
            ->assertRedirect(route('admin.admins.index'))
            ->assertSessionHas('success');

        $second->refresh();
        $this->assertFalse($second->is_admin);
        $this->assertTrue($second->is_active);

        // Non-admin accounts are not found on the admin management pages.
        $this->actingAs($admin)->get(route('admin.admins.edit', $second))->assertNotFound();

        // The demoted account can still sign in as a pilot.
        $this->logout();
        $this->post(route('pilot.login.attempt'), [
            'email' => $second->email,
            'password' => 'Secret#123',
        ])->assertRedirect(route('pilot.dashboard'));
        $this->assertAuthenticatedAs($second, 'pilot');
    }
}
