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
