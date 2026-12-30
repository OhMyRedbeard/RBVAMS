@extends('layouts.app')

@section('title', 'Schedules — '.setting('airline.name', 'Redbeard Virtual Airlines'))

@section('content')
    <section class="rb-page-head">
        <div class="container">
            <p class="rb-page-eyebrow">Route network</p>
            <h1 class="rb-page-title">Schedules</h1>
            <p class="rb-page-lead">One row per unique city pair. A route appears here after a PIREP is approved. Fly the same pairing again and this table stays exactly the same size.</p>
        </div>
    </section>

    <section class="rb-page-body">
        <div class="container">
            @if ($schedules->isNotEmpty())
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <span class="rb-chip rb-chip-accent"><i class="bi bi-signpost-2-fill" aria-hidden="true"></i> {{ $schedules->count() }} unique {{ \Illuminate\Support\Str::plural('route', $schedules->count()) }}</span>
                    <span class="rb-form-note">Passenger fares are per seat by aircraft class. Cargo rates are per the airframe's weight unit (kg or lb).</span>
                </div>

                <div class="rb-table-card">
                    <div class="table-responsive">
                        <table class="table rb-table align-middle">
                            <thead>
                                <tr>
                                    <th scope="col">Flight</th>
                                    <th scope="col">City pair</th>
                                    <th scope="col">Type</th>
                                    <th scope="col">Distance</th>
                                    <th scope="col">Fare from</th>
                                    <th scope="col">Booked</th>
                                    <th scope="col" class="text-end"><span class="visually-hidden">Book</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($schedules as $schedule)
                                    @php
                                        $isCargo = $schedule->isCargo();
                                        $startingClass = $schedule->cheapestClass();
                                    @endphp
                                    <tr>
                                        <td>
                                            <span class="rb-table-flight">{{ $schedule->flight_number }}</span>
                                        </td>
                                        <td>
                                            <div class="rb-route-pair">
                                                {{ $schedule->departureAirport->icao }}
                                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                                {{ $schedule->arrivalAirport->icao }}
                                            </div>
                                            <div class="rb-route-place">
                                                {{ $schedule->departureAirport->city ?? $schedule->departureAirport->name }}
                                                &rarr;
                                                {{ $schedule->arrivalAirport->city ?? $schedule->arrivalAirport->name }}
                                            </div>
                                        </td>
                                        <td class="text-nowrap">
                                            <span class="rb-chip {{ $isCargo ? 'rb-chip-gold' : 'rb-chip-accent' }}">
                                                <i class="bi {{ $isCargo ? 'bi-box-seam-fill' : 'bi-people-fill' }}" aria-hidden="true"></i> {{ $schedule->flight_type_label }}
                                            </span>
                                        </td>
                                        <td class="text-nowrap">{{ number_format($schedule->distance_nm) }} nm</td>
                                        <td class="text-nowrap">
                                            @if ($startingClass)
                                                <strong>{{ money($startingClass->price) }}</strong>
                                                <div class="rb-route-place">{{ $startingClass->unitLabel() }} &middot; {{ $startingClass->code }} {{ $startingClass->name }}</div>
                                            @else
                                                <span class="rb-route-place">No classes set</span>
                                            @endif
                                        </td>
                                        <td class="text-nowrap">{{ $schedule->bookings_count }} {{ \Illuminate\Support\Str::plural('booking', $schedule->bookings_count) }}</td>
                                        <td class="text-end text-nowrap">
                                            <a class="btn rb-btn-soft btn-sm" href="{{ route('book.index', ['departure' => $schedule->departureAirport->icao, 'arrival' => $schedule->arrivalAirport->icao]) }}">
                                                Book <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <div class="rb-empty">
                    <div class="rb-empty-icon"><i class="bi bi-signpost-split" aria-hidden="true"></i></div>
                    <h3>No routes on the board yet</h3>
                    <p>Schedules come from approved PIREPs. File the first report for a city pair you have flown, and once an administrator approves it, the route will be listed here.</p>
                    <a class="btn rb-btn-primary" href="{{ route('pireps.create') }}"><i class="bi bi-journal-plus" aria-hidden="true"></i> Sign in to file the first PIREP</a>
                </div>
            @endif

            <div class="rb-panel mt-4">
                <div class="row g-4 align-items-center">
                    <div class="col-lg-4">
                        <p class="rb-kicker mb-2">How a schedule is made</p>
                        <h2 class="rb-panel-title mb-0">PIREP in. Route out. Once.</h2>
                    </div>
                    <div class="col-lg-8">
                        <ul class="rb-mini-list mb-0">
                            <li><i class="bi bi-1-circle-fill" aria-hidden="true"></i><span>A pilot files a PIREP with the departure and arrival airports.</span></li>
                            <li><i class="bi bi-2-circle-fill" aria-hidden="true"></i><span>An administrator reviews and approves the report.</span></li>
                            <li><i class="bi bi-3-circle-fill" aria-hidden="true"></i><span>The database adds that departure/arrival pair once. Later PIREPs on the same pair never duplicate the schedule.</span></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
