@extends('admin::layouts.app')

@section('title', 'Fares & classes')
@section('eyebrow', 'Schedules')

@section('content')
    @php
        $routeLabel = $schedule->departureAirport->icao.' → '.$schedule->arrivalAirport->icao;
    @endphp

    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.schedules.index') }}">Schedules</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> Fares</p>
            <h2>Fares &amp; classes &middot; {{ $routeLabel }}</h2>
            <p>{{ $schedule->flight_number }} &middot; {{ number_format($schedule->distance_nm) }} nm. Choose whether this schedule sells passenger seats or cargo space, then set the fare classes pilots can pick when booking.</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('admin.schedules.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to schedules</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-5">
            <div class="adm-card h-100">
                <div class="adm-card-head">
                    <div>
                        <h3 class="adm-card-title">Flight type</h3>
                        <p class="adm-card-sub">What this schedule sells to pilots and WingACARS.</p>
                    </div>
                    <span class="adm-badge {{ $schedule->isCargo() ? 'adm-badge-pending' : 'adm-badge-accent' }}">
                        <i class="bi {{ $schedule->isCargo() ? 'bi-box-seam' : 'bi-people' }}" aria-hidden="true"></i>
                        {{ $schedule->flight_type_label }}
                    </span>
                </div>
                <div class="adm-card-body">
                    <form method="POST" action="{{ route('admin.schedules.update', $schedule) }}" class="adm-form">
                        @csrf
                        @method('PUT')
                        <label class="form-label" for="flight_type">Schedule sells <span class="adm-required" aria-hidden="true">*</span></label>
                        <select name="flight_type" id="flight_type" class="form-select @error('flight_type') is-invalid @enderror" required>
                            @foreach (\App\Models\Schedule::FLIGHT_TYPES as $value => $label)
                                <option value="{{ $value }}" @selected(old('flight_type', $schedule->flight_type) === $value)>
                                    {{ $label }} — {{ $value === 'cargo' ? 'rates per 100 lb' : 'fares per seat' }}
                                </option>
                            @endforeach
                        </select>
                        @error('flight_type') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        <div class="form-text mb-3">
                            Only fare classes matching the schedule type are offered when booking and sent to WingACARS. Changing the type keeps all existing classes on file, so you can prepare cargo rates before switching. If no class exists for the new type, a default one is created automatically.
                        </div>
                        <button type="submit" class="btn adm-btn-primary">
                            <i class="bi bi-check-lg" aria-hidden="true"></i> Save flight type
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-7">
            <div class="adm-card h-100">
                <div class="adm-card-head">
                    <div>
                        <h3 class="adm-card-title">How fares work</h3>
                        <p class="adm-card-sub">A short guide before you set prices.</p>
                    </div>
                </div>
                <div class="adm-card-body">
                    <div class="adm-decision-box mb-3">
                        <strong>Passenger flights:</strong> the pilot chooses a class (for example Economy, Business or First) and the fare per seat is multiplied by passengers carried when the PIREP is approved.
                        <br><br>
                        <strong>Cargo flights:</strong> the pilot chooses a cargo rate class and the rate per 100 lb is multiplied by cargo pounds carried &divide; 100 when the PIREP is approved.
                        <br><br>
                        The <strong>default fare</strong> is the first class of the schedule’s type when sorted by sort order, then name order. It is used for manual PIREPs that do not pick a class, and it is the headline price on the public schedule board.
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="adm-badge adm-badge-neutral">{{ $passengerCount }} passenger {{ \Illuminate\Support\Str::plural('class', $passengerCount) }}</span>
                        <span class="adm-badge adm-badge-neutral">{{ $cargoCount }} cargo {{ \Illuminate\Support\Str::plural('class', $cargoCount) }}</span>
                        @if ($defaultPassenger)
                            <span class="adm-badge adm-badge-accent">Default passenger: {{ $defaultPassenger->name }} ({{ money($defaultPassenger->price) }} {{ $defaultPassenger->unitLabel() }})</span>
                        @endif
                        @if ($defaultCargo)
                            <span class="adm-badge adm-badge-accent">Default cargo: {{ $defaultCargo->name }} ({{ money($defaultCargo->price) }} {{ $defaultCargo->unitLabel() }})</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="adm-card mb-4">
        <div class="adm-card-head">
            <div>
                <h3 class="adm-card-title">Fare classes</h3>
                <p class="adm-card-sub">{{ $fares->count() }} {{ \Illuminate\Support\Str::plural('class', $fares->count()) }} on this schedule. Edit a class below, or add another one.</p>
            </div>
        </div>
        <div class="adm-card-body">
            @if ($fares->isEmpty())
                <div class="adm-empty py-4">
                    <div class="adm-empty-icon"><i class="bi bi-tags" aria-hidden="true"></i></div>
                    <h3>No fare classes yet</h3>
                    <p>Add the first fare class below. The schedule cannot be booked until it has at least one class for its flight type.</p>
                </div>
            @else
                @foreach ($fares as $fare)
                    @php
                        $isDefaultForType = $fare->type === \App\Models\Schedule::TYPE_CARGO
                            ? ($defaultCargo !== null && $defaultCargo->id === $fare->id)
                            : ($defaultPassenger !== null && $defaultPassenger->id === $fare->id);
                        $matchesType = $fare->type === $schedule->flight_type;
                    @endphp
                    <div class="border rounded-3 p-3 mb-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="adm-badge {{ $fare->isCargo() ? 'adm-badge-pending' : 'adm-badge-accent' }}">
                                    <i class="bi {{ $fare->isCargo() ? 'bi-box-seam' : 'bi-people' }}" aria-hidden="true"></i>
                                    {{ $fare->isCargo() ? 'Cargo' : 'Passenger' }}
                                </span>
                                <strong>{{ $fare->name }}</strong>
                                <span class="adm-mono text-muted">{{ $fare->code }}</span>
                                @if ($isDefaultForType)
                                    <span class="adm-badge adm-badge-approved">Default {{ $fare->isCargo() ? 'cargo' : 'passenger' }} fare</span>
                                @endif
                                @unless ($matchesType)
                                    <span class="adm-badge adm-badge-neutral">Not sold: schedule is {{ $schedule->flight_type_label }}</span>
                                @endunless
                            </div>
                            <div class="adm-cell-title">{{ money($fare->price) }} <span class="fw-normal text-muted small">{{ $fare->unitLabel() }}</span></div>
                        </div>

                        <div class="row g-2 align-items-end">
                            <div class="col-xl-9">
                                <form method="POST" action="{{ route('admin.schedules.fares.update', [$schedule, $fare]) }}" class="adm-form">
                                    @csrf
                                    @method('PUT')
                                    <div class="row g-2 align-items-end">
                                        <div class="col-6 col-md-2">
                                            <label class="form-label small" for="fare-{{ $fare->id }}-code">Code</label>
                                            <input type="text" name="code" id="fare-{{ $fare->id }}-code" value="{{ old('code', $fare->code) }}" maxlength="16" required class="form-control form-control-sm text-uppercase @error('code') is-invalid @enderror">
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="form-label small" for="fare-{{ $fare->id }}-name">Name</label>
                                            <input type="text" name="name" id="fare-{{ $fare->id }}-name" value="{{ old('name', $fare->name) }}" maxlength="80" required class="form-control form-control-sm @error('name') is-invalid @enderror">
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <label class="form-label small" for="fare-{{ $fare->id }}-type">Type</label>
                                            <select name="type" id="fare-{{ $fare->id }}-type" required class="form-select form-select-sm @error('type') is-invalid @enderror">
                                                @foreach (\App\Models\Schedule::FLIGHT_TYPES as $value => $label)
                                                    <option value="{{ $value }}" @selected(old('type', $fare->type) === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <label class="form-label small" for="fare-{{ $fare->id }}-price">Price</label>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text">{{ setting('currency.symbol', '$') }}</span>
                                                <input type="number" name="price" id="fare-{{ $fare->id }}-price" value="{{ old('price', number_format((float) $fare->price, 2, '.', '')) }}" min="0.01" max="999999.99" step="0.01" required class="form-control @error('price') is-invalid @enderror">
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-1">
                                            <label class="form-label small" for="fare-{{ $fare->id }}-order">Order</label>
                                            <input type="number" name="sort_order" id="fare-{{ $fare->id }}-order" value="{{ old('sort_order', $fare->sort_order) }}" min="0" max="9999" step="1" class="form-control form-control-sm @error('sort_order') is-invalid @enderror">
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <button type="submit" class="btn adm-btn-soft adm-btn-sm w-100">
                                                <i class="bi bi-check-lg" aria-hidden="true"></i> Save
                                            </button>
                                        </div>
                                    </div>
                                    <div class="form-text">Price is {{ $fare->isCargo() ? 'per 100 lb of cargo' : 'per passenger seat' }}. Lower sort order comes first.</div>
                                </form>
                            </div>
                            <div class="col-xl-3">
                                <form method="POST" action="{{ route('admin.schedules.fares.destroy', [$schedule, $fare]) }}" onsubmit="return confirm('Delete the {{ addslashes($fare->name) }} fare class? Existing bookings and PIREPs keep their saved fare.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn adm-btn-danger adm-btn-sm w-100">
                                        <i class="bi bi-trash3" aria-hidden="true"></i> Delete class
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>

    <div class="adm-card adm-form-narrow">
        <div class="adm-card-head">
            <div>
                <h3 class="adm-card-title">Add a fare class</h3>
                <p class="adm-card-sub">Add Economy, Business, First or any cargo rate class. Only classes matching the schedule type are sold.</p>
            </div>
        </div>
        <div class="adm-card-body">
            <form method="POST" action="{{ route('admin.schedules.fares.store', $schedule) }}" class="adm-form" novalidate>
                @csrf
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label" for="new_fare_code">Code <span class="adm-required" aria-hidden="true">*</span></label>
                        <input type="text" name="code" id="new_fare_code" value="{{ old('code') }}" maxlength="16" required class="form-control text-uppercase @error('code') is-invalid @enderror" placeholder="ECON">
                        @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">2–16 letters, numbers, hyphens or underscores.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="new_fare_name">Name <span class="adm-required" aria-hidden="true">*</span></label>
                        <input type="text" name="name" id="new_fare_name" value="{{ old('name') }}" maxlength="80" required class="form-control @error('name') is-invalid @enderror" placeholder="Business">
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">Shown to pilots when choosing a fare.</div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="new_fare_type">Type <span class="adm-required" aria-hidden="true">*</span></label>
                        <select name="type" id="new_fare_type" required class="form-select @error('type') is-invalid @enderror">
                            @foreach (\App\Models\Schedule::FLIGHT_TYPES as $value => $label)
                                <option value="{{ $value }}" @selected(old('type', $schedule->flight_type) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="new_fare_price">Price <span class="adm-required" aria-hidden="true">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">{{ setting('currency.symbol', '$') }}</span>
                            <input type="number" name="price" id="new_fare_price" value="{{ old('price') }}" min="0.01" max="999999.99" step="0.01" required class="form-control @error('price') is-invalid @enderror" placeholder="149.00">
                        </div>
                        @error('price') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        <div class="form-text">Passenger: price per seat. Cargo: rate per 100 lb.</div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="new_fare_order">Sort order</label>
                        <input type="number" name="sort_order" id="new_fare_order" value="{{ old('sort_order', 0) }}" min="0" max="9999" step="1" class="form-control @error('sort_order') is-invalid @enderror">
                        @error('sort_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">First matching class is default.</div>
                    </div>
                </div>

                <div class="adm-form-actions">
                    <button type="submit" class="btn adm-btn-primary">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i> Add fare class
                    </button>
                    <a class="btn adm-btn-ghost" href="{{ route('admin.schedules.index') }}">Back to schedules</a>
                </div>
            </form>
        </div>
    </div>
@endsection
