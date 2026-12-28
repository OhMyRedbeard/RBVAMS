@extends('admin::layouts.app')

@section('title', 'PIREP '.$pirep->reference)
@section('eyebrow', 'PIREP review')

@section('content')
    @php
        $schedule = $preview['schedule'] ?? null;
        $isCargo = $preview['is_cargo'] ?? $pirep->isCargo();
        $fareName = $pirep->fare_name ?: ($preview['fare_name'] ?? ($isCargo ? 'Cargo' : 'Economy'));
        $farePrice = $pirep->fare_price !== null ? $pirep->fare_price : ($preview['unit_price'] ?? '0.00');
        $fareUnitLabel = \App\Models\Schedule::fareUnitLabel($isCargo ? \App\Models\Schedule::TYPE_CARGO : \App\Models\Schedule::TYPE_PASSENGER);
        $badgeClass = match ($pirep->status) {
            \App\Models\Pirep::STATUS_APPROVED => 'adm-badge-approved',
            \App\Models\Pirep::STATUS_REJECTED => 'adm-badge-rejected',
            \App\Models\Pirep::STATUS_PENDING => 'adm-badge-pending',
            default => 'adm-badge-neutral',
        };
        $badgeIcon = match ($pirep->status) {
            \App\Models\Pirep::STATUS_APPROVED => 'bi-check-circle-fill',
            \App\Models\Pirep::STATUS_REJECTED => 'bi-x-circle-fill',
            \App\Models\Pirep::STATUS_PENDING => 'bi-hourglass-split',
            \App\Models\Pirep::STATUS_IN_PROGRESS => 'bi-broadcast',
            default => 'bi-slash-circle',
        };
        $scheduleDefaultFare = $schedule?->defaultFareForType($schedule->flight_type);
    @endphp

    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.pireps.index') }}">PIREPs</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> {{ $pirep->reference }}</p>
            <h2>PIREP {{ $pirep->reference }}</h2>
            <p>
                Filed {{ $pirep->created_at->format('M j, Y \a\t H:i') }} by
                @if ($pirep->pilot)
                    <a href="{{ route('admin.pilots.edit', $pirep->pilot) }}">{{ $pirep->pilot_name }}</a>
                @else
                    {{ $pirep->pilot_name }}
                @endif
                &middot; {{ $pirep->source_label }}
            </p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('admin.pireps.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to PIREPs</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="adm-card">
                <div class="adm-card-head">
                    <div>
                        <h3 class="adm-card-title">Flight report</h3>
                        <p class="adm-card-sub">Details submitted by the pilot{{ $pirep->source === 'acars' ? ' through '.$pirep->source_label : '' }}.</p>
                    </div>
                    <span class="adm-badge {{ $badgeClass }}"><i class="bi {{ $badgeIcon }}" aria-hidden="true"></i> {{ ucfirst(str_replace('_', ' ', $pirep->status)) }}</span>
                </div>
                <div class="adm-card-body">
                    <div class="adm-hero-route">
                        <span class="adm-hero-route-code">{{ $pirep->departureAirport->icao }}</span>
                        <i class="bi bi-airplane-fill" aria-hidden="true"></i>
                        <span class="adm-hero-route-code">{{ $pirep->arrivalAirport->icao }}</span>
                        <span class="adm-badge adm-badge-neutral adm-mono">{{ $pirep->flight_number }}</span>
                        <span class="adm-badge {{ $isCargo ? 'adm-badge-pending' : 'adm-badge-accent' }}">
                            <i class="bi {{ $isCargo ? 'bi-box-seam' : 'bi-people' }}" aria-hidden="true"></i>
                            {{ $isCargo ? 'Cargo' : 'Passenger' }}
                        </span>
                        <div class="adm-hero-route-place">
                            {{ $pirep->departureAirport->name }}<br>
                            {{ $pirep->arrivalAirport->name }}
                        </div>
                    </div>

                    <div class="adm-detail-grid">
                        <div class="adm-detail-item">
                            <span>Pilot</span>
                            <strong>{{ $pirep->pilot_name }}</strong>
                            @if ($pirep->pilot)
                                <div class="adm-cell-sub"><a href="{{ route('admin.pilots.edit', $pirep->pilot) }}">View pilot account</a></div>
                            @else
                                <div class="adm-cell-sub">Legacy report (no pilot account)</div>
                            @endif
                        </div>
                        <div class="adm-detail-item">
                            <span>Email</span>
                            <a href="mailto:{{ $pirep->pilot_email }}">{{ $pirep->pilot_email }}</a>
                        </div>
                        <div class="adm-detail-item">
                            <span>Source</span>
                            <strong>{{ $pirep->source_label }}</strong>
                            @if ($pirep->acars_status)
                                <div class="adm-cell-sub">Last ACARS phase: <span class="adm-mono">{{ $pirep->acars_status }}</span></div>
                            @endif
                        </div>
                        <div class="adm-detail-item">
                            <span>Flight number</span>
                            <strong>{{ $pirep->flight_number }}</strong>
                        </div>
                        <div class="adm-detail-item">
                            <span>Airframe type</span>
                            <strong>{{ $pirep->airframe_name }}</strong>
                        </div>
                        <div class="adm-detail-item">
                            <span>Flight date</span>
                            <strong>{{ $pirep->flight_date->format('M j, Y') }}</strong>
                        </div>
                        <div class="adm-detail-item">
                            <span>Flight time</span>
                            <strong>{{ $pirep->formatted_duration }} ({{ number_format($pirep->flight_time_minutes) }} min)</strong>
                        </div>
                        <div class="adm-detail-item">
                            <span>Distance</span>
                            <strong>{{ number_format($pirep->distance_nm) }} nm</strong>
                        </div>
                        <div class="adm-detail-item">
                            <span>{{ $isCargo ? 'Cargo carried' : 'Passengers carried' }}</span>
                            <strong>
                                @if ($isCargo)
                                    {{ number_format((int) $pirep->cargo_lbs) }} lb
                                @else
                                    {{ number_format((int) $pirep->passengers) }} pax
                                @endif
                            </strong>
                        </div>
                        <div class="adm-detail-item">
                            <span>Fare class</span>
                            <strong>{{ $fareName }}</strong>
                            <div class="adm-cell-sub">{{ money($farePrice) }} {{ $fareUnitLabel }}</div>
                        </div>
                        <div class="adm-detail-item">
                            <span>Cruise altitude</span>
                            <strong>{{ $pirep->cruise_altitude_ft ? number_format($pirep->cruise_altitude_ft).' ft' : 'Not reported' }}</strong>
                        </div>
                        <div class="adm-detail-item">
                            <span>Landing rate</span>
                            <strong>{{ $pirep->landing_rate !== null ? number_format($pirep->landing_rate).' fpm' : 'Not reported' }}</strong>
                        </div>
                        <div class="adm-detail-item">
                            <span>Block fuel</span>
                            <strong>{{ $pirep->block_fuel !== null ? number_format($pirep->block_fuel).' lb' : 'Not reported' }}</strong>
                        </div>
                        <div class="adm-detail-item">
                            <span>Fuel used</span>
                            <strong>{{ $pirep->fuel_used !== null ? number_format($pirep->fuel_used).' lb' : 'Not reported' }}</strong>
                        </div>
                        <div class="adm-detail-item">
                            <span>Block off / on</span>
                            <strong>{{ $pirep->block_off_time ?: '—' }} / {{ $pirep->block_on_time ?: '—' }}</strong>
                        </div>
                        <div class="adm-detail-item">
                            <span>ACARS positions</span>
                            <strong>{{ number_format((int) ($pirep->positions_count ?? 0)) }} {{ \Illuminate\Support\Str::plural('point', (int) ($pirep->positions_count ?? 0)) }} recorded</strong>
                        </div>

                        @if ($pirep->route)
                            <div class="adm-detail-item adm-detail-item-wide">
                                <span>Route</span>
                                <p class="mb-0 adm-mono small">{{ $pirep->route }}</p>
                            </div>
                        @endif

                        @if ($pirep->remarks)
                            <div class="adm-detail-item adm-detail-item-wide">
                                <span>{{ $pirep->source === 'acars' ? 'ACARS notes' : 'Pilot remarks' }}</span>
                                <p class="adm-note-quote mb-0">{{ $pirep->remarks }}</p>
                            </div>
                        @endif

                        @if ($pirep->admin_note)
                            <div class="adm-detail-item adm-detail-item-wide">
                                <span>Review note</span>
                                <p class="adm-note-quote mb-0">{{ $pirep->admin_note }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            @if ($pirep->isPending())
                <div class="adm-card mb-3">
                    <div class="adm-card-head">
                        <div>
                            <h3 class="adm-card-title">Review decision</h3>
                            <p class="adm-card-sub">This can only be done once.</p>
                        </div>
                    </div>
                    <div class="adm-card-body">
                        <div class="adm-decision-box mb-3">
                            <strong>If you approve:</strong>
                            @if ($schedule)
                                the existing {{ $schedule->departureAirport->icao }} &rarr; {{ $schedule->arrivalAirport->icao }} schedule is reused. No duplicate is added.
                            @else
                                a new {{ $pirep->departureAirport->icao }} &rarr; {{ $pirep->arrivalAirport->icao }} {{ $isCargo ? 'cargo' : 'passenger' }} schedule is added once.
                            @endif
                            <br>
                            {{ $isCargo ? 'Cargo' : 'Passenger' }} fare class <strong>{{ $preview['fare_name'] }}</strong>:
                            {{ money($preview['unit_price']) }} {{ $preview['unit_label'] }} &times;
                            @if ($isCargo)
                                {{ number_format((int) $preview['payload']) }} lb &divide; 100
                            @else
                                {{ number_format((int) $preview['payload']) }} passengers
                            @endif
                            = <strong>{{ money($preview['revenue']) }}</strong> recorded as {{ $preview['category'] }}.
                        </div>

                        <form method="POST" action="{{ route('admin.pireps.approve', $pirep) }}" class="adm-form mb-3">
                            @csrf
                            <button type="submit" class="btn adm-btn-primary w-100 py-2">
                                <i class="bi bi-check-circle-fill" aria-hidden="true"></i> Approve PIREP
                            </button>
                        </form>

                        <hr class="adm-divider">

                        <form method="POST" action="{{ route('admin.pireps.reject', $pirep) }}" class="adm-form">
                            @csrf
                            <label class="form-label" for="admin_note">Review note <span class="fw-normal text-muted">(optional, shown with the rejection)</span></label>
                            <textarea name="admin_note" id="admin_note" rows="2" maxlength="1000" class="form-control mb-3 @error('admin_note') is-invalid @enderror" placeholder="Why is this report rejected?">{{ old('admin_note') }}</textarea>
                            <button type="submit" class="btn adm-btn-danger w-100">
                                <i class="bi bi-x-circle" aria-hidden="true"></i> Reject PIREP
                            </button>
                        </form>
                    </div>
                </div>
            @elseif ($pirep->isInProgress())
                <div class="adm-card mb-3">
                    <div class="adm-card-head">
                        <div>
                            <h3 class="adm-card-title">Flight in progress</h3>
                            <p class="adm-card-sub">Not ready for review yet.</p>
                        </div>
                        <span class="adm-badge adm-badge-neutral"><i class="bi bi-broadcast" aria-hidden="true"></i> In progress</span>
                    </div>
                    <div class="adm-card-body">
                        <div class="adm-decision-box">
                            A pilot started this flight with WingACARS and has not filed the report yet. It will move to <strong>Pending</strong> automatically when the pilot submits or cancels it. You cannot approve or reject it while it is in progress.
                        </div>
                    </div>
                </div>
            @else
                <div class="adm-card mb-3">
                    <div class="adm-card-head">
                        <div>
                            <h3 class="adm-card-title">Decision</h3>
                            <p class="adm-card-sub">This PIREP has been reviewed and is final.</p>
                        </div>
                        <span class="adm-badge {{ $badgeClass }}">{{ ucfirst(str_replace('_', ' ', $pirep->status)) }}</span>
                    </div>
                    <div class="adm-card-body">
                        <div class="adm-glance">
                            <span>Reviewed by</span>
                            <strong>{{ $pirep->reviewer?->name ?? 'Former administrator' }}</strong>
                        </div>
                        <div class="adm-glance">
                            <span>Reviewed on</span>
                            <strong>{{ $pirep->reviewed_at?->format('M j, Y \a\t H:i') ?? '—' }}</strong>
                        </div>
                        @if ($pirep->financeEntry)
                            <div class="adm-glance">
                                <span>{{ $pirep->financeEntry->category ?: 'Revenue' }} recorded</span>
                                <strong class="adm-amount adm-amount-income">{{ money($pirep->financeEntry->amount) }}</strong>
                            </div>
                        @endif
                        @if ($pirep->admin_note)
                            <div class="mt-3">
                                <p class="adm-note-quote mb-0">{{ $pirep->admin_note }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <div class="adm-card">
                <div class="adm-card-head">
                    <div>
                        <h3 class="adm-card-title">Route status</h3>
                        <p class="adm-card-sub">How this city pair appears on the schedule board.</p>
                    </div>
                </div>
                <div class="adm-card-body">
                    @if ($schedule)
                        <div class="adm-glance">
                            <span>Schedule flight number</span>
                            <strong>{{ $schedule->flight_number }}</strong>
                        </div>
                        <div class="adm-glance">
                            <span>Route distance on schedule</span>
                            <strong>{{ number_format($schedule->distance_nm) }} nm</strong>
                        </div>
                        <div class="adm-glance">
                            <span>Schedule sells</span>
                            <strong>{{ $schedule->flight_type_label }}</strong>
                        </div>
                        @if ($scheduleDefaultFare)
                            <div class="adm-glance">
                                <span>Default {{ $schedule->isCargo() ? 'cargo' : 'passenger' }} fare</span>
                                <strong>{{ $scheduleDefaultFare->name }} &middot; {{ money($scheduleDefaultFare->price) }} {{ $scheduleDefaultFare->unitLabel() }}</strong>
                            </div>
                        @endif
                        <div class="mt-3">
                            <a class="btn adm-btn-soft adm-btn-sm w-100" href="{{ route('admin.schedules.fares.edit', $schedule) }}"><i class="bi bi-tags" aria-hidden="true"></i> Open fares &amp; classes</a>
                        </div>
                    @else
                        <div class="adm-decision-box">
                            This city pair is not on the schedule board yet. It will be added once, if you approve this PIREP{{ $isCargo ? ' as a cargo schedule' : '' }}.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
