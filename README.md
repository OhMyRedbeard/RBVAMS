# RBVAMS — Redbeard Virtual Airlines Management System

RBVAMS is a lean virtual airline platform built for pilots. Administrators create real pilot accounts, pilots sign in to book flights and file PIREPs, and the airline adds schedules from the routes pilots actually fly. Administrators keep one simple fleet, one company ledger and one appearance panel — no virtual airline bureaucracy.

Built with PHP 8.3+, Laravel 13, MySQL/MariaDB and Bootstrap 5.3. RBVAMS is an original codebase inspired by other virtual airline management platforms; it does not use code from them.

## Pilot experience

- **Public crew center** at `/` — live schedules, featured tours and the latest airline activity. No account is needed to browse.
- **Pilot accounts** at `/pilot` — administrators create an account for each pilot. Pilots sign in at `/pilot/login` with their email and password. The pilot center shows their record, bookings and WingACARS connection, lets them copy or regenerate their API key, and includes a profile page for name, email and password changes.
- **Book a flight** at `/book` — sign in, choose an airframe, departure and arrival, and pick a fare class. Bookings are checked against the route, the aircraft's range and (for cargo) its cargo capacity. Every open booking becomes a bid in WingACARS until a PIREP is filed. When an administrator has saved a SimBrief API key, the booking confirmation offers a **Generate SimBrief flight plan** button; the resulting briefing link is saved with the booking.
- **File a PIREP** at `/pireps/new` — sign in and report the flight you flew, optionally linked to one of your open bookings. Enter flight time, distance, cruise altitude, remarks and either passengers carried or cargo pounds depending on the flight type. Pick a fare class when the schedule has more than one. Reports wait for admin review; a linked booking is marked as flown.
- **Download livery links** at `/downloads` — every aircraft type links to its livery files.
- **Pilot roster and record** at `/pilots` — the active pilot accounts ranked by approved flights and hours. Signed-in pilots see their own full record, awards and tour progress on the same page. There is no email lookup: pilot identity comes from the signed-in account.
- **WingACARS** — pilots connect with the site URL and the personal API key from their pilot center. Open bookings appear as bids. WingACARS prefiles the flight, sends phase updates and position batches, files the PIREP and can cancel a flight; these actions update the pilot's PIREP and mark a linked booking as flown. The API implements the stock pilot endpoints WingACARS expects.
- **Pilot modules** — enabled modules add pages such as Events (RSVP to fly-ins with your pilot account), Tours (ordered legs with automatic progress from your approved PIREPs), Destination of the Month (one destination each month; land there during the month, and complete every destination in a calendar year to earn that year's award) and Awards (earned from flights, hours or distance).

## Admin experience

Sign in at `/admin` with the administrator account created by the installer.

- **Dashboard** with pilot activity, pending PIREPs and recent bookings.
- **Pilots** — create and edit pilot accounts, activate or deactivate them, copy or regenerate their WingACARS API key, and remove accounts while keeping their PIREP and booking history.
- **PIREPs** — review manual and WingACARS reports. Each new city pair becomes a unique schedule once. Approval records revenue using the PIREP's fare class: fare per seat times passengers, or cargo rate per 100 lb times cargo pounds carried ÷ 100. The review page previews the expected amount and shows ACARS details, route, fuel and landing data.
- **Fleet and airports** — simple aircraft types with passenger seats, optional cargo capacity, range for booking checks and livery links. Airports can store latitude and longitude for the WingACARS departure check; add coordinates to the airports your pilots use (the built-in airport list starts without them, and WingACARS skips the proximity check when they are blank).
- **Schedules** — generated from approved PIREPs. Each schedule sells either passenger seats or cargo space and can have several fare classes (for example Economy, Business and First, or multiple cargo rates). New schedules get a default Economy or Cargo fare automatically, and the legacy base fare mirrors the default Economy class.
- **Finances** — company-only ledger with manual income and expenses, plus `Fare revenue` and `Cargo revenue` entries from approved PIREPs. Pilots have no balances.
- **Bookings** — view each pilot's bookings with the chosen fare class and type, and see whether the booking is an open WingACARS bid or has been flown.
- **Livery downloads** — links to livery files for each aircraft type.
- **Appearance** — edit the base theme without touching code. See [themes/README.md](themes/README.md).
- **Modules** — turn the built-in pilot modules on or off, and enable or disable custom modules. See [modules/README.md](modules/README.md).
- **Settings and admins** — airline name, ICAO, contact email, currency, the optional SimBrief API key and additional administrator accounts.

## SimBrief integration

Paste a SimBrief API key under **Admin → Settings → SimBrief integration**. The key is stored server-side, never shown again after saving, and can be kept or cleared later. While a key is saved, a pilot's booking confirmation shows SimBrief controls pre-filled with the route, aircraft type, flight number and passenger or cargo load. SimBrief runs in a popup with the pilot's own SimBrief session; the platform then fetches the OFP briefing reference and stores the link on the booking. Without a key, booking confirmations look the same but do not offer SimBrief.

## Modules

Modules live in `modules/`. Four pilot modules ship built in and can be switched on or off from **Admin → Modules**:

| Module | Slug | What it does |
| --- | --- | --- |
| Tours | `tours` | Multi-leg tours. Signed-in pilots track progress from their approved PIREPs; approved flights mark legs as flown. |
| Events | `events` | Fly-ins and group flights with RSVP for signed-in pilots, plus a booking/PIREP shortcut. |
| Destinations | `destinations` | Destination of the Month. Administrators choose one airport for each calendar month. Signed-in pilots complete a month by landing there with an approved PIREP dated inside that month, and completing every destination published for a calendar year earns that year's Destination of the Month award. |
| Awards | `awards` | Automatic awards for approved flights, hours or distance, with progress toward each award for the signed-in pilot. |

Custom modules use the same folder structure. Drop a module into `modules/`, run `composer dump-autoload`, then enable it in **Admin → Modules**. Disabled modules return 404 on their public and admin pages and disappear from navigation, while their data stays in the database.

See [modules/README.md](modules/README.md) for the manifest format, provider base class, routes, views and migrations.

## One editable base theme

RBVAMS has one base theme in `themes/base`. There are no child themes to maintain. In **Admin → Appearance** the administrator can change:

- Six palette colours (accent, header/footer, page background, card surface, body text, highlight) with a live preview.
- The airline logo, homepage hero image and browser favicon (uploads are stored in `storage/app/public/appearance/`).
- Wording: hero kicker, hero headline, hero tagline, call-to-action heading, site description and footer catchphrase.
- Optional custom CSS for deeper changes.

Branding is saved in the database, so updating the base theme never overwrites it. **Reset appearance** restores the default palette, wording and CSS and removes uploaded images, while keeping the airline name, ICAO, contact email and currency.

See [themes/README.md](themes/README.md) for template and CSS details.

## Requirements

- PHP 8.3 or newer with `pdo_mysql`, `mbstring`, `openssl`, `ctype`, `fileinfo`, `tokenizer`, `xml` and `curl`. The test suite also needs `pdo_sqlite`.
- MySQL 8 or MariaDB 10.6+.
- No terminal and no Node.js are needed when you install from the release archive, because it already includes `vendor/` and the built front-end assets in `public/build`.

## Installation

### Without terminal access

Download the latest release archive from [GitHub Releases](https://github.com/OhMyRedbeard/RBVAMS/releases) (for example `rbvams-v1.1.2.zip`). It already includes PHP dependencies (`vendor/`) and compiled CSS/JS (`public/build`), so you do not need Composer, npm, Artisan or a terminal.

1. Upload and extract the archive on your server, then point your site's document root at the `public/` folder (for example, set the domain or subdomain document root to `/path/to/rbvams/public`). If your host does not let you change the document root, create a subdomain for RBVAMS and point it at `public/`, or ask your hosting support. The included `public/.htaccess` handles clean URLs on Apache and LiteSpeed. On Nginx, set the site root to `public/` and send requests to `index.php`.
2. Create an empty MySQL database and database user in your hosting control panel (for example with phpMyAdmin). Add the user to the database, then note the exact database name, username, password, host and port shown there. Shared hosts often add an account prefix to database names and usernames. The installer does not create the database; it creates its tables inside the database you made.
3. Make `storage/` and `bootstrap/cache/` writable by the web server. If a `.env` file already exists, make it writable too. The installer checks these items and creates missing folders when it can. On most hosts the extracted folders are already writable. If you cannot change permissions, ask your hosting support.
4. Open `https://your-site/install` in a browser. Enter:
   - the site address (the full public address, with `https://` when your site has SSL);
   - airline details and the first admin account;
   - the database details: host (usually `localhost`), port (usually `3306`), database name, username and password.

   The installer checks the database connection first, then automatically:
   - creates `.env` and generates the application key;
   - creates any missing storage and cache folders;
   - adds the public storage link when the server allows it;
   - builds the database tables inside the existing database, loads the starter airport list and creates the admin account;
   - clears old caches and writes `storage/app/installed.lock` to close the installer.

   No Composer, npm or Artisan commands are needed. If a folder is not writable, change its permissions in your hosting file manager and reload the installer page.
5. Sign in at `/admin`. Built-in pilot modules are enabled by default; tune them under **Modules**, and set colours, logo and wording under **Appearance**. Create pilot accounts under **Pilots**, choose fares and flight types under **Schedules → Fares & classes**, and add an optional SimBrief API key under **Settings**.

### With terminal access or from source

These commands are only needed if you work from a Git checkout that does not include `vendor/` or `public/build`, or if you develop the front end.

1. Install PHP and JS dependencies and build the assets:

   ```bash
   composer install
   npm ci
   npm run build
   ```

2. Make `storage/` and `bootstrap/cache/` writable by the server. A `.env` file and application key are optional: the browser installer creates them when they are missing.

3. Open `/install` in a browser and complete the same three installer steps. The installer runs the database migrations and seeding for you, so you do not need to run `php artisan migrate`, `php artisan db:seed`, `php artisan key:generate` or `php artisan storage:link` yourself.

Uploaded appearance images are served through `/media/{file}` and base theme assets through `/theme-assets/{path}`. The public storage link is optional and is added automatically when the server permits it.

For production, point the web server's document root at `public/`. Caching configuration is optional; you can skip it if you do not have terminal access:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Upgrading an existing installation

Replace the files with the new release archive, keeping your `.env` file and `storage/` folder. Then run the database migrations once from a terminal:

```bash
php artisan migrate --force
```

The Destination of the Month module in v1.1.0 adds its table during this step. A fresh install with the browser installer runs the migration automatically.

## Releases

Versioned release archives are on the [Releases](https://github.com/OhMyRedbeard/RBVAMS/releases) page. Each release includes:

- `rbvams-vX.Y.Z.zip` — the complete installable archive, with `vendor/` and `public/build` inside. Use the same installation steps as above.
- `rbvams-vX.Y.Z.zip.sha256` — the SHA-256 checksum for the zip.

The archive contains a `VERSION` file with the release tag.

### Publishing a release

Maintainers publish a release by pushing a version tag:

```bash
git tag v1.1.2
git push origin v1.1.2
```

The release workflow in `.github/workflows/release.yml` runs the tests, rebuilds the front end, installs production PHP packages, builds `dist/rbvams-v1.1.2.zip` and its checksum, and creates a GitHub Release with both files attached.

To build an archive on your machine, run:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
./scripts/build-release.sh v1.1.2
```

The zip and checksum are written to `dist/`. Build local releases from a clean, tagged commit. Run `composer install` again when you want the test and development packages back.

## Local development

```bash
php artisan serve
npm run dev
```

The Vite dev server is optional; after `npm run build` the compiled assets in `public/build` are used directly.

## Tests

```bash
php artisan test
```

The test suite uses an in-memory SQLite database (see `phpunit.xml`). It currently has 67 tests with 1,542 assertions covering browser installer preparation and requirements, pilot accounts and sign-in (including throttling and deactivated sessions), the WingACARS API flow and error shape, bookings with multiple passenger fare classes and cargo rates, deleted-fare snapshots, manual PIREPs, SimBrief dispatch and callback handling, admin fare management, appearance editing and uploads, the public pages, built-in module toggles, the custom module lifecycle and each pilot module used by signed-in pilots, including Destination of the Month management, monthly landings and calendar-year awards.

## Project layout

```
app/
  Http/Controllers/         public, pilot auth/portal, admin and appearance/module controllers
  Http/Controllers/Api/     WingACARS-compatible pilot API controllers
  Http/Middleware/          EnsureInstalled, EnsureModuleEnabled, AuthenticatePilotApi
  Models/                   Airport, AirframeType, Schedule, ScheduleFare, Pirep, PirepPosition, FinanceEntry, Booking, Livery, Pilot, Setting, User
  Modules/                  ModuleManager, Module, AbstractModuleServiceProvider
  Services/                 Appearance, Finance, Installation, PirepReviewer, PilotService, Settings, SimBriefService
  Support/                  ApiResponse, Color, Money, helpers.php
modules/
  Events/  Tours/  Destinations/  Awards/  built-in pilot modules (manifest, provider, routes, controllers, models, views)
themes/
  base/                     the one base theme (views, assets, theme.json)
database/migrations/        core schema, including pilot accounts, fares, ACARS fields and built-in module tables
resources/                  admin and installer views, admin CSS, JS entry point
routes/web.php              public, pilot portal, admin and appearance/media routes
routes/api.php              WingACARS-compatible pilot API routes
tests/                      feature tests for core flows, pilot accounts, API, SimBrief, fares/cargo, appearance and modules
```

## License

MIT.
