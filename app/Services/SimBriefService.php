<?php

namespace App\Services;

use App\Models\Booking;
use App\Support\Weight;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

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

    public const AIRFRAMES_URL = 'https://www.simbrief.com/api/inputs.airframes.json';

    public const AIRFRAMES_CACHE_KEY = 'simbrief.airframes.v1';

    public function enabled(): bool
    {
        return trim((string) setting('simbrief.api_key', '')) !== '';
    }

    public function apiKey(): string
    {
        return trim((string) setting('simbrief.api_key', ''));
    }

    /**
     * Find the SimBrief variants for an ICAO aircraft type code.
     *
     * SimBrief groups airframe variants by ICAO type and stores each variant's
     * options under airframe_options (name, engines, wgtunits, maxpax, maxcargo).
     *
     * @return array{icao: string, manufacturer: string, name: string, is_cargo: bool, options: array<int, array<string, mixed>>}|null
     */
    public function airframeVariants(string $icao): ?array
    {
        $icao = strtoupper(trim($icao));

        if ($icao === '') {
            return null;
        }

        $all = Cache::remember(
            self::AIRFRAMES_CACHE_KEY,
            now()->addHours(12),
            function (): array {
                $response = Http::timeout(20)->acceptJson()->get(self::AIRFRAMES_URL);

                if (! $response->successful()) {
                    throw new RuntimeException('SimBrief airframe data returned HTTP '.$response->status().'.');
                }

                $json = $response->json();

                if (! is_array($json) || $json === []) {
                    throw new RuntimeException('SimBrief airframe data could not be read.');
                }

                return $json;
            },
        );

        $entry = $all[$icao] ?? null;

        if (! is_array($entry)) {
            return null;
        }

        $isCargo = (bool) ($entry['aircraft_is_cargo'] ?? false);
        $search = trim((string) ($entry['aircraft_search'] ?? ''));
        $manufacturer = $search !== '' ? Str::title(Str::before($search, ' ')) : '';
        $topName = trim((string) ($entry['aircraft_name'] ?? $icao));
        $options = [];

        foreach ((array) ($entry['airframes'] ?? []) as $index => $airframe) {
            if (! is_array($airframe)) {
                continue;
            }

            $options[] = $this->formatVariant((array) ($airframe['airframe_options'] ?? []), $airframe, (int) $index, $topName, $isCargo);
        }

        return [
            'icao' => $icao,
            'manufacturer' => $manufacturer,
            'name' => $topName,
            'is_cargo' => $isCargo,
            'options' => $options,
        ];
    }

    /**
     * @param  array<string, mixed>  $options
     * @param  array<string, mixed>  $airframe
     * @return array<string, mixed>
     */
    private function formatVariant(array $options, array $airframe, int $index, string $topName, bool $topLevelCargo): array
    {
        $weightUnit = strtoupper(trim((string) ($options['wgtunits'] ?? 'LBS'))) === 'KGS'
            ? Weight::UNIT_KG
            : Weight::UNIT_LBS;
        $maxPax = (int) ($options['maxpax'] ?? $airframe['airframe_passengers'] ?? 0);
        $maxCargoRaw = $options['maxcargo'] ?? null;
        $maxCargo = is_numeric($maxCargoRaw) && (int) $maxCargoRaw > 0 ? (int) $maxCargoRaw : null;

        // Many cargo variants leave maxcargo empty. Derive a payload from the
        // SimBrief maximum zero fuel weight and operating empty weight instead.
        if ($maxCargo === null) {
            $mzfw = is_numeric($options['mzfw'] ?? null) ? (float) $options['mzfw'] : null;
            $oew = is_numeric($options['oew'] ?? null) ? (float) $options['oew'] : null;

            if ($mzfw !== null && $oew !== null) {
                $payload = (int) round($mzfw - $oew);
                $maxCargo = $payload > 0 ? $payload : null;
            }
        }

        // Some freighter, preighter and quick-change variants sit under a
        // passenger ICAO type. Treat a variant with no seats and a payload as cargo.
        $isCargo = $topLevelCargo || ($maxPax <= 0 && $maxCargo !== null);

        if ($maxCargo !== null && $isCargo) {
            $maxCargo = min($maxCargo, Weight::maxInput($weightUnit));
        }

        return [
            'index' => $index,
            'name' => trim((string) ($options['name'] ?? $airframe['airframe_name'] ?? $topName)),
            'aircraft_name' => trim((string) ($airframe['airframe_name'] ?? $topName)),
            'engines' => trim((string) ($options['engines'] ?? $airframe['airframe_engines'] ?? '')),
            'comments' => trim((string) ($airframe['airframe_comments'] ?? '')),
            'registration' => trim((string) ($airframe['airframe_registration'] ?? $options['reg'] ?? '')),
            'weight_unit' => $weightUnit,
            'weight_label' => Weight::label($weightUnit),
            'is_cargo' => $isCargo,
            'max_pax' => (! $isCargo && $maxPax > 0) ? $maxPax : null,
            'max_cargo' => $isCargo ? $maxCargo : null,
        ];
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

        $weightUnit = $airframe->weightUnit();

        $params = [
            'airline' => $airline,
            'fltnum' => $flightNumber,
            'orig' => $orig,
            'dest' => $dest,
            'type' => $type,
            'static_id' => $booking->simbriefStaticId(),
            'callsign' => $airline.$flightNumber,
            'units' => $weightUnit === Weight::UNIT_KG ? 'KGS' : 'LBS',
            'planformat' => 'lido',
        ];

        if ($booking->isCargo() || $schedule->isCargo()) {
            if ((int) $airframe->cargo_capacity_lbs > 0) {
                $cargoInUnit = Weight::fromLbs((int) $airframe->cargo_capacity_lbs, $weightUnit);
                $params['cargo'] = round($cargoInUnit / 1000, 3);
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
