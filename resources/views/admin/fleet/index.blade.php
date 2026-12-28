@extends('admin::layouts.app')

@section('title', 'Fleet')
@section('eyebrow', 'Airline')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> Fleet</p>
            <h2>Fleet</h2>
            <p>Airframe types only. Add a type and it is in the fleet. There are no subfleets and no individual airframe records to maintain. Set a cargo capacity for aircraft that can fly cargo schedules.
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
                <p>Add your first airframe type. It will appear in the booking dropdown and the PIREP form immediately.</p>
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
                                <th scope="col">Type code</th>
                                <th scope="col">Seats</th>
                                <th scope="col">Cargo</th>
                                <th scope="col">Range</th>
                                <th scope="col">Cruise</th>
                                <th scope="col">Used by</th>
                                <th scope="col" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($airframes as $airframe)
                                <tr>
                                    <td>
                                        <div class="adm-entity">
                                            <span class="adm-entity-icon adm-entity-icon-accent"><i class="bi bi-airplane-fill" aria-hidden="true"></i></span>
                                            <div>
                                                <div class="adm-cell-title">{{ $airframe->manufacturer }} {{ $airframe->name }}</div>
                                                <div class="adm-cell-sub">Single fleet type &middot; one entry per airframe type</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="adm-badge adm-badge-neutral adm-mono">{{ $airframe->icao_code }}</span></td>
                                    <td>{{ $airframe->passenger_capacity }}</td>
                                    <td class="text-nowrap">{{ $airframe->cargo_capacity_lbs ? number_format($airframe->cargo_capacity_lbs).' lb' : '—' }}</td>
                                    <td class="text-nowrap">{{ number_format($airframe->range_nm) }} nm</td>
                                    <td class="text-nowrap">{{ number_format($airframe->cruise_speed_kts) }} kts</td>
                                    <td class="text-nowrap">
                                        {{ $airframe->pireps_count }} {{ \Illuminate\Support\Str::plural('PIREP', $airframe->pireps_count) }}
                                        <div class="adm-cell-sub">{{ $airframe->bookings_count }} {{ \Illuminate\Support\Str::plural('booking', $airframe->bookings_count) }}</div>
                                    </td>
                                    <td>
                                        <div class="adm-cell-actions">
                                            <a class="btn adm-btn-soft adm-btn-sm" href="{{ route('admin.fleet.edit', $airframe) }}">
                                                <i class="bi bi-pencil" aria-hidden="true"></i> Edit
                                            </a>
                                            <form method="POST" action="{{ route('admin.fleet.destroy', $airframe) }}" onsubmit="return confirm('Remove {{ $airframe->icao_code }} from the fleet? Past PIREPs and bookings keep the aircraft name.');">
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
