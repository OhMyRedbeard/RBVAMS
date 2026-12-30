@extends('admin::layouts.app')

@section('title', 'PIREPs')
@section('eyebrow', 'Airline')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> PIREPs</p>
            <h2>Pilot reports</h2>
            <p>Review flight reports filed by pilots on the portal or sent by WingACARS. Approving a PIREP adds its city pair to schedules once. Passenger count or cargo carried stays with the report. Rejecting it changes nothing.</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('pireps.create') }}" target="_blank" rel="noopener">
                <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Open pilot PIREP form
            </a>
        </div>
    </div>

    @php
        $statusTabs = [
            'all' => 'All',
            \App\Models\Pirep::STATUS_PENDING => 'Pending',
            \App\Models\Pirep::STATUS_APPROVED => 'Approved',
            \App\Models\Pirep::STATUS_REJECTED => 'Rejected',
            \App\Models\Pirep::STATUS_IN_PROGRESS => 'In progress',
            \App\Models\Pirep::STATUS_CANCELLED => 'Cancelled',
        ];
    @endphp

    <nav class="adm-tabs" aria-label="Filter PIREPs by status">
        @foreach ($statusTabs as $key => $label)
            <a class="adm-tab {{ $status === $key ? 'active' : '' }} {{ $key === 'pending' ? 'adm-tab-pending' : '' }}" href="{{ route('admin.pireps.index', $key === 'all' ? [] : ['status' => $key]) }}" @if ($status === $key) aria-current="page" @endif>
                {{ $label }} <span class="adm-tab-count">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </nav>

    @if ($pireps->isEmpty())
        <div class="adm-card">
            <div class="adm-empty py-5">
                <div class="adm-empty-icon"><i class="bi bi-journal-text" aria-hidden="true"></i></div>
                <h3>{{ $status === 'all' ? 'No PIREPs yet' : 'No '.str_replace('_', ' ', $status).' PIREPs' }}</h3>
                <p>{{ $status === 'all' ? 'When a pilot submits a flight report on the portal, or WingACARS files one, it lands here for review.' : 'Try another status filter to see the rest of the reports.' }}</p>
                @if ($status !== 'all')
                    <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.pireps.index') }}">View all PIREPs</a>
                @else
                    <a class="btn adm-btn-primary adm-btn-sm" href="{{ route('pireps.create') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Open pilot PIREP form</a>
                @endif
            </div>
        </div>
    @else
        <div class="adm-card">
            <div class="adm-card-head">
                <div>
                    <h3 class="adm-card-title">{{ $status === 'all' ? 'All reports' : ucfirst(str_replace('_', ' ', $status)).' reports' }}</h3>
                    <p class="adm-card-sub">{{ $pireps->total() }} {{ \Illuminate\Support\Str::plural('PIREP', $pireps->total()) }} shown, newest first.</p>
                </div>
            </div>
            <div class="adm-card-body">
                <div class="table-responsive">
                    <table class="table adm-table">
                        <thead>
                            <tr>
                                <th scope="col">PIREP</th>
                                <th scope="col">Route &amp; flight</th>
                                <th scope="col">Pilot</th>
                                <th scope="col">Flight date</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-end"><span class="visually-hidden">Review</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pireps as $pirep)
                                @php
                                    $badgeClass = match ($pirep->status) {
                                        \App\Models\Pirep::STATUS_APPROVED => 'adm-badge-approved',
                                        \App\Models\Pirep::STATUS_REJECTED => 'adm-badge-rejected',
                                        \App\Models\Pirep::STATUS_PENDING => 'adm-badge-pending',
                                        default => 'adm-badge-neutral',
                                    };
                                @endphp
                                <tr>
                                    <td>
                                        <div class="adm-cell-title adm-mono">{{ $pirep->reference }}</div>
                                        <div class="adm-cell-sub">{{ $pirep->created_at->diffForHumans() }}</div>
                                    </td>
                                    <td>
                                        <span class="adm-route">{{ $pirep->departureAirport->icao }} <i class="bi bi-arrow-right" aria-hidden="true"></i> {{ $pirep->arrivalAirport->icao }}</span>
                                        <div class="adm-cell-sub">
                                            {{ $pirep->flight_number }} &middot; {{ $pirep->payload_label }} &middot; {{ $pirep->formatted_duration }}
                                            @if ($pirep->isCargo())
                                                <span class="adm-badge adm-badge-neutral ms-1">Cargo</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="adm-cell-title">{{ $pirep->pilot_name }}</div>
                                        <div class="adm-cell-sub">{{ $pirep->pilot_email }}</div>
                                        @if ($pirep->pilot)
                                            <div class="adm-cell-sub">Pilot account &middot; {{ $pirep->source_label }}</div>
                                        @else
                                            <div class="adm-cell-sub">{{ $pirep->source_label }} &middot; legacy report</div>
                                        @endif
                                    </td>
                                    <td class="text-nowrap">{{ $pirep->flight_date->format('M j, Y') }}</td>
                                    <td><span class="adm-badge {{ $badgeClass }}">{{ ucfirst(str_replace('_', ' ', $pirep->status)) }}</span></td>
                                    <td class="text-end">
                                        <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.pireps.show', $pirep) }}">
                                            {{ $pirep->isPending() ? 'Review' : 'View' }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="adm-pagination-wrap">
                <span class="adm-pagination-info">Showing {{ $pireps->firstItem() }}–{{ $pireps->lastItem() }} of {{ $pireps->total() }}</span>
                @if ($pireps->hasPages())
                    {{ $pireps->links() }}
                @endif
            </div>
        </div>
    @endif
@endsection
