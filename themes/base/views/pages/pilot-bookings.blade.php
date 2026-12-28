@extends('layouts.app')

@section('title', 'My bookings — '.setting('airline.name', 'Redbeard Virtual Airlines'))

@section('content')
    @php
        $unflownCount = $bookings->getCollection()->whereNull('pirep_id')->count();
    @endphp

    <section class="rb-page-head">
        <div class="container">
            <p class="rb-page-eyebrow">Pilot center</p>
            <h1 class="rb-page-title">My bookings</h1>
            <p class="rb-page-lead">Every flight you have booked with your pilot account. Open bookings wait in WingACARS as bids until a PIREP is filed.</p>
        </div>
    </section>

    <section class="rb-page-body">
        <div class="container">
            @if (session('success'))
                <div class="rb-alert rb-alert-success mb-4" role="status">
                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div class="d-flex flex-wrap gap-2">
                    <span class="rb-chip rb-chip-accent"><i class="bi bi-ticket-perforated" aria-hidden="true"></i> {{ $bookings->total() }} {{ \Illuminate\Support\Str::plural('booking', $bookings->total()) }}</span>
                    <span class="rb-chip rb-chip-gold"><i class="bi bi-send" aria-hidden="true"></i> {{ $unflownCount }} open on this page</span>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn rb-btn-soft" href="{{ route('pilot.dashboard') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Pilot center</a>
                    <a class="btn rb-btn-primary" href="{{ route('book.index') }}"><i class="bi bi-search" aria-hidden="true"></i> Book a flight</a>
                </div>
            </div>

            @if ($bookings->isEmpty())
                <div class="rb-empty">
                    <div class="rb-empty-icon"><i class="bi bi-ticket-perforated" aria-hidden="true"></i></div>
                    <h3>No bookings yet</h3>
                    <p>Search the schedule board by airframe and city pair. Your booking appears here with its fare class and is ready for WingACARS as a bid.</p>
                    <a class="btn rb-btn-primary" href="{{ route('book.index') }}"><i class="bi bi-search" aria-hidden="true"></i> Book your first flight</a>
                </div>
            @else
                <div class="d-md-none d-grid gap-3 mb-3">
                    @foreach ($bookings as $booking)
                        @php
                            $schedule = $booking->schedule;
                            $farePrice = $booking->fare_price ?? $booking->scheduleFare?->price;
                            $isCargo = $booking->isCargo();
                        @endphp
                        <article class="rb-booking-card">
                            <div class="rb-booking-card-head">
                                <span class="rb-table-flight">{{ $booking->reference }}</span>
                                @if (! $booking->isFlown())
                                    <span class="rb-chip rb-chip-gold"><i class="bi bi-send" aria-hidden="true"></i> Bid</span>
                                @else
                                    <span class="rb-chip {{ $booking->pirep?->isApproved() ? 'rb-chip-success' : 'rb-chip-accent' }}">
                                        <i class="bi bi-journal-check" aria-hidden="true"></i> {{ ucfirst(str_replace('_', ' ', $booking->pirep?->status ?? 'filed')) }}
                                    </span>
                                @endif
                            </div>
                            <div>
                                <div class="rb-route-pair">
                                    {{ $schedule->departureAirport->icao }} <i class="bi bi-arrow-right" aria-hidden="true"></i> {{ $schedule->arrivalAirport->icao }}
                                </div>
                                <div class="rb-route-place">
                                    {{ $booking->flight_number }} &middot; {{ number_format($schedule->distance_nm) }} nm &middot; {{ $isCargo ? 'Cargo' : 'Passenger' }} &middot; {{ $booking->created_at->format('M j, Y') }}
                                </div>
                            </div>
                            <div class="rb-booking-card-meta">
                                <span><strong>{{ $booking->airframeType?->short_name ?? $booking->airframe_name }}</strong></span>
                                <span>
                                    {{ $booking->fare_name ?: 'Standard fare' }}
                                    @if ($farePrice !== null)
                                        &middot; {{ money($farePrice) }} {{ $booking->fareUnitLabel() }}
                                    @endif
                                </span>
                                @if ($booking->isFlown() && $booking->pirep?->reference)
                                    <span>PIREP {{ $booking->pirep->reference }}</span>
                                @endif
                            </div>
                            <a class="btn rb-btn-soft btn-sm" href="{{ route('book.show', $booking->reference) }}">
                                View booking <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        </article>
                    @endforeach
                </div>

                <div class="rb-panel p-0 overflow-hidden mb-3 d-none d-md-block">
                    <div class="table-responsive">
                        <table class="table rb-roster-table mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Reference</th>
                                    <th scope="col">Flight</th>
                                    <th scope="col">Airframe</th>
                                    <th scope="col">Fare class</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-end"><span class="visually-hidden">View</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($bookings as $booking)
                                    @php
                                        $schedule = $booking->schedule;
                                        $farePrice = $booking->fare_price ?? $booking->scheduleFare?->price;
                                        $isCargo = $booking->isCargo();
                                    @endphp
                                    <tr>
                                        <td class="text-nowrap">
                                            <span class="rb-table-flight">{{ $booking->reference }}</span>
                                            <div class="rb-route-place">{{ $booking->created_at->format('M j, Y') }}</div>
                                        </td>
                                        <td>
                                            <div class="rb-route-pair">
                                                {{ $schedule->departureAirport->icao }} <i class="bi bi-arrow-right" aria-hidden="true"></i> {{ $schedule->arrivalAirport->icao }}
                                            </div>
                                            <div class="rb-route-place">
                                                {{ $booking->flight_number }} &middot; {{ $schedule->distance_nm }} nm &middot; {{ $isCargo ? 'Cargo' : 'Passenger' }}
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold">{{ $booking->airframeType?->icao_code ?? '—' }}</div>
                                            <div class="rb-route-place">{{ $booking->airframeType?->short_name ?? $booking->airframe_name }}</div>
                                        </td>
                                        <td class="text-nowrap">
                                            <strong>{{ $booking->fare_name ?: 'Standard fare' }}</strong>
                                            @if ($farePrice !== null)
                                                <div class="rb-route-place">{{ money($farePrice) }} {{ $booking->fareUnitLabel() }}</div>
                                            @endif
                                        </td>
                                        <td class="text-nowrap">
                                            @if (! $booking->isFlown())
                                                <span class="rb-chip rb-chip-gold"><i class="bi bi-send" aria-hidden="true"></i> Bid</span>
                                            @else
                                                <span class="rb-chip {{ $booking->pirep?->isApproved() ? 'rb-chip-success' : 'rb-chip-accent' }}">
                                                    <i class="bi bi-journal-check" aria-hidden="true"></i> {{ ucfirst(str_replace('_', ' ', $booking->pirep?->status ?? 'filed')) }}
                                                </span>
                                                <div class="rb-route-place mt-1">{{ $booking->pirep?->reference }}</div>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <a class="btn rb-btn-soft btn-sm" href="{{ route('book.show', $booking->reference) }}">View <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <span class="rb-form-note">Showing {{ $bookings->firstItem() }}–{{ $bookings->lastItem() }} of {{ $bookings->total() }}</span>
                    @if ($bookings->hasPages())
                        {{ $bookings->links() }}
                    @endif
                </div>
            @endif
        </div>
    </section>
@endsection
