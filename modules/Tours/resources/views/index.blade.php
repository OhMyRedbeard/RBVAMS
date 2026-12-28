@extends('layouts.app')

@section('title', 'Tours — '.setting('airline.name', 'Redbeard Virtual Airlines'))

@section('content')
    <section class="rb-page-head">
        <div class="container">
            <p class="rb-page-eyebrow">Structured flight challenges</p>
            <h1 class="rb-page-title">Tours</h1>
            <p class="rb-page-lead">A tour is a set of legs with a beginning and an end. Fly the legs in your own time, file your PIREPs, and check your progress from your pilot account.</p>
        </div>
    </section>

    <section class="rb-page-body">
        <div class="container">
            @if ($tours->isEmpty())
                <div class="rb-empty">
                    <div class="rb-empty-icon"><i class="bi bi-map" aria-hidden="true"></i></div>
                    <h3>No tours are open right now</h3>
                    <p>The airline has not published any tours yet. Check back soon, or browse the live route board for your next flight.</p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <a class="btn rb-btn-primary" href="{{ route('schedules.index') }}"><i class="bi bi-signpost-2" aria-hidden="true"></i> Explore schedules</a>
                        <a class="btn rb-btn-soft" href="{{ route('pireps.create') }}">File a PIREP</a>
                    </div>
                </div>
            @else
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <h2 class="rb-subhead mb-0">Open tours</h2>
                    <span class="rb-chip rb-chip-accent"><i class="bi bi-map-fill" aria-hidden="true"></i> {{ $tours->count() }} {{ \Illuminate\Support\Str::plural('tour', $tours->count()) }}</span>
                </div>

                <div class="row g-4">
                    @foreach ($tours as $tour)
                        @php
                            $legs = $tour->legs;
                            $chain = $legs->map(fn ($leg) => $leg->departureAirport?->icao)->push($legs->last()?->arrivalAirport?->icao)->filter()->values();
                            $preview = $chain->take(4);
                            $extraStops = max(0, $chain->count() - $preview->count());
                        @endphp
                        <div class="col-lg-6">
                            <article class="rb-tour-card rb-panel h-100 {{ $tour->is_featured ? 'is-featured' : '' }}">
                                <div class="rb-tour-card-top">
                                    <div class="rb-event-flags">
                                        <span class="rb-chip rb-difficulty rb-difficulty-{{ $tour->difficulty }}">
                                            <i class="bi bi-bar-chart-fill" aria-hidden="true"></i> {{ $tour->difficultyLabel() }}
                                        </span>
                                        <span class="rb-chip"><i class="bi bi-signpost-split" aria-hidden="true"></i> {{ $legs->count() }} {{ \Illuminate\Support\Str::plural('leg', $legs->count()) }}</span>
                                        @if ($tour->is_featured)
                                            <span class="rb-chip rb-chip-gold"><i class="bi bi-star-fill" aria-hidden="true"></i> Featured</span>
                                        @endif
                                    </div>
                                </div>

                                <h3 class="rb-tour-title"><a href="{{ route('tours.show', $tour) }}">{{ $tour->title }}</a></h3>

                                @if ($tour->summary)
                                    <p class="rb-tour-summary">{{ $tour->summary }}</p>
                                @endif

                                @if ($preview->isNotEmpty())
                                    <div class="rb-tour-chain" aria-label="Tour route">
                                        @foreach ($preview as $icao)
                                            @if (! $loop->first)
                                                <i class="bi bi-arrow-right rb-tour-chain-arrow" aria-hidden="true"></i>
                                            @endif
                                            <span class="rb-tour-chain-code">{{ $icao }}</span>
                                        @endforeach
                                        @if ($extraStops > 0)
                                            <span class="rb-tour-chain-more">+{{ $extraStops }} more</span>
                                        @endif
                                    </div>
                                @endif

                                <div class="rb-tour-card-foot">
                                    <span class="rb-tour-card-note">
                                        <i class="bi bi-info-circle" aria-hidden="true"></i> Progress is checked against your approved PIREPs.
                                    </span>
                                    <a class="btn rb-btn-soft btn-sm" href="{{ route('tours.show', $tour) }}">
                                        View tour <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
