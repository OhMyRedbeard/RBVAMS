@php
    $airlineName = setting('airline.name', 'Redbeard Virtual Airlines');
    $publicModuleNav = module_public_nav();
@endphp
<footer class="rb-footer">
    <div class="container">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-5">
                <a class="rb-footer-brand" href="{{ route('home') }}">
                    <span class="rb-brand-mark">@include('partials.logo-mark')</span>
                    <span class="rb-brand-text">
                        <span class="rb-brand-name">{{ $airlineName }}</span>
                        <span class="rb-brand-sub">{{ setting('airline.icao', 'RBV') }} &middot; Virtual airline</span>
                    </span>
                </a>
                <p class="rb-footer-about">{{ appearance_wording('site.description') }}</p>
                @if (setting('contact.email'))
                    <p class="mb-0"><a href="mailto:{{ setting('contact.email') }}"><i class="bi bi-envelope me-1" aria-hidden="true"></i>{{ setting('contact.email') }}</a></p>
                @endif
            </div>
            <div class="col-6 col-lg-2 offset-lg-1">
                <h4>Fly</h4>
                <div class="rb-footer-links">
                    <a href="{{ route('book.index') }}">Book a flight</a>
                    <a href="{{ route('schedules.index') }}">Schedules</a>
                    <a href="{{ route('pireps.create') }}">File a PIREP</a>
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <h4>Pilots</h4>
                <div class="rb-footer-links">
                    <a href="{{ route('pilot.login') }}">Pilot sign in</a>
                    @if (current_pilot() === null)
                        <a href="{{ route('register') }}">Create pilot account</a>
                    @endif
                    <a href="{{ route('pilots.index') }}">Pilot roster</a>
                    @foreach ($publicModuleNav as $item)
                        <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                    @endforeach
                    <a href="{{ route('downloads.index') }}">Liveries &amp; downloads</a>
                </div>
            </div>
            <div class="col-lg-2">
                <h4>Airline</h4>
                <div class="rb-footer-links">
                    <a href="{{ route('home') }}#routes">Route board</a>
                    <a href="{{ route('home') }}#how-it-works">How it works</a>
                    @if (is_admin_user())
                        <a href="{{ route('admin.dashboard') }}">Admin panel</a>
                    @endif
                </div>
            </div>
        </div>
        <div class="rb-footer-bottom">
            <span>&copy; {{ date('Y') }} {{ $airlineName }}. {{ appearance_wording('footer.text') }}</span>
            <span>Powered by RBVAMS</span>
        </div>
    </div>
</footer>
