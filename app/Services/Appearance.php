<?php

namespace App\Services;

use App\Support\Color;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * One base theme, branded by the administrator.
 *
 * Colours, uploaded images, wording and optional custom CSS are stored in the
 * settings table. The base theme stays in themes/base; nothing here rewrites
 * its templates, so upgrades never overwrite an airline's branding.
 */
class Appearance
{
    public const DISK = 'public';

    public const UPLOAD_DIRECTORY = 'appearance';

    /**
     * Editable palette, in the order shown in Admin → Appearance.
     *
     * @var array<string, array{label: string, description: string, default: string}>
     */
    public const COLORS = [
        'primary' => [
            'label' => 'Primary accent',
            'description' => 'Buttons, links, active states and small highlights.',
            'default' => '#c8102e',
        ],
        'dark' => [
            'label' => 'Header and footer',
            'description' => 'Navigation bar, footer, dark panels and the hero base.',
            'default' => '#061321',
        ],
        'background' => [
            'label' => 'Page background',
            'description' => 'The canvas behind every public page.',
            'default' => '#f6f2eb',
        ],
        'surface' => [
            'label' => 'Card surface',
            'description' => 'Panels, cards, tables and the booking pass.',
            'default' => '#fffdf9',
        ],
        'text' => [
            'label' => 'Body text',
            'description' => 'Headings and paragraphs on light surfaces.',
            'default' => '#132435',
        ],
        'highlight' => [
            'label' => 'Highlight',
            'description' => 'The highlighted hero line, gold chips and small accents.',
            'default' => '#f1b24b',
        ],
    ];

    /**
     * Uploadable images. Files are stored on the public disk under appearance/.
     *
     * @var array<string, array{label: string, description: string, accept: string, max_kb: int}>
     */
    public const IMAGES = [
        'logo' => [
            'label' => 'Airline logo',
            'description' => 'Shown in the header and footer on a soft light badge. A wide PNG, JPG or WebP with a transparent background works best. Up to 2 MB.',
            'accept' => 'image/png,image/jpeg,image/webp',
            'max_kb' => 2048,
        ],
        'hero_image' => [
            'label' => 'Homepage hero image',
            'description' => 'Used behind the headline on the home page. Landscape images work best (around 1600 × 1000). PNG, JPG or WebP, up to 4 MB.',
            'accept' => 'image/png,image/jpeg,image/webp',
            'max_kb' => 4096,
        ],
        'favicon' => [
            'label' => 'Browser favicon',
            'description' => 'The small icon in the browser tab. A square PNG, JPG, WebP or ICO file, up to 512 KB.',
            'accept' => 'image/png,image/jpeg,image/webp,image/x-icon,.ico',
            'max_kb' => 512,
        ],
    ];

    /**
     * Editable wording. Keys match the settings table so existing copy carries over.
     *
     * @var array<string, array{label: string, help: string, default: string, max: int, type: string, rows?: int}>
     */
    public const WORDING = [
        'home.hero_kicker' => [
            'label' => 'Hero kicker',
            'help' => 'The small line above the headline. Leave blank to use “Airline name · Virtual airline”.',
            'default' => '',
            'max' => 120,
            'type' => 'input',
        ],
        'home.hero_title' => [
            'label' => 'Hero headline',
            'help' => 'The big headline on the home page. Each new line starts a new line. With two or more lines, the last line gets the highlight colour.',
            'default' => "The airline,\nwithout the bloat.",
            'max' => 160,
            'type' => 'textarea',
            'rows' => 2,
        ],
        'airline.tagline' => [
            'label' => 'Hero tagline',
            'help' => 'The sentence under the headline. This is the airline’s main catchphrase.',
            'default' => 'A virtual airline built for the joy of flight — and nothing you will never use.',
            'max' => 220,
            'type' => 'textarea',
            'rows' => 2,
        ],
        'home.cta_title' => [
            'label' => 'Call-to-action heading',
            'help' => 'The heading in the band near the bottom of the home page.',
            'default' => 'Four steps. No red tape.',
            'max' => 100,
            'type' => 'input',
        ],
        'site.description' => [
            'label' => 'Site description',
            'help' => 'Shown in the footer and used as the default search description.',
            'default' => 'Book a flight, file a PIREP and help write the route map. One fleet, one ledger, one clean platform.',
            'max' => 600,
            'type' => 'textarea',
            'rows' => 3,
        ],
        'footer.text' => [
            'label' => 'Footer catchphrase',
            'help' => 'Follows the copyright line in the public footer.',
            'default' => 'A lean virtual airline, built for the joy of flight.',
            'max' => 160,
            'type' => 'input',
        ],
    ];

