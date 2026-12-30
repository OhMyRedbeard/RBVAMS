@extends('layouts.app')

@section('title', 'Booking '.$booking->reference.' — '.setting('airline.name', 'Redbeard Virtual Airlines'))

@section('content')
    @php
        $departure = $booking->departureAirport;
        $arrival = $booking->arrivalAirport;
        $pirep = $booking->pirep;
        $isCargo = $booking->isCargo();
        $savedSimBrief = $booking->simbrief_id;
        $briefingReady = $savedSimBrief && $booking->simbrief_url;
    @endphp

    <section class="rb-page-head">
        <div class="container">
            <p class="rb-page-eyebrow">{{ $pirep ? 'Booking history' : 'Booking confirmed' }}</p>
            <h1 class="rb-page-title">{{ $pirep ? 'Flight report filed.' : "You're booked." }}</h1>
            <p class="rb-page-lead">
                @if ($pirep)
                    You have filed a PIREP for this flight. It is no longer an open bid.
                @else
                    Your flight is booked and ready to fly. It will show up in WingACARS as a bid.
                @endif
            </p>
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

            @if (session('warning'))
                <div class="rb-alert rb-alert-warning mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                    <div>{{ session('warning') }}</div>
                </div>
            @endif

            @if (session('error'))
                <div class="rb-alert rb-alert-danger mb-4" role="alert">
                    <i class="bi bi-exclamation-octagon-fill" aria-hidden="true"></i>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            <div class="row justify-content-center">
                <div class="col-xl-10">
                    <div class="rb-boarding-pass">
                        <div class="row g-0">
                            <div class="col-lg-8">
                                <div class="rb-pass-main">
                                    <div class="rb-pass-head">
                                        <span class="rb-pass-label">Boarding pass &middot; {{ $booking->flight_number }}</span>
                                        @if ($pirep)
                                            <span class="rb-chip {{ $pirep->isApproved() ? 'rb-chip-success' : 'rb-chip-accent' }}">
                                                <i class="bi bi-journal-check" aria-hidden="true"></i> PIREP {{ ucfirst(str_replace('_', ' ', $pirep->status)) }}
                                            </span>
                                        @else
                                            <span class="rb-chip rb-chip-gold"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Confirmed</span>
                                        @endif
                                    </div>

                                    <div class="rb-pass-route">
                                        <div>
                                            <div class="rb-pass-code">{{ $departure->icao }}</div>
                                            <div class="rb-pass-city">{{ $departure->name }}<br>{{ collect([$departure->city, $departure->country])->filter()->implode(', ') }}</div>
                                        </div>
                                        <div class="rb-route-path" aria-hidden="true"><i class="bi bi-airplane-fill"></i></div>
                                        <div class="text-end">
                                            <div class="rb-pass-code">{{ $arrival->icao }}</div>
                                            <div class="rb-pass-city">{{ $arrival->name }}<br>{{ collect([$arrival->city, $arrival->country])->filter()->implode(', ') }}</div>
                                        </div>
                                    </div>

                                    <div class="rb-pass-grid">
                                        <div class="rb-pass-item">
                                            <span>Airframe</span>
                                            <strong>{{ $booking->airframeType?->full_name ?? $booking->airframe_name }}</strong>
                                        </div>
                                        <div class="rb-pass-item">
                                            <span>Distance</span>
                                            <strong>{{ number_format((int) $booking->distance_nm) }} nm</strong>
                                        </div>
                                        <div class="rb-pass-item">
                                            <span>Flight type</span>
                                            <strong>{{ $isCargo ? 'Cargo' : 'Passenger' }}</strong>
                                        </div>
                                        <div class="rb-pass-item">
                                            <span>Booked on</span>
                                            <strong>{{ $booking->created_at->format('M j, Y') }}</strong>
                                        </div>
                                        <div class="rb-pass-item">
                                            <span>Pilot</span>
                                            <strong>{{ $booking->pilot?->name ?? '—' }}</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-4">
                                <div class="rb-pass-side">
                                    <div>
                                        <span class="rb-pass-label">Booking reference</span>
                                        <div class="rb-pass-ref">{{ $booking->reference }}</div>
                                        <div class="rb-pass-barcode" aria-hidden="true"></div>
                                    </div>

                                    @if (! $pirep)
                                        <a class="btn rb-btn-primary btn-lg" href="{{ route('pireps.create', ['booking' => $booking->reference]) }}">
                                            <i class="bi bi-journal-plus" aria-hidden="true"></i> File a PIREP for this flight
                                        </a>
                                        <p class="rb-pass-side-note mb-0">
                                            <i class="bi bi-broadcast-pin me-1" aria-hidden="true"></i>
                                            Your bid is ready in WingACARS. You can also file a PIREP by hand after the flight.
                                        </p>
                                    @else
                                        <a class="btn rb-btn-primary btn-lg" href="{{ route('pilot.bookings.index') }}">
                                            <i class="bi bi-ticket-perforated" aria-hidden="true"></i> My bookings
                                        </a>
                                        <p class="rb-pass-side-note mb-0">
                                            PIREP <strong>{{ $pirep->reference }}</strong> &middot; {{ ucfirst(str_replace('_', ' ', $pirep->status)) }}.
                                            @if ($pirep->isRejected() && $pirep->admin_note)
                                                Reviewer note: {{ $pirep->admin_note }}
                                            @endif
                                        </p>
                                    @endif

                                    <div class="d-grid gap-2">
                                        <a class="btn rb-btn-ghost" href="{{ route('book.index') }}">Book another flight</a>
                                        <a class="btn rb-btn-ghost" href="{{ route('pilot.dashboard') }}">Pilot center</a>
                                    </div>
                                    <p class="rb-pass-side-note mb-0">Keep this reference handy.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if ($simbrief || $savedSimBrief)
                        <div class="rb-panel rb-form mt-4" id="simbrief">
                            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-2">
                                <div>
                                    <h2 class="rb-panel-title mb-1"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> SimBrief flight plan</h2>
                                    <p class="rb-panel-sub mb-0">Make a briefing with your route and aircraft already filled in.</p>
                                </div>
                                @if ($briefingReady)
                                    <span class="rb-chip rb-chip-success"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Briefing saved</span>
                                @elseif ($savedSimBrief)
                                    <span class="rb-chip rb-chip-gold"><i class="bi bi-hourglass-split" aria-hidden="true"></i> Briefing pending</span>
                                @endif
                            </div>

                            @if ($savedSimBrief)
                                <div class="rb-alert {{ $briefingReady ? 'rb-alert-info' : 'rb-alert-warning' }} mb-3" role="status">
                                    <i class="bi {{ $briefingReady ? 'bi-info-circle-fill' : 'bi-hourglass-split' }}" aria-hidden="true"></i>
                                    <div>
                                        @if ($briefingReady)
                                            SimBrief reference <strong>{{ $savedSimBrief }}</strong>
                                            @if ($booking->simbrief_generated_at)
                                                &middot; saved {{ $booking->simbrief_generated_at->format('M j, Y H:i') }}
                                            @endif
                                        @else
                                            SimBrief reference <strong>{{ $savedSimBrief }}</strong> is saved. The briefing is not ready yet. Wait a moment, then reload.
                                        @endif
                                    </div>
                                </div>

                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    @if ($briefingReady)
                                        <a class="btn rb-btn-primary" href="{{ $booking->simbrief_url }}" target="_blank" rel="noopener noreferrer">
                                            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Open SimBrief briefing
                                        </a>
                                    @endif
                                    @if ($simbrief || ! $briefingReady)
                                        <a class="btn rb-btn-soft" href="{{ route('book.simbrief.callback', ['booking' => $booking->reference, 'ofp_id' => $savedSimBrief]) }}">
                                            <i class="bi bi-arrow-repeat" aria-hidden="true"></i> Reload briefing link
                                        </a>
                                    @endif
                                </div>
                            @endif

                            @if ($simbrief)
                                <div class="d-flex flex-wrap gap-2 mb-2">
                                    <button type="button" class="btn rb-btn-primary" id="simbrief-generate">
                                        <i class="bi bi-send" aria-hidden="true"></i> {{ $savedSimBrief ? 'Generate a new SimBrief plan' : 'Generate SimBrief flight plan' }}
                                    </button>
                                    <a class="btn rb-btn-soft" href="{{ $simbrief['callback_url'] }}?ofp_id={{ urlencode($simbrief['ofp_id']) }}">
                                        <i class="bi bi-download" aria-hidden="true"></i> Load the SimBrief briefing
                                    </a>
                                </div>
                                <p class="rb-form-note mb-0">
                                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                    SimBrief opens in a popup. Sign in or create a free account, generate the plan, and close the popup. Your briefing is saved here. If the popup does not close, press <strong>Load the SimBrief briefing</strong>.
                                </p>
                            @elseif ($savedSimBrief)
                                <p class="rb-form-note mb-0">You can still open your saved briefing above.</p>
                            @else
                                <p class="rb-panel-sub mb-0">SimBrief is not set up yet.</p>
                            @endif
                        </div>
                    @endif

                    <p class="rb-form-note text-center mt-3 mb-0">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        After you fly, file a PIREP to add the route to the schedules.
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
if (window.opener && !window.opener.closed) {
    try { window.opener.location.reload(); } catch (e) {}
    window.close();
}
@if ($simbrief)
(function () {
    const loaderUrl = @json($simbrief['loader_url']);
    const callbackUrl = @json($simbrief['callback_url']);
    const ofpId = @json($simbrief['ofp_id']);
    const button = document.getElementById('simbrief-generate');

    if (!button) return;

    button.addEventListener('click', function () {
        const popup = window.open(loaderUrl, 'Simbrief', 'width=620,height=420');
        if (!popup) {
            window.open(loaderUrl, '_blank', 'noopener');
            return;
        }
        const timer = window.setInterval(function () {
            if (popup.closed) {
                window.clearInterval(timer);
                window.location.href = callbackUrl + '?ofp_id=' + encodeURIComponent(ofpId);
            }
        }, 500);
    });
})();
@endif
</script>
@endpush
