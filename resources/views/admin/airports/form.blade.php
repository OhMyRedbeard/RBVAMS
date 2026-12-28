@extends('admin::layouts.app')

@section('title', $airport->exists ? 'Edit airport' : 'Add airport')
@section('eyebrow', 'Airports')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.airports.index') }}">Airports</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> {{ $airport->exists ? 'Edit' : 'Add' }}</p>
            <h2>{{ $airport->exists ? 'Edit airport' : 'Add airport' }}</h2>
            <p>{{ $airport->exists ? 'Update this airport. Changing a code does not break existing schedules or PIREPs because they are linked by ID.' : 'Add an airport with its four-letter ICAO code. It becomes available in booking and PIREP forms immediately.' }}</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('admin.airports.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to airports</a>
        </div>
    </div>

    <div class="adm-card adm-form-narrow">
        <div class="adm-card-body pt-4">
            <form method="POST" action="{{ $airport->exists ? route('admin.airports.update', $airport) : route('admin.airports.store') }}" class="adm-form" novalidate>
                @csrf
                @if ($airport->exists)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="icao">ICAO code <span class="adm-required" aria-hidden="true">*</span></label>
                        <input type="text" name="icao" id="icao" value="{{ old('icao', $airport->icao) }}" maxlength="4" required autofocus class="form-control text-uppercase @error('icao') is-invalid @enderror" placeholder="KDTW">
                        @error('icao') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">Exactly 4 letters, for example KDTW.</div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="iata">IATA code <span class="fw-normal text-muted">(optional)</span></label>
                        <input type="text" name="iata" id="iata" value="{{ old('iata', $airport->iata) }}" maxlength="3" class="form-control text-uppercase @error('iata') is-invalid @enderror" placeholder="DTW">
                        @error('iata') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">3 letters or numbers.</div>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="country">Country <span class="fw-normal text-muted">(optional)</span></label>
                        <input type="text" name="country" id="country" value="{{ old('country', $airport->country) }}" maxlength="100" class="form-control @error('country') is-invalid @enderror" placeholder="United States">
                        @error('country') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-8">
                        <label class="form-label" for="name">Airport name <span class="adm-required" aria-hidden="true">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name', $airport->name) }}" maxlength="150" required class="form-control @error('name') is-invalid @enderror" placeholder="Detroit Metropolitan Wayne County Airport">
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="city">City <span class="fw-normal text-muted">(optional)</span></label>
                        <input type="text" name="city" id="city" value="{{ old('city', $airport->city) }}" maxlength="100" class="form-control @error('city') is-invalid @enderror" placeholder="Detroit">
                        @error('city') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="latitude">Latitude <span class="fw-normal text-muted">(optional)</span></label>
                        <input type="number" name="latitude" id="latitude" value="{{ old('latitude', $airport->latitude) }}" min="-90" max="90" step="0.0001" class="form-control @error('latitude') is-invalid @enderror" placeholder="42.2124">
                        @error('latitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="longitude">Longitude <span class="fw-normal text-muted">(optional)</span></label>
                        <input type="number" name="longitude" id="longitude" value="{{ old('longitude', $airport->longitude) }}" min="-180" max="180" step="0.0001" class="form-control @error('longitude') is-invalid @enderror" placeholder="-83.3534">
                        @error('longitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="form-text mb-3">
                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                    Coordinates are optional. WingACARS uses them to check that the pilot starts near the departure airport; if they are missing, WingACARS skips that check.
                </div>

                <div class="adm-form-actions">
                    <button type="submit" class="btn adm-btn-primary">
                        <i class="bi bi-check-lg" aria-hidden="true"></i> {{ $airport->exists ? 'Save changes' : 'Add airport' }}
                    </button>
                    <a class="btn adm-btn-ghost" href="{{ route('admin.airports.index') }}">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
