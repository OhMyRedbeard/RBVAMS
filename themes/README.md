# The RBVAMS base theme

RBVAMS uses **one base theme** in `themes/base`. There is no theme selector and no theme inheritance to keep in sync. Administrators re-brand the base theme from **Admin → Appearance**; no template files are edited or overwritten.

## What lives where

| Part | Location | Notes |
| --- | --- | --- |
| Blade templates | `themes/base/views/` | Prepended to Laravel's view paths by `AppServiceProvider`, so `layouts.app`, `pages.home`, `partials.navbar`, etc. resolve here first. |
| Static assets | `themes/base/assets/` | Served through `/theme-assets/{path}` (`theme.asset` route, `theme_asset()` helper). Path traversal is rejected. |
| Metadata | `themes/base/theme.json` | Descriptive only (name, slug, version, author, description, default accent). Nothing reads it at runtime. |
| Admin/installer views | `resources/views/` | Not part of the public theme. |

The public layout (`themes/base/views/layouts/app.blade.php`) builds its `<head>` in this order:

1. The compiled Vite bundle (Bootstrap, Bootstrap Icons, the base stylesheet and admin styles).
2. `themes/base/assets/css/theme.css`, linked through `/theme-assets/css/theme.css`.
3. A `<style>` block with the palette CSS custom properties from `Appearance::cssVariables()`. Because it comes after `theme.css`, these variables replace the theme's default `:root` tokens, including the `--rb-on-dark*` contrast tokens for light header colours.
4. The administrator's **custom CSS** in a `<style id="rb-custom-css">` block, last, so it can override anything above.

Uploaded images (logo, homepage hero, favicon) are stored on the `public` disk under `storage/app/public/appearance/` and served through `/media/{file}` (`media.show`), with a cache-busting version query. Uploaded files are validated as images and old files are removed when replaced or reset.

## Editing in Admin → Appearance

All values are stored in the `settings` table. Defaults apply when a key is missing, so a fresh install looks complete and **Reset appearance** simply clears the appearance keys.

### Colours

| Key | Setting | Default | Used for |
| --- | --- | --- | --- |
| Primary accent | `appearance.color.primary` | `#c8102e` | Buttons, links, active states, highlights. |
| Header and footer | `appearance.color.dark` | `#061321` | Navigation bar, footer, dark panels, hero base. |
| Page background | `appearance.color.background` | `#f6f2eb` | Canvas behind every public page. |
| Card surface | `appearance.color.surface` | `#fffdf9` | Panels, cards, tables, booking pass. |
| Body text | `appearance.color.text` | `#132435` | Headings and paragraphs on light surfaces. |
| Highlight | `appearance.color.highlight` | `#f1b24b` | Highlighted hero line, gold chips, small accents. |

Colours accept six-digit hex values; three-digit hex is expanded (`#abc` → `#aabbcc`). Invalid values are rejected with an error and the form keeps the raw input so it can be corrected. The form shows a live preview of the palette while you edit.

Derived shades (hover accent, alt background, soft text, lines, shadows) are generated from these six colours with `App\Support\Color` and written as CSS custom properties on `:root`:

```
--rb-red, --rb-accent, --rb-red-dark, --rb-accent-strong, --rb-accent-soft,
--rb-navy-950, --rb-navy-900, --rb-navy-800, --rb-navy-700, --rb-gold, --rb-highlight-ink,
--rb-on-dark, --rb-on-dark-soft, --rb-on-dark-muted, --rb-on-dark-faint,
--rb-on-dark-line, --rb-on-dark-line-strong, --rb-on-dark-hover, --rb-on-dark-active, --rb-on-dark-gold,
--rb-bg, --rb-bg-alt, --rb-surface, --rb-surface-2,
--rb-text, --rb-text-soft, --rb-muted, --rb-line, --rb-line-strong,
--rb-shadow-sm, --rb-shadow
```

The base stylesheet and base-theme CSS use these variables (and `color-mix()` where a tint is needed), so changing the six inputs re-skins every public page, including module pages (events, tours, awards, pilots).

