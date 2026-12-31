@extends('admin::layouts.app')

@section('title', $event->exists ? 'Edit event' : 'Add event')
@section('eyebrow', 'Events module')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.modules.index') }}">Modules</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.events.index') }}">Events</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> {{ $event->exists ? 'Edit' : 'Add' }}</p>
            <h2>{{ $event->exists ? 'Edit event' : 'Add event' }}</h2>
            <p>{{ $event->exists ? 'Update the details for this event. Changes are live on the public page immediately.' : 'Give the event a title, a time and a short briefing. Published events appear on the crew center at once.' }}</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('admin.events.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to events</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="adm-card">
                <div class="adm-card-body pt-4">
                    <form method="POST" action="{{ $event->exists ? route('admin.events.update', $event) : route('admin.events.store') }}" class="adm-form" novalidate>
                        @csrf
                        @if ($event->exists)
                            @method('PUT')
                        @endif

                        <div class="adm-fieldset">
                            <h3 class="adm-fieldset-title"><i class="bi bi-calendar-event" aria-hidden="true"></i> Event details</h3>
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label" for="title">Event title <span class="adm-required" aria-hidden="true">*</span></label>
                                    <input type="text" name="title" id="title" value="{{ old('title', $event->title) }}" maxlength="150" required autofocus class="form-control @error('title') is-invalid @enderror" placeholder="Winter Lights Fly-In">
                                    @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-7">
                                    <label class="form-label" for="slug">Web address slug <span class="fw-normal text-muted">(optional)</span></label>
                                    <input type="text" name="slug" id="slug" value="{{ old('slug', $event->slug) }}" maxlength="160" class="form-control @error('slug') is-invalid @enderror" placeholder="winter-lights-fly-in">
                                    @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-text">Leave blank to build it from the title. A duplicate slug gets a number added.</div>
                                </div>

                                <div class="col-md-5">
                                    <label class="form-label" for="location">Location or server <span class="fw-normal text-muted">(optional)</span></label>
                                    <input type="text" name="location" id="location" value="{{ old('location', $event->location) }}" maxlength="150" class="form-control @error('location') is-invalid @enderror" placeholder="VATSIM · Detroit Approach">
                                    @error('location') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-12">
                                    <label class="form-label" for="summary">Short summary <span class="fw-normal text-muted">(optional)</span></label>
                                    <textarea name="summary" id="summary" rows="2" maxlength="300" class="form-control @error('summary') is-invalid @enderror" placeholder="One or two lines for the event card.">{{ old('summary', $event->summary) }}</textarea>
                                    @error('summary') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-12">
                                    <label class="form-label" for="description">Full briefing <span class="fw-normal text-muted">(optional)</span></label>
                                    <textarea name="description" id="description" rows="6" maxlength="5000" class="form-control @error('description') is-invalid @enderror" placeholder="Describe the event, the airports, the aircraft and anything pilots should prepare.">{{ old('description', $event->description) }}</textarea>
                                    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>

                        <div class="adm-fieldset">
                            <h3 class="adm-fieldset-title"><i class="bi bi-clock-history" aria-hidden="true"></i> Schedule (UTC)</h3>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="starts_at">Starts <span class="adm-required" aria-hidden="true">*</span></label>
                                    <input type="datetime-local" name="starts_at" id="starts_at" value="{{ old('starts_at', $event->starts_at?->format('Y-m-d\TH:i')) }}" required class="form-control @error('starts_at') is-invalid @enderror">
                                    @error('starts_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="ends_at">Ends <span class="fw-normal text-muted">(optional)</span></label>
                                    <input type="datetime-local" name="ends_at" id="ends_at" value="{{ old('ends_at', $event->ends_at?->format('Y-m-d\TH:i')) }}" class="form-control @error('ends_at') is-invalid @enderror">
                                    @error('ends_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-text">Without an end time, the event counts as finished once it starts.</div>
                                </div>
                            </div>
                        </div>

                        <div class="adm-fieldset">
                            <h3 class="adm-fieldset-title"><i class="bi bi-signpost-2" aria-hidden="true"></i> Route and aircraft <span class="fw-normal text-muted">(optional)</span></h3>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="departure_airport_id">Departure airport</label>
                                    <select name="departure_airport_id" id="departure_airport_id" class="form-select @error('departure_airport_id') is-invalid @enderror">
                                        <option value="">No specific departure airport</option>
                                        @foreach ($airports as $airport)
                                            <option value="{{ $airport->id }}" @selected((string) old('departure_airport_id', $event->departure_airport_id) === (string) $airport->id)>{{ $airport->label }}</option>
                                        @endforeach
                                    </select>
                                    @error('departure_airport_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="arrival_airport_id">Arrival airport</label>
                                    <select name="arrival_airport_id" id="arrival_airport_id" class="form-select @error('arrival_airport_id') is-invalid @enderror">
                                        <option value="">No specific arrival airport</option>
                                        @foreach ($airports as $airport)
                                            <option value="{{ $airport->id }}" @selected((string) old('arrival_airport_id', $event->arrival_airport_id) === (string) $airport->id)>{{ $airport->label }}</option>
                                        @endforeach
                                    </select>
                                    @error('arrival_airport_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="airframe_type_id">Aircraft <span class="fw-normal text-muted">(optional)</span></label>
                                    <select name="airframe_type_id" id="airframe_type_id" class="form-select @error('airframe_type_id') is-invalid @enderror">
                                        <option value="">Any aircraft from the fleet</option>
                                        @foreach ($airframes as $airframe)
                                            <option value="{{ $airframe->id }}" @selected((string) old('airframe_type_id', $event->airframe_type_id) === (string) $airframe->id)>{{ $airframe->full_name }}</option>
                                        @endforeach
                                    </select>
                                    @error('airframe_type_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-text">Leave blank to allow any suitable aircraft. When set, pilots see this aircraft on the event and it is preselected when they book the route.</div>
                                </div>
                            </div>
                        </div>

                        <div class="adm-fieldset">
                            <div class="form-check form-switch">
                                <input type="hidden" name="is_published" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" name="is_published" id="is_published" value="1" @checked((bool) old('is_published', $event->exists ? $event->is_published : true))>
                                <label class="form-check-label fw-semibold" for="is_published">Published on the public events page</label>
                            </div>
                            <div class="form-text">Turn this off to keep the event as a draft. Drafts are hidden from pilots.</div>
                        </div>

                        <div class="adm-form-actions">
                            <button type="submit" class="btn adm-btn-primary">
                                <i class="bi bi-check-lg" aria-hidden="true"></i> {{ $event->exists ? 'Save changes' : 'Create event' }}
                            </button>
                            <a class="btn adm-btn-ghost" href="{{ route('admin.events.index') }}">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            @if ($event->exists)
                <div class="adm-card mb-3">
                    <div class="adm-card-head">
                        <div>
                            <h3 class="adm-card-title">Pilot RSVPs</h3>
                            <p class="adm-card-sub">{{ $event->rsvps->count() }} {{ \Illuminate\Support\Str::plural('pilot', $event->rsvps->count()) }} on the list.</p>
                        </div>
                    </div>
                    <div class="adm-card-body">
                        @if ($event->rsvps->isEmpty())
                            <div class="adm-decision-box">No RSVPs yet. Pilots can sign up on the public event page.</div>
                        @else
                            @foreach ($event->rsvps as $rsvp)
                                <div class="adm-glance">
                                    <span>{{ $rsvp->pilot_name }}<br><span class="text-muted fw-normal">{{ $rsvp->pilot_email }}</span></span>
                                    <strong class="text-nowrap">{{ $rsvp->created_at->format('M j') }}</strong>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            @endif

            <div class="adm-card">
                <div class="adm-card-head">
                    <div>
                        <h3 class="adm-card-title">How events work</h3>
                        <p class="adm-card-sub">A pilot-focused extra you can switch off at any time.</p>
                    </div>
                </div>
                <div class="adm-card-body">
                    <div class="adm-decision-box">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        Published events appear under <strong>Events</strong> in the public navigation bar. Signed-in pilots can RSVP with their pilot account. Drafts stay private. An optional aircraft appears on the event page and is preselected for bookings.
                    </div>
                    @if ($event->exists && $event->is_published)
                        <a class="btn adm-btn-outline w-100 mt-3" href="{{ route('events.show', $event) }}" target="_blank" rel="noopener">
                            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Open public event
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
