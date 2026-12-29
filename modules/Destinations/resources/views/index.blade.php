@extends('layouts.app')

@section('title', 'Destination of the Month — '.setting('airline.name', 'Redbeard Virtual Airlines'))

@section('content')
    <section class="rb-page-head">
        <div class="container">
            <p class="rb-page-eyebrow">Monthly flying challenge</p>
            <h1 class="rb-page-title">Destination of the Month</h1>
            <p class="rb-page-lead">One destination is chosen for each month. Land there during that month with an approved PIREP to complete it. Complete every destination published for a calendar year to earn that year's award.</p>
        </div>
    </section>

    <section class="rb-page-body">
        <div class="container">
            @if (! $hasDestinations)
                <div class="rb-empty">
                    <div class="rb-empty-icon"><i class="bi bi-geo-alt" aria-hidden="true"></i></div>
                    <h3>No destinations have been published yet</h3>
                    <p>The airline has not chosen a destination of the month yet. Check back soon, or browse the live route board for your next flight.</p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <a class="btn rb-btn-primary" href="{{ route('schedules.index') }}"><i class="bi bi-signpost-2" aria-hidden="true"></i> Explore schedules</a>
                        <a class="btn rb-btn-soft" href="{{ route('pireps.create') }}">File a PIREP</a>
                    </div>
                </div>
            @else
                @if ($year === $currentYear)
                    @if ($currentRow)
                        @php
                            $featured = $currentRow['destination'];
                            $featuredAirport = $featured->airport;
                            $featuredDone = $currentRow['done'];
                            $featuredPlace = collect([$featuredAirport?->city, $featuredAirport?->country])->filter()->implode(', ');
                        @endphp
                        <article class="rb-destination-feature mb-5">
                            <div class="rb-destination-feature-copy">
                                <p class="rb-destination-kicker">
                                    <i class="bi bi-calendar-heart-fill" aria-hidden="true"></i>
                                    {{ $featured->monthLabel() }} &middot; This month's destination
                                </p>
                                <h2 class="rb-destination-feature-title">{{ $featuredAirport?->icao }}</h2>
                                <p class="rb-destination-feature-name">{{ $featuredAirport?->name }}</p>
                                @if ($featuredPlace !== '')
                                    <p class="rb-destination-feature-place">{{ $featuredPlace }}</p>
                                @endif
                                @if ($featured->note)
                                    <p class="rb-destination-feature-note">{{ $featured->note }}</p>
                                @endif

                                <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                                    @if ($currentPilot)
                                        @if ($featuredDone)
                                            <span class="rb-chip rb-chip-success"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Landed {{ \Illuminate\Support\Carbon::parse($currentRow['flight_date'])->format('M j, Y') }}</span>
                                        @else
                                            <span class="rb-chip"><i class="bi bi-hourglass-split" aria-hidden="true"></i> Not landed yet this month</span>
                                        @endif
                                    @else
                                        <a class="rb-chip rb-chip-accent" href="{{ route('pilot.login') }}"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Sign in to track your landings</a>
                                    @endif
                                </div>

                                @if ($featuredAirport)
                                    <div class="rb-destination-feature-actions">
                                        <a class="btn rb-btn-light" href="{{ route('book.index', ['arrival' => $featuredAirport->icao]) }}">
                                            <i class="bi bi-ticket-perforated" aria-hidden="true"></i> Book a flight to {{ $featuredAirport->icao }}
                                        </a>
                                        <a class="btn rb-btn-ghost" href="{{ route('pireps.create', ['arrival' => $featuredAirport->icao]) }}">
                                            <i class="bi bi-journal-plus" aria-hidden="true"></i> File a PIREP
                                        </a>
                                    </div>
                                @endif
                            </div>

                            <div class="rb-destination-feature-stamp" aria-hidden="true">
                                <span class="rb-destination-feature-month">{{ \Modules\Destinations\Models\DestinationMonth::MONTHS[$currentMonth] }}</span>
                                <span class="rb-destination-feature-year">{{ $currentYear }}</span>
                                <i class="bi bi-geo-alt-fill"></i>
                            </div>
                        </article>
                    @else
                        <div class="rb-panel mb-5">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                                <div>
                                    <h2 class="rb-panel-title mb-1">No destination is posted for {{ \Modules\Destinations\Models\DestinationMonth::MONTHS[$currentMonth] }} {{ $currentYear }} yet</h2>
                                    <p class="rb-panel-sub mb-0">The airline has not chosen this month's destination yet. Browse the calendar below for the destinations that are already open.</p>
                                </div>
                                <span class="rb-chip"><i class="bi bi-calendar3" aria-hidden="true"></i> {{ $currentYear }}</span>
                            </div>
                        </div>
                    @endif
                @endif

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                    <div>
                        <h2 class="rb-subhead mb-1">{{ $year }} destination calendar</h2>
                        <p class="rb-form-note mb-0">A landing counts when your approved PIREP arrives at the destination airport with a flight date inside that month.</p>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2" aria-label="Choose a calendar year">
                        @foreach ($years as $option)
                            <a class="btn btn-sm {{ $option === $year ? 'rb-btn-primary' : 'rb-btn-soft' }}" href="{{ route('destinations.index', ['year' => $option]) }}" @if ($option === $year) aria-current="page" @endif>{{ $option }}</a>
                        @endforeach
                    </div>
                </div>

                <div class="rb-panel rb-destination-summary mb-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div>
                            <span class="rb-destination-summary-label">{{ $currentPilot ? $currentPilot->name.' · ' : '' }}{{ $year }} award progress</span>
                            @if ($currentPilot)
                                <strong class="rb-destination-summary-title">{{ $yearProgress['completed'] }} of {{ $yearProgress['total'] }} {{ \Illuminate\Support\Str::plural('destination', $yearProgress['total']) }} landed</strong>
                            @else
                                <strong class="rb-destination-summary-title">{{ $yearProgress['total'] }} {{ \Illuminate\Support\Str::plural('destination', $yearProgress['total']) }} {{ $yearProgress['total'] === 1 ? 'counts' : 'count' }} toward the {{ $year }} award</strong>
                            @endif
                        </div>
                        @if ($currentPilot)
                            @if ($yearProgress['earned'])
                                <span class="rb-chip rb-chip-success"><i class="bi bi-trophy-fill" aria-hidden="true"></i> {{ $year }} award earned</span>
                            @elseif ($yearProgress['total'] === 0)
                                <span class="rb-chip"><i class="bi bi-calendar3" aria-hidden="true"></i> No destinations for {{ $year }}</span>
                            @else
                                <span class="rb-chip"><i class="bi bi-hourglass-split" aria-hidden="true"></i> {{ $yearProgress['remaining'] }} to go</span>
                            @endif
                        @else
                            <a class="btn rb-btn-soft btn-sm" href="{{ route('pilot.login') }}"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Sign in to track progress</a>
                        @endif
                    </div>
                    @if ($currentPilot && $yearProgress['total'] > 0)
                        <div class="progress rb-progress mt-3" role="progressbar" aria-label="{{ $year }} destination award progress" aria-valuenow="{{ $yearProgress['completed'] }}" aria-valuemin="0" aria-valuemax="{{ $yearProgress['total'] }}">
                            <div class="progress-bar" style="width: {{ $yearProgress['percent'] }}%"></div>
                        </div>
                    @endif
                </div>

                @php
                    $rowsByMonth = collect($yearProgress['destinations'])->keyBy(fn ($row) => $row['destination']->month);
                @endphp

                <div class="row g-3 mb-5">
                    @for ($month = 1; $month <= 12; $month++)
                        @php
                            $destination = $destinations->firstWhere('month', $month);
                            $row = $rowsByMonth->get($month);
                            $done = (bool) ($row['done'] ?? false);
                            $isCurrent = $year === $currentYear && $month === $currentMonth;
                            $destinationAirport = $destination?->airport;
                            $place = $destinationAirport
                                ? collect([$destinationAirport->city, $destinationAirport->country])->filter()->implode(', ')
                                : '';
                        @endphp
                        <div class="col-6 col-md-4 col-xl-3">
                            <article class="rb-month-card {{ $isCurrent ? 'is-current' : '' }} {{ $done ? 'is-done' : '' }} {{ $destination ? '' : 'is-empty' }} h-100">
                                <div class="rb-month-card-head">
                                    <span class="rb-month-card-name">{{ \Modules\Destinations\Models\DestinationMonth::MONTHS[$month] }}</span>
                                    @if ($isCurrent)
                                        <span class="rb-month-card-now">This month</span>
                                    @endif
                                </div>

                                @if ($destination && $destinationAirport)
                                    <div class="rb-month-card-code">{{ $destinationAirport->icao }}</div>
                                    <div class="rb-month-card-airport">{{ $destinationAirport->name }}</div>
                                    @if ($place !== '')
                                        <div class="rb-month-card-place">{{ $place }}</div>
                                    @endif
                                    @if ($destination->note)
                                        <p class="rb-month-card-note">{{ $destination->note }}</p>
                                    @endif

                                    <div class="rb-month-card-foot">
                                        @if ($currentPilot)
                                            @if ($done)
                                                <span class="rb-chip rb-chip-success"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Landed {{ \Illuminate\Support\Carbon::parse($row['flight_date'])->format('M j') }}</span>
                                            @else
                                                <span class="rb-chip"><i class="bi bi-hourglass-split" aria-hidden="true"></i> Not yet</span>
                                            @endif
                                        @endif
                                        <div class="rb-month-card-actions">
                                            <a class="btn rb-btn-soft btn-sm" href="{{ route('book.index', ['arrival' => $destinationAirport->icao]) }}" aria-label="Book a flight to {{ $destinationAirport->icao }}"><i class="bi bi-ticket-perforated" aria-hidden="true"></i> Book</a>
                                            <a class="btn rb-btn-outline btn-sm" href="{{ route('pireps.create', ['arrival' => $destinationAirport->icao]) }}" aria-label="File a PIREP arriving at {{ $destinationAirport->icao }}"><i class="bi bi-journal-plus" aria-hidden="true"></i> PIREP</a>
                                        </div>
                                    </div>
                                @else
                                    <div class="rb-month-card-none"><i class="bi bi-calendar3" aria-hidden="true"></i><span>No destination set</span></div>
                                @endif
                            </article>
                        </div>
                    @endfor
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <h2 class="rb-subhead mb-1">Annual awards</h2>
                        <p class="rb-form-note mb-0">Each award is earned by completing every destination published for that calendar year. Awards are calculated live from approved PIREPs.</p>
                    </div>
                    <span class="rb-chip rb-chip-accent"><i class="bi bi-trophy-fill" aria-hidden="true"></i> {{ count($awards) }} {{ \Illuminate\Support\Str::plural('award', count($awards)) }}</span>
                </div>

                <div class="row g-4">
                    @foreach ($awards as $award)
                        @php
                            $awardPercent = $award['percent'];
                            $awardEarned = $currentPilot ? $award['earned'] : null;
                        @endphp
                        <div class="col-md-6 col-xl-4">
                            <article class="rb-award-card {{ $awardEarned ? 'is-earned' : '' }} h-100">
                                <div class="rb-award-top">
                                    <span class="rb-award-icon" aria-hidden="true"><i class="bi bi-geo-alt-fill"></i></span>
                                    @if ($currentPilot)
                                        @if ($award['earned'])
                                            <span class="rb-chip rb-chip-success"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Earned</span>
                                        @else
                                            <span class="rb-chip"><i class="bi bi-hourglass-split" aria-hidden="true"></i> {{ $award['completed'] }} / {{ $award['total'] }} landed</span>
                                        @endif
                                    @else
                                        <span class="rb-chip"><i class="bi bi-trophy-fill" aria-hidden="true"></i> Annual award</span>
                                    @endif
                                </div>

                                <h3 class="rb-award-title">{{ $award['year'] }} Destination of the Month Award</h3>
                                <p class="rb-award-desc">Complete all {{ $award['total'] }} {{ \Illuminate\Support\Str::plural('destination', $award['total']) }} published for {{ $award['year'] }} within that calendar year.</p>

                                <div class="rb-award-target">
                                    <i class="bi bi-bullseye" aria-hidden="true"></i>
                                    <span>All {{ $award['total'] }} {{ $award['year'] }} {{ \Illuminate\Support\Str::plural('destination', $award['total']) }}</span>
                                </div>

                                @if ($currentPilot)
                                    <div class="rb-award-progress">
                                        <div class="d-flex justify-content-between small fw-semibold mb-1">
                                            <span>Your total: {{ $award['completed'] }} of {{ $award['total'] }} landed</span>
                                            <span>{{ $awardPercent }}%</span>
                                        </div>
                                        <div class="progress rb-progress" role="progressbar" aria-label="{{ $award['year'] }} Destination of the Month Award progress" aria-valuenow="{{ $awardPercent }}" aria-valuemin="0" aria-valuemax="100">
                                            <div class="progress-bar" style="width: {{ $awardPercent }}%"></div>
                                        </div>
                                        <div class="rb-form-note mt-2">
                                            @if ($award['earned'])
                                                Unlocked by landing at every {{ $award['year'] }} destination. Congratulations!
                                            @elseif ($award['completed'] === 0)
                                                No {{ $award['year'] }} destinations landed yet. Open the calendar above to start.
                                            @else
                                                {{ $award['remaining'] }} {{ \Illuminate\Support\Str::plural('destination', $award['remaining']) }} left to complete the {{ $award['year'] }} award.
                                            @endif
                                        </div>
                                        @if ($award['year'] !== $year)
                                            <a class="rb-link-arrow d-inline-flex mt-2" href="{{ route('destinations.index', ['year' => $award['year']]) }}">View {{ $award['year'] }} calendar <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                                        @endif
                                    </div>
                                @endif
                            </article>
                        </div>
                    @endforeach
                </div>

                @unless ($currentPilot)
                    <p class="rb-form-note mt-4 mb-0">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        Sign in to your pilot account to track your landings and annual award progress. Only approved PIREPs count.
                    </p>
                @endunless
            @endif
        </div>
    </section>
@endsection
