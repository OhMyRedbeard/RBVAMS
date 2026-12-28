@extends('layouts.app')

@section('title', $tour->title.' — Tours — '.setting('airline.name', 'Redbeard Virtual Airlines'))
@section('meta_description', $tour->summary ?: setting('site.description', ''))

@section('content')
    <section class="rb-page-head">
        <div class="container">
            <p class="rb-page-eyebrow">
                <a href="{{ route('tours.index') }}" class="rb-eyebrow-link">Tours</a>
                &middot; {{ $tour->difficultyLabel() }} tour
            </p>
            <h1 class="rb-page-title">{{ $tour->title }}</h1>
            @if ($tour->summary)
                <p class="rb-page-lead">{{ $tour->summary }}</p>
            @endif
        </div>
    </section>

    <section class="rb-page-body">
        <div class="container">
            @if ($errors->any())
                @include('partials.errors')
            @endif

            <div class="row g-4">
                <div class="col-lg-8">
                    <article class="rb-panel mb-4">
                        <div class="rb-event-flags">
                            <span class="rb-chip rb-difficulty rb-difficulty-{{ $tour->difficulty }}">
                                <i class="bi bi-bar-chart-fill" aria-hidden="true"></i> {{ $tour->difficultyLabel() }}
                            </span>
                            <span class="rb-chip"><i class="bi bi-signpost-split" aria-hidden="true"></i> {{ $tour->legs->count() }} {{ \Illuminate\Support\Str::plural('leg', $tour->legs->count()) }}</span>
                            @if ($tour->is_featured)
                                <span class="rb-chip rb-chip-gold"><i class="bi bi-star-fill" aria-hidden="true"></i> Featured tour</span>
                            @endif
                        </div>

                        @if ($tour->description)
                            <div class="rb-prose mt-3">{!! nl2br(e($tour->description)) !!}</div>
                        @else
                            <p class="rb-text-soft mt-3 mb-0">Fly each leg in any order, in your own time. File a PIREP after every flight and your progress on this page updates when the PIREP is approved.</p>
                        @endif
                    </article>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h2 class="rb-subhead mb-0">Tour legs</h2>
                        <span class="rb-form-note">A leg counts once an approved PIREP shows that city pair.</span>
                    </div>

                    <ol class="rb-tour-legs">
                        @foreach ($tour->legs as $leg)
                            @php
                                $row = $progress['legs'][$loop->index] ?? null;
                                $done = (bool) ($row['done'] ?? false);
                                $schedule = $schedules->get($leg->routeKey());
                                $airportRoute = $leg->departureAirport?->icao.' → '.$leg->arrivalAirport?->icao;
                            @endphp
                            <li class="rb-tour-leg {{ $done ? 'is-done' : '' }}">
                                <div class="rb-tour-leg-num" aria-hidden="true">
                                    @if ($done)
                                        <i class="bi bi-check-lg"></i>
                                    @else
                                        {{ $loop->iteration }}
                                    @endif
                                </div>
                                <div class="rb-tour-leg-main">
                                    <div class="rb-tour-leg-route">
                                        <div class="rb-tour-airport">
                                            <strong>{{ $leg->departureAirport?->icao }}</strong>
                                            <small>{{ $leg->departureAirport?->name }}@if ($leg->departureAirport?->city) &middot; {{ $leg->departureAirport->city }}@endif</small>
                                        </div>
                                        <div class="rb-tour-leg-arrow" aria-hidden="true">
                                            <span></span>
                                            <i class="bi bi-airplane-fill"></i>
                                        </div>
                                        <div class="rb-tour-airport text-lg-end">
                                            <strong>{{ $leg->arrivalAirport?->icao }}</strong>
                                            <small>{{ $leg->arrivalAirport?->name }}@if ($leg->arrivalAirport?->city) &middot; {{ $leg->arrivalAirport->city }}@endif</small>
                                        </div>
                                    </div>

                                    @if ($leg->note)
                                        <p class="rb-tour-leg-note"><i class="bi bi-chat-left-text" aria-hidden="true"></i> {{ $leg->note }}</p>
                                    @endif

                                    <div class="rb-tour-leg-actions">
                                        @if ($progress)
                                            @if ($done)
                                                <span class="rb-chip rb-chip-success">
                                                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i> Flown{{ ($row['flights'] ?? 0) > 1 ? ' · '.$row['flights'].' times' : '' }}
                                                </span>
                                            @else
                                                <span class="rb-chip"><i class="bi bi-hourglass-split" aria-hidden="true"></i> Not flown yet</span>
                                            @endif
                                        @endif

                                        @if ($schedule)
                                            <a class="btn rb-btn-soft btn-sm" href="{{ route('book.index', ['departure' => $leg->departureAirport?->icao, 'arrival' => $leg->arrivalAirport?->icao]) }}">
                                                <i class="bi bi-ticket-perforated" aria-hidden="true"></i> Book this leg
                                            </a>
                                        @endif

                                        <a class="btn rb-btn-outline btn-sm" href="{{ route('pireps.create', array_filter([
                                            'departure' => $leg->departureAirport?->icao,
                                            'arrival' => $leg->arrivalAirport?->icao,
                                            'distance_nm' => $schedule?->distance_nm,
                                            'flight_number' => $schedule?->flight_number,
                                        ])) }}">
                                            <i class="bi bi-journal-plus" aria-hidden="true"></i> File PIREP
                                        </a>
                                        <span class="visually-hidden">{{ $airportRoute }}</span>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>

                <div class="col-lg-4">
                    <div class="rb-panel rb-form mb-4" id="progress">
                        <h2 class="rb-panel-title">Your tour progress</h2>

                        @if ($currentPilot && $progress && $pilot)
                            <p class="rb-panel-sub">Signed in as <strong>{{ $pilot['name'] }}</strong>. We compare the tour legs with your approved flights and mark the legs you have flown.</p>

                            <div class="rb-progress-head">
                                <div>
                                    <span class="rb-progress-name">{{ $pilot['name'] }}</span>
                                    <span class="rb-progress-sub">Pilot record &middot; {{ number_format($pilot['flights']) }} approved {{ \Illuminate\Support\Str::plural('flight', $pilot['flights']) }}</span>
                                </div>
                                @if ($progress['completed'] === $progress['total'] && $progress['total'] > 0)
                                    <span class="rb-chip rb-chip-success"><i class="bi bi-trophy-fill" aria-hidden="true"></i> Complete</span>
                                @endif
                            </div>

                            <div class="d-flex justify-content-between small fw-semibold mt-3 mb-1">
                                <span>Legs completed</span>
                                <span>{{ $progress['completed'] }} / {{ $progress['total'] }}</span>
                            </div>
                            <div class="progress rb-progress" role="progressbar" aria-label="Tour progress" aria-valuenow="{{ $progress['completed'] }}" aria-valuemin="0" aria-valuemax="{{ max(1, $progress['total']) }}">
                                <div class="progress-bar" style="width: {{ $progress['total'] > 0 ? (int) round($progress['completed'] / $progress['total'] * 100) : 0 }}%"></div>
                            </div>

                            @if ($progress['completed'] === $progress['total'] && $progress['total'] > 0)
                                <p class="rb-panel-sub mt-3 mb-0"><i class="bi bi-stars me-1" aria-hidden="true"></i>You have flown every leg of this tour. Outstanding work.</p>
                            @elseif ($progress['completed'] === 0)
                                <p class="rb-panel-sub mt-3 mb-0">No legs on this tour yet. File a PIREP for the first leg and it will appear here after approval.</p>
                            @else
                                <p class="rb-panel-sub mt-3 mb-0">{{ $progress['total'] - $progress['completed'] }} {{ \Illuminate\Support\Str::plural('leg', $progress['total'] - $progress['completed']) }} to go. Keep going!</p>
                            @endif
                        @else
                            <p class="rb-panel-sub">Sign in to your pilot account to see which legs of this tour you have flown. Only approved PIREPs count.</p>
                            <a class="btn rb-btn-primary w-100" href="{{ route('pilot.login') }}">
                                <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Sign in to track progress
                            </a>
                        @endif
                    </div>

                    <div class="rb-panel">
                        <h2 class="rb-panel-title">Tour facts</h2>
                        <div class="rb-detail-grid mt-3">
                            <div class="rb-detail-item">
                                <span>Difficulty</span>
                                <strong>{{ $tour->difficultyLabel() }}</strong>
                            </div>
                            <div class="rb-detail-item">
                                <span>Legs</span>
                                <strong>{{ $tour->legs->count() }}</strong>
                            </div>
                            <div class="rb-detail-item rb-detail-item-wide">
                                <span>How legs count</span>
                                <strong>A leg is marked flown when you have an approved PIREP for that departure and arrival pair.</strong>
                            </div>
                        </div>
                        <a class="btn rb-btn-soft w-100 mt-3" href="{{ route('pireps.create') }}">
                            <i class="bi bi-journal-plus" aria-hidden="true"></i> File a PIREP
                        </a>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <a class="rb-link-arrow" href="{{ route('tours.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> All tours</a>
            </div>
        </div>
    </section>
@endsection
