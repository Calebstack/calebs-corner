<?php

namespace App\Services;

use App\Models\Lead;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class OsmLeadSearchService
{
    /** @var array<int, string> */
    private const OVERPASS_ENDPOINTS = [
        'https://overpass.openstreetmap.fr/api/interpreter',
        'https://overpass-api.de/api/interpreter',
        'https://overpass.kumi.systems/api/interpreter',
    ];

    /** @var array<string, string> */
    private const CATEGORY_ALIASES = [
        'barber' => 'hairdresser',
        'barbershop' => 'hairdresser',
        'salon' => 'beauty',
        'hair salon' => 'hairdresser',
        'coffee' => 'cafe',
        'coffee shop' => 'cafe',
        'gym' => 'fitness_centre',
        'fitness' => 'fitness_centre',
        'auto repair' => 'car_repair',
        'mechanic' => 'car_repair',
        'dental' => 'dentist',
        'lawyer' => 'lawyer',
        'florist' => 'florist',
        'pizza' => 'restaurant',
    ];

    /** @var array<int, string> */
    private const EXCLUDED_DISCOVERY_NICHES = [
        'place_of_worship',
        'public_bookcase',
        'government',
        'bench',
        'fountain',
        'toilets',
        'recycling',
        'parking',
        'shelter',
        'waste_basket',
        'atm',
        'vending_machine',
        'post_box',
        'telephone',
        'charging_station',
        'bicycle_parking',
        'drinking_water',
        'library',
        'school',
        'kindergarten',
        'university',
        'college',
        'townhall',
        'courthouse',
        'police',
        'fire_station',
        'hospital',
        'community_centre',
        'grave_yard',
        'diplomatic',
        'association',
        'ngo',
        'foundation',
    ];

    /**
     * Discover all businesses in a city with an email and no website listed, grouped by niche.
     *
     * @return array{city: string, niches: array<int, array{niche: string, label: string, count: int}>, total: int, cached: bool, error: ?string}
     */
    public function discoverEmailLeads(string $city, int $radiusMeters = 25000, bool $forceRefresh = false): array
    {
        $normalizedCity = trim($city);
        $radius = max(5000, min(50000, $radiusMeters));
        $cacheKey = 'osm-discover:v2:'.md5(strtolower($normalizedCity.'|'.$radius));

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        $cached = Cache::get($cacheKey);
        $wasCached = is_array($cached);

        if (! $wasCached) {
            try {
                $cached = $this->fetchAllEmailCandidates($normalizedCity, $radius);
                Cache::put($cacheKey, $cached, now()->addDay());
            } catch (\Throwable $e) {
                return [
                    'city' => $normalizedCity,
                    'niches' => [],
                    'total' => 0,
                    'cached' => false,
                    'error' => $e->getMessage(),
                ];
            }
        }

        $counts = [];
        foreach ($cached as $lead) {
            $niche = (string) ($lead['niche'] ?? '');
            if ($niche === '') {
                continue;
            }
            $counts[$niche] = ($counts[$niche] ?? 0) + 1;
        }
        arsort($counts);

        $niches = [];
        foreach ($counts as $niche => $count) {
            $niches[] = [
                'niche' => $niche,
                'label' => ucfirst(str_replace('_', ' ', $niche)),
                'count' => $count,
            ];
        }

        return [
            'city' => $normalizedCity,
            'niches' => $niches,
            'total' => count($cached),
            'cached' => $wasCached,
            'error' => null,
        ];
    }

    /**
     * Import discovered email-only leads for the selected niches from cache (re-fetching if expired).
     *
     * @param  array<int, string>  $selectedNiches
     * @return array{saved: int, checked: int, error: ?string}
     */
    public function importDiscovered(string $city, array $selectedNiches, int $radiusMeters = 25000): array
    {
        $normalizedCity = trim($city);
        $radius = max(5000, min(50000, $radiusMeters));
        $cacheKey = 'osm-discover:v2:'.md5(strtolower($normalizedCity.'|'.$radius));

        $candidates = Cache::get($cacheKey);
        if (! is_array($candidates)) {
            try {
                $candidates = $this->fetchAllEmailCandidates($normalizedCity, $radius);
                Cache::put($cacheKey, $candidates, now()->addDay());
            } catch (\Throwable $e) {
                return ['saved' => 0, 'checked' => 0, 'error' => $e->getMessage()];
            }
        }

        $allowed = array_values(array_filter(array_map(fn ($n) => strtolower(trim((string) $n)), $selectedNiches)));
        $filtered = $allowed === []
            ? $candidates
            : array_values(array_filter($candidates, fn (array $lead): bool => in_array(strtolower((string) ($lead['niche'] ?? '')), $allowed, true)));

        $saved = 0;
        foreach ($filtered as $candidate) {
            $source = (string) ($candidate['source'] ?? 'osm');
            $lead = Lead::firstOrCreate(
                ['source' => $source, 'osm_id' => $candidate['osm_id']],
                $candidate
            );
            if ($lead->wasRecentlyCreated) {
                $saved++;
            }
        }

        return [
            'saved' => $saved,
            'checked' => count($filtered),
            'error' => null,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchAllEmailCandidates(string $city, int $radius): array
    {
        $this->respectNominatimRateLimit();

        $geoResponse = Http::withHeaders([
            'User-Agent' => 'CalebsCorner/1.0 (personal lead finder)',
        ])->timeout(15)->get('https://nominatim.openstreetmap.org/search', [
            'q' => $city,
            'format' => 'json',
            'limit' => 1,
        ]);

        if (! $geoResponse->successful()) {
            throw new \RuntimeException('Nominatim geocoding failed (HTTP '.$geoResponse->status().').');
        }

        $geo = $geoResponse->json();
        if (! isset($geo[0]['lat'], $geo[0]['lon'])) {
            throw new \RuntimeException("Could not find coordinates for \"{$city}\". Try adding a state or country.");
        }

        $lat = (float) $geo[0]['lat'];
        $lon = (float) $geo[0]['lon'];

        $query = sprintf(
            '[out:json][timeout:20];(nwr["name"]["email"][!"website"][!"contact:website"][!"url"](around:%1$d,%2$F,%3$F);nwr["name"]["contact:email"][!"website"][!"contact:website"][!"url"](around:%1$d,%2$F,%3$F);nwr["name"]["addr:email"][!"website"][!"contact:website"][!"url"](around:%1$d,%2$F,%3$F););out center 500;',
            $radius,
            $lat,
            $lon
        );

        $osmResults = null;
        foreach (self::OVERPASS_ENDPOINTS as $endpoint) {
            try {
                $overpass = Http::withHeaders([
                    'User-Agent' => 'CalebsCorner/1.0 (personal lead finder)',
                ])->timeout(20)->asForm()->post($endpoint, [
                    'data' => $query,
                ]);

                $elements = $overpass->json('elements');
                if ($overpass->successful() && is_array($elements)) {
                    $osmResults = $this->mapDiscoveredElements($elements, $city);
                    break;
                }
            } catch (\Throwable) {
                // Try next mirror
            }
        }

        $wikidataResults = $this->fetchWikidataCandidates($city, $lat, $lon, $radius);

        if ($osmResults === null && $wikidataResults === []) {
            throw new \RuntimeException('OpenStreetMap servers are temporarily busy. Please try again in a minute.');
        }

        $merged = $osmResults ?? [];
        $seenEmails = [];
        foreach ($merged as $item) {
            $emailKey = strtolower(trim((string) ($item['email'] ?? '')));
            if ($emailKey !== '') {
                $seenEmails[$emailKey] = true;
            }
        }

        foreach ($wikidataResults as $item) {
            $emailKey = strtolower(trim((string) ($item['email'] ?? '')));
            if ($emailKey === '' || isset($seenEmails[$emailKey])) {
                continue;
            }
            $seenEmails[$emailKey] = true;
            $merged[] = $item;
        }

        return $merged;
    }

    /**
     * Fetch additional local business/organization email leads without a website from Wikidata SPARQL.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetchWikidataCandidates(string $city, float $lat, float $lon, int $radiusMeters): array
    {
        $radiusKm = max(5, min(50, (int) round($radiusMeters / 1000)));

        $sparql = sprintf(
            'SELECT DISTINCT ?item ?itemLabel ?email ?phone ?typeLabel ?address WHERE { '
            .'SERVICE wikibase:around { ?item wdt:P625 ?location . '
            .'bd:serviceParam wikibase:center "Point(%F %F)"^^geo:wktLiteral . '
            .'bd:serviceParam wikibase:radius "%d" . } '
            .'?item wdt:P968 ?email . '
            .'FILTER NOT EXISTS { ?item wdt:P856 ?website . } '
            .'OPTIONAL { ?item wdt:P1329 ?phone . } '
            .'OPTIONAL { ?item wdt:P6375 ?address . } '
            .'OPTIONAL { ?item wdt:P31 ?type . ?type rdfs:label ?typeLabel . FILTER(LANG(?typeLabel) = "en") } '
            .'SERVICE wikibase:label { bd:serviceParam wikibase:language "en". } '
            .'} LIMIT 250',
            $lon,
            $lat,
            $radiusKm
        );

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'CalebsCorner/1.0 (personal lead finder)',
                'Accept' => 'application/sparql-results+json',
            ])->timeout(12)->get('https://query.wikidata.org/sparql', [
                'format' => 'json',
                'query' => $sparql,
            ]);

            if (! $response->successful()) {
                return [];
            }

            $bindings = $response->json('results.bindings');
            if (! is_array($bindings)) {
                return [];
            }
        } catch (\Throwable) {
            return [];
        }

        $seenIds = [];
        $results = [];

        foreach ($bindings as $row) {
            $itemUri = (string) ($row['item']['value'] ?? '');
            $qid = basename($itemUri);
            if (! preg_match('/^Q\d+$/', $qid) || isset($seenIds[$qid])) {
                continue;
            }

            $name = trim((string) ($row['itemLabel']['value'] ?? ''));
            if ($name === '' || preg_match('/^Q\d+$/', $name)) {
                continue;
            }

            $rawEmail = trim((string) ($row['email']['value'] ?? ''));
            $email = preg_replace('/^mailto:/i', '', $rawEmail) ?? $rawEmail;
            $email = trim($email);
            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                continue;
            }

            $rawType = strtolower(trim((string) ($row['typeLabel']['value'] ?? '')));
            $niche = $rawType !== '' ? preg_replace('/[^a-z0-9]+/', '_', $rawType) : 'business';
            $niche = trim((string) $niche, '_') ?: 'business';

            if (in_array($niche, self::EXCLUDED_DISCOVERY_NICHES, true)) {
                continue;
            }

            $seenIds[$qid] = true;

            $results[] = [
                'business_name' => $name,
                'niche' => $niche,
                'source' => 'wikidata',
                'osm_id' => $qid,
                'city' => $city,
                'address' => trim((string) ($row['address']['value'] ?? '')) ?: null,
                'phone' => trim((string) ($row['phone']['value'] ?? '')) ?: null,
                'email' => $email,
                'facebook_url' => null,
                'notes' => 'No website listed - verify (Wikidata record).',
            ];
        }

        return $results;
    }

    /**
     * @param  array<int, array<string, mixed>>  $elements
     * @return array<int, array<string, mixed>>
     */
    private function mapDiscoveredElements(array $elements, string $city): array
    {
        $seen = [];
        $results = [];

        foreach ($elements as $element) {
            $tags = $element['tags'] ?? [];
            $name = trim((string) ($tags['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            if (! empty($tags['website']) || ! empty($tags['contact:website']) || ! empty($tags['url'])) {
                continue;
            }

            $email = trim((string) ($tags['email'] ?? $tags['contact:email'] ?? $tags['addr:email'] ?? ''));
            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                continue;
            }

            $niche = '';
            foreach (['shop', 'amenity', 'craft', 'office', 'tourism', 'leisure', 'healthcare'] as $key) {
                if (! empty($tags[$key])) {
                    $candidateNiche = strtolower(trim((string) $tags[$key]));
                    if (str_contains($candidateNiche, ';')) {
                        $candidateNiche = trim(explode(';', $candidateNiche)[0]);
                    }
                    $niche = $candidateNiche;
                    break;
                }
            }

            if ($niche === '' || in_array($niche, self::EXCLUDED_DISCOVERY_NICHES, true)) {
                continue;
            }

            $osmId = (string) (($element['type'] ?? 'node').'/'.($element['id'] ?? ''));
            if ($osmId === 'node/' || $osmId === '' || isset($seen[$osmId])) {
                continue;
            }
            $seen[$osmId] = true;

            $addressParts = array_filter([
                $tags['addr:housenumber'] ?? null,
                $tags['addr:street'] ?? null,
                $tags['addr:city'] ?? $city,
            ]);

            $results[] = [
                'business_name' => $name,
                'niche' => $niche,
                'source' => 'osm',
                'osm_id' => $osmId,
                'city' => $city,
                'address' => $tags['addr:full'] ?? ($addressParts ? implode(' ', $addressParts) : null),
                'phone' => $tags['phone'] ?? $tags['contact:phone'] ?? null,
                'email' => $email,
                'facebook_url' => $tags['contact:facebook'] ?? $tags['facebook'] ?? null,
                'notes' => 'No website listed - verify (OpenStreetMap data may be incomplete).',
            ];
        }

        return $results;
    }

    /**
     * @return array{saved: int, checked: int, error: ?string}
     */
    public function searchAndSave(
        string $city,
        string $category,
        int $radiusMeters = 10000,
        bool $requireEmail = false
    ): array {
        $normalizedCity = trim($city);
        $normalizedCategory = trim($category);
        // Use a wider radius when filtering strictly for email because fewer OSM entries include email
        $effectiveRadius = $requireEmail ? max(25000, $radiusMeters) : $radiusMeters;
        $radius = max(1000, min(50000, $effectiveRadius));
        $cacheKey = 'osm-search:v3:'.md5(strtolower($normalizedCity.'|'.$normalizedCategory.'|'.$radius.'|'.($requireEmail ? 'email' : 'all')));

        $candidates = Cache::get($cacheKey);

        if (! is_array($candidates)) {
            try {
                $candidates = $this->fetchCandidates($normalizedCity, $normalizedCategory, $radius, $requireEmail);
                if ($candidates !== []) {
                    Cache::put($cacheKey, $candidates, now()->addDay());
                }
            } catch (\Throwable $e) {
                return [
                    'saved' => 0,
                    'checked' => 0,
                    'error' => $e->getMessage(),
                ];
            }
        }

        $saved = 0;
        foreach ($candidates as $candidate) {
            $lead = Lead::firstOrCreate(
                ['source' => 'osm', 'osm_id' => $candidate['osm_id']],
                $candidate
            );
            if ($lead->wasRecentlyCreated) {
                $saved++;
            }
        }

        return [
            'saved' => $saved,
            'checked' => count($candidates),
            'error' => null,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchCandidates(string $city, string $category, int $radius, bool $requireEmail): array
    {
        $this->respectNominatimRateLimit();

        $geoResponse = Http::withHeaders([
            'User-Agent' => 'CalebsCorner/1.0 (personal lead finder)',
        ])->timeout(15)->get('https://nominatim.openstreetmap.org/search', [
            'q' => $city,
            'format' => 'json',
            'limit' => 1,
        ]);

        if (! $geoResponse->successful()) {
            throw new \RuntimeException('Nominatim geocoding failed (HTTP '.$geoResponse->status().').');
        }

        $geo = $geoResponse->json();
        if (! isset($geo[0]['lat'], $geo[0]['lon'])) {
            throw new \RuntimeException("Could not find coordinates for \"{$city}\". Try adding a state/country (e.g. \"Austin, TX\" or \"Toronto, Canada\").");
        }

        $lat = (float) $geo[0]['lat'];
        $lon = (float) $geo[0]['lon'];
        $osmTag = $this->normalizeCategory($category);

        // Filter directly inside Overpass so queries stay fast
        $noWebsite = '[!"website"][!"contact:website"][!"url"]';
        $clauses = [];
        foreach (['shop', 'amenity', 'craft', 'office'] as $key) {
            if ($requireEmail) {
                $clauses[] = sprintf('nwr["name"]["%s"="%s"]["email"]%s(around:%d,%F,%F);', $key, $osmTag, $noWebsite, $radius, $lat, $lon);
                $clauses[] = sprintf('nwr["name"]["%s"="%s"]["contact:email"]%s(around:%d,%F,%F);', $key, $osmTag, $noWebsite, $radius, $lat, $lon);
            } else {
                $clauses[] = sprintf('nwr["name"]["%s"="%s"]%s(around:%d,%F,%F);', $key, $osmTag, $noWebsite, $radius, $lat, $lon);
            }
        }
        $query = '[out:json][timeout:18];('.implode('', $clauses).');out center 100;';

        foreach (self::OVERPASS_ENDPOINTS as $endpoint) {
            try {
                $overpass = Http::withHeaders([
                    'User-Agent' => 'CalebsCorner/1.0 (personal lead finder)',
                ])->timeout(15)->asForm()->post($endpoint, [
                    'data' => $query,
                ]);

                $elements = $overpass->json('elements');
                if ($overpass->successful() && is_array($elements)) {
                    return $this->mapOverpassElements($elements, $city, $category, $requireEmail);
                }
            } catch (\Throwable) {
                // Try the next mirror
            }
        }

        // Fallback: direct Nominatim POI search if all Overpass mirrors are unavailable
        $this->respectNominatimRateLimit();
        $poiResponse = Http::withHeaders([
            'User-Agent' => 'CalebsCorner/1.0 (personal lead finder)',
        ])->timeout(15)->get('https://nominatim.openstreetmap.org/search', [
            'q' => "{$category} in {$city}",
            'format' => 'jsonv2',
            'extratags' => 1,
            'addressdetails' => 1,
            'limit' => 40,
        ]);

        if ($poiResponse->successful() && is_array($poiResponse->json())) {
            return $this->mapNominatimPlaces($poiResponse->json(), $city, $category, $requireEmail);
        }

        throw new \RuntimeException('OpenStreetMap servers are temporarily busy. Please try again in a minute.');
    }

    /**
     * @param  array<int, array<string, mixed>>  $elements
     * @return array<int, array<string, mixed>>
     */
    private function mapOverpassElements(array $elements, string $city, string $category, bool $requireEmail): array
    {
        return collect($elements)
            ->filter(function (array $element) use ($requireEmail): bool {
                $tags = $element['tags'] ?? [];
                if (empty($tags['name'])) {
                    return false;
                }

                $noWeb = empty($tags['website'])
                    && empty($tags['contact:website'])
                    && empty($tags['url']);
                if (! $noWeb) {
                    return false;
                }

                if ($requireEmail) {
                    $email = trim((string) ($tags['email'] ?? $tags['contact:email'] ?? ''));

                    return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
                }

                return true;
            })
            ->take(100)
            ->map(function (array $element) use ($city, $category): array {
                $tags = $element['tags'] ?? [];
                $addressParts = array_filter([
                    $tags['addr:housenumber'] ?? null,
                    $tags['addr:street'] ?? null,
                    $tags['addr:city'] ?? $city,
                ]);

                return [
                    'business_name' => (string) $tags['name'],
                    'niche' => $category,
                    'source' => 'osm',
                    'osm_id' => (string) (($element['type'] ?? 'node').'/'.($element['id'] ?? '')),
                    'city' => $city,
                    'address' => $tags['addr:full'] ?? ($addressParts ? implode(' ', $addressParts) : null),
                    'phone' => $tags['phone'] ?? $tags['contact:phone'] ?? null,
                    'email' => $tags['email'] ?? $tags['contact:email'] ?? null,
                    'facebook_url' => $tags['contact:facebook'] ?? $tags['facebook'] ?? null,
                    'notes' => 'No website listed - verify (OpenStreetMap data may be incomplete).',
                ];
            })
            ->filter(fn (array $lead): bool => $lead['osm_id'] !== 'node/' && $lead['osm_id'] !== '')
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $places
     * @return array<int, array<string, mixed>>
     */
    private function mapNominatimPlaces(array $places, string $city, string $category, bool $requireEmail): array
    {
        return collect($places)
            ->filter(function (array $place) use ($requireEmail): bool {
                $name = $place['name'] ?? '';
                $tags = $place['extratags'] ?? [];
                if ($name === '') {
                    return false;
                }

                $noWeb = empty($tags['website'])
                    && empty($tags['contact:website'])
                    && empty($tags['url']);
                if (! $noWeb) {
                    return false;
                }

                if ($requireEmail) {
                    $email = trim((string) ($tags['email'] ?? $tags['contact:email'] ?? ''));

                    return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
                }

                return true;
            })
            ->map(function (array $place) use ($city, $category): array {
                $tags = $place['extratags'] ?? [];
                $type = (string) ($place['osm_type'] ?? 'node');
                $id = (string) ($place['osm_id'] ?? '');

                return [
                    'business_name' => (string) $place['name'],
                    'niche' => $category,
                    'source' => 'osm',
                    'osm_id' => "{$type}/{$id}",
                    'city' => $city,
                    'address' => $place['display_name'] ?? null,
                    'phone' => $tags['phone'] ?? $tags['contact:phone'] ?? null,
                    'email' => $tags['email'] ?? $tags['contact:email'] ?? null,
                    'facebook_url' => $tags['contact:facebook'] ?? $tags['facebook'] ?? null,
                    'notes' => 'No website listed - verify (OpenStreetMap data may be incomplete).',
                ];
            })
            ->filter(fn (array $lead): bool => ! str_ends_with($lead['osm_id'], '/'))
            ->values()
            ->all();
    }

    private function normalizeCategory(string $category): string
    {
        $lower = strtolower(trim($category));
        if (isset(self::CATEGORY_ALIASES[$lower])) {
            return self::CATEGORY_ALIASES[$lower];
        }

        $slug = preg_replace('/[^a-z0-9_]+/', '_', $lower) ?: 'bakery';

        return trim($slug, '_');
    }

    private function respectNominatimRateLimit(): void
    {
        $last = (float) Cache::get('osm:nominatim:last_request', 0);
        $elapsed = microtime(true) - $last;
        if ($last > 0 && $elapsed < 1.05) {
            usleep((int) ((1.05 - $elapsed) * 1_000_000));
        }
        Cache::put('osm:nominatim:last_request', microtime(true), now()->addMinute());
    }
}
