@extends('layouts.app')

@section('title', 'Pilots — '.setting('airline.name', 'Redbeard Virtual Airlines'))

@section('content')
    <section class="rb-page-head">
        <div class="container">
            <p class="rb-page-eyebrow">The crew</p>
            <h1 class="rb-page-title">Pilots</h1>
            <p class="rb-page-lead">Every pilot has an account. Sign in to see your own record, awards and tour progress, or browse the active roster below.</p>
        </div>
    </section>

    <section class="rb-page-body">
        <div class="container">
            @if ($selected && $currentPilot)
                <section class="mb-5" id="pilot-record" aria-label="Your pilot record">
                    <div class="rb-pilot-profile rb-panel mb-4">
                        <div class="rb-pilot-profile-head">
                            <div class="rb-pilot-strip-main">
                                <span class="rb-rsvp-avatar rb-rsvp-avatar-lg" aria-hidden="true">{{ $currentPilot->initials() ?: strtoupper(mb_substr($selected['name'], 0, 1)) }}</span>
                                <div>
                                    <span class="rb-pilot-strip-label">Your pilot record</span>
                                    <strong class="rb-pilot-profile-name">{{ $selected['name'] }}</strong>
                                    <div class="rb-pilot-profile-meta">
                                        @if ($selected['rank'])
                                            <span><i class="bi bi-trophy" aria-hidden="true"></i> Rank #{{ $selected['rank'] }} of {{ $roster->count() }}</span>
                                        @endif
                                        @if ($selected['first_flight'])
                                            <span><i class="bi bi-calendar3" aria-hidden="true"></i> First flight {{ \Illuminate\Support\Carbon::parse($selected['first_flight'])->format('M j, Y') }}</span>
                                        @endif
                                        @if ($selected['last_flight'])
                                            <span><i class="bi bi-calendar-check" aria-hidden="true"></i> Latest {{ \Illuminate\Support\Carbon::parse($selected['last_flight'])->format('M j, Y') }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn rb-btn-primary btn-sm" href="{{ route('pilot.dashboard') }}">
                                    <i class="bi bi-person-badge" aria-hidden="true"></i> Pilot center
                                </a>
                                <a class="btn rb-btn-soft btn-sm" href="{{ route('pireps.create') }}">
                                    <i class="bi bi-journal-plus" aria-hidden="true"></i> File a PIREP
                                </a>
                            </div>
                        </div>

                        <div class="rb-pilot-stats">
                            <div class="rb-pilot-stat">
                                <i class="bi bi-airplane-engines" aria-hidden="true"></i>
                                <strong>{{ number_format($selected['flights']) }}</strong>
                                <span>Approved {{ \Illuminate\Support\Str::plural('flight', $selected['flights']) }}</span>
                            </div>
                            <div class="rb-pilot-stat">
                                <i class="bi bi-clock-history" aria-hidden="true"></i>
                                <strong>{{ number_format($selected['hours'], 1) }}</strong>
                                <span>Flight hours</span>
                            </div>
                            <div class="rb-pilot-stat">
                                <i class="bi bi-globe-americas" aria-hidden="true"></i>
                                <strong>{{ number_format($selected['distance_nm']) }}</strong>
                                <span>Nautical miles flown</span>
                            </div>
                            <div class="rb-pilot-stat">
                                <i class="bi bi-people" aria-hidden="true"></i>
                                <strong>{{ number_format($selected['passengers']) }}</strong>
                                <span>Passengers carried</span>
                            </div>
                        </div>
                    </div>

                    @if ($awards !== null)
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <h2 class="rb-subhead mb-0">Your awards</h2>
                            <a class="rb-link-arrow" href="{{ route('awards.index') }}">Open awards page <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                        </div>

                        @if ($awards->isEmpty())
                            <div class="rb-panel mb-4">
                                <p class="rb-panel-sub mb-0">No awards have been published yet. Keep flying &mdash; there will be something to earn soon.</p>
                            </div>
                        @else
                            <div class="row g-3 mb-4">
                                @foreach ($awards as $row)
                                    @php
                                        $award = $row['award'];
                                        $earned = $row['earned'];
                                        $percent = $row['progress'];
                                    @endphp
                                    <div class="col-md-6">
                                        <div class="rb-profile-award {{ $earned ? 'is-earned' : '' }}">
                                            <span class="rb-award-icon rb-award-icon-sm" aria-hidden="true"><i class="bi {{ $award->iconClass() }}"></i></span>
                                            <div class="flex-grow-1 min-w-0">
                                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                                    <strong class="rb-profile-award-title">{{ $award->title }}</strong>
                                                    @if ($earned)
                                                        <span class="rb-chip rb-chip-success"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Earned</span>
                                                    @else
                                                        <span class="rb-chip">{{ $percent }}%</span>
                                                    @endif
                                                </div>
                                                <div class="rb-profile-award-goal">{{ $award->thresholdLabel() }}</div>
                                                <div class="progress rb-progress rb-progress-thin" role="progressbar" aria-label="{{ $award->title }} progress" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                                                    <div class="progress-bar" style="width: {{ $percent }}%"></div>
                                                </div>
                                                <div class="rb-form-note mt-1">{{ $earned ? 'Unlocked by your approved PIREPs.' : $award->valueLabel($selected).' so far' }}</div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @endif

                    @if ($tours !== null)
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <h2 class="rb-subhead mb-0">Your tour progress</h2>
                            <a class="rb-link-arrow" href="{{ route('tours.index') }}">All tours <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                        </div>

                        @if ($tours->isEmpty())
                            <div class="rb-panel">
                                <p class="rb-panel-sub mb-0">No tours are open right now. Check back soon for a new route to complete.</p>
                            </div>
                        @else
                            <div class="row g-3">
                                @foreach ($tours as $row)
                                    @php
                                        $tour = $row['tour'];
                                        $percent = $row['total'] > 0 ? (int) round($row['completed'] / $row['total'] * 100) : 0;
                                    @endphp
                                    <div class="col-md-6">
                                        <div class="rb-profile-award rb-profile-tour h-100">
                                            <span class="rb-award-icon rb-award-icon-sm" aria-hidden="true"><i class="bi bi-map-fill"></i></span>
                                            <div class="flex-grow-1 min-w-0">
                                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                                    <strong class="rb-profile-award-title"><a href="{{ route('tours.show', ['tour' => $tour]) }}#progress">{{ $tour->title }}</a></strong>
                                                    @if ($row['total'] > 0 && $row['completed'] === $row['total'])
                                                        <span class="rb-chip rb-chip-success"><i class="bi bi-trophy-fill" aria-hidden="true"></i> Complete</span>
                                                    @else
                                                        <span class="rb-chip">{{ $row['completed'] }} / {{ $row['total'] }} legs</span>
                                                    @endif
                                                </div>
                                                <div class="rb-profile-award-goal">{{ $tour->difficultyLabel() }} tour &middot; {{ $row['total'] }} {{ \Illuminate\Support\Str::plural('leg', $row['total']) }}</div>
                                                <div class="progress rb-progress rb-progress-thin" role="progressbar" aria-label="{{ $tour->title }} progress" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                                                    <div class="progress-bar" style="width: {{ $percent }}%"></div>
                                                </div>
                                                <div class="rb-form-note mt-1">
                                                    @if ($row['total'] > 0 && $row['completed'] === $row['total'])
                                                        Every leg flown. Well done!
                                                    @elseif ($row['completed'] === 0)
                                                        No legs flown yet &mdash; open the tour to see its legs.
                                                    @else
                                                        {{ $row['total'] - $row['completed'] }} {{ \Illuminate\Support\Str::plural('leg', $row['total'] - $row['completed']) }} to go.
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @endif

                    @if ($destinationAwards !== null)
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <h2 class="rb-subhead mb-0">Destination of the Month awards</h2>
                            <a class="rb-link-arrow" href="{{ route('destinations.index') }}">Open destinations <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                        </div>
                        <div class="row g-3 mb-4">
                            @foreach ($destinationAwards as $destinationAward)
                                @php $destinationPercent = $destinationAward['percent']; @endphp
                                <div class="col-md-6">
                                    <div class="rb-profile-award {{ $destinationAward['earned'] ? 'is-earned' : '' }} h-100">
                                        <span class="rb-award-icon rb-award-icon-sm" aria-hidden="true"><i class="bi bi-geo-alt-fill"></i></span>
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                                <strong class="rb-profile-award-title">
                                                    <a href="{{ route('destinations.index', ['year' => $destinationAward['year']]) }}">{{ $destinationAward['year'] }} Destination of the Month Award</a>
                                                </strong>
                                                @if ($destinationAward['earned'])
                                                    <span class="rb-chip rb-chip-success"><i class="bi bi-trophy-fill" aria-hidden="true"></i> Earned</span>
                                                @else
                                                    <span class="rb-chip">{{ $destinationAward['completed'] }} / {{ $destinationAward['total'] }} landed</span>
                                                @endif
                                            </div>
                                            <div class="rb-profile-award-goal">Land at all {{ $destinationAward['total'] }} {{ \Illuminate\Support\Str::plural('destination', $destinationAward['total']) }} published for {{ $destinationAward['year'] }}</div>
                                            <div class="progress rb-progress rb-progress-thin" role="progressbar" aria-label="{{ $destinationAward['year'] }} Destination of the Month Award progress" aria-valuenow="{{ $destinationPercent }}" aria-valuemin="0" aria-valuemax="100">
                                                <div class="progress-bar" style="width: {{ $destinationPercent }}%"></div>
                                            </div>
                                            <div class="rb-form-note mt-1">
                                                @if ($destinationAward['earned'])
                                                    Unlocked by landing at every {{ $destinationAward['year'] }} destination.
                                                @elseif ($destinationAward['completed'] === 0)
                                                    No {{ $destinationAward['year'] }} destinations landed yet.
                                                @else
                                                    {{ $destinationAward['remaining'] }} {{ \Illuminate\Support\Str::plural('destination', $destinationAward['remaining']) }} to go.
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            @elseif (! $currentPilot)
                <div class="rb-panel rb-search-panel mb-4" id="pilot-signin">
                    <div class="row g-4 align-items-center">
                        <div class="col-lg-8">
                            <h2 class="rb-panel-title">See your own pilot record</h2>
                            <p class="rb-panel-sub mb-0">Sign in to your pilot account to see your approved totals, awards and tour progress. The roster below lists every active pilot at the airline.</p>
                        </div>
                        <div class="col-lg-4 d-flex flex-wrap flex-lg-column flex-xl-row justify-content-lg-end gap-2">
                            <a class="btn rb-btn-primary btn-lg" href="{{ route('pilot.login') }}">
                                <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Pilot sign in
                            </a>
                            <a class="btn rb-btn-outline btn-lg" href="{{ route('register') }}">
                                <i class="bi bi-person-plus" aria-hidden="true"></i> Create account
                            </a>
                        </div>
                    </div>
                </div>
            @endif

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h2 class="rb-subhead mb-0">Pilot roster</h2>
                <span class="rb-chip rb-chip-accent"><i class="bi bi-people-fill" aria-hidden="true"></i> {{ $roster->count() }} {{ \Illuminate\Support\Str::plural('pilot', $roster->count()) }}</span>
            </div>

            @if ($roster->isEmpty())
                <div class="rb-empty">
                    <div class="rb-empty-icon"><i class="bi bi-people" aria-hidden="true"></i></div>
                    <h3>No pilots on the roster yet</h3>
                    <p>Pilot accounts are created by an airline administrator. When the first pilot account is added, it appears here.</p>
                </div>
            @else
                <div class="rb-panel p-0 overflow-hidden">
                    <div class="table-responsive">
                        <table class="table rb-roster-table mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Rank</th>
                                    <th scope="col">Pilot</th>
                                    <th scope="col" class="text-end">Flights</th>
                                    <th scope="col" class="text-end">Hours</th>
                                    <th scope="col" class="text-end">Distance</th>
                                    <th scope="col" class="text-end">Passengers</th>
                                    <th scope="col" class="text-end">Latest flight</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($roster as $pilotRow)
                                    <tr class="{{ $selected && (int) $selected['pilot_id'] === (int) $pilotRow['pilot_id'] ? 'is-highlighted' : '' }}">
                                        <td>
                                            <span class="rb-rank {{ $pilotRow['rank'] <= 3 && $pilotRow['flights'] > 0 ? 'rb-rank-top' : '' }}">#{{ $pilotRow['rank'] }}</span>
                                        </td>
                                        <td>
                                            <div class="rb-roster-pilot">
                                                <span class="rb-rsvp-avatar" aria-hidden="true">{{ strtoupper(mb_substr($pilotRow['name'], 0, 1)) }}</span>
                                                <span class="rb-roster-name">{{ $pilotRow['name'] }}</span>
                                                @if ($currentPilot && (int) $selected['pilot_id'] === (int) $pilotRow['pilot_id'])
                                                    <span class="rb-chip rb-chip-accent">You</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="text-end fw-semibold">{{ number_format($pilotRow['flights']) }}</td>
                                        <td class="text-end">{{ number_format($pilotRow['hours'], 1) }}</td>
                                        <td class="text-end text-nowrap">{{ number_format($pilotRow['distance_nm']) }} nm</td>
                                        <td class="text-end">{{ number_format($pilotRow['passengers']) }}</td>
                                        <td class="text-end text-nowrap">{{ $pilotRow['last_flight'] ? \Illuminate\Support\Carbon::parse($pilotRow['last_flight'])->format('M j, Y') : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <p class="rb-form-note mt-3 mb-0">
                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                    Roster totals use approved PIREPs only. Pending and rejected reports never appear publicly, and pilot login details stay private.
                </p>
            @endif
        </div>
    </section>
@endsection
