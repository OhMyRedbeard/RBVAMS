@extends('layouts.app')

@section('title', 'Book a flight — '.setting('airline.name', 'Redbeard Virtual Airlines'))

@section('content')
    <section class="rb-page-head">
        <div class="container">
            <p class="rb-page-eyebrow">Flight booking</p>
            <h1 class="rb-page-title">Where are you flying?</h1>
            <p class="rb-page-lead">Pick an airframe type from the fleet, choose your departure and arrival airports, and we will check the schedule board and that aircraft's fare classes.</p>
        </div>
    </section>

    <section class="rb-page-body">
        <div class="container">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <span class="rb-chip rb-chip-accent"><i class="bi bi-person-badge" aria-hidden="true"></i> Booking as {{ $pilot->name }}</span>
                <span class="rb-form-note">Your booking is saved to your pilot account and offered to WingACARS as a bid.</span>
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
                        <p class="rb-panel-sub mb-0">All three choices are required. Routes are unique by departure and arrival airport.</p>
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
                                        {{ $airframe->full_name }} &middot; {{ $airframe->type_label }} &middot;
                                        @if ($airframe->isCargo())
                                            {{ $airframe->hasCargoCapacity() ? weight($airframe->cargo_capacity_lbs, $airframe->weightUnit()).' cargo' : 'cargo capacity not set' }}
                                        @else
                                            {{ $airframe->passenger_capacity }} seats
                                        @endif
                                        &middot; {{ number_format($airframe->range_nm) }} nm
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
                                The fleet is empty. An administrator can add airframe types under <strong>Admin &rarr; Fleet</strong>.
                            @else
                                Passenger flights are sold per seat from the aircraft's classes. Cargo flights are sold per the airframe's weight unit (kg or lb).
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
                    $withinRange = $search['within_range'];
                    $typeMatches = $search['type_matches'];
                    $classes = $search['classes'] ?? collect();
                    $isCargo = $schedule?->isCargo() ?? false;
                    $canBook = $withinRange && $typeMatches && $classes->isNotEmpty();
                    $preferredCode = $isCargo ? \App\Models\AirframeClass::CODE_CARGO : \App\Models\AirframeClass::CODE_ECONOMY;
                    $defaultClass = $classes->firstWhere('code', $preferredCode) ?? $classes->first();
                    $selectedClassId = (string) old('airframe_class_id', request('airframe_class_id', $defaultClass?->id));
                @endphp

                @if ($schedule === null)
                    <div class="rb-empty">
                        <div class="rb-empty-icon"><i class="bi bi-signpost-split" aria-hidden="true"></i></div>
                        <h3>No scheduled flight for {{ $departure->icao }} &rarr; {{ $arrival->icao }} yet</h3>
                        <p>
                            Schedules are written by PIREPs. Once a PIREP for this city pair is approved, the route joins the schedule board as a unique entry.
                            Direct return routes are listed separately: {{ $arrival->icao }} &rarr; {{ $departure->icao }} is its own pair.
                        </p>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <a class="btn rb-btn-primary" href="{{ route('pireps.create', ['airframe_type_id' => $airframe->id, 'departure' => $departure->icao, 'arrival' => $arrival->icao]) }}">
                                <i class="bi bi-journal-plus" aria-hidden="true"></i> File a PIREP for this route
                            </a>
                            <a class="btn rb-btn-outline" href="{{ route('book.index') }}">Change search</a>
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
                                            @if ($withinRange)
                                                <span class="rb-chip rb-chip-gold"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Within aircraft range</span>
                                            @else
                                                <span class="rb-chip rb-chip-accent"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> Outside aircraft range</span>
                                            @endif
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
                                            <span>{{ $isCargo ? 'Cargo capacity' : 'Cabin' }}</span>
                                            <strong>
                                                @if ($isCargo)
                                                    {{ $airframe->hasCargoCapacity() ? weight($airframe->cargo_capacity_lbs, $airframe->weightUnit()) : 'Not configured' }}
                                                @else
                                                    {{ $airframe->isCargo() ? 'Cargo aircraft — no seats' : $airframe->passenger_capacity.' seats' }}
                                                @endif
                                            </strong>
                                        </div>
                                        <div class="rb-pass-item">
                                            <span>Distance</span>
                                            <strong>{{ number_format($schedule->distance_nm) }} nm</strong>
                                        </div>
                                        <div class="rb-pass-item">
                                            <span>Airframe range</span>
                                            <strong>{{ number_format($airframe->range_nm) }} nm</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-4">
                                <div class="rb-pass-side rb-form">
                                    <div>
                                        <span class="rb-pass-label">{{ $isCargo ? 'Cargo class' : 'Fare classes' }}</span>
                                        <div class="rb-pass-side-note mb-0">
                                            {{ $classes->count() }} {{ \Illuminate\Support\Str::plural('class', $classes->count()) }} on this airframe{{ $isCargo ? ' · priced per '.$airframe->weightLabel() : ' · priced per seat' }}
                                        </div>
                                    </div>

                                    @if ($canBook)
                                        <form method="POST" action="{{ route('book.store') }}">
                                            @csrf
                                            <input type="hidden" name="airframe_type_id" value="{{ $airframe->id }}">
                                            <input type="hidden" name="departure" value="{{ $departure->icao }}">
                                            <input type="hidden" name="arrival" value="{{ $arrival->icao }}">

                                            <label class="rb-label" for="airframe_class_id">Choose a fare class <span class="text-danger" aria-hidden="true">*</span></label>
                                            <select name="airframe_class_id" id="airframe_class_id" required class="form-select mb-1 @error('airframe_class_id') is-invalid @enderror">
                                                @foreach ($classes as $class)
                                                    <option value="{{ $class->id }}" @selected($selectedClassId === (string) $class->id)>
                                                        {{ $class->code }} &middot; {{ $class->name }} — {{ money($class->price) }} {{ $class->unitLabel() }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('airframe_class_id') <div class="invalid-feedback d-block mb-2">{{ $message }}</div> @enderror

                                            <button type="submit" class="btn rb-btn-primary btn-lg w-100 mt-2">
                                                <i class="bi bi-ticket-perforated-fill" aria-hidden="true"></i> Book this flight
                                            </button>
                                        </form>
                                        <p class="rb-pass-side-note mb-0">
                                            <i class="bi bi-broadcast-pin me-1" aria-hidden="true"></i>
                                            The booking becomes a bid in WingACARS for your pilot account. Choose the {{ $isCargo ? 'cargo rate' : 'fare class' }} you want to fly.
                                        </p>
                                    @elseif (! $withinRange)
                                        <p class="rb-pass-side-note mb-0">
                                            The {{ $airframe->name }} has a published range of {{ number_format($airframe->range_nm) }} nm, which is short of this {{ number_format($schedule->distance_nm) }} nm route. Choose another airframe type to book.
                                        </p>
                                        <a class="btn rb-btn-ghost" href="{{ route('book.index', ['departure' => $departure->icao, 'arrival' => $arrival->icao]) }}">
                                            Choose another airframe
                                        </a>
                                    @elseif (! $typeMatches)
                                        <div class="rb-alert rb-alert-warning mb-3" role="alert">
                                            <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                                            <div>
                                                @if ($isCargo)
                                                    The {{ $airframe->full_name }} is a passenger aircraft with no cargo class. Choose a cargo aircraft type for this cargo flight.
                                                @else
                                                    The {{ $airframe->full_name }} is a cargo aircraft with no passenger seats. Choose a passenger aircraft type for this passenger flight.
                                                @endif
                                            </div>
                                        </div>
                                        <a class="btn rb-btn-ghost" href="{{ route('book.index', ['departure' => $departure->icao, 'arrival' => $arrival->icao]) }}">
                                            Choose another airframe
                                        </a>
                                    @else
                                        <div class="rb-alert rb-alert-warning mb-3" role="alert">
                                            <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                                            <div>No {{ $isCargo ? 'cargo' : 'passenger' }} classes are configured for this airframe yet. An administrator can add them under Admin &rarr; Fleet.</div>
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
                        When your PIREP is approved, the selected class is kept as the fare snapshot for the report.
                    </p>
                @endif
            @else
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="rb-panel h-100">
                            <div class="rb-feature-icon"><i class="bi bi-airplane-engines" aria-hidden="true"></i></div>
                            <h2 class="rb-panel-title h6">Choose an airframe type</h2>
                            <p class="rb-panel-sub mb-0">Every airframe type in the fleet is in the dropdown. Passenger aircraft have seat classes; cargo aircraft have a cargo class.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="rb-panel h-100">
                            <div class="rb-feature-icon"><i class="bi bi-tags" aria-hidden="true"></i></div>
                            <h2 class="rb-panel-title h6">Pick your city pair and class</h2>
                            <p class="rb-panel-sub mb-0">We check the unique schedule for that exact pairing, then you choose from the classes set on that aircraft type.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="rb-panel h-100">
                            <div class="rb-feature-icon"><i class="bi bi-broadcast-pin" aria-hidden="true"></i></div>
                            <h2 class="rb-panel-title h6">Fly with WingACARS or file by hand</h2>
                            <p class="rb-panel-sub mb-0">Your booking appears as a bid in WingACARS using your pilot API key. You can also file a manual PIREP after the flight.</p>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
