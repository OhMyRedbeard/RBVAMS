@extends('admin::layouts.app')

@section('title', 'Schedules')
@section('eyebrow', 'Airline')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> Schedules</p>
            <h2>Schedules</h2>
            <p>Built by approved PIREPs, one row per unique departure/arrival pair. Each schedule sells one flight type: passenger seats or cargo space. Open <strong>Settings</strong> to switch the flight type. Fare classes, capacities and prices are set on each airframe type in <strong>Fleet</strong>.</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('admin.pireps.index', ['status' => 'pending']) }}">
                <i class="bi bi-journal-text" aria-hidden="true"></i> Review PIREPs
            </a>
            <a class="btn adm-btn-outline" href="{{ route('schedules.index') }}" target="_blank" rel="noopener">
                <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View public page
            </a>
        </div>
    </div>

    <div class="adm-alert adm-alert-warning">
        <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
        <div>
            Schedules do not set prices. Each airframe type has its own total capacity, weight unit and standard classes in <strong>Fleet</strong>: total capacity comes from SimBrief, and standard prices are filled automatically when the airframe is added. F, J, W and Y are priced per seat, and C is priced per the airframe's kg or lb. The public board shows the cheapest class in the fleet for the schedule type.
        </div>
    </div>

    @if ($schedules->isEmpty())
        <div class="adm-card">
            <div class="adm-empty py-5">
                <div class="adm-empty-icon"><i class="bi bi-signpost-2" aria-hidden="true"></i></div>
                <h3>No schedules yet</h3>
                <p>Schedules come from approved PIREPs. When a pilot files a report and you approve it, its city pair is added here once.</p>
                <a class="btn adm-btn-primary" href="{{ route('admin.pireps.index') }}">
                    <i class="bi bi-journal-text" aria-hidden="true"></i> Open PIREPs
                </a>
            </div>
        </div>
    @else
        <div class="adm-card">
            <div class="adm-card-head">
                <div>
                    <h3 class="adm-card-title">Unique city pairs</h3>
                    <p class="adm-card-sub">{{ $schedules->count() }} {{ \Illuminate\Support\Str::plural('route', $schedules->count()) }}. Repeating {{ $schedules->first()->departureAirport->icao }} &rarr; {{ $schedules->first()->arrivalAirport->icao }} never creates a second row.</p>
                </div>
            </div>
            <div class="adm-card-body">
                <div class="table-responsive">
                    <table class="table adm-table">
                        <thead>
                            <tr>
                                <th scope="col">Flight</th>
                                <th scope="col">City pair</th>
                                <th scope="col">Distance</th>
                                <th scope="col">Type</th>
                                <th scope="col">Cheapest class</th>
                                <th scope="col">Approved PIREPs</th>
                                <th scope="col">Bookings</th>
                                <th scope="col" class="text-end">Settings</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($schedules as $schedule)
                                @php
                                    $flightCount = $flightCounts[$schedule->departure_airport_id.'-'.$schedule->arrival_airport_id] ?? 0;
                                    $starting = $schedule->cheapestClass();
                                @endphp
                                <tr>
                                    <td><span class="adm-badge adm-badge-accent adm-mono">{{ $schedule->flight_number }}</span></td>
                                    <td>
                                        <span class="adm-route">{{ $schedule->departureAirport->icao }} <i class="bi bi-arrow-right" aria-hidden="true"></i> {{ $schedule->arrivalAirport->icao }}</span>
                                        <div class="adm-cell-sub">
                                            {{ $schedule->departureAirport->city ?? $schedule->departureAirport->name }} &rarr; {{ $schedule->arrivalAirport->city ?? $schedule->arrivalAirport->name }}
                                        </div>
                                    </td>
                                    <td class="text-nowrap">{{ number_format($schedule->distance_nm) }} nm</td>
                                    <td>
                                        <span class="adm-badge {{ $schedule->isCargo() ? 'adm-badge-pending' : 'adm-badge-accent' }}">
                                            <i class="bi {{ $schedule->isCargo() ? 'bi-box-seam' : 'bi-people' }}" aria-hidden="true"></i>
                                            {{ $schedule->flight_type_label }}
                                        </span>
                                    </td>
                                    <td>
                                        @if ($starting)
                                            <div class="adm-cell-title">{{ money($starting->price) }} <span class="fw-normal text-muted small">{{ $starting->unitLabel() }}</span></div>
                                            <div class="adm-cell-sub">{{ $starting->code }} &middot; {{ $starting->name }} ({{ $starting->airframeType?->icao_code }})</div>
                                        @else
                                            <span class="adm-badge adm-badge-pending">No {{ $schedule->isCargo() ? 'cargo' : 'passenger' }} classes set</span>
                                            <div class="adm-cell-sub">Add them in Fleet</div>
                                        @endif
                                    </td>
                                    <td class="text-nowrap">{{ $flightCount }} {{ \Illuminate\Support\Str::plural('flight', $flightCount) }}</td>
                                    <td class="text-nowrap">{{ $schedule->bookings_count }} {{ \Illuminate\Support\Str::plural('booking', $schedule->bookings_count) }}</td>
                                    <td>
                                        <div class="adm-cell-actions justify-content-end">
                                            <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.schedules.edit', $schedule) }}">
                                                <i class="bi bi-gear" aria-hidden="true"></i> Settings
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
@endsection
