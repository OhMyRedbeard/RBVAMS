@extends('layouts.app')

@section('title', 'Pilot center — '.setting('airline.name', 'Redbeard Virtual Airlines'))

@section('content')
    @php
        $displayRank = $stats['rank'] ?? null;
        $activeBookings = $bookings->whereNull('pirep_id');
        $siteUrl = rtrim(url('/'), '/');
    @endphp

    <section class="rb-page-head">
        <div class="container">
            <p class="rb-page-eyebrow">Pilot center</p>
            <h1 class="rb-page-title">Welcome back, {{ $pilot->name }}.</h1>
            <p class="rb-page-lead">Your pilot record, bookings and WingACARS connection all live here.</p>
        </div>
    </section>

    <section class="rb-page-body">
        <div class="container">
            @if ($errors->any())
                @include('partials.errors')
            @endif

            @if (session('success'))
                <div class="rb-alert rb-alert-success mb-4" role="status">
                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            <div class="rb-pilot-profile rb-panel mb-4">
                <div class="rb-pilot-profile-head">
                    <div class="rb-pilot-strip-main">
                        <span class="rb-rsvp-avatar rb-rsvp-avatar-lg" aria-hidden="true">{{ $pilot->initials() ?: strtoupper(mb_substr($pilot->name, 0, 1)) }}</span>
                        <div>
                            <span class="rb-pilot-strip-label">Pilot account</span>
                            <strong class="rb-pilot-profile-name">{{ $pilot->name }}</strong>
                            <div class="rb-pilot-profile-meta">
                                <span><i class="bi bi-envelope" aria-hidden="true"></i> {{ $pilot->email }}</span>
                                @if ($displayRank !== null)
                                    <span><i class="bi bi-trophy" aria-hidden="true"></i> Rank #{{ $displayRank }} of {{ max(1, \App\Models\Pilot::query()->where('is_active', true)->count()) }}</span>
                                @endif
                                <span><i class="bi bi-calendar3" aria-hidden="true"></i> Joined {{ $pilot->created_at?->format('M j, Y') }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn rb-btn-primary" href="{{ route('pireps.create') }}">
                            <i class="bi bi-journal-plus" aria-hidden="true"></i> File a PIREP
                        </a>
                        <a class="btn rb-btn-soft" href="{{ route('pilot.bookings.index') }}">
                            <i class="bi bi-ticket-perforated" aria-hidden="true"></i> My bookings
                        </a>
                    </div>
                </div>

                <div class="rb-pilot-stats">
                    <div class="rb-pilot-stat">
                        <i class="bi bi-airplane-engines" aria-hidden="true"></i>
                        <strong>{{ number_format($stats['flights']) }}</strong>
                        <span>Approved {{ \Illuminate\Support\Str::plural('flight', $stats['flights']) }}</span>
                    </div>
                    <div class="rb-pilot-stat">
                        <i class="bi bi-clock-history" aria-hidden="true"></i>
                        <strong>{{ number_format($stats['hours'], 1) }}</strong>
                        <span>Flight hours</span>
                    </div>
                    <div class="rb-pilot-stat">
                        <i class="bi bi-globe-americas" aria-hidden="true"></i>
                        <strong>{{ number_format($stats['distance_nm']) }}</strong>
                        <span>Nautical miles flown</span>
                    </div>
                    <div class="rb-pilot-stat">
                        <i class="bi bi-people" aria-hidden="true"></i>
                        <strong>{{ number_format($stats['passengers']) }}</strong>
                        <span>Passengers carried</span>
                    </div>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-lg-7">
                    <div class="rb-panel rb-form h-100">
                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                            <div>
                                <h2 class="rb-panel-title mb-1">WingACARS connection</h2>
                                <p class="rb-panel-sub mb-0">Enter this site address and your personal API key in WingACARS. The app uses them to fetch your bids and file PIREPs.</p>
                            </div>
                            <span class="rb-chip rb-chip-gold"><i class="bi bi-broadcast-pin" aria-hidden="true"></i> ACARS ready</span>
                        </div>

                        <div class="mb-3">
                            <span class="rb-label d-block">Site address</span>
                            <div class="d-flex flex-wrap gap-2">
                                <input type="text" value="{{ $siteUrl }}" readonly class="form-control rb-api-key" id="pilot-site-url" aria-label="Airline site address">
                                <button type="button" class="btn rb-btn-soft flex-shrink-0" data-copy-target="#pilot-site-url">
                                    <i class="bi bi-clipboard" aria-hidden="true"></i> Copy
                                </button>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="rb-label" for="pilot-api-key">API key</label>
                            <div class="d-flex flex-column flex-sm-row gap-2">
                                <input type="text" value="{{ $pilot->api_key }}" readonly id="pilot-api-key" class="form-control rb-api-key" aria-label="WingACARS API key" autocomplete="off" spellcheck="false">
                                <button type="button" class="btn rb-btn-soft flex-shrink-0" data-copy-target="#pilot-api-key">
                                    <i class="bi bi-clipboard" aria-hidden="true"></i> Copy
                                </button>
                            </div>
                            <div class="form-text">Keep this key private. Anyone with it can fetch your bids and file flights as you.</div>
                        </div>

                        <form method="POST" action="{{ route('pilot.api-key.regenerate') }}" onsubmit="return confirm('Regenerate your API key? WingACARS will stop working until you enter the new key.');">
                            @csrf
                            <button type="submit" class="btn rb-btn-outline btn-sm">
                                <i class="bi bi-arrow-repeat" aria-hidden="true"></i> Regenerate API key
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="rb-panel h-100 d-flex flex-column">
                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                            <div>
                                <h2 class="rb-panel-title mb-1">Your bookings</h2>
                                <p class="rb-panel-sub mb-0">Booked flights become WingACARS bids until a PIREP is filed.</p>
                            </div>
                            <span class="rb-chip rb-chip-accent"><i class="bi bi-ticket-perforated" aria-hidden="true"></i> {{ $unflownCount }} open {{ \Illuminate\Support\Str::plural('bid', $unflownCount) }}</span>
                        </div>

                        @if ($bookings->isEmpty())
                            <div class="rb-empty flex-grow-1 py-4">
                                <div class="rb-empty-icon"><i class="bi bi-ticket-perforated" aria-hidden="true"></i></div>
                                <h3>No bookings yet</h3>
                                <p>Pick a route and airframe from the schedule board. Your booking appears in WingACARS as a bid.</p>
                                <a class="btn rb-btn-primary" href="{{ route('book.index') }}"><i class="bi bi-search" aria-hidden="true"></i> Book a flight</a>
                            </div>
                        @else
                            <div class="rb-flight-list flex-grow-1">
                                @foreach ($bookings as $booking)
                                    @php
                                        $schedule = $booking->schedule;
                                        $isFlown = $booking->isFlown();
                                    @endphp
                                    <div class="rb-flight-row">
                                        <div class="rb-flight-date">{{ $booking->created_at->format('M j') }}</div>
                                        <div>
                                            <div class="rb-flight-route">
                                                {{ $schedule->departureAirport->icao }} <i class="bi bi-airplane-fill" aria-hidden="true"></i> {{ $schedule->arrivalAirport->icao }}
                                            </div>
                                            <div class="rb-flight-meta">{{ $booking->flight_number }} &middot; {{ $booking->fare_name ?: 'Standard fare' }}</div>
                                        </div>
                                        <div class="rb-flight-time">
                                            @if ($isFlown)
                                                {{ ucfirst($booking->pirep?->status ?? 'Filed') }}
                                            @else
                                                Bid
                                            @endif
                                            <span><a href="{{ route('book.show', $booking->reference) }}">{{ $booking->reference }}</a></span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mt-3">
                                <a class="rb-link-arrow" href="{{ route('pilot.bookings.index') }}">All bookings <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="rb-panel">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <h2 class="rb-panel-title mb-1">Recent PIREPs</h2>
                                <p class="rb-panel-sub mb-0">Manual reports and WingACARS flights linked to your pilot account.</p>
                            </div>
                            <a class="btn rb-btn-soft btn-sm" href="{{ route('pireps.create') }}"><i class="bi bi-journal-plus" aria-hidden="true"></i> New PIREP</a>
                        </div>

                        @if ($recentPireps->isEmpty())
                            <p class="rb-panel-sub mb-0">You have not filed a PIREP yet. Book a flight, fly it, and file the report by hand or through WingACARS.</p>
                        @else
                            <div class="rb-flight-list">
                                @foreach ($recentPireps as $pirep)
                                    <div class="rb-flight-row">
                                        <div class="rb-flight-date">{{ $pirep->flight_date->format('M j, Y') }}</div>
                                        <div>
                                            <div class="rb-flight-route">
                                                {{ $pirep->departureAirport->icao }} <i class="bi bi-airplane-fill" aria-hidden="true"></i> {{ $pirep->arrivalAirport->icao }}
                                            </div>
                                            <div class="rb-flight-meta">{{ $pirep->flight_number }} &middot; {{ $pirep->source_label }} &middot; {{ $pirep->payload_label }}</div>
                                        </div>
                                        <div class="rb-flight-time">
                                            {{ ucfirst(str_replace('_', ' ', $pirep->status)) }}
                                            <span>{{ $pirep->reference }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="rb-panel h-100">
                        <h2 class="rb-panel-title">Pilot tools</h2>
                        <p class="rb-panel-sub">Everything tied to your pilot account.</p>
                        <div class="d-grid gap-2">
                            <a class="btn rb-btn-soft" href="{{ route('pilots.index') }}"><i class="bi bi-person-badge" aria-hidden="true"></i> My public pilot record</a>
                            <a class="btn rb-btn-soft" href="{{ route('pilot.profile.edit') }}"><i class="bi bi-gear" aria-hidden="true"></i> Profile and password</a>
                            <a class="btn rb-btn-soft" href="{{ route('pilot.bookings.index') }}"><i class="bi bi-ticket-perforated" aria-hidden="true"></i> Booking history</a>
                            @if (module_enabled('awards'))
                                <a class="btn rb-btn-soft" href="{{ route('awards.index') }}"><i class="bi bi-trophy" aria-hidden="true"></i> Awards</a>
                            @endif
                            @if (module_enabled('tours'))
                                <a class="btn rb-btn-soft" href="{{ route('tours.index') }}"><i class="bi bi-map" aria-hidden="true"></i> Tours</a>
                            @endif
                            @if (module_enabled('destinations'))
                                <a class="btn rb-btn-soft" href="{{ route('destinations.index') }}"><i class="bi bi-geo-alt" aria-hidden="true"></i> Destinations</a>
                            @endif
                        </div>
                        <hr class="my-3">
                        <form method="POST" action="{{ route('pilot.logout') }}">
                            @csrf
                            <button type="submit" class="btn rb-btn-ghost w-100"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Sign out</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-copy-target]').forEach(function (button) {
    button.addEventListener('click', function () {
        const target = document.querySelector(button.getAttribute('data-copy-target'));
        if (!target) return;
        const finish = function (ok) {
            const original = button.innerHTML;
            button.innerHTML = ok
                ? '<i class="bi bi-check2" aria-hidden="true"></i> Copied'
                : '<i class="bi bi-clipboard" aria-hidden="true"></i> Copy';
            if (!ok) target.select();
            window.setTimeout(function () { button.innerHTML = original; }, 1800);
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(target.value).then(function () { finish(true); }).catch(function () { finish(false); });
        } else {
            target.select();
            target.setSelectionRange(0, target.value.length);
            let ok = false;
            try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
            finish(ok);
        }
    });
});
</script>
@endpush
