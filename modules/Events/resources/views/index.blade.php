@extends('layouts.app')

@section('title', 'Events — '.setting('airline.name', 'Redbeard Virtual Airlines'))

@section('content')
    <section class="rb-page-head">
        <div class="container">
            <p class="rb-page-eyebrow">Pilot events</p>
            <h1 class="rb-page-title">Events</h1>
            <p class="rb-page-lead">Fly-ins, group flights and community nights. Come fly with us!</p>
        </div>
    </section>

    <section class="rb-page-body">
        <div class="container">
            @if ($upcoming->isEmpty() && $past->isEmpty())
                <div class="rb-empty">
                    <div class="rb-empty-icon"><i class="bi bi-calendar-event"></i></div>
                    <h3>No events on the calendar yet</h3>
                    <p>Check back soon for upcoming events.</p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <a class="btn rb-btn-primary" href="{{ route('schedules.index') }}"><i class="bi bi-signpost-2" aria-hidden="true"></i> Explore schedules</a>
                        @if (module_enabled('tours'))
                            <a class="btn rb-btn-soft" href="{{ route('tours.index') }}">Browse tours</a>
                        @endif
                    </div>
                </div>
            @else
                @if ($upcoming->isNotEmpty())
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h2 class="rb-subhead mb-0">Upcoming events</h2>
                        <span class="rb-chip rb-chip-accent"><i class="bi bi-calendar-event-fill" aria-hidden="true"></i> {{ $upcoming->count() }} {{ \Illuminate\Support\Str::plural('event', $upcoming->count()) }}</span>
                    </div>

                    <div class="row g-4 mb-5">
                        @foreach ($upcoming as $event)
                            <div class="col-lg-6">
                                <article class="rb-event-card h-100">
                                    <div class="rb-event-date" aria-hidden="true">
                                        <span>{{ $event->starts_at->format('M') }}</span>
                                        <strong>{{ $event->starts_at->format('d') }}</strong>
                                    </div>
                                    <div class="rb-event-body">
                                        <div class="rb-event-flags">
                                            @if ($event->hasRoute())
                                                <span class="rb-chip rb-chip-accent"><i class="bi bi-signpost-2-fill" aria-hidden="true"></i> {{ $event->departureAirport?->icao }} &rarr; {{ $event->arrivalAirport?->icao }}</span>
                                            @endif
                                            @if ($event->airframeType)
                                                <span class="rb-chip"><i class="bi bi-airplane-engines" aria-hidden="true"></i> {{ $event->airframeType->full_name }}</span>
                                            @endif
                                            @if ($event->location)
                                                <span class="rb-chip"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i> {{ $event->location }}</span>
                                            @endif
                                        </div>

                                        <h3 class="rb-event-title"><a href="{{ route('events.show', $event) }}">{{ $event->title }}</a></h3>

                                        @if ($event->summary)
                                            <p class="rb-event-summary">{{ $event->summary }}</p>
                                        @endif

                                        <div class="rb-event-meta">
                                            <span><i class="bi bi-calendar3" aria-hidden="true"></i> {{ $event->starts_at->format('D, M j, Y · H:i') }} UTC</span>
                                            <span><i class="bi bi-people-fill" aria-hidden="true"></i> {{ $event->rsvps_count }} {{ \Illuminate\Support\Str::plural('pilot', $event->rsvps_count) }} going</span>
                                        </div>

                                        <div class="rb-event-foot">
                                            <a class="btn rb-btn-soft btn-sm" href="{{ route('events.show', $event) }}">
                                                View event <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($past->isNotEmpty())
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h2 class="rb-subhead mb-0">Past events</h2>
                        <span class="rb-chip">{{ $past->count() }} {{ \Illuminate\Support\Str::plural('event', $past->count()) }}</span>
                    </div>

                    <div class="row g-4">
                        @foreach ($past as $event)
                            <div class="col-lg-6">
                                <article class="rb-event-card rb-event-card-past h-100">
                                    <div class="rb-event-date" aria-hidden="true">
                                        <span>{{ $event->starts_at->format('M') }}</span>
                                        <strong>{{ $event->starts_at->format('d') }}</strong>
                                    </div>
                                    <div class="rb-event-body">
                                        <div class="rb-event-flags">
                                            <span class="rb-chip">Finished</span>
                                            @if ($event->hasRoute())
                                                <span class="rb-chip"><i class="bi bi-signpost-2" aria-hidden="true"></i> {{ $event->departureAirport?->icao }} &rarr; {{ $event->arrivalAirport?->icao }}</span>
                                            @endif
                                            @if ($event->airframeType)
                                                <span class="rb-chip"><i class="bi bi-airplane-engines" aria-hidden="true"></i> {{ $event->airframeType->full_name }}</span>
                                            @endif
                                        </div>
                                        <h3 class="rb-event-title"><a href="{{ route('events.show', $event) }}">{{ $event->title }}</a></h3>
                                        @if ($event->summary)
                                            <p class="rb-event-summary">{{ $event->summary }}</p>
                                        @endif
                                        <div class="rb-event-meta">
                                            <span><i class="bi bi-calendar3" aria-hidden="true"></i> {{ $event->starts_at->format('D, M j, Y') }}</span>
                                            <span><i class="bi bi-people-fill" aria-hidden="true"></i> {{ $event->rsvps_count }} {{ \Illuminate\Support\Str::plural('pilot', $event->rsvps_count) }} went</span>
                                        </div>
                                    </div>
                                </article>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif
        </div>
    </section>
@endsection
