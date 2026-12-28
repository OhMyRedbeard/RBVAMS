@extends('layouts.app')

@section('title', 'Downloads — '.setting('airline.name', 'Redbeard Virtual Airlines'))

@section('content')
    <section class="rb-page-head">
        <div class="container">
            <p class="rb-page-eyebrow">Resources</p>
            <h1 class="rb-page-title">Downloads</h1>
            <p class="rb-page-lead">Grab a livery for your fleet, and connect WingACARS to your pilot account for automatic PIREP filing.</p>
        </div>
    </section>

    <section class="rb-page-body">
        <div class="container">
            <div class="rb-section-head mb-4">
                <div>
                    <p class="rb-kicker">Fleet paints</p>
                    <h2 class="rb-section-title">Liveries</h2>
                    <p class="rb-section-lead">Licensed for our virtual fleet. Each link opens in a new tab.</p>
                </div>
                @if ($liveries->isNotEmpty())
                    <span class="rb-chip rb-chip-accent"><i class="bi bi-palette-fill" aria-hidden="true"></i> {{ $liveries->count() }} {{ \Illuminate\Support\Str::plural('livery', $liveries->count()) }}</span>
                @endif
            </div>

            @if ($liveries->isNotEmpty())
                <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4 mb-5">
                    @foreach ($liveries as $livery)
                        <div class="col">
                            <article class="rb-download-card">
                                <div class="rb-download-head">
                                    <div class="rb-download-icon"><i class="bi bi-palette-fill" aria-hidden="true"></i></div>
                                    <div class="d-flex flex-wrap justify-content-end gap-2">
                                        @if ($livery->version)
                                            <span class="rb-chip">v{{ $livery->version }}</span>
                                        @endif
                                        @if ($livery->airframeType)
                                            <span class="rb-chip rb-chip-accent">{{ $livery->airframeType->icao_code }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="rb-download-body">
                                    <h3>{{ $livery->title }}</h3>
                                    @if ($livery->description)
                                        <p class="rb-download-desc">{{ $livery->description }}</p>
                                    @endif
                                </div>
                                <div class="rb-download-foot">
                                    <span class="rb-form-note">{{ $livery->airframeType?->full_name ?? 'All airframes' }}</span>
                                    <a class="btn rb-btn-primary" href="{{ $livery->url }}" target="_blank" rel="noopener noreferrer">
                                        <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Download
                                    </a>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="rb-empty mb-5">
                    <div class="rb-empty-icon"><i class="bi bi-palette" aria-hidden="true"></i></div>
                    <h3>No liveries published yet</h3>
                    <p>The paint shop is still warming up. When the airline publishes a livery link, it will appear here for the whole crew.</p>
                </div>
            @endif

            <div class="rb-acars-banner">
                <div class="rb-acars-main">
                    <div class="rb-acars-icon"><i class="bi bi-broadcast-pin" aria-hidden="true"></i></div>
                    <div>
                        <h3>WingACARS</h3>
                        <p>Use WingACARS to track your flight and file the PIREP automatically. Enter this airline's website address and the API key from your pilot center. Booked flights appear in the app as bids until you file them.</p>
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <a class="btn rb-btn-primary btn-sm" href="{{ route('pilot.dashboard') }}"><i class="bi bi-key" aria-hidden="true"></i> Get my API key</a>
                            <a class="btn rb-btn-soft btn-sm" href="https://github.com/OhMyRedbeard/wingACARS" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> WingACARS on GitHub</a>
                        </div>
                    </div>
                </div>
                <span class="rb-badge-soon"><i class="bi bi-check-circle" aria-hidden="true"></i> Pilot API ready</span>
            </div>
        </div>
    </section>
@endsection
