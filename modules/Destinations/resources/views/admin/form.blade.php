@extends('admin::layouts.app')

@section('title', $destination->exists ? 'Edit destination' : 'Add destination')
@section('eyebrow', 'Destinations module')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.modules.index') }}">Modules</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.destinations.index') }}">Destination of the Month</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> {{ $destination->exists ? 'Edit' : 'Add' }}</p>
            <h2>{{ $destination->exists ? 'Edit destination' : 'Add destination' }}</h2>
            <p>{{ $destination->exists ? 'Change the month, airport or note for this destination. Pilot progress updates at once.' : 'Choose a month and an airport to publish that month\'s destination.' }}</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('admin.destinations.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to destinations</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="adm-card">
                <div class="adm-card-body pt-4">
                    <form method="POST" action="{{ $destination->exists ? route('admin.destinations.update', $destination) : route('admin.destinations.store') }}" class="adm-form" novalidate>
                        @csrf
                        @if ($destination->exists)
                            @method('PUT')
                        @endif

                        <div class="adm-fieldset">
                            <h3 class="adm-fieldset-title"><i class="bi bi-calendar-heart" aria-hidden="true"></i> Destination details</h3>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label" for="year">Year <span class="adm-required" aria-hidden="true">*</span></label>
                                    <input type="number" name="year" id="year" value="{{ old('year', $destination->year ?: now()->year) }}" min="2000" max="2100" step="1" required autofocus class="form-control @error('year') is-invalid @enderror" placeholder="{{ now()->year }}">
                                    @error('year') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-text">Awards cover one calendar year.</div>
                                </div>

                                <div class="col-md-8">
                                    <label class="form-label" for="month">Month <span class="adm-required" aria-hidden="true">*</span></label>
                                    <select name="month" id="month" required class="form-select @error('month') is-invalid @enderror">
                                        @foreach (\Modules\Destinations\Models\DestinationMonth::MONTHS as $monthValue => $monthLabel)
                                            <option value="{{ $monthValue }}" @selected((string) old('month', $destination->month ?: now()->month) === (string) $monthValue)>{{ $monthLabel }}</option>
                                        @endforeach
                                    </select>
                                    @error('month') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-text">One destination per calendar month. A duplicate month is refused.</div>
                                </div>

                                <div class="col-12">
                                    <label class="form-label" for="airport_id">Destination airport <span class="adm-required" aria-hidden="true">*</span></label>
                                    <select name="airport_id" id="airport_id" required class="form-select @error('airport_id') is-invalid @enderror">
                                        <option value="">Choose an airport…</option>
                                        @foreach ($airports as $airport)
                                            <option value="{{ $airport->id }}" @selected((string) old('airport_id', $destination->airport_id) === (string) $airport->id)>{{ $airport->label }}</option>
                                        @endforeach
                                    </select>
                                    @error('airport_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-text">Pilots complete the month by landing at this airport during that month.</div>
                                </div>

                                <div class="col-12">
                                    <label class="form-label" for="note">Note <span class="fw-normal text-muted">(optional)</span></label>
                                    <input type="text" name="note" id="note" value="{{ old('note', $destination->note) }}" maxlength="255" class="form-control @error('note') is-invalid @enderror" placeholder="Gateway to the Pacific">
                                    @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-text">A short highlight shown on the public destinations page.</div>
                                </div>
                            </div>
                        </div>

                        <div class="adm-form-actions">
                            <button type="submit" class="btn adm-btn-primary">
                                <i class="bi bi-check-lg" aria-hidden="true"></i> {{ $destination->exists ? 'Save changes' : 'Create destination' }}
                            </button>
                            <a class="btn adm-btn-ghost" href="{{ route('admin.destinations.index') }}">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="adm-card">
                <div class="adm-card-head">
                    <div>
                        <h3 class="adm-card-title">How destinations work</h3>
                        <p class="adm-card-sub">A pilot-focused extra you can switch off at any time.</p>
                    </div>
                </div>
                <div class="adm-card-body">
                    <div class="adm-decision-box mb-3">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        A month is complete when a pilot has an approved PIREP that lands at the destination airport with a flight date inside that calendar month. Pending and rejected reports do not count.
                    </div>
                    <div class="adm-decision-box mb-3">
                        <i class="bi bi-trophy me-1" aria-hidden="true"></i>
                        Each calendar year has its own annual award. A pilot earns the {{ now()->year }} award by completing every destination published for {{ now()->year }}.
                    </div>
                    <div class="adm-decision-box">
                        <strong class="d-block mb-1">Changing the calendar</strong>
                        Progress and awards are calculated live from the destinations you publish. Removing a destination removes it from that year's award requirements.
                    </div>
                    <a class="btn adm-btn-outline w-100 mt-3" href="{{ route('destinations.index') }}" target="_blank" rel="noopener">
                        <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Open public destinations page
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