    public function __construct(private readonly Settings $settings) {}

    /**
     * @return array<string, string>
     */
    public function colors(): array
    {
        $colors = [];

        foreach (self::COLORS as $name => $definition) {
            $colors[$name] = Color::normalize($this->settings->get('appearance.color.'.$name), $definition['default']);
        }

        return $colors;
    }

    public function color(string $name): string
    {
        return $this->colors()[$name] ?? Color::normalize(null, self::COLORS['primary']['default']);
    }

    /**
     * Raw wording values for the admin form (blank kicker stays blank so the
     * administrator sees the placeholder instead of a generated sentence).
     */
    public function wordingForForm(string $key): string
    {
        $stored = $this->settings->all()[$key] ?? null;

        if ($stored !== null) {
            return (string) $stored;
        }

        return (string) (self::WORDING[$key]['default'] ?? '');
    }

    /**
     * Wording as shown on the crew center, with safe fallbacks.
     */
    public function wording(string $key): string
    {
        $definition = self::WORDING[$key] ?? null;
        $default = (string) ($definition['default'] ?? '');
        $value = $this->settings->get($key, $default);

        if ($key === 'home.hero_kicker' && trim((string) $value) === '') {
            return $this->settings->get('airline.name', 'Redbeard Virtual Airlines').' · Virtual airline';
        }

        return (string) $value;
    }

    /**
     * The hero headline as safe HTML. With two or more lines the last line is
     * wrapped in a span so it picks up the highlight treatment.
     */
    public function heroTitleHtml(): string
    {
        $lines = preg_split('/\r\n|\r|\n/', $this->wording('home.hero_title')) ?: [];
        $lines = array_values(array_filter(array_map('trim', $lines), fn (string $line): bool => $line !== ''));

        if ($lines === []) {
            return e('The airline, without the bloat.');
        }

        $html = [];
        $lastIndex = count($lines) - 1;

        foreach ($lines as $index => $line) {
            if ($index === $lastIndex && count($lines) > 1) {
                $html[] = '<span>'.e($line).'</span>';
            } else {
                $html[] = e($line);
            }
        }

        return implode('<br>', $html);
    }

    public function customCss(): string
    {
        return self::sanitizeCss((string) $this->settings->get('appearance.custom_css', ''));
    }

    /**
     * Remove anything a browser could read as a closing style tag, including
     * malformed variants such as "</style/>" or "</style x>". Looping also
     * covers tags that only form after an inner match is removed.
     */
    public static function sanitizeCss(?string $css): string
    {
        $css = (string) $css;

        do {
            $previous = $css;
            $css = (string) preg_replace('/<\s*\/\s*style\b[^>]*(?:>|$)/i', '', $css);
        } while ($css !== $previous);

        return trim($css);
    }

