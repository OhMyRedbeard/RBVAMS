<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · RBVAMS Admin</title>
    <meta name="robots" content="noindex, nofollow">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="adm-body">
    <a class="visually-hidden-focusable position-absolute top-0 start-0 m-2 p-2 bg-white rounded" href="#adm-content">Skip to content</a>

    @php
        $adminUser = auth()->user();
        $initials = collect(preg_split('/\s+/', trim($adminUser->name)))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
        $pendingBadge = $adminPendingCount ?? 0;
        $moduleAdminNav = module_admin_nav();
    @endphp

    <div class="adm-shell">
        <aside class="offcanvas-lg offcanvas-start adm-sidebar" tabindex="-1" id="adminSidebar" aria-labelledby="adminSidebarLabel">
            <div class="offcanvas-header">
                <a class="adm-brand" href="{{ route('admin.dashboard') }}" id="adminSidebarLabel">
                    <span class="adm-brand-mark">@include('admin::partials.logo')</span>
                    <span>
                        <strong>RBVAMS</strong>
                        <small>Airline admin</small>
                    </span>
                </a>
                <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Close menu"></button>
            </div>

            <div class="offcanvas-body">
                <nav class="adm-nav" aria-label="Admin navigation">
                    <p class="adm-nav-label">Overview</p>
                    <a class="adm-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                        <i class="bi bi-grid-1x2-fill" aria-hidden="true"></i><span>Dashboard</span>
                    </a>

                    <p class="adm-nav-label">Airline</p>
                    <a class="adm-nav-link {{ request()->routeIs('admin.fleet.*') ? 'active' : '' }}" href="{{ route('admin.fleet.index') }}">
                        <i class="bi bi-airplane-engines-fill" aria-hidden="true"></i><span>Fleet</span>
                    </a>
                    <a class="adm-nav-link {{ request()->routeIs('admin.schedules.*') ? 'active' : '' }}" href="{{ route('admin.schedules.index') }}">
                        <i class="bi bi-signpost-2-fill" aria-hidden="true"></i><span>Schedules</span>
                    </a>
                    <a class="adm-nav-link {{ request()->routeIs('admin.pireps.*') ? 'active' : '' }}" href="{{ route('admin.pireps.index') }}">
                        <i class="bi bi-journal-text" aria-hidden="true"></i><span>PIREPs</span>
                        @if ($pendingBadge > 0)
                            <span class="adm-nav-badge" aria-label="{{ $pendingBadge }} pending">{{ $pendingBadge }}</span>
                        @endif
                    </a>
                    <a class="adm-nav-link {{ request()->routeIs('admin.bookings.*') ? 'active' : '' }}" href="{{ route('admin.bookings.index') }}">
                        <i class="bi bi-ticket-perforated-fill" aria-hidden="true"></i><span>Bookings</span>
                    </a>
                    <a class="adm-nav-link {{ request()->routeIs('admin.pilots.*') ? 'active' : '' }}" href="{{ route('admin.pilots.index') }}">
                        <i class="bi bi-person-badge-fill" aria-hidden="true"></i><span>Pilots</span>
                    </a>
                    <a class="adm-nav-link {{ request()->routeIs('admin.finances.*') ? 'active' : '' }}" href="{{ route('admin.finances.index') }}">
                        <i class="bi bi-safe2-fill" aria-hidden="true"></i><span>Finances</span>
                    </a>

                    <p class="adm-nav-label">Content</p>
                    <a class="adm-nav-link {{ request()->routeIs('admin.downloads.*') ? 'active' : '' }}" href="{{ route('admin.downloads.index') }}">
                        <i class="bi bi-cloud-arrow-down-fill" aria-hidden="true"></i><span>Downloads</span>
                    </a>
                    <a class="adm-nav-link {{ request()->routeIs('admin.airports.*') ? 'active' : '' }}" href="{{ route('admin.airports.index') }}">
                        <i class="bi bi-geo-alt-fill" aria-hidden="true"></i><span>Airports</span>
                    </a>

                    <p class="adm-nav-label">Pilot experience</p>
                    <a class="adm-nav-link {{ request()->routeIs('admin.modules.*') ? 'active' : '' }}" href="{{ route('admin.modules.index') }}">
                        <i class="bi bi-puzzle-fill" aria-hidden="true"></i><span>Modules</span>
                    </a>
                    @foreach ($moduleAdminNav as $item)
                        <a class="adm-nav-link {{ request()->routeIs($item['active']) ? 'active' : '' }}" href="{{ $item['url'] }}">
                            <i class="bi {{ $item['icon'] ?? 'bi-puzzle-fill' }}" aria-hidden="true"></i><span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach

                    <p class="adm-nav-label">System</p>
                    <a class="adm-nav-link {{ request()->routeIs('admin.appearance.*') ? 'active' : '' }}" href="{{ route('admin.appearance.edit') }}">
                        <i class="bi bi-palette-fill" aria-hidden="true"></i><span>Appearance</span>
                    </a>
                    <a class="adm-nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.edit') }}">
                        <i class="bi bi-sliders" aria-hidden="true"></i><span>Settings</span>
                    </a>
                    <a class="adm-nav-link {{ request()->routeIs('admin.admins.*') ? 'active' : '' }}" href="{{ route('admin.admins.index') }}">
                        <i class="bi bi-people-fill" aria-hidden="true"></i><span>Administrators</span>
                    </a>
                </nav>

                <div class="adm-sidebar-foot">
                    <a class="adm-view-site" href="{{ route('home') }}" target="_blank" rel="noopener">
                        <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Open crew center
                    </a>
                    <div class="adm-sidebar-version">RBVAMS v1.2.0 &middot; Laravel {{ app()->version() }}</div>
                </div>
            </div>
        </aside>

        <div class="adm-main">
            <header class="adm-topbar">
                <div class="adm-topbar-title">
                    <button class="adm-menu-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-label="Open admin menu">
                        <i class="bi bi-list" aria-hidden="true"></i>
                    </button>
                    <div>
                        <h1>@yield('title', 'Dashboard')</h1>
                        <p>@yield('eyebrow', 'RBVAMS Administration')</p>
                    </div>
                </div>

                <div class="adm-topbar-actions">
                    <form method="POST" action="{{ route('admin.view-as-user.start') }}">
                        @csrf
                        <button type="submit" class="btn adm-btn-outline adm-btn-sm adm-view-as-user" title="Preview the crew center as a regular user" aria-label="View As User">
                            <i class="bi bi-eye" aria-hidden="true"></i><span class="d-none d-sm-inline">View As User</span>
                        </button>
                    </form>

                    <div class="adm-user dropdown">
                    <button class="adm-user-toggle dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="adm-avatar">{{ $initials }}</span>
                        <span class="d-none d-sm-block">
                            <span class="adm-user-name">{{ $adminUser->name }}</span>
                            <span class="adm-user-role">Administrator</span>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end adm-dropdown">
                        <li>
                            <span class="dropdown-item-text small text-muted">Signed in as <strong class="d-block text-dark">{{ $adminUser->email }}</strong></span>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="{{ route('admin.admins.edit', $adminUser) }}"><i class="bi bi-person-gear" aria-hidden="true"></i> My account</a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="{{ route('home') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Open crew center</a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('admin.logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Sign out</button>
                            </form>
                        </li>
                    </ul>
                    </div>
                </div>
            </header>

            <main class="adm-content" id="adm-content">
                @include('admin::partials.flash')
                @include('admin::partials.errors')
                @yield('content')
            </main>

            <footer class="adm-footer">
                <span>RBVAMS &middot; Redbeard Virtual Airlines Management System</span>
                <span>Laravel {{ app()->version() }} &middot; PHP {{ PHP_VERSION }}</span>
            </footer>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
