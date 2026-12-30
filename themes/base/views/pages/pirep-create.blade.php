@extends('layouts.app')

@section('title', 'File a PIREP — '.setting('airline.name', 'Redbeard Virtual Airlines'))

@section('content')
    @php
        $isBookingFixed = $selectedBooking !== null;
        $scheduleFixed = $schedule !== null;
        $oldPassengers = old('passengers');
        $oldCargo = old('cargo_weight');
        $selectedAirframeModel = $airframes->firstWhere('id', (int) $selectedAirframe);
        $selectedClass = $isBookingFixed ? $selectedBooking->airframeClass : null;
        $selectedClassId = (string) old('airframe_class_id', $selectedClassId);
        $displayFareCode = $selectedBooking?->fare_code ?: $selectedClass?->code;
        $displayFareName = $selectedBooking?->fare_name ?: $selectedClass?->name;
        $displayFarePrice = $selectedBooking?->fare_price ?? $selectedClass?->price;
        $displayFareUnit = $selectedBooking ? $selectedBooking->fareUnitLabel() : $selectedClass?->unitLabel();
        $selectedClassForCapacity = $airframes->flatMap(fn ($airframe) => $airframe->classes)->firstWhere('id', (int) $selectedClassId);
        $capacityAirframe = $isBookingFixed
            ? $selectedBooking->airframeType
            : ($selectedClassForCapacity?->airframeType ?? $selectedAirframeModel);
        $initialCargoLbs = $isBookingFixed
            ? (int) $selectedBooking->class_capacity
            : (int) ($capacityAirframe?->cargo_capacity_lbs ?? 0);
        $initialSeats = $isBookingFixed
            ? (int) $selectedBooking->class_capacity
            : (int) ($capacityAirframe?->passenger_capacity ?? 0);
        $initialCargoUnit = $isBookingFixed && in_array($selectedBooking->fare_unit, ['kg', 'lbs'], true)
            ? $selectedBooking->fare_unit
            : ($capacityAirframe?->weightUnit() ?? \App\Support\Weight::UNIT_LBS);
        $initialCargoMax = $initialCargoLbs ? \App\Support\Weight::maxInputForLbs($initialCargoLbs, $initialCargoUnit) : \App\Support\Weight::maxInput($initialCargoUnit);
        $weightUnitLabel = $weightUnitLabel ?? weight_unit_label($initialCargoUnit);
    @endphp

    <section class="rb-page-head">
        <div class="container">
            <p class="rb-page-eyebrow">Pilot reports</p>
            <h1 class="rb-page-title">File a PIREP</h1>
            <p class="rb-page-lead">Tell us about the flight you flew. When an administrator approves it, its city pair joins the schedules once and the selected class is kept with the report.</p>
        </div>
    </section>

    <section class="rb-page-body">
        <div class="container">
            @if (session('pirep_submitted'))
                <div class="rb-alert rb-alert-success mb-4" role="status">
                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                    <div>
                        <strong>PIREP {{ session('pirep_submitted') }} received.</strong>
                        It is pending review. Once an administrator approves it, its route joins the schedules and its class details are saved with the report.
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
                            Fields marked with <span class="text-danger">*</span> are required. This PIREP is filed for your pilot account:
                            <strong>{{ $pilot->name }}</strong> &middot; {{ $pilot->email }}.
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
                                            ({{ $selectedBooking->flight_number }} &middot; {{ $selectedBooking->airframe_name }} &middot; {{ $selectedBooking->classLabel() }}).
                                            The route and fare class come from the booking.
                                        </div>
                                    </div>
                                    <a class="rb-link-arrow small" href="{{ route('pireps.create') }}">File without linking this booking</a>
                                @elseif ($bookings->isNotEmpty())
                                    <label class="rb-label" for="booking_id">Link to one of your open bookings</label>
                                    <select name="booking_id" id="booking_id" class="form-select @error('booking_id') is-invalid @enderror">
                                        <option value="">No linked booking</option>
                                        @foreach ($bookings as $booking)
                                            <option value="{{ $booking->id }}" @selected((string) old('booking_id') === (string) $booking->id)>
                                                {{ $booking->reference }} &middot; {{ $booking->flight_number }} &middot; {{ $booking->schedule?->departureAirport?->icao }} &rarr; {{ $booking->schedule?->arrivalAirport?->icao }} &middot; {{ $booking->classLabel() }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('booking_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-text">Linking a booking marks it as flown and removes it from your WingACARS bids. The booking sets the flight type and fare class.</div>
                                @else
                                    <p class="rb-panel-sub mb-0">You have no open bookings. You can still file a PIREP by hand below, or <a href="{{ route('book.index') }}">book a flight</a> first.</p>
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
                                                    data-seats="{{ $airframe->passenger_capacity }}"
                                                    data-cargo="{{ $airframe->cargo_capacity_lbs ?? 0 }}"
                                                    data-cargo-input="{{ weight_value($airframe->cargo_capacity_lbs, $airframe->weightUnit()) }}"
                                                    data-weight-unit="{{ $airframe->weightUnit() }}"
                                                    data-weight-label="{{ $airframe->weightLabel() }}"
                                                    @selected($selectedAirframe === (string) $airframe->id)>
                                                    {{ $airframe->full_name }} &middot;
                                                    @if ($airframe->isCargo())
                                                        Cargo &middot; {{ $airframe->hasCargoCapacity() ? weight($airframe->cargo_capacity_lbs, $airframe->weightUnit()).' capacity' : 'cargo capacity not set' }}
                                                    @else
                                                        Passenger &middot; {{ $airframe->passenger_capacity }} seats
                                                    @endif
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
                                                Set by the booking.
                                            @elseif ($scheduleFixed)
                                                Set by the route schedule and the selected aircraft.
                                            @else
                                                Set by the selected airframe type.
                                            @endif
                                        </div>
                                        @error('flight_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>

                                    <div class="col-md-8">
                                        <label class="rb-label" for="airframe_class_id">Fare class</label>
                                        @if ($isBookingFixed)
                                            @if ($selectedBooking->airframe_class_id)
                                                <input type="hidden" name="airframe_class_id" value="{{ $selectedBooking->airframe_class_id }}">
                                            @endif
                                            <input type="text" id="airframe_class_id" value="{{ $displayFareCode ? $displayFareCode.' · ' : '' }}{{ $displayFareName ?: 'Fare not recorded' }}{{ $displayFarePrice !== null ? ' — '.money($displayFarePrice).' '.$displayFareUnit : '' }}" class="form-control" disabled>
                                            @if ($effectiveType === 'cargo' && $initialCargoLbs)
                                                <div class="form-text">Aircraft total capacity: {{ weight($initialCargoLbs, $initialCargoUnit) }}. Set by the booking.</div>
                                            @elseif ($effectiveType !== 'cargo' && $initialSeats)
                                                <div class="form-text">Aircraft total capacity: {{ number_format($initialSeats) }} seats. Set by the booking.</div>
                                            @endif
                                        @else
                                            <select name="airframe_class_id" id="airframe_class_id" class="form-select @error('airframe_class_id') is-invalid @enderror">
                                                <option value="">Choose the aircraft first, then a class…</option>
                                                @foreach ($airframes as $airframe)
                                                    @foreach ($airframe->classes as $class)
                                                        <option value="{{ $class->id }}"
                                                            data-airframe="{{ $airframe->id }}"
                                                            data-code="{{ $class->code }}"
                                                            data-type="{{ $class->type }}"
                                                            data-price-label="{{ money($class->price).' '.$class->unitLabel() }}"
                                                            @selected($selectedClassId === (string) $class->id)>
                                                            {{ $airframe->icao_code }} &middot; {{ $class->code }} · {{ $class->name }} — {{ money($class->price) }} {{ $class->unitLabel() }}
                                                        </option>
                                                    @endforeach
                                                @endforeach
                                            </select>
                                            <div class="form-text">Classes and prices come from the selected airframe type (Admin &rarr; Fleet). Total capacity and weight unit come from the airframe. The selected class is kept as the fare snapshot.</div>
                                        @endif
                                        @error('airframe_class_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>

                                    <div class="col-md-4 {{ $effectiveType === 'cargo' ? 'd-none' : '' }}" id="passenger-fields">
                                        <label class="rb-label" for="passengers">Passengers carried <span class="text-danger" aria-hidden="true">*</span></label>
                                        <div class="input-group">
                                            <input type="number" name="passengers" id="passengers" value="{{ $oldPassengers }}" min="1" max="{{ $initialSeats ?: 1000 }}" step="1" class="form-control @error('passengers') is-invalid @enderror" placeholder="142">
                                            <span class="input-group-text">pax</span>
                                            @error('passengers') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                        <div class="form-text" id="passenger-capacity-note">
                                            Cannot exceed the aircraft total capacity{{ $initialSeats ? ' of '.number_format($initialSeats).' seats' : '' }}.
                                        </div>
                                    </div>

                                    <div class="col-md-4 {{ $effectiveType === 'cargo' ? '' : 'd-none' }}" id="cargo-fields">
                                        <label class="rb-label" for="cargo_weight">Cargo carried <span class="text-danger" aria-hidden="true">*</span></label>
                                        <div class="input-group">
                                            <input type="number" name="cargo_weight" id="cargo_weight" value="{{ $oldCargo }}" min="1" max="{{ $initialCargoMax }}" step="1" class="form-control @error('cargo_weight') is-invalid @enderror" placeholder="18000">
                                            <span class="input-group-text" id="cargo-unit-label">{{ $weightUnitLabel }}</span>
                                            @error('cargo_weight') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                        <div class="form-text" id="cargo-capacity-note">
                                            @if ($initialCargoLbs)
                                                Maximum {{ weight($initialCargoLbs, $initialCargoUnit) }} for this aircraft.
                                            @else
                                                Cannot exceed the selected aircraft's total cargo capacity.
                                            @endif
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
                                <div class="form-text mt-2">Departure and arrival must be different. The city pair is treated as one direction: KDTW &rarr; KDCA and KDCA &rarr; KDTW are separate schedules.</div>
                            </div>

                            <div class="rb-fieldset">
                                <h3 class="rb-fieldset-title"><i class="bi bi-chat-left-text" aria-hidden="true"></i> Remarks <span class="text-muted fw-normal text-none">(optional)</span></h3>
                                <label class="visually-hidden" for="remarks">Remarks</label>
                                <textarea name="remarks" id="remarks" rows="3" maxlength="2000" class="form-control @error('remarks') is-invalid @enderror" placeholder="How did the flight go? Anything the reviewer should know?">{{ old('remarks') }}</textarea>
                                @error('remarks') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="rb-form-actions justify-content-between mt-4">
                                <span class="rb-form-note">Submitting sends this report for administrator review under your pilot account.</span>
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
                        <p class="rb-panel-sub">Every manual PIREP is checked by an administrator before it changes schedules. WingACARS flights use the same review queue.</p>
                        <div class="rb-steps">
                            <div class="rb-step">
                                <span class="rb-step-num">1</span>
                                <div>
                                    <h4>You submit the report</h4>
                                    <p>It enters the admin review queue under your pilot account. If it is linked to a booking, that booking is marked as flown.</p>
                                </div>
                            </div>
                            <div class="rb-step">
                                <span class="rb-step-num">2</span>
                                <div>
                                    <h4>An administrator reviews it</h4>
                                    <p>The report is checked and either approved or rejected with an optional note.</p>
                                </div>
                            </div>
                            <div class="rb-step">
                                <span class="rb-step-num">3</span>
                                <div>
                                    <h4>Route and fare class are recorded</h4>
                                    <p>Approval adds the city pair to schedules once and keeps the selected class and payload with the report.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rb-panel">
                        <h2 class="rb-panel-title">Good to know</h2>
                        <ul class="rb-mini-list mt-3">
                            <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Passenger count cannot exceed the airframe's total seat capacity. Cargo weight cannot exceed the airframe's total cargo capacity.</span></li>
                            <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Classes are set by aircraft type: F First, J Business, W Premium Economy and Y Economy per seat, or C Cargo per the airframe's weight unit (kg or lb).</span></li>
                            <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Repeat PIREPs on an existing city pair never duplicate the schedule.</span></li>
                            <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Flying with WingACARS? File automatically from the app instead using your API key.</span></li>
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
    const classSelect = document.getElementById('airframe_class_id');
    const passengersInput = document.getElementById('passengers');
    const passengerNote = document.getElementById('passenger-capacity-note');
    const cargoInput = document.getElementById('cargo_weight');
    const cargoNote = document.getElementById('cargo-capacity-note');
    const cargoUnitLabel = document.getElementById('cargo-unit-label');
    const bookingFixed = @json($isBookingFixed);
    let weightLabel = @json($weightUnitLabel);
    const maxLbsLimit = @json(\App\Support\Weight::MAX_LBS);
    const lbsPerKg = @json(\App\Support\Weight::LBS_PER_KG);

    if (!typeField) return;

    const classOptions = classSelect
        ? Array.from(classSelect.options)
            .filter(function (option) { return option.value !== ''; })
            .map(function (option) {
                return {
                    id: option.value,
                    label: option.textContent.trim(),
                    data: Object.assign({}, option.dataset),
                };
            })
        : [];
    const initialClassId = classSelect ? classSelect.value : '';

    function currentType() {
        return typeField.value === 'cargo' ? 'cargo' : 'passenger';
    }

    function selectedClassOption() {
        if (!classSelect || !classSelect.value) return null;
        const option = classSelect.options[classSelect.selectedIndex];
        return option && option.value ? option.dataset : null;
    }

    function syncPayload() {
        const cargo = currentType() === 'cargo';
        if (passengerFields) passengerFields.classList.toggle('d-none', cargo);
        if (cargoFields) cargoFields.classList.toggle('d-none', !cargo);
        if (typeDisplay) typeDisplay.value = cargo ? 'cargo' : 'passenger';
    }

    function maxForLbs(lbs) {
        let kg = Math.max(0, Math.round(lbs / lbsPerKg));

        while (kg > 0 && Math.round(kg * lbsPerKg) > lbs) {
            kg--;
        }
        while (Math.round((kg + 1) * lbsPerKg) <= lbs) {
            kg++;
        }

        return kg;
    }

    function syncCapacity() {
        if (bookingFixed) return;

        const airframeOption = airframeSelect && airframeSelect.value
            ? airframeSelect.options[airframeSelect.selectedIndex].dataset
            : null;
        const unit = (airframeOption && airframeOption.weightUnit === 'kg') ? 'kg' : 'lbs';
        weightLabel = unit === 'kg' ? 'kg' : 'lb';

        if (cargoUnitLabel) {
            cargoUnitLabel.textContent = weightLabel;
        }

        if (currentType() === 'cargo') {
            const cargoLbs = airframeOption ? parseInt(airframeOption.cargo || '0', 10) : 0;
            const maxInput = cargoLbs > 0
                ? (unit === 'kg' ? maxForLbs(cargoLbs) : cargoLbs)
                : 0;

            if (cargoInput) {
                cargoInput.max = String(maxInput > 0 ? maxInput : maxForLbs(maxLbsLimit));
            }
            if (cargoNote) {
                if (maxInput > 0) {
                    cargoNote.textContent = 'Maximum ' + maxInput.toLocaleString() + ' ' + weightLabel + ' for this aircraft.';
                } else {
                    cargoNote.textContent = 'This airframe has no total cargo capacity configured.';
                }
            }
        } else {
            const maxSeats = airframeOption ? parseInt(airframeOption.seats || '0', 10) : 0;

            if (passengersInput && maxSeats > 0) {
                passengersInput.max = String(maxSeats);
            }
            if (passengerNote) {
                if (maxSeats > 0) {
                    passengerNote.textContent = 'Maximum ' + maxSeats.toLocaleString() + ' seats for this aircraft.';
                } else {
                    passengerNote.textContent = 'Cannot exceed the aircraft total capacity.';
                }
            }
        }
    }

    function renderClassOptions(preserveValue) {
        if (!classSelect) return;
        if (!airframeSelect) return;

        const airframeId = airframeSelect.value;
        const previous = preserveValue !== undefined ? preserveValue : classSelect.value;
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = airframeId ? 'Choose a fare class…' : 'Choose the aircraft first, then a class…';

        classSelect.innerHTML = '';
        classSelect.appendChild(placeholder);

        classOptions
            .filter(function (item) { return item.data.airframe === airframeId; })
            .forEach(function (item) {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = item.label;
                Object.keys(item.data).forEach(function (key) {
                    option.dataset[key] = item.data[key];
                });
                if (item.id === previous) {
                    option.selected = true;
                }
                classSelect.appendChild(option);
            });

        if (!classSelect.value && classSelect.options.length === 2) {
            classSelect.selectedIndex = 1;
        }

        syncCapacity();
    }

    if (airframeSelect) {
        airframeSelect.addEventListener('change', function () {
            if (!bookingFixed) {
                const option = airframeSelect.options[airframeSelect.selectedIndex];
                const airframeType = option && option.dataset ? option.dataset.type : '';
                typeField.value = airframeType === 'cargo' ? 'cargo' : 'passenger';
                syncPayload();
                renderClassOptions('');
                syncCapacity();
            }
        });
    }

    if (classSelect) {
        classSelect.addEventListener('change', syncCapacity);
        if (airframeSelect && airframeSelect.value) {
            renderClassOptions(initialClassId);
        }
    }

    syncPayload();
    syncCapacity();
})();
</script>
@endpush
