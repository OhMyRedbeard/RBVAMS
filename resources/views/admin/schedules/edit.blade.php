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
            <p>{{ $schedule->flight_number }} &middot; {{ number_format($schedule->distance_nm) }} nm. Choose whether this route is for passengers or cargo. Weight unit and SimBrief variant come from the matching aircraft in Fleet.</p>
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
                        <p class="adm-card-sub">How this schedule appears to pilots and WingACARS.</p>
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
                        <label class="form-label" for="flight_type">Flight type <span class="adm-required" aria-hidden="true">*</span></label>
                        <select name="flight_type" id="flight_type" class="form-select @error('flight_type') is-invalid @enderror" required>
                            @foreach (\App\Models\Schedule::FLIGHT_TYPES as $value => $label)
                                <option value="{{ $value }}" @selected(old('flight_type', $schedule->flight_type) === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @error('flight_type') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        <div class="form-text mb-3">
                            Passenger schedules use passenger aircraft. Cargo schedules use cargo aircraft. Change an airframe's SimBrief variant in Fleet.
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
                        <h3 class="adm-card-title">How schedules work</h3>
                        <p class="adm-card-sub">Aircraft role and SimBrief variant are set by airframe type, not by route.</p>
                    </div>
                </div>
                <div class="adm-card-body">
                    <div class="adm-decision-box mb-3">
                        <strong>Passenger flights:</strong> use passenger aircraft. The PIREP records the passenger count carried.
                        <br><br>
                        <strong>Cargo flights:</strong> use cargo aircraft with their own weight unit (kg or lb). The PIREP records the cargo weight carried.
                        <br><br>
                        When a PIREP is approved, the route is added once. Passenger count or cargo carried stays with the report.
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.fleet.index') }}"><i class="bi bi-airplane-engines" aria-hidden="true"></i> Open Fleet</a>
                        <span class="adm-badge adm-badge-neutral"><i class="bi bi-rulers" aria-hidden="true"></i> Weight units come from each airframe's SimBrief variant</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
