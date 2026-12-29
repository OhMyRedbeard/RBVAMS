@extends('admin::layouts.app')

@section('title', 'Pilots')
@section('eyebrow', 'Airline')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> Pilots</p>
            <h2>Pilot accounts</h2>
            <p>Pilot accounts for the crew center, flight bookings and WingACARS. Pilots can create their own account on the public registration page, or you can add one here. Each pilot signs in with their email and password, books flights, files PIREPs and connects WingACARS with their personal API key.</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-primary" href="{{ route('admin.pilots.create') }}">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Add pilot
            </a>
        </div>
    </div>

    @if ($pilots->isEmpty())
        <div class="adm-card">
            <div class="adm-empty py-5">
                <div class="adm-empty-icon"><i class="bi bi-person-badge" aria-hidden="true"></i></div>
                <h3>{{ $search !== '' ? 'No pilots match that search' : 'No pilot accounts yet' }}</h3>
                <p>{{ $search !== '' ? 'Try a different name or email address, or clear the search.' : 'Add a pilot here, or tell pilots to use the Create account link on the sign-in page.' }}</p>
                @if ($search !== '')
                    <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.pilots.index') }}">Clear search</a>
                @else
                    <a class="btn adm-btn-primary adm-btn-sm" href="{{ route('admin.pilots.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add pilot</a>
                @endif
            </div>
        </div>
    @else
        <div class="adm-card">
            <div class="adm-card-head">
                <form method="GET" action="{{ route('admin.pilots.index') }}" class="d-flex flex-wrap align-items-center gap-2" role="search">
                    <label class="visually-hidden" for="pilotSearch">Search pilots</label>
                    <input type="search" name="q" id="pilotSearch" value="{{ $search }}" class="form-control form-control-sm adm-search-input" placeholder="Search name or email">
                    <button type="submit" class="btn adm-btn-soft adm-btn-sm"><i class="bi bi-search" aria-hidden="true"></i> Search</button>
                    @if ($search !== '')
                        <a class="btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.pilots.index') }}">Clear</a>
                    @endif
                </form>
                <span class="adm-card-sub mb-0">{{ number_format($pilots->total()) }} {{ \Illuminate\Support\Str::plural('pilot', $pilots->total()) }}</span>
            </div>
            <div class="adm-card-body">
                <div class="table-responsive">
                    <table class="table adm-table">
                        <thead>
                            <tr>
                                <th scope="col">Pilot</th>
                                <th scope="col">Email</th>
                                <th scope="col">Status</th>
                                <th scope="col">PIREPs</th>
                                <th scope="col">Bookings</th>
                                <th scope="col">Added</th>
                                <th scope="col" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pilots as $pilot)
                                <tr>
                                    <td>
                                        <div class="adm-entity">
                                            <span class="adm-avatar-sm">{{ $pilot->initials() ?: mb_strtoupper(mb_substr($pilot->name, 0, 1)) }}</span>
                                            <div>
                                                <div class="adm-cell-title">{{ $pilot->name }} @if ($pilot->is_admin)<span class="adm-badge adm-badge-accent">Administrator</span>@endif</div>
                                                <div class="adm-cell-sub">Pilot #{{ $pilot->id }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $pilot->email }}</td>
                                    <td>
                                        @if ($pilot->is_active)
                                            <span class="adm-badge adm-badge-approved">Active</span>
                                        @else
                                            <span class="adm-badge adm-badge-neutral">Inactive</span>
                                        @endif
                                    </td>
                                    <td class="text-nowrap">{{ $pilot->pireps_count }} {{ \Illuminate\Support\Str::plural('PIREP', $pilot->pireps_count) }}</td>
                                    <td class="text-nowrap">{{ $pilot->bookings_count }} {{ \Illuminate\Support\Str::plural('booking', $pilot->bookings_count) }}</td>
                                    <td class="text-nowrap">{{ $pilot->created_at->format('M j, Y') }}</td>
                                    <td>
                                        <div class="adm-cell-actions">
                                            <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.pilots.edit', $pilot) }}">
                                                <i class="bi bi-pencil" aria-hidden="true"></i> Edit
                                            </a>
                                            @if ($pilot->is_admin)
                                                <span class="adm-badge adm-badge-neutral">Admin access</span>
                                            @else
                                                <form method="POST" action="{{ route('admin.pilots.destroy', $pilot) }}" onsubmit="return confirm('Remove this pilot account? Their PIREPs and bookings will be kept.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn adm-btn-danger adm-btn-sm">
                                                        <i class="bi bi-trash3" aria-hidden="true"></i> Remove
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="adm-pagination-wrap">
                <span class="adm-pagination-info">Showing {{ $pilots->firstItem() }}–{{ $pilots->lastItem() }} of {{ $pilots->total() }}</span>
                @if ($pilots->hasPages())
                    {{ $pilots->links() }}
                @endif
            </div>
        </div>
    @endif
@endsection