    /**
     * CSS custom properties that re-skin the base theme from the chosen colours.
     */
    public function cssVariables(): string
    {
        $primary = $this->color('primary');
        $dark = $this->color('dark');
        $background = $this->color('background');
        $surface = $this->color('surface');
        $text = $this->color('text');
        $highlight = $this->color('highlight');

        $accentStrong = Color::darken($primary, 0.14);
        $highlightInk = Color::darken($highlight, 0.62);

        // Text and lines for surfaces built from the dark colour. A light header
        // colour switches these tokens to dark ink so the navbar stays readable.
        $onDark = Color::contrastText($dark);
        $onDarkGold = Color::ensureContrast(
            $onDark === '#ffffff' ? $highlight : Color::darken($highlight, 0.5),
            $dark,
            4.5,
            $onDark,
        );
        $onDarkSoft = Color::ensureContrast(Color::mix($onDark, $dark, 0.15), $dark, 7.0, $onDark);
        $onDarkMuted = Color::ensureContrast(Color::mix($onDark, $dark, 0.28), $dark, 4.5, $onDark);
        $onDarkFaint = Color::ensureContrast(Color::mix($onDark, $dark, 0.4), $dark, 4.5, $onDark);

        $variables = [
            '--rb-red' => $primary,
            '--rb-accent' => $primary,
            '--rb-red-dark' => $accentStrong,
            '--rb-accent-strong' => $accentStrong,
            '--rb-accent-soft' => Color::rgba($primary, 0.09),
            '--rb-navy-950' => $dark,
            '--rb-navy-900' => Color::lighten($dark, 0.06),
            '--rb-navy-800' => Color::lighten($dark, 0.13),
            '--rb-navy-700' => Color::lighten($dark, 0.22),
            '--rb-on-dark' => $onDark,
            '--rb-on-dark-soft' => $onDarkSoft,
            '--rb-on-dark-muted' => $onDarkMuted,
            '--rb-on-dark-faint' => $onDarkFaint,
            '--rb-on-dark-line' => Color::rgba($onDark, 0.16),
            '--rb-on-dark-line-strong' => Color::rgba($onDark, 0.28),
            '--rb-on-dark-hover' => Color::rgba($onDark, 0.08),
            '--rb-on-dark-active' => Color::rgba($onDark, 0.13),
            '--rb-on-dark-gold' => $onDarkGold,
            '--rb-gold' => $highlight,
            '--rb-highlight-ink' => $highlightInk,
            '--rb-bg' => $background,
            '--rb-bg-alt' => Color::darken($background, 0.035),
            '--rb-surface' => $surface,
            '--rb-surface-2' => Color::darken($surface, 0.03),
            '--rb-text' => $text,
            '--rb-text-soft' => Color::mix($text, $background, 0.26),
            '--rb-muted' => Color::mix($text, $background, 0.42),
            '--rb-line' => Color::rgba($text, 0.1),
            '--rb-line-strong' => Color::rgba($text, 0.2),
            '--rb-shadow-sm' => '0 8px 24px '.Color::rgba($dark, 0.07),
            '--rb-shadow' => '0 18px 50px '.Color::rgba($dark, 0.12),
        ];

        $css = [];

        foreach ($variables as $name => $value) {
            $css[] = $name.': '.$value.';';
        }

        return implode(' ', $css);
    }

    /**
     * Public URL for an uploaded image, or null when none is set.
     */
    public function imageUrl(string $image): ?string
    {
        $filename = $this->settings->get('appearance.'.$image);

        if (! is_string($filename) || $filename === '') {
            return null;
        }

        $path = self::UPLOAD_DIRECTORY.'/'.$filename;
        $disk = Storage::disk(self::DISK);

        if (! $disk->exists($path)) {
            return null;
        }

        try {
            $version = $disk->lastModified($path);
        } catch (\Throwable) {
            $version = null;
        }

        return route('media.show', array_filter([
            'file' => $filename,
            'v' => $version,
        ]));
    }

    public function storeImage(string $image, UploadedFile $file): void
    {
        $this->removeImage($image);

        $extension = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'img');
        $filename = $image.'-'.Str::lower(Str::random(12)).'.'.$extension;
        $stored = $file->storeAs(self::UPLOAD_DIRECTORY, $filename, self::DISK);

        if ($stored === false) {
            throw new RuntimeException('RBVAMS could not save the uploaded image. Check that storage/app/public is writable.');
        }

        $this->settings->set('appearance.'.$image, $filename);
    }

    public function removeImage(string $image): void
    {
        $filename = $this->settings->all()['appearance.'.$image] ?? null;

        if (is_string($filename) && $filename !== '') {
            Storage::disk(self::DISK)->delete(self::UPLOAD_DIRECTORY.'/'.basename($filename));
        }

        $this->settings->set('appearance.'.$image, null);
    }

    public function setColor(string $name, string $hex): void
    {
        if (! isset(self::COLORS[$name])) {
            return;
        }

        $normalized = Color::normalize($hex, self::COLORS[$name]['default']);
        $this->settings->set('appearance.color.'.$name, $normalized);
    }

    public function setWording(string $key, ?string $value): void
    {
        if (! isset(self::WORDING[$key])) {
            return;
        }

        $value = $value === null ? null : trim($value);
        $this->settings->set($key, $value === '' ? null : $value);
    }

    public function setCustomCss(?string $css): void
    {
        $css = self::sanitizeCss($css);
        $this->settings->set('appearance.custom_css', $css === '' ? null : $css);
    }

    /**
     * Reset colours, wording, custom CSS and uploaded images. Airline identity
     * (name, ICAO, contact email, currency) is kept.
     */
    public function reset(): void
    {
        foreach (array_keys(self::COLORS) as $name) {
            $this->settings->set('appearance.color.'.$name, null);
        }

        foreach (array_keys(self::IMAGES) as $image) {
            $this->removeImage($image);
        }

        foreach (array_keys(self::WORDING) as $key) {
            $this->settings->set($key, null);
        }

        $this->settings->set('appearance.custom_css', null);
    }
}
