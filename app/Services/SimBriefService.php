<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Support\Facades\Http;

/**
 * SimBrief integration for booked flights.
 *
 * An administrator stores a SimBrief API key in Admin → Settings. The key is
 * only used on the server to sign a SimBrief dispatch request. The pilot
 * generates the flight plan in SimBrief with their own SimBrief session, then
 * the platform stores the resulting OFP reference and briefing link.
 */
class SimBriefService
{
    public const LOADER_URL = 'https://www.simbrief.com/ofp/ofp.loader.api.php';

    public const XML_URL = 'https://www.simbrief.com/ofp/flightplans/xml/';

    public function enabled(): bool
    {
        return trim((string) setting('simbrief.api_key', '')) !== '';
    }

    public function apiKey(): string
    {
        return trim((string) setting('simbrief.api_key', ''));
    }

    /**
     * Build the SimBrief dispatch request for a booking.
     *
     * @return array{loader_url: string, callback_url: string, ofp_id: string, timestamp: int}|null
     */
    public function dispatchFor(Booking $booking, ?int $timestamp = null): ?array
    {
        if (! $this->enabled() || $booking->isFlown()) {
            return null;
        }

        $booking->loadMissing(['schedule.departureAirport', 'schedule.arrivalAirport', 'airframeType']);

        $schedule = $booking->schedule;
        $airframe = $booking->airframeType;
        $departure = $schedule?->departureAirport;
        $arrival = $schedule?->arrivalAirport;

        if ($schedule === null || $airframe === null || $departure === null || $arrival === null) {
            return null;
        }

        $orig = strtoupper(trim((string) $departure->icao));
        $dest = strtoupper(trim((string) $arrival->icao));
        $type = strtoupper(trim((string) $airframe->icao_code));

        if ($orig === '' || $dest === '' || $type === '') {
            return null;
        }

        $airline = strtoupper(trim((string) setting('airline.icao', 'RBV'))) ?: 'RBV';
        $rawFlightNumber = strtoupper(trim((string) $booking->flight_number));
        $flightNumber = preg_match('/(\d+)$/', $rawFlightNumber, $matches)
            ? $matches[1]
            : $schedule->numeric_flight_number;

        $timestamp ??= now()->timestamp;
        $callbackUrl = route('book.simbrief.callback', ['booking' => $booking->reference]);
        $outputPage = (string) preg_replace('#^https?://#i', '', $callbackUrl);

        // Legacy SimBrief API signature: md5(api_key . orig . dest . type . timestamp . outputpage).
        $apiRequest = $orig.$dest.$type.$timestamp.$outputPage;
        $apiCode = md5($this->apiKey().$apiRequest);
        $ofpId = $timestamp.'_'.strtoupper(substr(md5($orig.$dest.$type), 0, 10));

        $params = [
            'airline' => $airline,
            'fltnum' => $flightNumber,
            'orig' => $orig,
            'dest' => $dest,
            'type' => $type,
            'static_id' => $booking->simbriefStaticId(),
            'callsign' => $airline.$flightNumber,
            'units' => 'LBS',
            'planformat' => 'lido',
        ];

        if ($booking->isCargo() || $schedule->isCargo()) {
            if ((int) $airframe->cargo_capacity_lbs > 0) {
                $params['cargo'] = round(((int) $airframe->cargo_capacity_lbs) / 1000, 3);
            }
        } else {
            $params['pax'] = (int) $airframe->passenger_capacity;
        }

        $params['apicode'] = $apiCode;
        $params['outputpage'] = $outputPage;
        $params['timestamp'] = $timestamp;

        $loaderUrl = self::LOADER_URL.'?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);

        return [
            'loader_url' => $loaderUrl,
            'callback_url' => $callbackUrl,
            'ofp_id' => $ofpId,
            'timestamp' => $timestamp,
        ];
    }

    /**
     * Fetch a generated OFP XML and pull out the briefing link.
     *
     * @return array{ofp_id: string, url: string|null, available: bool}
     */
    public function fetchBriefing(string $ofpId): array
    {
        $result = ['ofp_id' => $ofpId, 'url' => null, 'available' => false];

        try {
            $response = Http::timeout(10)->get(self::XML_URL.$ofpId.'.xml');
        } catch (\Throwable) {
            return $result;
        }

        if (! $response->successful()) {
            return $result;
        }

        $body = (string) $response->body();

        if (! str_contains($body, '<OFP')) {
            return $result;
        }

        $url = null;
        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($body);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($xml !== false) {
            $links = $xml->xpath('//files/pdf/link');
            $directories = $xml->xpath('//files/directory');
            $link = $links !== false && isset($links[0]) ? trim((string) $links[0]) : '';
            $directory = $directories !== false && isset($directories[0]) ? trim((string) $directories[0]) : '';

            if ($link !== '') {
                if (preg_match('#^https?://#i', $link)) {
                    $url = $link;
                } elseif ($directory !== '' && preg_match('#^https?://#i', $directory)) {
                    $url = rtrim($directory, '/').'/'.ltrim($link, '/');
                }
            }
        }

        // The raw OFP XML is still a valid briefing document when no PDF link is present.
        $result['url'] = $url ?: self::XML_URL.$ofpId.'.xml';
        $result['available'] = true;

        return $result;
    }

    /**
     * Fetch and save the SimBrief briefing for a booking.
     *
     * @return array{ofp_id: string, url: string|null, available: bool}
     */
    public function syncBooking(Booking $booking, string $ofpId): array
    {
        if ($booking->simbrief_id === $ofpId && $booking->simbrief_url !== null && $booking->simbrief_generated_at !== null) {
            return ['ofp_id' => $ofpId, 'url' => $booking->simbrief_url, 'available' => true];
        }

        $result = $this->fetchBriefing($ofpId);

        $update = [
            'simbrief_id' => $ofpId,
            'simbrief_generated_at' => now(),
        ];

        if ($result['available'] && $result['url'] !== null) {
            $update['simbrief_url'] = $result['url'];
        } elseif ($booking->simbrief_id !== $ofpId) {
            // Never leave an old briefing link attached to a new SimBrief reference.
            $update['simbrief_url'] = null;
        }

        $booking->forceFill($update)->save();

        return $result;
    }
}
