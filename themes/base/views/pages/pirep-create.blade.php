@extends('layouts.app')

@section('title', 'File a PIREP — '.setting('airline.name', 'Redbeard Virtual Airlines'))

@section('content')
    @php
        $isBookingFixed = $selectedBooking !== null;
        $oldPassengers = old('passengers');
        $oldCargo = old('cargo_weight');
        $selectedAirframeModel = $airframes->firstWhere('id', (int) $selectedAirframe);
        $payloadAirframe = $isBookingFixed ? $selectedBooking->airframeType : $selectedAirframeModel;
        $cargoUnit = $payloadAirframe?->weightUnit() ?? \App\Support\Weight::UNIT_LBS;
        $cargoMaxInput = \App\Support\Weight::maxInput($cargoUnit);
        $weightUnitLabel = weight_unit_label($cargoUnit);
    @endphp

    <section class="rb-page-head">
        <div class="container">
            <p class="rb-page-eyebrow">Pilot reports</p>
            <h1 class="rb-page-title">File a PIREP</h1>
            <p class="rb-page-lead">Tell us about your flight. Once it is approved, the route is added to the schedules.</p>
        </div>
    </section>

    <section class="rb-page-body">
        <div class="container">
            @if (session('pirep_submitted'))
                <div class="rb-alert rb-alert-success mb-4" role="status">
                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                    <div>
                        <strong>PIREP {{ session('pirep_submitted') }} received.</strong>
                        It is waiting for review. We will add the route to the schedules once it is approved.
                    </div>
                </div>
            @endif

            <div class="row g-4">
                <div class="col-lg-8">
                    @if ($errors->any())
                        @include('partials.errors')
                    @endif

                    <div class="rb-panel rb-form">
                        <h2 class="rb-panel-title">Flight report</h2>
                        <p class="rb-panel-sub">
                            Fields marked with <span class="text-danger">*</span> are required. Filing as <strong>{{ $pilot->name }}</strong>.
                        </p>

                        <form method="POST" action="{{ route('pireps.store') }}" novalidate>
                            @csrf

                            <div class="rb-fieldset">
                                <h3 class="rb-fieldset-title"><i class="bi bi-ticket-perforated" aria-hidden="true"></i> Booking <span class="text-muted fw-normal text-none">(optional)</span></h3>

                                @if ($isBookingFixed)
                                    <input type="hidden" name="booking_id" value="{{ $selectedBooking->id }}">
                                    <div class="rb-alert rb-alert-info mb-2" role="status">
                                        <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
                                        <div>
                                            Filing against booking <strong>{{ $selectedBooking->reference }}</strong>
                                            ({{ $selectedBooking->flight_number }} &middot; {{ $selectedBooking->airframe_name }}).
                                            We will use the route and aircraft from your booking.
                                        </div>
                                    </div>
                                    <a class="rb-link-arrow small" href="{{ route('pireps.create') }}">File without linking this booking</a>
                                @elseif ($bookings->isNotEmpty())
                                    <label class="rb-label" for="booking_id">Link to one of your open bookings</label>
                                    <select name="booking_id" id="booking_id" class="form-select @error('booking_id') is-invalid @enderror">
                                        <option value="">No linked booking</option>
                                        @foreach ($bookings as $booking)
                                            <option value="{{ $booking->id }}" @selected((string) old('booking_id') === (string) $booking->id)>
                                                {{ $booking->reference }} &middot; {{ $booking->flight_number }} &middot; {{ $booking->departureAirport?->icao }} &rarr; {{ $booking->arrivalAirport?->icao }} &middot; {{ $booking->isCargo() ? 'Cargo' : 'Passenger' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('booking_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-text">Linking a booking marks it as flown and removes it from WingACARS.</div>
                                @else
                                    <p class="rb-panel-sub mb-0">You have no open bookings. You can still file a PIREP below, or <a href="{{ route('book.index') }}">book a flight</a> first.</p>
                                @endif
                            </div>

                            <div class="rb-fieldset">
                                <h3 class="rb-fieldset-title"><i class="bi bi-airplane" aria-hidden="true"></i> Flight</h3>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="rb-label" for="flight_number">Flight number <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input type="text" name="flight_number" id="flight_number" value="{{ $defaultFlightNumber }}" maxlength="16" required class="form-control text-uppercase @error('flight_number') is-invalid @enderror" placeholder="RBV101">
                                        @error('flight_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-8">
                                        <label class="rb-label" for="airframe_type_id">Airframe type <span class="text-danger" aria-hidden="true">*</span></label>
                                        <select name="airframe_type_id" id="airframe_type_id" required class="form-select @error('airframe_type_id') is-invalid @enderror" @disabled($airframes->isEmpty())>
                                            <option value="">Choose the aircraft you flew…</option>
                                            @foreach ($airframes as $airframe)
                                                <option value="{{ $airframe->id }}"
                                                    data-type="{{ $airframe->type }}"
                                                    data-weight-unit="{{ $airframe->weightUnit() }}"
                                                    data-weight-label="{{ $airframe->weightLabel() }}"
                                                    @selected($selectedAirframe === (string) $airframe->id)>
                                                    {{ $airframe->full_name }} &middot; {{ $airframe->isCargo() ? 'Cargo' : 'Passenger' }} &middot; {{ $airframe->weightLabel() }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('airframe_type_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        @if ($airframes->isEmpty())
                                            <div class="form-text">The fleet is empty. An administrator needs to add an airframe type before PIREPs can be filed.</div>
                                        @endif
                                    </div>

                                    <div class="col-md-4">
                                        <label class="rb-label" for="flight_date">Flight date <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input type="date" name="flight_date" id="flight_date" value="{{ old('flight_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required class="form-control @error('flight_date') is-invalid @enderror">
                                        @error('flight_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="rb-label" for="flight_time_minutes">Flight time <span class="text-danger" aria-hidden="true">*</span></label>
                                        <div class="input-group">
                                            <input type="number" name="flight_time_minutes" id="flight_time_minutes" value="{{ old('flight_time_minutes') }}" min="1" max="3000" step="1" required class="form-control @error('flight_time_minutes') is-invalid @enderror" placeholder="95">
                                            <span class="input-group-text">min</span>
                                            @error('flight_time_minutes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="rb-label" for="distance_nm">Distance <span class="text-danger" aria-hidden="true">*</span></label>
                                        <div class="input-group">
                                            <input type="number" name="distance_nm" id="distance_nm" value="{{ $defaultDistance }}" min="1" max="20000" step="1" required class="form-control @error('distance_nm') is-invalid @enderror" placeholder="380">
                                            <span class="input-group-text">nm</span>
                                            @error('distance_nm') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="rb-label" for="flight_type_display">Flight type</label>
                                        <input type="hidden" name="flight_type" id="flight_type" value="{{ $effectiveType }}">
                                        <select id="flight_type_display" class="form-select" disabled>
                                            <option value="passenger" @selected($effectiveType === 'passenger')>Passenger</option>
                                            <option value="cargo" @selected($effectiveType === 'cargo')>Cargo</option>
                                        </select>
                                        <div class="form-text">
                                            @if ($isBookingFixed)
                                                From your booking.
                                            @else
                                                From the aircraft you select.
                                            @endif
                                        </div>
                                        @error('flight_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>

                                    <div class="col-md-4 {{ $effectiveType === 'cargo' ? 'd-none' : '' }}" id="passenger-fields">
                                        <label class="rb-label" for="passengers">Passengers carried <span class="text-danger" aria-hidden="true">*</span></label>
                                        <div class="input-group">
                                            <input type="number" name="passengers" id="passengers" value="{{ $oldPassengers }}" min="1" max="1000" step="1" class="form-control @error('passengers') is-invalid @enderror" placeholder="142">
                                            <span class="input-group-text">pax</span>
                                            @error('passengers') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                    </div>

                                    <div class="col-md-4 {{ $effectiveType === 'cargo' ? '' : 'd-none' }}" id="cargo-fields">
                                        <label class="rb-label" for="cargo_weight">Cargo carried <span class="text-danger" aria-hidden="true">*</span></label>
                                        <div class="input-group">
                                            <input type="number" name="cargo_weight" id="cargo_weight" value="{{ $oldCargo }}" min="1" max="{{ $cargoMaxInput }}" step="1" class="form-control @error('cargo_weight') is-invalid @enderror" placeholder="18000">
                                            <span class="input-group-text" id="cargo-unit-label">{{ $weightUnitLabel }}</span>
                                            @error('cargo_weight') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="rb-label" for="cruise_altitude_ft">Cruise altitude <span class="text-muted fw-normal">(optional)</span></label>
                                        <div class="input-group">
                                            <input type="number" name="cruise_altitude_ft" id="cruise_altitude_ft" value="{{ old('cruise_altitude_ft') }}" min="500" max="60000" step="100" class="form-control @error('cruise_altitude_ft') is-invalid @enderror" placeholder="35000">
                                            <span class="input-group-text">ft</span>
                                            @error('cruise_altitude_ft') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="rb-fieldset">
                                <h3 class="rb-fieldset-title"><i class="bi bi-geo-alt" aria-hidden="true"></i> Route</h3>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="rb-label" for="departure">Departure airport <span class="text-danger" aria-hidden="true">*</span></label>
                                        <select name="departure" id="departure" required class="form-select @error('departure') is-invalid @enderror">
                                            <option value="">Choose an airport…</option>
                                            @foreach ($airports as $airport)
                                                <option value="{{ $airport->icao }}" @selected($selectedDeparture === $airport->icao)>{{ $airport->label }}</option>
                                            @endforeach
                                        </select>
                                        @error('departure') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="rb-label" for="arrival">Arrival airport <span class="text-danger" aria-hidden="true">*</span></label>
                                        <select name="arrival" id="arrival" required class="form-select @error('arrival') is-invalid @enderror">
                                            <option value="">Choose an airport…</option>
                                            @foreach ($airports as $airport)
                                                <option value="{{ $airport->icao }}" @selected($selectedArrival === $airport->icao)>{{ $airport->label }}</option>
                                            @endforeach
                                        </select>
                                        @error('arrival') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                </div>
                                <div class="form-text mt-2">Departure and arrival must be different. Each direction is its own route: KDTW &rarr; KDCA and KDCA &rarr; KDTW are separate.</div>
                            </div>

                            <div class="rb-fieldset">
                                <h3 class="rb-fieldset-title"><i class="bi bi-chat-left-text" aria-hidden="true"></i> Remarks <span class="text-muted fw-normal text-none">(optional)</span></h3>
                                <label class="visually-hidden" for="remarks">Remarks</label>
                                <textarea name="remarks" id="remarks" rows="3" maxlength="2000" class="form-control @error('remarks') is-invalid @enderror" placeholder="How did the flight go? Anything the reviewer should know?">{{ old('remarks') }}</textarea>
                                @error('remarks') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="rb-form-actions justify-content-between mt-4">
                                <span class="rb-form-note">We will send your PIREP to the administrators for review.</span>
                                <button type="submit" class="btn rb-btn-primary btn-lg" @disabled($airframes->isEmpty())>
                                    <i class="bi bi-send" aria-hidden="true"></i> Submit PIREP for review
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="rb-panel mb-4">
                        <h2 class="rb-panel-title">What happens next?</h2>
                        <p class="rb-panel-sub">An administrator reviews every PIREP, from here or from WingACARS.</p>
                        <div class="rb-steps">
                            <div class="rb-step">
                                <span class="rb-step-num">1</span>
                                <div>
                                    <h4>You submit the report</h4>
                                    <p>Your PIREP goes to the review queue. If it is linked to a booking, that booking is marked as flown.</p>
                                </div>
                            </div>
                            <div class="rb-step">
                                <span class="rb-step-num">2</span>
                                <div>
                                    <h4>An administrator reviews it</h4>
                                    <p>They approve it or reject it, with a note if needed.</p>
                                </div>
                            </div>
                            <div class="rb-step">
                                <span class="rb-step-num">3</span>
                                <div>
                                    <h4>The route is added</h4>
                                    <p>Once approved, the route joins the schedules.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rb-panel">
                        <h2 class="rb-panel-title">Good to know</h2>
                        <ul class="rb-mini-list mt-3">
                            <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Passenger count and cargo carried are saved with your report.</span></li>
                            <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Passenger aircraft carry passengers. Cargo aircraft carry cargo.</span></li>
                            <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Flying the same route again will not duplicate the schedule.</span></li>
                            <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Flying with WingACARS? You can file straight from the app.</span></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
(function () {
    const typeField = document.getElementById('flight_type');
    const typeDisplay = document.getElementById('flight_type_display');
    const passengerFields = document.getElementById('passenger-fields');
    const cargoFields = document.getElementById('cargo-fields');
    const airframeSelect = document.getElementById('airframe_type_id');
    const cargoInput = document.getElementById('cargo_weight');
    const cargoUnitLabel = document.getElementById('cargo-unit-label');
    const bookingFixed = @json($isBookingFixed);
    const cargoMaxKg = @json(\App\Support\Weight::maxInput(\App\Support\Weight::UNIT_KG));
    const cargoMaxLbs = @json(\App\Support\Weight::maxInput(\App\Support\Weight::UNIT_LBS));

    if (!typeField) return;

    function currentType() {
        return typeField.value === 'cargo' ? 'cargo' : 'passenger';
    }

    function syncPayload() {
        const cargo = currentType() === 'cargo';
        if (passengerFields) passengerFields.classList.toggle('d-none', cargo);
        if (cargoFields) cargoFields.classList.toggle('d-none', !cargo);
        if (typeDisplay) typeDisplay.value = cargo ? 'cargo' : 'passenger';
    }

    function syncWeightUnit() {
        if (bookingFixed) return;

        const airframeOption = airframeSelect && airframeSelect.value
            ? airframeSelect.options[airframeSelect.selectedIndex].dataset
            : null;
        const unit = (airframeOption && airframeOption.weightUnit === 'kg') ? 'kg' : 'lbs';

        if (cargoUnitLabel) {
            cargoUnitLabel.textContent = unit === 'kg' ? 'kg' : 'lb';
        }
        if (cargoInput) {
            cargoInput.max = String(unit === 'kg' ? cargoMaxKg : cargoMaxLbs);
        }
    }

    if (airframeSelect) {
        airframeSelect.addEventListener('change', function () {
            if (!bookingFixed) {
                const option = airframeSelect.options[airframeSelect.selectedIndex];
                const airframeType = option && option.dataset ? option.dataset.type : '';
                typeField.value = airframeType === 'cargo' ? 'cargo' : 'passenger';
                syncPayload();
                syncWeightUnit();
            }
        });
    }

    syncPayload();
    syncWeightUnit();
})();
</script>
@endpush
