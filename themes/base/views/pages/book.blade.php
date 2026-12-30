@extends('layouts.app')

@section('title', 'Book a flight — '.setting('airline.name', 'Redbeard Virtual Airlines'))

@section('content')
    <section class="rb-page-head">
        <div class="container">
            <p class="rb-page-eyebrow">Flight booking</p>
            <h1 class="rb-page-title">Where are you flying?</h1>
            <p class="rb-page-lead">Search scheduled flights or create your own route.</p>
        </div>
    </section>

    <section class="rb-page-body">
        <div class="container">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <span class="rb-chip rb-chip-accent"><i class="bi bi-person-badge" aria-hidden="true"></i> Booking as {{ $pilot->name }}</span>
                <span class="rb-form-note">Your booking will show up in WingACARS as a bid.</span>
            </div>

            @if ($errors->any())
                @include('partials.errors')
            @endif

            @if ($searchError)
                <div class="rb-alert rb-alert-warning mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                    <div>{{ $searchError }}</div>
                </div>
            @endif

            <div class="rb-panel rb-search-panel rb-form mb-4">
                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                    <div>
                        <h2 class="rb-panel-title">Find your flight</h2>
                        <p class="rb-panel-sub mb-0">Fill in all three fields.</p>
                    </div>
                    <span class="rb-chip rb-chip-accent"><i class="bi bi-lightning-charge-fill" aria-hidden="true"></i> Live schedule</span>
                </div>

                <form method="GET" action="{{ route('book.index') }}" novalidate>
                    <div class="row g-3">
                        <div class="col-lg-4">
                            <label class="rb-label" for="airframe_type_id">
                                <i class="bi bi-airplane-engines" aria-hidden="true"></i> Airframe type
                            </label>
                            <select name="airframe_type_id" id="airframe_type_id" class="form-select form-select-lg @error('airframe_type_id') is-invalid @enderror" @disabled($airframes->isEmpty())>
                                <option value="">Choose from the fleet…</option>
                                @foreach ($airframes as $airframe)
                                    <option value="{{ $airframe->id }}" @selected((string) old('airframe_type_id', request('airframe_type_id')) === (string) $airframe->id)>
                                        {{ $airframe->full_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('airframe_type_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 col-lg-4">
                            <label class="rb-label" for="departure">
                                <i class="bi bi-geo-alt" aria-hidden="true"></i> Departure airport
                            </label>
                            <select name="departure" id="departure" class="form-select form-select-lg @error('departure') is-invalid @enderror">
                                <option value="">Choose an airport…</option>
                                @foreach ($airports as $airport)
                                    <option value="{{ $airport->icao }}" @selected(strtoupper((string) old('departure', request('departure'))) === $airport->icao)>
                                        {{ $airport->label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('departure')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 col-lg-4">
                            <label class="rb-label" for="arrival">
                                <i class="bi bi-geo-fill" aria-hidden="true"></i> Arrival airport
                            </label>
                            <select name="arrival" id="arrival" class="form-select form-select-lg @error('arrival') is-invalid @enderror">
                                <option value="">Choose an airport…</option>
                                @foreach ($airports as $airport)
                                    <option value="{{ $airport->icao }}" @selected(strtoupper((string) old('arrival', request('arrival'))) === $airport->icao)>
                                        {{ $airport->label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('arrival')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="rb-form-actions justify-content-between mt-4">
                        <span class="rb-form-note">
                            @if ($airframes->isEmpty())
                                There are no aircraft in the fleet yet.
                            @endif
                        </span>
                        <button type="submit" class="btn rb-btn-primary btn-lg" @disabled($airframes->isEmpty())>
                            <i class="bi bi-search" aria-hidden="true"></i> Find flight
                        </button>
                    </div>
                </form>
            </div>

            @if ($search)
                @php
                    $airframe = $search['airframe'];
                    $departure = $search['departure'];
                    $arrival = $search['arrival'];
                    $schedule = $search['schedule'];
                    $typeMatches = $search['type_matches'];
                    $isCargo = $schedule?->isCargo() ?? false;
                    $canBook = $typeMatches;
                @endphp

                @if ($schedule === null)
                    <div class="rb-empty">
                        <div class="rb-empty-icon"><i class="bi bi-signpost-split" aria-hidden="true"></i></div>
                        <h3>No scheduled flight for {{ $departure->icao }} &rarr; {{ $arrival->icao }} yet</h3>
                        <p>
                            No scheduled flight matches this route. Create a custom flight for it, or file a PIREP after you fly.
                        </p>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <a class="btn rb-btn-primary" href="#custom-flight">
                                <i class="bi bi-pencil-square" aria-hidden="true"></i> Create this custom flight
                            </a>
                            <a class="btn rb-btn-outline" href="{{ route('pireps.create', ['airframe_type_id' => $airframe->id, 'departure' => $departure->icao, 'arrival' => $arrival->icao]) }}">
                                <i class="bi bi-journal-plus" aria-hidden="true"></i> File a PIREP for this route
                            </a>
                            <a class="btn rb-btn-ghost" href="{{ route('book.index') }}">Change search</a>
                        </div>
                    </div>
                @else
                    <div class="rb-boarding-pass">
                        <div class="row g-0">
                            <div class="col-lg-8">
                                <div class="rb-pass-main">
                                    <div class="rb-pass-head">
                                        <span class="rb-pass-label">Flight found &middot; {{ $schedule->flight_number }}</span>
                                        <div class="d-flex flex-wrap gap-2">
                                            <span class="rb-chip {{ $isCargo ? 'rb-chip-gold' : 'rb-chip-accent' }}">
                                                <i class="bi {{ $isCargo ? 'bi-box-seam-fill' : 'bi-people-fill' }}" aria-hidden="true"></i> {{ $schedule->flight_type_label }}
                                            </span>
                                        </div>
                                    </div>

                                    <div class="rb-pass-route">
                                        <div>
                                            <div class="rb-pass-code">{{ $departure->icao }}</div>
                                            <div class="rb-pass-city">{{ $departure->name }}<br>{{ collect([$departure->city, $departure->country])->filter()->implode(', ') }}</div>
                                        </div>
                                        <div class="rb-route-path" aria-hidden="true"><i class="bi bi-airplane-fill"></i></div>
                                        <div class="text-end">
                                            <div class="rb-pass-code">{{ $arrival->icao }}</div>
                                            <div class="rb-pass-city">{{ $arrival->name }}<br>{{ collect([$arrival->city, $arrival->country])->filter()->implode(', ') }}</div>
                                        </div>
                                    </div>

                                    <div class="rb-pass-grid">
                                        <div class="rb-pass-item">
                                            <span>Airframe</span>
                                            <strong>{{ $airframe->full_name }}</strong>
                                        </div>
                                        <div class="rb-pass-item">
                                            <span>Distance</span>
                                            <strong>{{ number_format($schedule->distance_nm) }} nm</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-4">
                                <div class="rb-pass-side rb-form">
                                    <div>
                                        <span class="rb-pass-label">Book this flight</span>
                                        <div class="rb-pass-side-note mb-0">
                                            {{ $airframe->type_label }} aircraft
                                        </div>
                                    </div>

                                    @if ($canBook)
                                        <form method="POST" action="{{ route('book.store') }}">
                                            @csrf
                                            <input type="hidden" name="airframe_type_id" value="{{ $airframe->id }}">
                                            <input type="hidden" name="departure" value="{{ $departure->icao }}">
                                            <input type="hidden" name="arrival" value="{{ $arrival->icao }}">

                                            <button type="submit" class="btn rb-btn-primary btn-lg w-100 mt-2">
                                                <i class="bi bi-ticket-perforated-fill" aria-hidden="true"></i> Book this flight
                                            </button>
                                        </form>
                                        <p class="rb-pass-side-note mb-0">
                                            <i class="bi bi-broadcast-pin me-1" aria-hidden="true"></i>
                                            The booking becomes a bid in WingACARS for your pilot account.
                                        </p>
                                    @elseif (! $typeMatches)
                                        <div class="rb-alert rb-alert-warning mb-3" role="alert">
                                            <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                                            <div>
                                                @if ($isCargo)
                                                    The {{ $airframe->full_name }} is a passenger aircraft. Choose a cargo aircraft type for this cargo flight.
                                                @else
                                                    The {{ $airframe->full_name }} is a cargo aircraft. Choose a passenger aircraft type for this passenger flight.
                                                @endif
                                            </div>
                                        </div>
                                        <a class="btn rb-btn-ghost" href="{{ route('book.index', ['departure' => $departure->icao, 'arrival' => $arrival->icao]) }}">
                                            Choose another airframe
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <p class="rb-form-note mt-3 mb-0">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        After you fly, file a PIREP to add the route to the schedules.
                    </p>
                @endif
            @endif

            @php
                $customAirframe = (string) old('custom_airframe_type_id', request('airframe_type_id'));
                $customDeparture = strtoupper((string) old('custom_departure', request('departure')));
                $customArrival = strtoupper((string) old('custom_arrival', request('arrival')));
            @endphp

            <div class="rb-panel rb-search-panel rb-form mb-4" id="custom-flight">
                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                    <div>
                        <h2 class="rb-panel-title">Create a custom flight</h2>
                        <p class="rb-panel-sub mb-0">Fly your own route. It becomes a bid in WingACARS right away.</p>
                    </div>
                    <span class="rb-chip rb-chip-gold"><i class="bi bi-pencil-square" aria-hidden="true"></i> Custom route</span>
                </div>

                <form method="POST" action="{{ route('book.custom.store') }}" novalidate>
                    @csrf
                    <div class="row g-3">
                        <div class="col-lg-4">
                            <label class="rb-label" for="custom_airframe_type_id">
                                <i class="bi bi-airplane-engines" aria-hidden="true"></i> Airframe type
                            </label>
                            <select name="custom_airframe_type_id" id="custom_airframe_type_id" class="form-select @error('custom_airframe_type_id') is-invalid @enderror" @disabled($airframes->isEmpty())>
                                <option value="">Choose from the fleet…</option>
                                @foreach ($airframes as $airframe)
                                    <option value="{{ $airframe->id }}" @selected($customAirframe === (string) $airframe->id)>
                                        {{ $airframe->full_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('custom_airframe_type_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 col-lg-4">
                            <label class="rb-label" for="custom_flight_number">
                                <i class="bi bi-upc-scan" aria-hidden="true"></i> Flight number
                            </label>
                            <input type="text" name="custom_flight_number" id="custom_flight_number" value="{{ old('custom_flight_number') }}" maxlength="16" placeholder="RBV900" class="form-control text-uppercase @error('custom_flight_number') is-invalid @enderror" autocomplete="off">
                            @error('custom_flight_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 col-lg-4">
                            <label class="rb-label" for="custom_distance_nm">
                                <i class="bi bi-signpost-split" aria-hidden="true"></i> Distance
                            </label>
                            <div class="input-group">
                                <input type="number" name="custom_distance_nm" id="custom_distance_nm" value="{{ old('custom_distance_nm') }}" min="1" max="20000" step="1" placeholder="360" class="form-control @error('custom_distance_nm') is-invalid @enderror">
                                <span class="input-group-text">nm</span>
                                @error('custom_distance_nm')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="rb-label" for="custom_departure">
                                <i class="bi bi-geo-alt" aria-hidden="true"></i> Departure airport
                            </label>
                            <select name="custom_departure" id="custom_departure" class="form-select @error('custom_departure') is-invalid @enderror">
                                <option value="">Choose an airport…</option>
                                @foreach ($airports as $airport)
                                    <option value="{{ $airport->icao }}" @selected($customDeparture === $airport->icao)>
                                        {{ $airport->label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('custom_departure')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="rb-label" for="custom_arrival">
                                <i class="bi bi-geo-fill" aria-hidden="true"></i> Arrival airport
                            </label>
                            <select name="custom_arrival" id="custom_arrival" class="form-select @error('custom_arrival') is-invalid @enderror">
                                <option value="">Choose an airport…</option>
                                @foreach ($airports as $airport)
                                    <option value="{{ $airport->icao }}" @selected($customArrival === $airport->icao)>
                                        {{ $airport->label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('custom_arrival')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="rb-form-actions justify-content-between mt-4">
                        <span class="rb-form-note">
                            @if ($airframes->isEmpty())
                                Add an aircraft in Fleet before creating a custom flight.
                            @else
                                Enter the route distance in nautical miles.
                            @endif
                        </span>
                        <button type="submit" class="btn rb-btn-primary btn-lg" @disabled($airframes->isEmpty())>
                            <i class="bi bi-ticket-perforated-fill" aria-hidden="true"></i> Create custom flight
                        </button>
                    </div>
                </form>
            </div>

            @if (! $search)
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="rb-panel h-100">
                            <div class="rb-feature-icon"><i class="bi bi-airplane-engines" aria-hidden="true"></i></div>
                            <h2 class="rb-panel-title h6">Pick your aircraft</h2>
                            <p class="rb-panel-sub mb-0">Choose any aircraft in the fleet.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="rb-panel h-100">
                            <div class="rb-feature-icon"><i class="bi bi-tags" aria-hidden="true"></i></div>
                            <h2 class="rb-panel-title h6">Choose your route</h2>
                            <p class="rb-panel-sub mb-0">Enter where you depart and where you land.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="rb-panel h-100">
                            <div class="rb-feature-icon"><i class="bi bi-broadcast-pin" aria-hidden="true"></i></div>
                            <h2 class="rb-panel-title h6">Fly and file</h2>
                            <p class="rb-panel-sub mb-0">Your booking shows up in WingACARS. You can also file a PIREP by hand after the flight.</p>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
