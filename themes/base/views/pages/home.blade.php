@extends('layouts.app')

@section('title', setting('airline.name', 'Redbeard Virtual Airlines').' — Virtual airline')

@section('content')
    @php
        $heroImage = appearance_image('hero_image');
    @endphp
    <section class="rb-hero {{ $heroImage ? 'rb-hero-has-image' : '' }}">
        <div class="rb-hero-art" aria-hidden="true">
            <img src="{{ $heroImage ?: theme_asset('img/hero-sky.svg') }}" alt="">
        </div>

        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <p class="rb-eyebrow">
                        <span class="rb-eyebrow-dot" aria-hidden="true"></span>
                        {{ appearance_wording('home.hero_kicker') }}
                    </p>
                    <h1 class="rb-hero-title">{!! appearance()->heroTitleHtml() !!}</h1>
                    <p class="rb-hero-lead">
                        {{ appearance_wording('airline.tagline') }}
                    </p>

                    <div class="rb-hero-actions">
                        <a class="btn rb-btn-primary btn-lg" href="{{ route('book.index') }}">
                            <i class="bi bi-ticket-perforated" aria-hidden="true"></i> Book a flight
                        </a>
                        <a class="btn rb-btn-ghost btn-lg" href="{{ route('schedules.index') }}">
                            Explore schedules <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                    </div>

                    <div class="rb-hero-stats">
                        <div class="rb-hero-stat">
                            <strong>{{ $stats['fleet'] }}</strong>
                            <span>Airframe types</span>
                        </div>
                        <div class="rb-hero-stat">
                            <strong>{{ $stats['routes'] }}</strong>
                            <span>Unique routes</span>
                        </div>
                        <div class="rb-hero-stat">
                            <strong>{{ $stats['pireps'] }}</strong>
                            <span>PIREPs approved</span>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="rb-dispatch">
                        @if ($featured)
                            <div class="rb-dispatch-head">
                                <span class="rb-dispatch-label">Dispatch board &middot; Route spotlight</span>
                                <span class="rb-dispatch-flight">{{ $featured->flight_number }}</span>
                            </div>

                            <div class="rb-dispatch-route">
                                <div>
                                    <div class="rb-dispatch-code">{{ $featured->departureAirport->icao }}</div>
                                    <div class="rb-dispatch-airport">{{ \Illuminate\Support\Str::limit($featured->departureAirport->city ?? $featured->departureAirport->name, 22) }}</div>
                                </div>
                                <div class="rb-dispatch-track" aria-hidden="true">
                                    <i class="bi bi-airplane-fill"></i>
                                </div>
                                <div class="text-end">
                                    <div class="rb-dispatch-code">{{ $featured->arrivalAirport->icao }}</div>
                                    <div class="rb-dispatch-airport">{{ \Illuminate\Support\Str::limit($featured->arrivalAirport->city ?? $featured->arrivalAirport->name, 22) }}</div>
                                </div>
                            </div>

                            @php
                                $featuredIsCargo = $featured->isCargo();
                                $featuredClass = $featured->cheapestClass();
                            @endphp
                            <div class="rb-dispatch-meta">
                                <div>
                                    <span>Distance</span>
                                    <strong>{{ number_format($featured->distance_nm) }} nm</strong>
                                </div>
                                <div>
                                    <span>{{ $featuredIsCargo ? 'Cargo / '.($featuredClass?->airframeType?->weightLabel() ?? 'lb') : 'Fare / seat' }}</span>
                                    <strong>{{ $featuredClass ? money($featuredClass->price) : '—' }}</strong>
                                </div>
                                <div>
                                    <span>Booked</span>
                                    <strong>{{ $featured->bookings_count }} {{ \Illuminate\Support\Str::plural('time', $featured->bookings_count) }}</strong>
                                </div>
                            </div>

                            <a class="btn rb-btn-primary" href="{{ route('book.index', ['departure' => $featured->departureAirport->icao, 'arrival' => $featured->arrivalAirport->icao]) }}">
                                Search this route <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                            </a>
                        @else
                            <div class="rb-dispatch-empty">
                                <i class="bi bi-signpost-split" aria-hidden="true"></i>
                                <h3>Your network starts with one PIREP.</h3>
                                <p>File a flight report. Once an administrator approves it, the city pair lands on the schedule board and on this dispatch card.</p>
                                <a class="btn rb-btn-primary" href="{{ route('pireps.create') }}">
                                    File the first PIREP <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="rb-section">
        <div class="container">
            <div class="rb-section-head">
                <div>
                    <p class="rb-kicker">Built for the way you fly</p>
                    <h2 class="rb-section-title">Everything a virtual airline needs.<br>Nothing it doesn't.</h2>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <article class="rb-feature">
                        <span class="rb-feature-num">01</span>
                        <div class="rb-feature-icon"><i class="bi bi-airplane-engines" aria-hidden="true"></i></div>
                        <h3>One fleet, no subfleets</h3>
                        <p>An administrator adds an airframe type once with its total capacity, weight unit and class prices. Passenger classes F, J, W and Y sell seats across the total cabin; cargo class C sells weight per the airframe's own unit (kg or lb). No subfleets, no individual airframe records, no extra steps.</p>
                    </article>
                </div>
                <div class="col-md-4">
                    <article class="rb-feature">
                        <span class="rb-feature-num">02</span>
                        <div class="rb-feature-icon"><i class="bi bi-signpost-2" aria-hidden="true"></i></div>
                        <h3>Routes written by PIREPs</h3>
                        <p>Every approved PIREP adds its departure and arrival pair to the schedules once. Fly the same city pair again and the route stays unique.</p>
                    </article>
                </div>
                <div class="col-md-4">
                    <article class="rb-feature">
                        <span class="rb-feature-num">03</span>
                        <div class="rb-feature-icon"><i class="bi bi-cloud-arrow-down" aria-hidden="true"></i></div>
                        <h3>SimBrief airframes</h3>
                        <p>Enter an ICAO type code and fetch its SimBrief variants. Each airframe records its own weight unit (kg or lb), total capacity and class prices, so kg cargo aircraft and lb passenger aircraft sit side by side.</p>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <section class="rb-section rb-section-alt" id="routes">
        <div class="container">
            <div class="rb-section-head">
                <div>
                    <p class="rb-kicker">Route network</p>
                    <h2 class="rb-section-title">Routes on the board</h2>
                    <p class="rb-section-lead">Each card is one unique city pair, opened by a PIREP and approved by the airline.</p>
                </div>
                <a class="rb-link-arrow" href="{{ route('schedules.index') }}">All schedules <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>

            @if ($routes->isNotEmpty())
                <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
                    @foreach ($routes as $route)
                        <div class="col">
                            @include('partials.route-card', ['schedule' => $route])
                        </div>
                    @endforeach
                </div>
            @else
                <div class="rb-empty">
                    <div class="rb-empty-icon"><i class="bi bi-signpost-split" aria-hidden="true"></i></div>
                    <h3>No routes yet</h3>
                    <p>Schedules come from approved PIREPs. File one report for a city pair you have flown and the first route will appear here.</p>
                    <a class="btn rb-btn-primary" href="{{ route('pireps.create') }}"><i class="bi bi-journal-plus" aria-hidden="true"></i> File a PIREP</a>
                </div>
            @endif
        </div>
    </section>

    @if ($recentPireps->isNotEmpty())
        <section class="rb-section">
            <div class="container">
                <div class="rb-section-head">
                    <div>
                        <p class="rb-kicker">Recently flown</p>
                        <h2 class="rb-section-title">Latest approved PIREPs</h2>
                        <p class="rb-section-lead">Real flights from the crew, reviewed and added to the airline's story.</p>
                    </div>
                    <a class="rb-link-arrow" href="{{ route('pireps.create') }}">File yours <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>

                <div class="rb-flight-list">
                    @foreach ($recentPireps as $pirep)
                        <div class="rb-flight-row">
                            <div class="rb-flight-date">{{ $pirep->flight_date->format('M j, Y') }}</div>
                            <div>
                                <div class="rb-flight-route">
                                    {{ $pirep->departureAirport->icao }}
                                    <i class="bi bi-airplane-fill" aria-hidden="true"></i>
                                    {{ $pirep->arrivalAirport->icao }}
                                </div>
                                <div class="rb-flight-meta">
                                    {{ $pirep->pilot_name }} &middot; {{ $pirep->airframe_name }} &middot; {{ number_format($pirep->distance_nm) }} nm
                                </div>
                            </div>
                            <div class="rb-flight-time">
                                {{ $pirep->formatted_duration }}
                                <span>{{ $pirep->flight_number }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="rb-section rb-section-tight" id="how-it-works">
        <div class="container">
            <div class="rb-cta-band">
                <div class="row align-items-center g-4">
                    <div class="col-lg-9">
                        <p class="rb-kicker">From PIREP to route</p>
                        <h2>{{ appearance_wording('home.cta_title') }}</h2>
                        <p>Sign in to your pilot account, book the flight with your fare class, fly it in your simulator with WingACARS or by hand, and file a PIREP. An administrator approves it and the schedule takes care of itself.</p>

                        <div class="rb-cta-steps">
                            <span class="rb-cta-step"><b>01</b> Book a flight</span>
                            <span class="rb-cta-step"><b>02</b> Fly the route</span>
                            <span class="rb-cta-step"><b>03</b> File a PIREP</span>
                            <span class="rb-cta-step"><b>04</b> Get approved</span>
                        </div>

                        <div class="rb-hero-actions">
                            <a class="btn rb-btn-light btn-lg" href="{{ route('pireps.create') }}"><i class="bi bi-journal-plus" aria-hidden="true"></i> File a PIREP</a>
                            <a class="btn rb-btn-ghost btn-lg" href="{{ route('book.index') }}">Book a flight</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
