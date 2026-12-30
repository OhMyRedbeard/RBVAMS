@extends('admin::layouts.app')

@section('title', 'Bookings')
@section('eyebrow', 'Airline')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> Bookings</p>
            <h2>Bookings</h2>
            <p>Flights booked by pilots on the crew center. An unflown booking is a bid: WingACARS shows it to the pilot when they connect with their API key. Once the PIREP is filed, the booking is marked as flown. Bookings do not change schedules — an approved PIREP does that.</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('book.index') }}" target="_blank" rel="noopener">
                <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Open pilot booking page
            </a>
        </div>
    </div>

    @if ($bookings->isEmpty())
        <div class="adm-card">
            <div class="adm-empty py-5">
                <div class="adm-empty-icon"><i class="bi bi-ticket-perforated" aria-hidden="true"></i></div>
                <h3>No bookings yet</h3>
                <p>When a pilot books a scheduled flight on the crew center, it appears here with its booking reference and fare class, ready for WingACARS.</p>
                <a class="btn adm-btn-primary adm-btn-sm" href="{{ route('admin.schedules.index') }}"><i class="bi bi-signpost-2" aria-hidden="true"></i> View schedules</a>
            </div>
        </div>
    @else
        <div class="adm-card">
            <div class="adm-card-head">
                <div>
                    <h3 class="adm-card-title">All bookings</h3>
                    <p class="adm-card-sub">{{ $bookings->total() }} {{ \Illuminate\Support\Str::plural('booking', $bookings->total()) }}, newest first.</p>
                </div>
            </div>
            <div class="adm-card-body">
                <div class="table-responsive">
                    <table class="table adm-table">
                        <thead>
                            <tr>
                                <th scope="col">Reference</th>
                                <th scope="col">Flight</th>
                                <th scope="col">Pilot</th>
                                <th scope="col">Route</th>
                                <th scope="col">Airframe</th>
                                <th scope="col">Fare</th>
                                <th scope="col">Status</th>
                                <th scope="col">Booked</th>
                                <th scope="col" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bookings as $booking)
                                <tr>
                                    <td><span class="adm-mono adm-cell-title">{{ $booking->reference }}</span></td>
                                    <td><span class="adm-badge adm-badge-accent adm-mono">{{ $booking->flight_number }}</span></td>
                                    <td>
                                        @if ($booking->pilot)
                                            <a class="adm-cell-title" href="{{ route('admin.pilots.edit', $booking->pilot) }}">{{ $booking->pilot->name }}</a>
                                            <div class="adm-cell-sub">{{ $booking->pilot->email }}</div>
                                        @else
                                            <span class="text-muted">Legacy booking</span>
                                            <div class="adm-cell-sub">No pilot account</div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="adm-route">{{ $booking->schedule->departureAirport->icao }} <i class="bi bi-arrow-right" aria-hidden="true"></i> {{ $booking->schedule->arrivalAirport->icao }}</span>
                                        <div class="adm-cell-sub">{{ $booking->schedule->departureAirport->city }} &rarr; {{ $booking->schedule->arrivalAirport->city }}</div>
                                    </td>
                                    <td>
                                        <div class="adm-cell-title">{{ $booking->airframeType?->icao_code ?? '—' }}</div>
                                        <div class="adm-cell-sub">{{ $booking->airframeType?->full_name ?? $booking->airframe_name }}</div>
                                    </td>
                                    <td>
                                        @if ($booking->fare_name)
                                            <div class="adm-cell-title">
                                                {{ $booking->classLabel() }}
                                                <span class="adm-badge {{ $booking->isCargo() ? 'adm-badge-pending' : 'adm-badge-accent' }} ms-1">{{ $booking->isCargo() ? 'Cargo' : 'Passenger' }}</span>
                                            </div>
                                            <div class="adm-cell-sub">{{ money($booking->fare_price) }} {{ $booking->fareUnitLabel() }}@if ($booking->class_capacity) &middot; {{ $booking->isCargo() ? 'Cargo capacity '.weight($booking->class_capacity, $booking->capacityWeightUnit()) : number_format($booking->class_capacity).' total seats' }}@endif</div>
                                        @else
                                            <span class="text-muted">{{ $booking->schedule->flight_type_label }} schedule</span>
                                            <div class="adm-cell-sub">Fare snapshot not recorded</div>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($booking->pirep)
                                            <a class="adm-badge adm-badge-approved" href="{{ route('admin.pireps.show', $booking->pirep) }}"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Flown</a>
                                            <div class="adm-cell-sub adm-mono">{{ $booking->pirep->reference }} &middot; {{ ucfirst(str_replace('_', ' ', $booking->pirep->status)) }}</div>
                                        @elseif ($booking->pirep_id)
                                            <span class="adm-badge adm-badge-approved">Flown</span>
                                        @else
                                            <span class="adm-badge adm-badge-neutral"><i class="bi bi-broadcast" aria-hidden="true"></i> Bid ready</span>
                                            <div class="adm-cell-sub">Waiting for WingACARS</div>
                                        @endif
                                    </td>
                                    <td class="text-nowrap">
                                        {{ $booking->created_at->format('M j, Y') }}
                                        <div class="adm-cell-sub">{{ $booking->created_at->format('H:i') }}</div>
                                    </td>
                                    <td>
                                        <div class="adm-cell-actions justify-content-end">
                                            <form method="POST" action="{{ route('admin.bookings.destroy', $booking) }}" onsubmit="return confirm('Cancel booking {{ $booking->reference }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn adm-btn-danger adm-btn-sm"><i class="bi bi-x-lg" aria-hidden="true"></i> Cancel</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="adm-pagination-wrap">
                <span class="adm-pagination-info">Showing {{ $bookings->firstItem() }}–{{ $bookings->lastItem() }} of {{ $bookings->total() }}</span>
                @if ($bookings->hasPages())
                    {{ $bookings->links() }}
                @endif
            </div>
        </div>
    @endif
@endsection
