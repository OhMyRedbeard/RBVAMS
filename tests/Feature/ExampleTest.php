<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render_on_a_fresh_database(): void
    {
        $this->get('/')->assertOk()->assertSee('theme-assets/css/theme.css', false);
        $this->get('/schedules')->assertOk();
        $this->get('/downloads')->assertOk();
        $this->get('/pilots')->assertOk();
        $this->get('/events')->assertOk();
        $this->get('/tours')->assertOk();
        $this->get('/awards')->assertOk();
        $this->get('/admin/login')->assertOk();
        $this->get('/pilot/login')->assertOk();

        // Booking and filing a PIREP need a pilot account now.
        $this->get('/book')->assertRedirect(route('pilot.login'));
        $this->get('/pireps/new')->assertRedirect(route('pilot.login'));
    }
}
