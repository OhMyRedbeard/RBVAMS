<?php

namespace Tests\Feature;

use App\Services\Appearance;
use App\Services\Settings;
use App\Support\Color;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AppearanceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function palette(array $overrides = []): array
    {
        return array_merge([
            'primary' => '#c8102e',
            'dark' => '#061321',
            'background' => '#f6f2eb',
            'surface' => '#fffdf9',
            'text' => '#132435',
            'highlight' => '#f1b24b',
        ], $overrides);
    }

    public function test_home_uses_the_base_theme_by_default(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('theme-assets/css/theme.css', false);
        $response->assertSee('--rb-accent: #c8102e', false);
        $response->assertSee('without the bloat.');
        $response->assertSee('hero-sky.svg', false);
        $response->assertDontSee('ThemeManager', false);
    }

    public function test_a_light_header_colour_switches_navigation_and_surface_ink_to_dark(): void
    {
        // The default dark header keeps white ink and the gold highlight.
        $default = $this->get('/');
        $default->assertOk();
        $default->assertSee('--rb-on-dark: #ffffff', false);
        $default->assertSee('--rb-on-dark-gold: #f1b24b', false);

        $this->actingAs($this->admin())->put(route('admin.appearance.update'), [
            'colors' => $this->palette(['dark' => '#e9e4da']),
        ])->assertRedirect(route('admin.appearance.edit'))->assertSessionHas('success');

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('--rb-navy-950: #e9e4da', false);
        $home->assertSee('--rb-on-dark: #0b1b2b', false);
        $home->assertSee('--rb-on-dark-soft:', false);
        $home->assertSee('--rb-on-dark-muted:', false);
        $home->assertSee('--rb-on-dark-line: rgba(11, 27, 43, 0.16)', false);
        $home->assertSee('--rb-on-dark-hover: rgba(11, 27, 43, 0.08)', false);

        // Body ink, muted ink and the highlight all stay readable on the light header.
        $css = app(Appearance::class)->cssVariables();
        $this->assertSame(1, preg_match('/--rb-on-dark-gold: (#[0-9a-f]{6})/', $css, $gold));
        $this->assertSame('#0b1b2b', Color::contrastText('#e9e4da'));
        $this->assertGreaterThanOrEqual(7.0, Color::contrastRatio('#0b1b2b', '#e9e4da'));
        $this->assertGreaterThanOrEqual(4.5, Color::contrastRatio('#15283a', '#e9e4da'));
        $this->assertGreaterThanOrEqual(4.5, Color::contrastRatio($gold[1], '#e9e4da'));

        // The live preview swatch page shows the same light header palette.
        $this->get(route('admin.appearance.edit'))->assertOk()->assertSee('--pv-on-dark: #0b1b2b', false)->assertSee('--pv-on-dark-gold:', false);

        // Mid-tone header colours keep the muted, faint and highlight tokens at AA contrast.
        $this->actingAs($this->admin())->put(route('admin.appearance.update'), [
            'colors' => $this->palette(['dark' => '#6b7280']),
        ])->assertRedirect(route('admin.appearance.edit'));

        $this->get('/')->assertOk();
        $midCss = app(Appearance::class)->cssVariables();

        foreach (['--rb-on-dark-soft', '--rb-on-dark-muted', '--rb-on-dark-faint', '--rb-on-dark-gold'] as $token) {
            $this->assertSame(1, preg_match('/'.preg_quote($token, '/').': (#[0-9a-f]{6})/', $midCss, $match), $token);
            $this->assertGreaterThanOrEqual(4.5, Color::contrastRatio($match[1], '#6b7280'), $token);
        }

        // A mid grey needs pure black ink, because neither white nor dark navy reaches 4.5:1.
        $this->assertSame('#000000', Color::contrastText('#808080'));
        $this->assertGreaterThanOrEqual(4.5, Color::contrastRatio(Color::contrastText('#808080'), '#808080'));
    }

    public function test_admin_can_save_colors_wording_and_custom_css(): void
    {
        $payload = [
            'colors' => $this->palette(['primary' => '#0a7cff', 'dark' => '#111827', 'highlight' => '#ffcc00']),
            'wording_home_hero_kicker' => 'Test Crew · Est. 2026',
            'wording_home_hero_title' => "Line one\nLine two",
            'wording_airline_tagline' => 'A brand new catchphrase.',
            'wording_home_cta_title' => 'Let us go flying',
            'wording_site_description' => 'A lean test airline.',
            'wording_footer_text' => 'Blue skies and tail winds.',
            'custom_css' => ':root { --rb-radius: 2rem; }',
        ];

        $this->actingAs($this->admin())
            ->put(route('admin.appearance.update'), $payload)
            ->assertRedirect(route('admin.appearance.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('settings', ['key' => 'appearance.color.primary', 'value' => '#0a7cff']);
        $this->assertDatabaseHas('settings', ['key' => 'home.hero_title', 'value' => "Line one\nLine two"]);

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('--rb-accent: #0a7cff', false);
        $home->assertSee('--rb-gold: #ffcc00', false);
        $home->assertSee('--rb-highlight-ink:', false);
        $home->assertSee('Test Crew · Est. 2026');
        $home->assertSee('Line one<br><span>Line two</span>', false);
        $home->assertSee('A brand new catchphrase.');
        $home->assertSee('Let us go flying');
        $home->assertSee('Blue skies and tail winds.');
        $home->assertSee('--rb-radius: 2rem;', false);

        // The wording and palette also drive the meta description and footer.
        $this->get('/schedules')->assertOk()->assertSee('A lean test airline.');
    }

    public function test_short_hex_colours_are_expanded_and_invalid_colours_are_rejected(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.appearance.update'), [
                'colors' => $this->palette(['primary' => '#AbC']),
            ])
            ->assertRedirect(route('admin.appearance.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('settings', ['key' => 'appearance.color.primary', 'value' => '#aabbcc']);

        $this->actingAs($admin)
            ->from(route('admin.appearance.edit'))
            ->put(route('admin.appearance.update'), [
                'colors' => $this->palette(['primary' => 'red']),
            ])
            ->assertRedirect(route('admin.appearance.edit'))
            ->assertSessionHasErrors('colors.primary');

        $this->assertDatabaseHas('settings', ['key' => 'appearance.color.primary', 'value' => '#aabbcc']);
    }

    public function test_custom_css_cannot_break_out_of_the_style_block(): void
    {
        $admin = $this->admin();
        $variants = [
            'body { color: red; } </style/><script>alert(1)</script>',
            'body { color: red; } </style x><script>alert(2)</script>',
            'body { color: red; } </style/ ><script>alert(3)</script>',
            'body { color: red; } </st</style>yle><script>alert(4)</script>',
            'body { color: red; } </STYLE   data-x="1"><script>alert(5)</script>',
        ];

        foreach ($variants as $css) {
            $this->actingAs($admin)
                ->put(route('admin.appearance.update'), [
                    'colors' => $this->palette(),
                    'custom_css' => $css,
                ])
                ->assertRedirect(route('admin.appearance.edit'))
                ->assertSessionHas('success');

            app(Settings::class)->flush();
            $saved = app(Appearance::class)->customCss();
            $this->assertStringNotContainsStringIgnoringCase('</style', $saved);
            $this->assertStringContainsString('body { color: red; }', $saved);

            $this->get('/')->assertOk()->assertSee('body { color: red; }', false);
        }
    }

    public function test_nested_colour_input_is_rejected_without_a_server_error(): void
    {
        $colors = $this->palette();
        $colors['primary'] = ['not', 'a', 'string'];

        $this->actingAs($this->admin())
            ->from(route('admin.appearance.edit'))
            ->put(route('admin.appearance.update'), ['colors' => $colors])
            ->assertRedirect(route('admin.appearance.edit'))
            ->assertSessionHasErrors('colors.primary');

        $this->assertDatabaseMissing('settings', ['key' => 'appearance.color.primary']);

        $this->actingAs($this->admin())
            ->from(route('admin.appearance.edit'))
            ->put(route('admin.appearance.update'), ['colors' => 'primary'])
            ->assertRedirect(route('admin.appearance.edit'))
            ->assertSessionHasErrors('colors.primary');
    }

    public function test_admin_can_upload_brand_images_and_they_render_publicly(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $response = $this->actingAs($admin)->put(route('admin.appearance.update'), [
            'colors' => $this->palette(['primary' => '#125ca8']),
            'custom_css' => '</style><script>alert(1)</script>',
            'logo' => UploadedFile::fake()->image('logo.png', 300, 100),
            'hero_image' => UploadedFile::fake()->image('hero.jpg', 1200, 600),
            'favicon' => UploadedFile::fake()->image('favicon.png', 64, 64),
        ]);

        $response->assertRedirect(route('admin.appearance.edit'))->assertSessionHas('success');

        $settings = app(Settings::class);
        $settings->flush();

        $logo = $settings->get('appearance.logo');
        $hero = $settings->get('appearance.hero_image');
        $favicon = $settings->get('appearance.favicon');

        $this->assertNotEmpty($logo);
        $this->assertNotEmpty($hero);
        $this->assertNotEmpty($favicon);
        Storage::disk('public')->assertExists('appearance/'.$logo);
        Storage::disk('public')->assertExists('appearance/'.$hero);
        Storage::disk('public')->assertExists('appearance/'.$favicon);

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('/media/logo-', false);
        $home->assertSee('/media/hero_image-', false);
        $home->assertSee('/media/favicon-', false);
        $home->assertSee('rb-hero-has-image', false);
        $home->assertSee('rel="icon"', false);
        // A closing style tag inside custom CSS cannot break out of the style block.
        $home->assertDontSee('</style><script>', false);

        $this->get(route('media.show', $logo))->assertOk();
    }

    public function test_uploads_reject_non_images(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->from(route('admin.appearance.edit'))
            ->put(route('admin.appearance.update'), [
                'colors' => $this->palette(),
                'logo' => UploadedFile::fake()->create('malware.php', 5, 'text/x-php'),
            ])
            ->assertRedirect(route('admin.appearance.edit'))
            ->assertSessionHasErrors('logo');

        $this->assertDatabaseMissing('settings', ['key' => 'appearance.logo']);
    }

    public function test_reset_restores_defaults_and_removes_uploaded_images(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.appearance.update'), [
            'colors' => $this->palette(['primary' => '#0a7cff']),
            'wording_airline_tagline' => 'Temporary tagline.',
            'wording_home_hero_title' => "Custom\nHeadline",
            'wording_home_hero_kicker' => 'Custom kicker',
            'wording_home_cta_title' => 'Custom CTA',
            'wording_site_description' => 'Custom description',
            'wording_footer_text' => 'Custom footer',
            'logo' => UploadedFile::fake()->image('logo.png', 200, 80),
        ])->assertSessionHas('success');

        $settings = app(Settings::class);
        $settings->flush();
        $logo = $settings->get('appearance.logo');
        $this->assertNotEmpty($logo);

        $this->actingAs($admin)
            ->post(route('admin.appearance.reset'))
            ->assertRedirect(route('admin.appearance.edit'))
            ->assertSessionHas('success');

        $settings->flush();
        $this->assertNull($settings->get('appearance.logo'));
        $this->assertNull($settings->get('appearance.color.primary'));
        $this->assertNull($settings->get('airline.tagline'));
        Storage::disk('public')->assertMissing('appearance/'.$logo);

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('--rb-accent: #c8102e', false);
        $home->assertDontSee('/media/logo-', false);
        $home->assertSee('The airline,<br><span>without the bloat.</span>', false);
        $home->assertSee('A virtual airline built for the joy of flight');
    }
}
