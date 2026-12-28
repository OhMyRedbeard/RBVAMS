@php
    $isCargoRoute = $schedule->isCargo();
    $routeFare = $schedule->defaultFareForType($isCargoRoute ? 'cargo' : 'passenger')?->price
        ?? ($isCargoRoute ? \App\Models\Schedule::defaultCargoRateFor($schedule->distance_nm) : $schedule->base_fare);
@endphp
<article class="rb-route-card">
    <div class="rb-route-card-top">
        <span class="rb-chip rb-chip-accent"><i class="bi bi-send" aria-hidden="true"></i> {{ $schedule->flight_number }}</span>
        <span class="rb-chip">{{ number_format($schedule->distance_nm) }} nm</span>
        @if ($isCargoRoute)
            <span class="rb-chip rb-chip-gold"><i class="bi bi-box-seam-fill" aria-hidden="true"></i> Cargo</span>
        @endif
    </div>
    <div class="rb-route-main">
        <div class="rb-route-city">
            <span class="rb-route-code">{{ $schedule->departureAirport->icao }}</span>
            <span class="rb-route-name">{{ $schedule->departureAirport->city ?? $schedule->departureAirport->name }}</span>
        </div>
        <div class="rb-route-path" aria-hidden="true"><i class="bi bi-airplane-fill"></i></div>
        <div class="rb-route-city align-items-end text-end">
            <span class="rb-route-code">{{ $schedule->arrivalAirport->icao }}</span>
            <span class="rb-route-name">{{ $schedule->arrivalAirport->city ?? $schedule->arrivalAirport->name }}</span>
        </div>
    </div>
    <div class="rb-route-card-foot">
        <div class="rb-route-price">
            {{ $isCargoRoute ? 'Cargo / 100 lb' : 'Fare / seat' }}
            <strong>{{ money($routeFare) }}</strong>
        </div>
        <a class="rb-route-book" href="{{ route('book.index', ['departure' => $schedule->departureAirport->icao, 'arrival' => $schedule->arrivalAirport->icao]) }}">
            Book <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
    </div>
</article>
