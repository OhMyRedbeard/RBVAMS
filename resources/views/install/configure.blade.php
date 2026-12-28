@extends('install.layout')

@section('title', 'Configure')
@section('step', '2')

@section('content')
    <p class="inst-eyebrow">Step 2 of 3</p>
    <h1>Configure your airline.</h1>
    <p class="inst-lead">Tell us about the site, the first admin account and the MySQL database. RBVAMS writes the details to <code>.env</code>, generates the application key, builds the tables and loads a starter airport list for you. No terminal commands are needed.</p>

    @if ($errors->any())
        <div class="inst-alert inst-alert-danger" role="alert">
            <i class="bi bi-exclamation-octagon-fill" aria-hidden="true"></i>
            <div>
                <strong>Please fix the following:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('install.run') }}" class="inst-form" novalidate>
        @csrf

        <div class="inst-form-section">
            <h2 class="inst-form-section-title"><i class="bi bi-building" aria-hidden="true"></i> Site &amp; airline</h2>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="app_url">Site address <span class="inst-required" aria-hidden="true">*</span></label>
                    <input type="url" name="app_url" id="app_url" value="{{ old('app_url', $appUrl) }}" maxlength="255" required class="form-control @error('app_url') is-invalid @enderror" placeholder="https://va.example.com">
                    @error('app_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">The full public address of this crew center, with <code>https://</code> when your site has SSL.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="airline_name">Airline name <span class="inst-required" aria-hidden="true">*</span></label>
                    <input type="text" name="airline_name" id="airline_name" value="{{ old('airline_name', 'Redbeard Virtual Airlines') }}" maxlength="80" required class="form-control @error('airline_name') is-invalid @enderror">
                    @error('airline_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="airline_icao">ICAO <span class="inst-required" aria-hidden="true">*</span></label>
                    <input type="text" name="airline_icao" id="airline_icao" value="{{ old('airline_icao', 'RBV') }}" maxlength="3" required class="form-control text-uppercase @error('airline_icao') is-invalid @enderror" placeholder="RBV">
                    @error('airline_icao') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">3 letters.</div>
                </div>
            </div>
        </div>

        <div class="inst-form-section">
            <h2 class="inst-form-section-title"><i class="bi bi-person-badge" aria-hidden="true"></i> First administrator</h2>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="admin_name">Admin name <span class="inst-required" aria-hidden="true">*</span></label>
                    <input type="text" name="admin_name" id="admin_name" value="{{ old('admin_name') }}" maxlength="100" required autocomplete="name" class="form-control @error('admin_name') is-invalid @enderror" placeholder="Your name">
                    @error('admin_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="admin_email">Admin email <span class="inst-required" aria-hidden="true">*</span></label>
                    <input type="email" name="admin_email" id="admin_email" value="{{ old('admin_email') }}" maxlength="255" required autocomplete="email" class="form-control @error('admin_email') is-invalid @enderror" placeholder="admin@example.com">
                    @error('admin_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">This is the email you will use to sign in to admin.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password">Admin password <span class="inst-required" aria-hidden="true">*</span></label>
                    <input type="password" name="password" id="password" required autocomplete="new-password" class="form-control @error('password') is-invalid @enderror" placeholder="At least 8 characters">
                    @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password_confirmation">Confirm password <span class="inst-required" aria-hidden="true">*</span></label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required autocomplete="new-password" class="form-control" placeholder="Repeat the password">
                </div>
            </div>
        </div>

        <div class="inst-form-section">
            <h2 class="inst-form-section-title"><i class="bi bi-database" aria-hidden="true"></i> MySQL database</h2>
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label" for="db_host">Database host <span class="inst-required" aria-hidden="true">*</span></label>
                    <input type="text" name="db_host" id="db_host" value="{{ old('db_host', 'localhost') }}" maxlength="255" required class="form-control @error('db_host') is-invalid @enderror" placeholder="localhost">
                    @error('db_host') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">Usually <code>localhost</code> on shared hosting.</div>
                </div>
                <div class="col-md-3 col-5">
                    <label class="form-label" for="db_port">Port <span class="inst-required" aria-hidden="true">*</span></label>
                    <input type="number" name="db_port" id="db_port" value="{{ old('db_port', '3306') }}" min="1" max="65535" required class="form-control @error('db_port') is-invalid @enderror" placeholder="3306">
                    @error('db_port') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4 col-7">
                    <label class="form-label" for="db_database">Database name <span class="inst-required" aria-hidden="true">*</span></label>
                    <input type="text" name="db_database" id="db_database" value="{{ old('db_database') }}" maxlength="64" required class="form-control @error('db_database') is-invalid @enderror" placeholder="Exact name from your panel">
                    @error('db_database') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="db_username">Database username <span class="inst-required" aria-hidden="true">*</span></label>
                    <input type="text" name="db_username" id="db_username" value="{{ old('db_username') }}" maxlength="255" required autocomplete="off" class="form-control @error('db_username') is-invalid @enderror" placeholder="Exact username from your panel">
                    @error('db_username') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="db_password">Database password <span class="fw-normal text-muted">(leave blank if none)</span></label>
                    <input type="password" name="db_password" id="db_password" maxlength="255" autocomplete="new-password" class="form-control @error('db_password') is-invalid @enderror" placeholder="Database user password">
                    @error('db_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
            <p class="inst-note">Create an empty MySQL database and database user in your hosting control panel (for example with phpMyAdmin) before you install. Add the user to the database, then enter those details here. Use the exact database name and username shown in your hosting panel; shared hosts often add an account prefix. RBVAMS does not create the database; it creates its own tables inside the one you made. The database user needs permission to create tables and foreign keys. MySQL 8.0+ or MariaDB 10.6+ works best.</p>
        </div>

        <div class="inst-actions">
            <button type="submit" class="btn inst-btn inst-btn-primary">
                <i class="bi bi-rocket-takeoff" aria-hidden="true"></i> Install RBVAMS
            </button>
            <a class="btn inst-btn inst-btn-outline" href="{{ route('install.requirements') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to checks</a>
        </div>
        <p class="inst-note">Installation takes a few seconds. Keep this page open until it finishes. RBVAMS checks the database connection first, then sets up the environment file, application key, tables, starter airports, storage link and admin account automatically. Passwords are not saved in the session.</p>
    </form>
@endsection
