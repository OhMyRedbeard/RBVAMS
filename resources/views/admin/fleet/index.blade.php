@extends('admin::layouts.app')

@section('title', 'Fleet')
@section('eyebrow', 'Airline')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> Fleet</p>
            <h2>Fleet</h2>
            <p>Airframe types only. Each aircraft is Passenger or Cargo with one total capacity and its own weight unit from SimBrief. Standard class prices are filled automatically when an airframe is added: passenger fares scale with the SimBrief seat count, and C uses the standard cargo rate per weight unit.</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-primary" href="{{ route('admin.fleet.create') }}">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Add airframe type
            </a>
        </div>
    </div>

    @if ($airframes->isEmpty())
        <div class="adm-card">
            <div class="adm-empty py-5">
                <div class="adm-empty-icon"><i class="bi bi-airplane-engines" aria-hidden="true"></i></div>
                <h3>Your fleet is empty</h3>
                <p>Add your first airframe type from SimBrief. It will appear in the booking dropdown and the PIREP form immediately.</p>
                <a class="btn adm-btn-primary" href="{{ route('admin.fleet.create') }}">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Add your first airframe type
                </a>
            </div>
        </div>
    @else
        <div class="adm-card">
            <div class="adm-card-head">
                <div>
                    <h3 class="adm-card-title">Airframe types</h3>
                    <p class="adm-card-sub">{{ $airframes->count() }} {{ \Illuminate\Support\Str::plural('type', $airframes->count()) }} in the fleet. All of them are available on the booking page.</p>
                </div>
            </div>
            <div class="adm-card-body">
                <div class="table-responsive">
                    <table class="table adm-table">
                        <thead>
                            <tr>
                                <th scope="col">Aircraft</th>
                                <th scope="col">Type &amp; unit</th>
                                <th scope="col">Total capacity</th>
                                <th scope="col">Class prices</th>
                                <th scope="col">Range / cruise</th>
                                <th scope="col">Used by</th>
                                <th scope="col" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($airframes as $airframe)
                                <tr>
                                    <td>
                                        <div class="adm-entity">
                                            <span class="adm-entity-icon adm-entity-icon-accent"><i class="bi {{ $airframe->isCargo() ? 'bi-box-seam-fill' : 'bi-airplane-fill' }}" aria-hidden="true"></i></span>
                                            <div>
                                                <div class="adm-cell-title">{{ $airframe->manufacturer }} {{ $airframe->name }}</div>
                                                <div class="adm-cell-sub"><span class="adm-mono">{{ $airframe->icao_code }}</span></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="adm-badge {{ $airframe->isCargo() ? 'adm-badge-pending' : 'adm-badge-accent' }}">
                                            <i class="bi {{ $airframe->isCargo() ? 'bi-box-seam' : 'bi-people' }}" aria-hidden="true"></i>
                                            {{ $airframe->type_label }}
                                        </span>
                                        <div class="adm-cell-sub mt-1">Weight unit: <strong>{{ $airframe->weightLabel() }}</strong></div>
                                    </td>
                                    <td class="text-nowrap">
                                        {{ $airframe->capacityLabel() }}
                                        <div class="adm-cell-sub">{{ $airframe->isCargo() ? 'total cargo' : 'total seats' }}</div>
                                    </td>
                                    <td>
                                        @forelse ($airframe->classes as $class)
                                            <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                                <span class="adm-badge adm-badge-neutral adm-mono">{{ $class->code }}</span>
                                                <span class="fw-semibold">{{ $class->name }}</span>
                                                <span class="adm-cell-sub">{{ money($class->price) }} {{ $class->unitLabel() }}</span>
                                            </div>
                                        @empty
                                            <span class="adm-badge adm-badge-pending">No classes</span>
                                        @endforelse
                                    </td>
                                    <td class="text-nowrap">
                                        {{ number_format($airframe->range_nm) }} nm
                                        <div class="adm-cell-sub">{{ number_format($airframe->cruise_speed_kts) }} kts</div>
                                    </td>
                                    <td class="text-nowrap">
                                        {{ $airframe->pireps_count }} {{ \Illuminate\Support\Str::plural('PIREP', $airframe->pireps_count) }}
                                        <div class="adm-cell-sub">{{ $airframe->bookings_count }} {{ \Illuminate\Support\Str::plural('booking', $airframe->bookings_count) }}</div>
                                    </td>
                                    <td>
                                        <div class="adm-cell-actions">
                                            <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.fleet.edit', $airframe) }}">
                                                <i class="bi bi-pencil" aria-hidden="true"></i> Edit
                                            </a>
                                            <form method="POST" action="{{ route('admin.fleet.destroy', $airframe) }}" onsubmit="return confirm('Remove {{ $airframe->icao_code }} from the fleet? Past PIREPs and bookings keep the aircraft name and fare details.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn adm-btn-danger adm-btn-sm">
                                                    <i class="bi bi-trash3" aria-hidden="true"></i> Remove
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
@endsection
