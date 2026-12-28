@extends('admin::layouts.app')

@section('title', $airframe->exists ? 'Edit airframe type' : 'Add airframe type')
@section('eyebrow', 'Fleet')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.fleet.index') }}">Fleet</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> {{ $airframe->exists ? 'Edit' : 'Add' }}</p>
            <h2>{{ $airframe->exists ? 'Edit airframe type' : 'Add airframe type' }}</h2>
            <p>{{ $airframe->exists ? 'Update the details for this airframe type. Existing PIREPs and bookings keep their saved aircraft name.' : 'One entry is all it takes. The airframe type joins the fleet, the booking dropdown and the PIREP form right away.' }}</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('admin.fleet.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to fleet</a>
        </div>
    </div>

    <div class="adm-card adm-form-narrow">
        <div class="adm-card-body pt-4">
            <div class="adm-decision-box mb-4">
                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                The booking page checks the route distance against the range you enter here. Keep the range in nautical miles and the cruise speed in knots.
            </div>

            <form method="POST" action="{{ $airframe->exists ? route('admin.fleet.update', $airframe) : route('admin.fleet.store') }}" class="adm-form" novalidate>
                @csrf
                @if ($airframe->exists)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="icao_code">ICAO type code <span class="adm-required" aria-hidden="true">*</span></label>
                        <input type="text" name="icao_code" id="icao_code" value="{{ old('icao_code', $airframe->icao_code) }}" maxlength="8" required autofocus class="form-control text-uppercase @error('icao_code') is-invalid @enderror" placeholder="B738">
                        @error('icao_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">2 to 8 letters or numbers, for example B738 or A20N.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="manufacturer">Manufacturer <span class="adm-required" aria-hidden="true">*</span></label>
                        <input type="text" name="manufacturer" id="manufacturer" value="{{ old('manufacturer', $airframe->manufacturer) }}" maxlength="100" required class="form-control @error('manufacturer') is-invalid @enderror" placeholder="Boeing">
                        @error('manufacturer') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="name">Aircraft name <span class="adm-required" aria-hidden="true">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name', $airframe->name) }}" maxlength="150" required class="form-control @error('name') is-invalid @enderror" placeholder="737-800">
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="passenger_capacity">Passenger capacity <span class="adm-required" aria-hidden="true">*</span></label>
                        <div class="input-group">
                            <input type="number" name="passenger_capacity" id="passenger_capacity" value="{{ old('passenger_capacity', $airframe->passenger_capacity) }}" min="1" max="1000" step="1" required class="form-control @error('passenger_capacity') is-invalid @enderror" placeholder="162">
                            <span class="input-group-text">seats</span>
                            @error('passenger_capacity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="cargo_capacity_lbs">Cargo capacity <span class="fw-normal text-muted">(optional)</span></label>
                        <div class="input-group">
                            <input type="number" name="cargo_capacity_lbs" id="cargo_capacity_lbs" value="{{ old('cargo_capacity_lbs', $airframe->cargo_capacity_lbs) }}" min="0" max="2000000" step="1" class="form-control @error('cargo_capacity_lbs') is-invalid @enderror" placeholder="44000">
                            <span class="input-group-text">lb</span>
                            @error('cargo_capacity_lbs') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="form-text">Leave blank or 0 if this aircraft does not fly cargo. Cargo flights need a capacity.</div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="range_nm">Range <span class="adm-required" aria-hidden="true">*</span></label>
                        <div class="input-group">
                            <input type="number" name="range_nm" id="range_nm" value="{{ old('range_nm', $airframe->range_nm) }}" min="50" max="20000" step="1" required class="form-control @error('range_nm') is-invalid @enderror" placeholder="2935">
                            <span class="input-group-text">nm</span>
                            @error('range_nm') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="cruise_speed_kts">Cruise speed <span class="adm-required" aria-hidden="true">*</span></label>
                        <div class="input-group">
                            <input type="number" name="cruise_speed_kts" id="cruise_speed_kts" value="{{ old('cruise_speed_kts', $airframe->cruise_speed_kts) }}" min="50" max="1000" step="1" required class="form-control @error('cruise_speed_kts') is-invalid @enderror" placeholder="453">
                            <span class="input-group-text">kts</span>
                            @error('cruise_speed_kts') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                <div class="adm-form-actions">
                    <button type="submit" class="btn adm-btn-primary">
                        <i class="bi bi-check-lg" aria-hidden="true"></i> {{ $airframe->exists ? 'Save changes' : 'Add to fleet' }}
                    </button>
                    <a class="btn adm-btn-ghost" href="{{ route('admin.fleet.index') }}">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
