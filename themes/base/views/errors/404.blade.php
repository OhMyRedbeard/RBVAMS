@extends('layouts.app')

@section('title', 'Page not found — '.setting('airline.name', 'Redbeard Virtual Airlines'))

@section('content')
    <section class="rb-page-head">
        <div class="container">
            <p class="rb-page-eyebrow">Error 404</p>
            <h1 class="rb-page-title">Cleared off course.</h1>
            <p class="rb-page-lead">The page you asked for is not on our route map. It may have moved, or the link may be wrong.</p>
        </div>
    </section>

    <section class="rb-page-body">
        <div class="container">
            <div class="rb-empty">
                <div class="rb-empty-icon"><i class="bi bi-compass" aria-hidden="true"></i></div>
                <h3>Let's get you back on track</h3>
                <p>Head back to the crew center, or check the schedules for a route that does exist.</p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a class="btn rb-btn-primary" href="{{ route('home') }}"><i class="bi bi-house-door" aria-hidden="true"></i> Back to home</a>
                    <a class="btn rb-btn-outline" href="{{ route('schedules.index') }}">View schedules</a>
                </div>
            </div>
        </div>
    </section>
@endsection
