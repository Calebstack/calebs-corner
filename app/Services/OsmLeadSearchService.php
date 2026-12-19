<?php

namespace App\Services;

use App\Models\Lead;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class OsmLeadSearchService
{
    /**
     * @return array{saved: int, checked: int, error: ?string}
     */
    public function searchAndSave(string $city, string $category, int $radiusMeters = 15000): array
    {
        $normalizedCity = trim($city);
        $normalizedCategory = trim($category);
        $cacheKey = 'osm-search:'.md5(strtolower($normalizedCity.'|'.$normalizedCategory.'|'.$radiusMeters));

        try {
            $candidates = Cache::remember($cacheKey, now()->addDay(), function () use ($normalizedCity, $normalizedCategory, $radiusMeters) {
                $this->respectNominatimRateLimit();

                $geoResponse = Http::withHeaders([
                    'User-Agent' => 'CalebsCorner/1.0 (personal lead finder)',
                ])->timeout(20)->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $normalizedCity,
                    'format' => 'json',
                    'limit' => 1,
                ]);

                if (! $geoResponse->successful()) {
                    throw new \RuntimeException('Nominatim geocoding failed (HTTP '.$geoResponse->status().').');
                }

                $geo = $geoResponse->json();
                if (! isset($geo[0]['lat'], $geo[0]['lon'])) {
                    return [];
                }

                $lat = (float) $geo[0]['lat'];
                $lon = (float) $geo[0]['lon'];
                $safeCategory = preg_replace('/[^a-zA-Z0-9_: -]/', '', $normalizedCategory) ?: 'shop';

                $query = sprintf(
                    '[out:json][timeout:25];(nwr["name"]["shop"~"%1$s",i](around:%2$d,%3$F,%4$F);nwr["name"]["amenity"~"%1$s",i](around:%2$d,%3$F,%4$F);nwr["name"]["%1$s"](around:%2$d,%3$F,%4$F););out center;',
                    $safeCategory,
                    max(1000, min(50000, $radiusMeters)),
                    $lat,
                    $lon
                );

                $overpass = Http::withHeaders([
                    'User-Agent' => 'CalebsCorner/1.0 (personal lead finder)',
                ])->timeout(30)->asForm()->post('https://overpass-api.de/api/interpreter', [
                    'data' => $query,
                ]);

                if (! $overpass->successful()) {
                    throw new \RuntimeException('Overpass API error (HTTP '.$overpass->status().'). Please try again shortly.');
                }

                return collect($overpass->json('elements', []))
                    ->filter(function (array $element): bool {
                        $tags = $element['tags'] ?? [];
                        if (empty($tags['name'])) {
                            return false;
                        }

                        return empty($tags['website'])
                            && empty($tags['contact:website'])
                            && empty($tags['url']);
                    })
                    ->take(100)
                    ->map(function (array $element) use ($normalizedCity, $normalizedCategory): array {
                        $tags = $element['tags'] ?? [];
                        $addressParts = array_filter([
                            $tags['addr:housenumber'] ?? null,
                            $tags['addr:street'] ?? null,
                            $tags['addr:city'] ?? $normalizedCity,
                        ]);

                        return [
                            'business_name' => (string) $tags['name'],
                            'niche' => $normalizedCategory,
                            'source' => 'osm',
                            'osm_id' => (string) (($element['type'] ?? 'node').'/'.($element['id'] ?? '')),
                            'city' => $normalizedCity,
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
            });
        } catch (\Throwable $e) {
            return [
                'saved' => 0,
                'checked' => 0,
                'error' => $e->getMessage(),
            ];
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
