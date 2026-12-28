@extends('admin::layouts.app')

@section('title', 'Dashboard')
@section('eyebrow', 'Overview')

@section('content')
    @php
        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
        $firstName = \Illuminate\Support\Str::of(auth()->user()->name)->before(' ');
    @endphp

    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> Overview</p>
            <h2>{{ $greeting }}, {{ $firstName }}.</h2>
            <p>Here is {{ setting('airline.name', 'the airline') }} at a glance. Routes, fleet types and the company ledger all live in one lean place.</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('home') }}" target="_blank" rel="noopener">
                <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View crew center
            </a>
            <a class="btn adm-btn-primary" href="{{ route('admin.fleet.create') }}">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Add airframe type
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xxl-3">
            <div class="adm-stat adm-stat-dark">
                <div class="adm-stat-top">
                    <span class="adm-stat-label">Company balance</span>
                    <span class="adm-stat-icon"><i class="bi bi-bank2" aria-hidden="true"></i></span>
                </div>
                <p class="adm-stat-value">{{ money($totals['balance']) }}</p>
                <p class="adm-stat-note">One ledger for the whole airline. No pilot wallets.</p>
            </div>
        </div>
        <div class="col-sm-6 col-xxl-3">
            <div class="adm-stat adm-stat-positive">
                <div class="adm-stat-top">
                    <span class="adm-stat-label">Total income</span>
                    <span class="adm-stat-icon"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i></span>
                </div>
                <p class="adm-stat-value">{{ money($totals['income']) }}</p>
                <p class="adm-stat-note">Fare and cargo revenue from approved PIREPs plus other income.</p>
            </div>
        </div>
        <div class="col-sm-6 col-xxl-3">
            <div class="adm-stat adm-stat-negative">
                <div class="adm-stat-top">
                    <span class="adm-stat-label">Total expenses</span>
                    <span class="adm-stat-icon"><i class="bi bi-graph-down-arrow" aria-hidden="true"></i></span>
                </div>
                <p class="adm-stat-value">{{ money($totals['expenses']) }}</p>
                <p class="adm-stat-note">Fuel, maintenance, airport fees and other operating costs.</p>
            </div>
        </div>
        <div class="col-sm-6 col-xxl-3">
            <div class="adm-stat {{ $counts['pending'] > 0 ? 'adm-stat-warn' : '' }}">
                <div class="adm-stat-top">
                    <span class="adm-stat-label">Pending PIREPs</span>
                    <span class="adm-stat-icon"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span>
                </div>
                <p class="adm-stat-value">{{ $counts['pending'] }}</p>
                <p class="adm-stat-note">
                    @if ($counts['pending'] > 0)
                        Waiting for review. <a class="adm-card-link" href="#pirep-queue">Open the queue</a>
                    @else
                        The review queue is clear.
                    @endif
                </p>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-7">
            <div class="adm-card" id="pirep-queue">
                <div class="adm-card-head">
                    <div>
                        <h3 class="adm-card-title">Pending PIREP queue</h3>
                        <p class="adm-card-sub">Approval adds the city pair to schedules once and records fare or cargo revenue.</p>
                    </div>
                    <a class="adm-card-link" href="{{ route('admin.pireps.index', ['status' => 'pending']) }}">All PIREPs <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
                <div class="adm-card-body">
                    @if ($pendingPireps->isEmpty())
                        <div class="adm-empty">
                            <div class="adm-empty-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></div>
                            <h3>The queue is clear</h3>
                            <p>No PIREPs are waiting for review. New reports from pilots will show up here.</p>
                            <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.pireps.index') }}">View all PIREPs</a>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table adm-table">
                                <thead>
                                    <tr>
                                        <th scope="col">PIREP</th>
                                        <th scope="col">Route</th>
                                        <th scope="col">Flight date</th>
                                        <th scope="col" class="text-end"><span class="visually-hidden">Review</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($pendingPireps as $pirep)
                                        <tr>
                                            <td>
                                                <div class="adm-entity">
                                                    <span class="adm-avatar-sm">{{ strtoupper(substr($pirep->pilot_name, 0, 1)) }}</span>
                                                    <div>
                                                        <div class="adm-cell-title">{{ $pirep->pilot_name }}</div>
                                                        <div class="adm-cell-sub adm-mono">{{ $pirep->reference }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="adm-route">{{ $pirep->departureAirport->icao }} <i class="bi bi-arrow-right" aria-hidden="true"></i> {{ $pirep->arrivalAirport->icao }}</span>
                                                <div class="adm-cell-sub">{{ $pirep->flight_number }} &middot; {{ $pirep->payload_label }}</div>
                                            </td>
                                            <td class="text-nowrap">{{ $pirep->flight_date->format('M j, Y') }}</td>
                                            <td class="text-end">
                                                <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.pireps.show', $pirep) }}">Review</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="adm-card">
                <div class="adm-card-head">
                    <div>
                        <h3 class="adm-card-title">Recent ledger activity</h3>
                        <p class="adm-card-sub">Latest income and expenses for the company.</p>
                    </div>
                    <a class="adm-card-link" href="{{ route('admin.finances.index') }}">Finances <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
                <div class="adm-card-body">
                    @if ($recentEntries->isEmpty())
                        <div class="adm-empty">
                            <div class="adm-empty-icon"><i class="bi bi-receipt" aria-hidden="true"></i></div>
                            <h3>No entries yet</h3>
                            <p>Approve a PIREP or record an expense to start the company ledger.</p>
                            <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.finances.index') }}">Open finances</a>
                        </div>
                    @else
                        @foreach ($recentEntries as $entry)
                            <div class="adm-ledger-item">
                                <div>
                                    <div class="adm-ledger-desc">{{ $entry->description }}</div>
                                    <div class="adm-ledger-meta">{{ $entry->occurred_on->format('M j, Y') }} &middot; {{ $entry->category }} &middot; {{ $entry->source === 'pirep' ? 'PIREP revenue' : 'Manual' }}</div>
                                </div>
                                <div class="adm-amount {{ $entry->type === 'income' ? 'adm-amount-income' : 'adm-amount-expense' }}">
                                    {{ $entry->type === 'income' ? '+' : '−' }}{{ money($entry->amount, true) }}
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-7">
            <div class="adm-card">
                <div class="adm-card-head">
                    <div>
                        <h3 class="adm-card-title">Recent bookings</h3>
                        <p class="adm-card-sub">Flights booked by pilots on the crew center and offered as bids in WingACARS.</p>
                    </div>
                    <a class="adm-card-link" href="{{ route('admin.bookings.index') }}">All bookings <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
                <div class="adm-card-body">
                    @if ($recentBookings->isEmpty())
                        <div class="adm-empty">
                            <div class="adm-empty-icon"><i class="bi bi-ticket-perforated" aria-hidden="true"></i></div>
                            <h3>No bookings yet</h3>
                            <p>When a pilot books a scheduled flight, it appears here with its booking reference.</p>
                            <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.schedules.index') }}">View schedules</a>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table adm-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Reference</th>
                                        <th scope="col">Flight</th>
                                        <th scope="col">Route</th>
                                        <th scope="col">Airframe</th>
                                        <th scope="col" class="text-end">Booked</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($recentBookings as $booking)
                                        <tr>
                                            <td>
                                                <span class="adm-mono adm-cell-title">{{ $booking->reference }}</span>
                                                <div class="adm-cell-sub">{{ $booking->pilot?->name ?? 'Legacy booking' }}</div>
                                            </td>
                                            <td class="adm-cell-title">{{ $booking->flight_number }}</td>
                                            <td>
                                                <span class="adm-route">{{ $booking->schedule->departureAirport->icao }} <i class="bi bi-arrow-right" aria-hidden="true"></i> {{ $booking->schedule->arrivalAirport->icao }}</span>
                                            </td>
                                            <td>{{ $booking->airframeType?->icao_code ?? $booking->airframe_name }}</td>
                                            <td class="text-end text-nowrap">{{ $booking->created_at->format('M j, Y') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="adm-card">
                <div class="adm-card-head">
                    <div>
                        <h3 class="adm-card-title">Quick actions</h3>
                        <p class="adm-card-sub">The jobs you do most often, one click away.</p>
                    </div>
                </div>
                <div class="adm-card-body">
                    <div class="adm-quick-grid mb-4">
                        <a class="adm-quick" href="{{ route('admin.fleet.create') }}"><i class="bi bi-airplane-engines" aria-hidden="true"></i> Add airframe type</a>
                        <a class="adm-quick" href="{{ route('admin.airports.create') }}"><i class="bi bi-geo-alt" aria-hidden="true"></i> Add airport</a>
                        <a class="adm-quick" href="{{ route('admin.downloads.create') }}"><i class="bi bi-palette" aria-hidden="true"></i> Add livery link</a>
                        <a class="adm-quick" href="{{ route('admin.finances.index') }}"><i class="bi bi-receipt" aria-hidden="true"></i> Record a transaction</a>
                    </div>

                    <div class="adm-glance">
                        <span>Airframe types in fleet</span>
                        <strong>{{ $counts['fleet'] }}</strong>
                    </div>
                    <div class="adm-glance">
                        <span>Unique routes on the board</span>
                        <strong>{{ $counts['schedules'] }}</strong>
                    </div>
                    <div class="adm-glance">
                        <span>Pilot accounts</span>
                        <strong>{{ $counts['pilots'] }}</strong>
                    </div>
                    <div class="adm-glance">
                        <span>Bookings received</span>
                        <strong>{{ $counts['bookings'] }}</strong>
                    </div>
                    <div class="adm-glance">
                        <span>Livery links on the downloads page</span>
                        <strong>{{ $counts['liveries'] }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