The `--rb-on-dark*` tokens are the ink and line colours for surfaces built from the header/footer colour: navbar, footer, hero, page headers, booking pass and the WingACARS banner. `Color::contrastText()` picks white or dark ink from the luminance of `appearance.color.dark`. When the header colour is light, these tokens switch to dark ink and the highlight darkens so navbar links, footer links and headings stay readable in light mode. `Color::ensureContrast()` nudges the soft, muted, faint and highlight tokens toward the primary ink when needed so they keep a readable contrast ratio (4.5:1 or better where the background allows) for any chosen header colour, including mid-tones. Use `--rb-on-dark*` instead of hardcoded white for text on `--rb-navy-*` surfaces; the fixed dark dispatch card on the home page keeps its own light text. The Appearance live preview computes the same contrast values in JavaScript.

### Images

| Key | Setting | Stored as | Accepts |
| --- | --- | --- | --- |
| Airline logo | `appearance.logo` | Filename in `storage/app/public/appearance/` | PNG, JPG, WebP · up to 2 MB |
| Homepage hero image | `appearance.hero_image` | Filename in `storage/app/public/appearance/` | PNG, JPG, WebP · up to 4 MB |
| Browser favicon | `appearance.favicon` | Filename in `storage/app/public/appearance/` | PNG, JPG, WebP, ICO · up to 512 KB |

The logo is shown in the header and footer on a soft light badge so both dark and light logos stay readable. Without an upload, the theme falls back to a built-in SVG mark (the logo-mark partial). Without a hero image, the home page uses a CSS-only gradient hero.

### Wording and catchphrases

| Key | Setting | Default |
| --- | --- | --- |
| Hero kicker | `home.hero_kicker` | Blank → “{airline name} · Virtual airline” |
| Hero headline | `home.hero_title` | `The airline,\nwithout the bloat.` |
| Hero tagline (main catchphrase) | `airline.tagline` | `A virtual airline built for the joy of flight — and nothing you will never use.` |
| Call-to-action heading | `home.cta_title` | `Four steps. No red tape.` |
| Site description | `site.description` | `Book a flight, file a PIREP and help write the route map. One fleet, one ledger, one clean platform.` |
| Footer catchphrase | `footer.text` | `A lean virtual airline, built for the joy of flight.` |

The hero headline supports multiple lines; every new line starts a new line on the page, and when there are two or more lines the last line gets the highlight colour. Output is escaped with `e()`. Blank wording is stored as `null`, which restores the default (or, for the kicker, the generated airline name line).

### Custom CSS

The **Custom CSS** box accepts any CSS and is injected in a `<style>` block after the palette variables and after the base theme overrides. A literal closing `</style>` tag is stripped on save to prevent breaking out of the block. Because custom CSS loads last, ordinary selectors override the base theme, for example:

```css
/* Example: rounder cards and a bolder hero */
.rb-card { border-radius: 18px; }
.rb-hero h1 { letter-spacing: -0.04em; }
```

Custom CSS is not compiled by Vite and is not syntax-checked; a browser simply ignores invalid rules. Keep it small, or edit `themes/base/assets/css/theme.css` if you maintain the codebase directly.

### Reset

**Reset appearance** clears every palette colour, wording override, custom CSS value and uploaded image, and deletes the uploaded files from `storage/app/public/appearance/`. Airline identity settings (airline name, ICAO, contact email, currency) are kept.

## Changing the base theme itself

If you maintain RBVAMS and want to change the shipped design:

- Edit templates in `themes/base/views/`.
- Edit `themes/base/assets/css/theme.css` for structural or component styles. Use the `--rb-*` custom properties or `color-mix()` instead of hardcoded brand colours so the Appearance palette keeps working. It is served through the `theme.asset` route (`theme_asset()` helper), not copied by Vite.
- Edit the compiled CSS source `resources/css/admin.css` for admin-only pages (and the shared base styles in `resources/css/app.css`), then run `npm run build`.
- No build step is needed after editing files in `themes/base`.

Public views are resolved from `themes/base/views` before `resources/views`, so the same relative view name (for example `pages/home.blade.php`) maps to the theme version. Admin and installer views intentionally stay in `resources/views`.
