@extends('admin::layouts.app')

@section('title', 'Airports')
@section('eyebrow', 'Content')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> Airports</p>
            <h2>Airports</h2>
            <p>The airport list feeds booking, PIREP filing and schedules. A starter set of major airports is included; add any airport your airline flies to.</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-primary" href="{{ route('admin.airports.create') }}">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Add airport
            </a>
        </div>
    </div>

    <div class="adm-card">
        <div class="adm-card-head">
            <form method="GET" action="{{ route('admin.airports.index') }}" class="d-flex flex-wrap align-items-center gap-2" role="search">
                <label class="visually-hidden" for="airportSearch">Search airports</label>
                <input type="search" name="q" id="airportSearch" value="{{ $search }}" class="form-control form-control-sm adm-search-input" placeholder="Search ICAO, IATA, city or country">
                <button type="submit" class="btn adm-btn-soft adm-btn-sm"><i class="bi bi-search" aria-hidden="true"></i> Search</button>
                @if ($search !== '')
                    <a class="btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.airports.index') }}">Clear</a>
                @endif
            </form>
            <span class="adm-card-sub mb-0">{{ number_format($airports->total()) }} {{ \Illuminate\Support\Str::plural('airport', $airports->total()) }}</span>
        </div>

        <div class="adm-card-body">
            @if ($airports->isEmpty())
                <div class="adm-empty">
                    <div class="adm-empty-icon"><i class="bi bi-geo-alt" aria-hidden="true"></i></div>
                    <h3>No airports found</h3>
                    <p>{{ $search !== '' ? 'No airport matches “'.$search.'”. Try a different search or add it to the list.' : 'Add your first airport to start building routes.' }}</p>
                    <a class="btn adm-btn-primary adm-btn-sm" href="{{ route('admin.airports.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add airport</a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table adm-table">
                        <thead>
                            <tr>
                                <th scope="col">ICAO</th>
                                <th scope="col">IATA</th>
                                <th scope="col">Airport</th>
                                <th scope="col">Country</th>
                                <th scope="col">Coordinates</th>
                                <th scope="col" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($airports as $airport)
                                <tr>
                                    <td><span class="adm-badge adm-badge-neutral adm-mono">{{ $airport->icao }}</span></td>
                                    <td class="adm-mono text-muted">{{ $airport->iata ?: '—' }}</td>
                                    <td>
                                        <div class="adm-cell-title">{{ $airport->name }}</div>
                                        <div class="adm-cell-sub">{{ $airport->city ?: 'City not set' }}</div>
                                    </td>
                                    <td>{{ $airport->country ?: '—' }}</td>
                                    <td class="text-nowrap">
                                        @if ($airport->latitude !== null && $airport->longitude !== null)
                                            <span class="adm-mono small">{{ number_format((float) $airport->latitude, 4) }}, {{ number_format((float) $airport->longitude, 4) }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="adm-cell-actions">
                                            <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.airports.edit', $airport) }}"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
                                            <form method="POST" action="{{ route('admin.airports.destroy', $airport) }}" onsubmit="return confirm('Delete {{ $airport->icao }} from the airport list?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn adm-btn-danger adm-btn-sm"><i class="bi bi-trash3" aria-hidden="true"></i> Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        @if ($airports->total() > 0)
            <div class="adm-pagination-wrap">
                <span class="adm-pagination-info">
                    Showing {{ $airports->firstItem() }}–{{ $airports->lastItem() }} of {{ $airports->total() }} airports
                </span>
                @if ($airports->hasPages())
                    {{ $airports->links() }}
                @endif
            </div>
        @endif
    </div>
@endsection
