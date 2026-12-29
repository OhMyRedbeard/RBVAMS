@php
    $publicModuleNav = module_public_nav();
    $currentPilot = current_pilot();
@endphp
<header class="rb-nav-wrap">
    <nav class="navbar navbar-expand-xxl rb-nav" aria-label="Main navigation">
        <div class="container">
            <a class="navbar-brand rb-brand" href="{{ route('home') }}">
                <span class="rb-brand-mark">@include('partials.logo-mark')</span>
                <span class="rb-brand-text">
                    <span class="rb-brand-name">{{ setting('airline.name', 'Redbeard Virtual Airlines') }}</span>
                    <span class="rb-brand-sub">Virtual airline</span>
                </span>
            </a>

            <button class="navbar-toggler rb-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#rbMainNav" aria-controls="rbMainNav" aria-expanded="false" aria-label="Open navigation menu">
                <i class="bi bi-list" aria-hidden="true"></i>
            </button>

            <div class="collapse navbar-collapse" id="rbMainNav">
                <ul class="navbar-nav ms-auto align-items-xl-center gap-xl-1">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('book.*', 'bookings.*') ? 'active' : '' }}" href="{{ route('book.index') }}" @if (request()->routeIs('book.*', 'bookings.*')) aria-current="page" @endif>Book a flight</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('schedules.*') ? 'active' : '' }}" href="{{ route('schedules.index') }}" @if (request()->routeIs('schedules.*')) aria-current="page" @endif>Schedules</a>
                    </li>

                    @foreach ($publicModuleNav as $item)
                        @php
                            $isActive = request()->routeIs($item['active']);
                        @endphp
                        <li class="nav-item">
                            <a class="nav-link {{ $isActive ? 'active' : '' }}" href="{{ $item['url'] }}" @if ($isActive) aria-current="page" @endif>{{ $item['label'] }}</a>
                        </li>
                    @endforeach

                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('pilots.*') ? 'active' : '' }}" href="{{ route('pilots.index') }}" @if (request()->routeIs('pilots.*')) aria-current="page" @endif>Pilots</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('pireps.*') ? 'active' : '' }}" href="{{ route('pireps.create') }}" @if (request()->routeIs('pireps.*')) aria-current="page" @endif>File a PIREP</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('downloads.*') ? 'active' : '' }}" href="{{ route('downloads.index') }}" @if (request()->routeIs('downloads.*')) aria-current="page" @endif>Downloads</a>
                    </li>

                    @if ($currentPilot)
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('pilot.*') ? 'active' : '' }}" href="{{ route('pilot.dashboard') }}" @if (request()->routeIs('pilot.*')) aria-current="page" @endif>
                                <i class="bi bi-person-badge me-1" aria-hidden="true"></i> Pilot center
                            </a>
                        </li>
                        <li class="nav-item">
                            <form method="POST" action="{{ route('pilot.logout') }}" class="d-inline">
                                @csrf
                                <button type="submit" class="nav-link rb-nav-signout">
                                    <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i> Sign out
                                </button>
                            </form>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link rb-nav-pilot-signin" href="{{ route('pilot.login') }}">
                                <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i> Pilot sign in
                            </a>
                        </li>
                    @endif

                    @if (is_admin_user())
                        <li class="nav-item ms-xxl-2">
                            <a class="rb-nav-admin" href="{{ route('admin.dashboard') }}">
                                <i class="bi bi-shield-lock" aria-hidden="true"></i> Admin
                            </a>
                        </li>
                    @endif
                </ul>
            </div>
        </div>
    </nav>
</header>
