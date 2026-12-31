@extends('layouts.app')

@section('title', $event->title.' — Events — '.setting('airline.name', 'Redbeard Virtual Airlines'))
@section('meta_description', $event->summary ?: setting('site.description', ''))

@section('content')
    <section class="rb-page-head">
        <div class="container">
            <p class="rb-page-eyebrow">
                <a href="{{ route('events.index') }}" class="rb-eyebrow-link">Events</a>
                &middot; {{ $event->isUpcoming() ? 'Upcoming' : 'Past event' }}
            </p>
            <h1 class="rb-page-title">{{ $event->title }}</h1>
            @if ($event->summary)
                <p class="rb-page-lead">{{ $event->summary }}</p>
            @endif
        </div>
    </section>

    <section class="rb-page-body">
        <div class="container">
            @if ($errors->any())
                @include('partials.errors')
            @endif

            <div class="row g-4">
                <div class="col-lg-8">
                    <article class="rb-panel">
                        <div class="rb-event-detail-top">
                            <span class="rb-chip {{ $event->isUpcoming() ? 'rb-chip-accent' : '' }}">
                                <i class="bi bi-calendar-event-fill" aria-hidden="true"></i>
                                {{ $event->isUpcoming() ? 'Upcoming event' : 'Past event' }}
                            </span>
                            <span class="rb-form-note">All times are UTC.</span>
                        </div>

                        <h2 class="rb-panel-title mt-3">{{ $event->starts_at->format('l, F j, Y') }}</h2>
                        <p class="rb-panel-sub mb-4">
                            {{ $event->starts_at->format('H:i') }} UTC
                            @if ($event->ends_at)
                                &ndash; {{ $event->ends_at->format('H:i') }} UTC
                            @endif
                        </p>

                        @if ($event->description)
                            <div class="rb-prose">{!! nl2br(e($event->description)) !!}</div>
                        @endif

                        <div class="rb-detail-grid mt-4">
                            <div class="rb-detail-item">
                                <span>Starts</span>
                                <strong>{{ $event->starts_at->format('D, M j, Y · H:i') }} UTC</strong>
                            </div>
                            <div class="rb-detail-item">
                                <span>Ends</span>
                                <strong>{{ $event->ends_at ? $event->ends_at->format('D, M j, Y · H:i').' UTC' : 'Not set' }}</strong>
                            </div>
                            <div class="rb-detail-item">
                                <span>Location</span>
                                <strong>{{ $event->location ?: 'Online / any airport' }}</strong>
                            </div>
                            @if ($event->hasRoute())
                                <div class="rb-detail-item">
                                    <span>Event route</span>
                                    <strong>{{ $event->departureAirport?->icao }} &rarr; {{ $event->arrivalAirport?->icao }}</strong>
                                </div>
                                <div class="rb-detail-item rb-detail-item-wide">
                                    <span>Airports</span>
                                    <strong>{{ $event->departureAirport?->name }} ({{ $event->departureAirport?->icao }}) to {{ $event->arrivalAirport?->name }} ({{ $event->arrivalAirport?->icao }})</strong>
                                </div>
                            @endif
                            @if ($event->airframeType)
                                <div class="rb-detail-item">
                                    <span>Aircraft</span>
                                    <strong>{{ $event->airframeType->full_name }}</strong>
                                </div>
                            @endif
                        </div>

                        @if ($event->hasRoute())
                            @php
                                $eventFlightQuery = array_filter([
                                    'airframe_type_id' => $event->airframe_type_id,
                                    'departure' => $event->departureAirport?->icao,
                                    'arrival' => $event->arrivalAirport?->icao,
                                ], fn ($value) => $value !== null && $value !== '');
                            @endphp
                            <div class="rb-event-route-actions mt-4">
                                @if ($hasSchedule)
                                    <a class="btn rb-btn-primary" href="{{ route('book.index', $eventFlightQuery) }}">
                                        <i class="bi bi-ticket-perforated" aria-hidden="true"></i> Book this route
                                    </a>
                                @endif
                                <a class="btn rb-btn-soft" href="{{ route('pireps.create', $eventFlightQuery) }}">
                                    <i class="bi bi-journal-plus" aria-hidden="true"></i> File a PIREP for this route
                                </a>
                            </div>
                        @endif
                    </article>
                </div>

                <div class="col-lg-4">
                    <div class="rb-panel mb-4">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <h2 class="rb-panel-title mb-0">Who is going</h2>
                            <span class="rb-chip rb-chip-accent">{{ $event->rsvps_count }} {{ \Illuminate\Support\Str::plural('pilot', $event->rsvps_count) }}</span>
                        </div>

                        @if ($rsvps->isNotEmpty())
                            <ul class="rb-rsvp-list mt-3">
                                @foreach ($rsvps as $rsvp)
                                    <li>
                                        <span class="rb-rsvp-avatar" aria-hidden="true">{{ strtoupper(mb_substr($rsvp->pilot_name, 0, 1)) }}</span>
                                        <span>{{ $rsvp->pilot_name }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="rb-panel-sub mt-3 mb-0">No one signed up yet. Be the first!</p>
                        @endif
                    </div>

                    <div class="rb-panel rb-form" id="rsvp">
                        @if (session('rsvp_success'))
                            <div class="rb-alert rb-alert-success mb-3" role="status">
                                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                <div>{{ session('rsvp_success') }}</div>
                            </div>
                        @endif

                        @if ($event->isUpcoming())
                            <h2 class="rb-panel-title">I&rsquo;m flying</h2>

                            @if ($currentPilot)
                                @if ($myRsvp)
                                    <div class="rb-alert rb-alert-success mb-3" role="status">
                                        <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                        <div>You&rsquo;re on the list as <strong>{{ $currentPilot->name }}</strong>.</div>
                                    </div>
                                    <p class="rb-panel-sub mb-0">See you at {{ $event->title }}!</p>
                                @else
                                    <p class="rb-panel-sub">RSVP as <strong>{{ $currentPilot->name }}</strong>?</p>

                                    <form method="POST" action="{{ route('events.rsvp', $event) }}" novalidate>
                                        @csrf
                                        <button type="submit" class="btn rb-btn-primary w-100">
                                            <i class="bi bi-person-plus-fill" aria-hidden="true"></i> Count me in
                                        </button>
                                    </form>
                                @endif
                            @else
                                <p class="rb-panel-sub">Sign in to RSVP for this event.</p>
                                <a class="btn rb-btn-primary w-100" href="{{ route('pilot.login') }}">
                                    <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Sign in to RSVP
                                </a>
                            @endif
                        @else
                            <h2 class="rb-panel-title">RSVPs are closed</h2>
                            <p class="rb-panel-sub mb-0">This event has finished. Check the upcoming events for the next one.</p>
                            <a class="btn rb-btn-soft w-100 mt-2" href="{{ route('events.index') }}">Back to events</a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <a class="rb-link-arrow" href="{{ route('events.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> All events</a>
            </div>
        </div>
    </section>
@endsection
