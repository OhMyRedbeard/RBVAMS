@extends('admin::layouts.app')

@section('title', 'Schedule settings')
@section('eyebrow', 'Schedules')

@section('content')
    @php
        $routeLabel = $schedule->departureAirport->icao.' → '.$schedule->arrivalAirport->icao;
    @endphp

    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.schedules.index') }}">Schedules</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> Settings</p>
            <h2>Schedule settings &middot; {{ $routeLabel }}</h2>
            <p>{{ $schedule->flight_number }} &middot; {{ number_format($schedule->distance_nm) }} nm. Choose whether this route sells passenger seats or cargo space. Total capacity and standard ticket prices come from the matching aircraft in Fleet.</p>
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
                                    {{ $label }} — {{ $value === 'cargo' ? 'cargo class C rate per the airframe weight unit' : 'passenger classes F, J, W and Y per seat, total capacity only' }}
                                </option>
                            @endforeach
                        </select>
                        @error('flight_type') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        <div class="form-text mb-3">
                            Only classes matching the schedule type are offered when booking and sent to WingACARS. All aircraft classes stay on file, so you can switch between passenger and cargo schedules freely.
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
                        <p class="adm-card-sub">Classes are defined by airframe type, not by route.</p>
                    </div>
                </div>
                <div class="adm-card-body">
                    <div class="adm-decision-box mb-3">
                        <strong>Passenger flights:</strong> each passenger aircraft has one total seat capacity from SimBrief and standard ticket prices for F (First), J (Business), W (Premium Economy) and Y (Economy) per seat. An Economy seat on a larger aircraft costs more than on a smaller one. Classes do not have separate capacities.
                        <br><br>
                        <strong>Cargo flights:</strong> each cargo aircraft has no passenger seats. It has one total cargo capacity and a standard C (Cargo) rate per the airframe weight unit (kg or lb), filled automatically when the airframe is added.
                        <br><br>
                        When a PIREP is approved, the fare class snapshot is saved with the report.
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.fleet.index') }}"><i class="bi bi-airplane-engines" aria-hidden="true"></i> Open Fleet &amp; classes</a>
                        <span class="adm-badge adm-badge-neutral"><i class="bi bi-rulers" aria-hidden="true"></i> Weight units come from each airframe's SimBrief variant</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="adm-card">
        <div class="adm-card-head">
            <div>
                <h3 class="adm-card-title">{{ $schedule->isCargo() ? 'Cargo classes' : 'Passenger classes' }} available for this route</h3>
                <p class="adm-card-sub">{{ $classes->count() }} {{ \Illuminate\Support\Str::plural('class', $classes->count()) }} across matching airframe types. Edit capacity, weight unit and prices in Fleet.</p>
            </div>
        </div>
        <div class="adm-card-body">
            @if ($classes->isEmpty())
                <div class="adm-empty py-4">
                    <div class="adm-empty-icon"><i class="bi bi-tags" aria-hidden="true"></i></div>
                    <h3>No {{ $schedule->isCargo() ? 'cargo' : 'passenger' }} classes yet</h3>
                    <p>Add a {{ $schedule->isCargo() ? 'cargo aircraft with a C class' : 'passenger aircraft with at least one passenger class' }} in Fleet. Pilots cannot book this schedule until a matching class exists.</p>
                    <a class="btn adm-btn-primary" href="{{ route('admin.fleet.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add airframe type</a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table adm-table">
                        <thead>
                            <tr>
                                <th scope="col">Aircraft</th>
                                <th scope="col">Class</th>
                                <th scope="col">Total capacity</th>
                                <th scope="col">Price</th>
                                <th scope="col" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($classes as $class)
                                <tr>
                                    <td>
                                        <div class="adm-cell-title">{{ $class->airframeType?->manufacturer }} {{ $class->airframeType?->name }}</div>
                                        <div class="adm-cell-sub"><span class="adm-mono">{{ $class->airframeType?->icao_code }}</span></div>
                                    </td>
                                    <td>
                                        <span class="adm-badge {{ $class->isCargo() ? 'adm-badge-pending' : 'adm-badge-accent' }}">
                                            <span class="adm-mono">{{ $class->code }}</span> &middot; {{ $class->name }}
                                        </span>
                                    </td>
                                    <td class="text-nowrap">{{ $class->airframeType?->capacityLabel() ?? '—' }}</td>
                                    <td class="text-nowrap"><strong>{{ money($class->price) }}</strong> <span class="text-muted small">{{ $class->unitLabel() }}</span></td>
                                    <td class="text-end text-nowrap">
                                        <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.fleet.edit', $class->airframeType) }}"><i class="bi bi-pencil" aria-hidden="true"></i> Edit in Fleet</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
