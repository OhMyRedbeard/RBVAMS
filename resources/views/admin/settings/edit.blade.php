@extends('admin::layouts.app')

@section('title', 'Settings')
@section('eyebrow', 'System')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> Settings</p>
            <h2>Airline settings</h2>
            <p>Name, contact details and SimBrief integration for the public crew center and the admin panel. Colours, logo, images, taglines and catchphrases are managed in Appearance.</p>
        </div>
    </div>

    <div class="adm-card adm-form-narrow mb-3">
        <div class="adm-card-body pt-4">
            <div class="adm-decision-box d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span><i class="bi bi-palette me-1" aria-hidden="true"></i> Looking for the theme colours, logo, hero image, taglines or catchphrases?</span>
                <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.appearance.edit') }}">Open Appearance</a>
            </div>
        </div>
    </div>

    <div class="adm-card adm-form-narrow">
        <div class="adm-card-body pt-4">
            <form method="POST" action="{{ route('admin.settings.update') }}" class="adm-form" novalidate>
                @csrf
                @method('PUT')

                <div class="adm-fieldset">
                    <h3 class="adm-fieldset-title"><i class="bi bi-building" aria-hidden="true"></i> Airline identity</h3>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label" for="airline_name">Airline name <span class="adm-required" aria-hidden="true">*</span></label>
                            <input type="text" name="airline_name" id="airline_name" value="{{ old('airline_name', $current['airline_name']) }}" maxlength="80" required class="form-control @error('airline_name') is-invalid @enderror">
                            @error('airline_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">Shown in the navigation bar, footer and browser title.</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="airline_icao">Airline ICAO code <span class="adm-required" aria-hidden="true">*</span></label>
                            <input type="text" name="airline_icao" id="airline_icao" value="{{ old('airline_icao', $current['airline_icao']) }}" maxlength="3" required class="form-control text-uppercase @error('airline_icao') is-invalid @enderror" placeholder="RBV">
                            @error('airline_icao') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">3 letters. Used at the start of generated flight numbers.</div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="contact_email">Contact email <span class="fw-normal text-muted">(optional)</span></label>
                            <input type="email" name="contact_email" id="contact_email" value="{{ old('contact_email', $current['contact_email']) }}" maxlength="255" class="form-control @error('contact_email') is-invalid @enderror" placeholder="crew@example.com">
                            @error('contact_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">Shown in the footer when set.</div>
                        </div>
                    </div>
                </div>

                <div class="adm-fieldset">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <h3 class="adm-fieldset-title mb-0"><i class="bi bi-airplane-engines" aria-hidden="true"></i> SimBrief integration</h3>
                        @if ($simbriefConfigured)
                            <span class="adm-badge adm-badge-approved"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Configured</span>
                        @else
                            <span class="adm-badge adm-badge-neutral">Not configured</span>
                        @endif
                    </div>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label" for="simbrief_api_key">SimBrief API key</label>
                            <input type="password" name="simbrief_api_key" id="simbrief_api_key" maxlength="255" autocomplete="off" class="form-control @error('simbrief_api_key') is-invalid @enderror" placeholder="{{ $simbriefConfigured ? 'Leave blank to keep the current key' : 'Paste your SimBrief API key' }}">
                            @error('simbrief_api_key') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">
                                Issued by SimBrief for virtual airline dispatch. When a key is saved, pilots see a <strong>Generate SimBrief flight plan</strong> button on their booking confirmation. The plan is prefilled with the route, aircraft type, flight number, weight unit and saved SimBrief variant ID. The key is never shown again after saving. In Fleet, administrators can use Fetch from SimBrief to pick an airframe variant and set its weight unit and variant ID.
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label d-block">Current status</label>
                            <div class="adm-decision-box">
                                @if ($simbriefConfigured)
                                    A SimBrief API key is saved. Booking confirmations offer SimBrief to pilots right away.
                                @else
                                    No key saved. Booking confirmations show the normal booking details without SimBrief.
                                @endif
                            </div>
                        </div>
                        @if ($simbriefConfigured)
                            <div class="col-12">
                                <div class="form-check">
                                    <input type="checkbox" name="clear_simbrief_api_key" id="clear_simbrief_api_key" value="1" class="form-check-input" @checked(old('clear_simbrief_api_key'))>
                                    <label class="form-check-label" for="clear_simbrief_api_key">Remove the saved SimBrief API key</label>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="adm-form-actions">
                    <button type="submit" class="btn adm-btn-primary">
                        <i class="bi bi-check-lg" aria-hidden="true"></i> Save settings
                    </button>
                    <a class="btn adm-btn-ghost" href="{{ route('admin.dashboard') }}">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <div class="adm-card adm-form-narrow mt-3" id="maintenance">
        <div class="adm-card-head">
            <div>
                <h3 class="adm-card-title">Maintenance</h3>
                <p class="adm-card-sub">Run database updates and clear caches without a terminal.</p>
            </div>
        </div>
        <div class="adm-card-body">
            <div class="adm-decision-box mb-3">
                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                Run migrations after you replace the files with a new release. Back up your database first.
            </div>
            <div class="d-flex flex-wrap gap-2">
                <form method="POST" action="{{ route('admin.maintenance.migrate') }}" onsubmit="return confirm('Run any pending database migrations now? Back up your database first.');">
                    @csrf
                    <button type="submit" class="btn adm-btn-primary">
                        <i class="bi bi-database-gear" aria-hidden="true"></i> Run database migrations
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.maintenance.clear-caches') }}">
                    @csrf
                    <button type="submit" class="btn adm-btn-outline">
                        <i class="bi bi-arrow-repeat" aria-hidden="true"></i> Clear caches
                    </button>
                </form>
            </div>
            <div class="form-text mt-2">Clear caches if styles, pages or settings look out of date after an update. This does not delete your data.</div>
        </div>
    </div>
@endsection
