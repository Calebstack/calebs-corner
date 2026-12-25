<?php

namespace App\Services\Jobs;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class JobSearchService
{
    public const SOURCES = [
        'all',
        'remotive',
        'jobicy',
        'arbeitnow',
        'remoteok',
        'himalayas',
        'weworkremotely',
        'workingnomads',
        'duckduckgo',
        'serper',
        'tavily',
    ];

    /**
     * Search free public job APIs and web search in parallel.
     *
     * @return array{
     *     jobs: array<int, array<string, mixed>>,
     *     sources: array<string, int>,
     *     errors: array<int, string>,
     *     cached: bool
     * }
     */
    public function search(
        string $keywords,
        ?string $location = null,
        bool $remoteOnly = false,
        string $source = 'all',
        int $limit = 30,
        bool $forceRefresh = false
    ): array {
        $normalizedKeywords = trim($keywords);
        $normalizedLocation = trim((string) $location);
        $normalizedSource = in_array($source, self::SOURCES, true) ? $source : 'all';
        $limit = max(1, min(100, $limit));

        $cacheKey = sprintf(
            'jobs:search:v3:%s:%s:%s:%d:%d',
            $normalizedSource,
            md5(strtolower($normalizedKeywords)),
            md5(strtolower($normalizedLocation)),
            $remoteOnly ? 1 : 0,
            $limit
        );

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        if (Cache::has($cacheKey)) {
            $cached = (array) Cache::get($cacheKey);
            $cached['cached'] = true;

            return $cached;
        }

        $serperKey = trim((string) config('services.serper.key', ''));
        $tavilyKey = trim((string) config('services.tavily.key', ''));

        $activeSources = match ($normalizedSource) {
            'all' => array_values(array_filter([
                'remotive',
                'jobicy',
                'arbeitnow',
                'remoteok',
                'himalayas',
                'weworkremotely',
                'workingnomads',
                'duckduckgo',
                $serperKey !== '' ? 'serper' : null,
                $tavilyKey !== '' ? 'tavily' : null,
            ])),
            default => [$normalizedSource],
        };

        $errors = [];
        $sourceCounts = [];

        if ($normalizedSource === 'serper' && $serperKey === '') {
            return [
                'jobs' => [],
                'sources' => ['serper' => 0],
                'errors' => ['SERPER_API_KEY is not configured in .env.'],
                'cached' => false,
            ];
        }
        if ($normalizedSource === 'tavily' && $tavilyKey === '') {
            return [
                'jobs' => [],
                'sources' => ['tavily' => 0],
                'errors' => ['TAVILY_API_KEY is not configured in .env.'],
                'cached' => false,
            ];
        }

        $tokens = $this->keywordTokens($normalizedKeywords);
        $primaryTag = $tokens[0] ?? 'developer';
        $webQuery = trim($normalizedKeywords.' job'.($remoteOnly ? ' remote' : '').($normalizedLocation !== '' ? ' '.$normalizedLocation : ''));

        $responses = Http::pool(function (Pool $pool) use ($activeSources, $normalizedKeywords, $primaryTag, $webQuery, $serperKey, $tavilyKey) {
            $calls = [];

            if (in_array('remotive', $activeSources, true)) {
                $calls['remotive'] = $pool->as('remotive')
                    ->timeout(12)
                    ->withHeaders(['User-Agent' => 'CalebsCorner/1.0'])
                    ->get('https://remotive.com/api/remote-jobs', [
                        'search' => $normalizedKeywords,
                        'limit' => 30,
                    ]);
            }

            if (in_array('jobicy', $activeSources, true)) {
                $calls['jobicy'] = $pool->as('jobicy')
                    ->timeout(12)
                    ->withHeaders(['User-Agent' => 'CalebsCorner/1.0'])
                    ->get('https://jobicy.com/api/v2/remote-jobs', [
                        'count' => 30,
                        'tag' => $primaryTag,
                    ]);
            }

            if (in_array('arbeitnow', $activeSources, true)) {
                $calls['arbeitnow'] = $pool->as('arbeitnow')
                    ->timeout(12)
                    ->withHeaders(['User-Agent' => 'CalebsCorner/1.0'])
                    ->get('https://www.arbeitnow.com/api/job-board-api');
            }

            if (in_array('remoteok', $activeSources, true)) {
                $calls['remoteok'] = $pool->as('remoteok')
                    ->timeout(12)
                    ->withHeaders(['User-Agent' => 'CalebsCorner/1.0'])
                    ->get('https://remoteok.com/api');
            }

            if (in_array('himalayas', $activeSources, true)) {
                $calls['himalayas'] = $pool->as('himalayas')
                    ->timeout(12)
                    ->withHeaders(['User-Agent' => 'CalebsCorner/1.0'])
                    ->get('https://himalayas.app/jobs/api', [
                        'limit' => 50,
                    ]);
            }

            if (in_array('weworkremotely', $activeSources, true)) {
                $calls['weworkremotely'] = $pool->as('weworkremotely')
                    ->timeout(12)
                    ->withHeaders(['User-Agent' => 'CalebsCorner/1.0'])
                    ->get('https://weworkremotely.com/remote-jobs.rss');
            }

            if (in_array('workingnomads', $activeSources, true)) {
                $calls['workingnomads'] = $pool->as('workingnomads')
                    ->timeout(12)
                    ->withHeaders(['User-Agent' => 'CalebsCorner/1.0'])
                    ->get('https://www.workingnomads.com/api/exposed_jobs/');
            }

            if (in_array('duckduckgo', $activeSources, true)) {
                $calls['duckduckgo'] = $pool->as('duckduckgo')
                    ->timeout(12)
                    ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'])
                    ->get('https://html.duckduckgo.com/html/', [
                        'q' => $webQuery,
                    ]);
            }

            if (in_array('serper', $activeSources, true) && $serperKey !== '') {
                $calls['serper'] = $pool->as('serper')
                    ->timeout(12)
                    ->withHeaders(['X-API-KEY' => $serperKey])
                    ->post('https://google.serper.dev/search', [
                        'q' => $webQuery,
                        'num' => 15,
                    ]);
            }

            if (in_array('tavily', $activeSources, true) && $tavilyKey !== '') {
                $calls['tavily'] = $pool->as('tavily')
                    ->timeout(12)
                    ->post('https://api.tavily.com/search', [
                        'api_key' => $tavilyKey,
                        'query' => $webQuery,
                        'search_depth' => 'basic',
                        'max_results' => 15,
                    ]);
            }

            return $calls;
        });

        $collected = [];

        foreach ($activeSources as $src) {
            $response = $responses[$src] ?? null;
            if (! $response instanceof Response || ! $response->successful()) {
                $errors[] = ucfirst($src).' did not respond in time.';
                $sourceCounts[$src] = 0;

                continue;
            }

            $parsed = match ($src) {
                'remotive' => $this->parseRemotive((array) $response->json('jobs', [])),
                'jobicy' => $this->parseJobicy((array) $response->json('jobs', [])),
                'arbeitnow' => $this->parseArbeitnow((array) $response->json('data', [])),
                'remoteok' => $this->parseRemoteOk((array) $response->json()),
                'himalayas' => $this->parseHimalayas((array) $response->json('jobs', [])),
                'weworkremotely' => $this->parseWeWorkRemotely($response->body()),
                'workingnomads' => $this->parseWorkingNomads((array) $response->json()),
                'duckduckgo' => $this->parseDuckDuckGo($response->body(), $normalizedLocation, $remoteOnly),
                'serper' => $this->parseSerper((array) $response->json('organic', []), $normalizedLocation, $remoteOnly),
                'tavily' => $this->parseTavily((array) $response->json('results', []), $normalizedLocation, $remoteOnly),
                default => [],
            };

            $filtered = in_array($src, ['duckduckgo', 'serper', 'tavily'], true)
                ? $parsed
                : array_values(array_filter(
                    $parsed,
                    fn (array $job) => $this->matchesFilters($job, $tokens, $normalizedLocation, $remoteOnly)
                ));

            // Strip transient full-text search field before returning/caching
            $filtered = array_map(function (array $job): array {
                unset($job['_search_text']);

                return $job;
            }, $filtered);

            $sourceCounts[$src] = count($filtered);
            array_push($collected, ...$filtered);
        }

        // Deduplicate by normalized URL and interleave/sort by newest publication date
        $seen = [];
        $unique = [];
        foreach ($collected as $job) {
            $urlKey = strtolower(rtrim((string) $job['url'], '/'));
            if ($urlKey === '' || isset($seen[$urlKey])) {
                continue;
            }
            $seen[$urlKey] = true;
            $unique[] = $job;
        }

        usort($unique, fn (array $a, array $b) => strcmp((string) ($b['published_at'] ?? ''), (string) ($a['published_at'] ?? '')));

        $result = [
            'jobs' => array_slice($unique, 0, $limit),
            'sources' => $sourceCounts,
            'errors' => $errors,
            'cached' => false,
        ];

        if ($result['jobs'] !== [] || $errors === []) {
            Cache::put($cacheKey, $result, now()->addMinutes(15));
        }

        return $result;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function parseRemotive(array $items): array
    {
        $jobs = [];
        foreach ($items as $item) {
            if (empty($item['url']) || empty($item['title'])) {
                continue;
            }
            $fullText = $this->stripToPlainText((string) ($item['description'] ?? ''));
            $jobs[] = [
                'title' => trim((string) $item['title']),
                'company' => trim((string) ($item['company_name'] ?? 'Unknown Company')),
                'location' => trim((string) ($item['candidate_required_location'] ?? 'Remote')) ?: 'Remote',
                'url' => trim((string) $item['url']),
                'source' => 'remotive',
                'remote' => true,
                'job_type' => trim((string) ($item['job_type'] ?? '')),
                'salary' => trim((string) ($item['salary'] ?? '')),
                'tags' => array_values(array_slice(array_filter(array_map('strval', (array) ($item['tags'] ?? []))), 0, 5)),
                'published_at' => $this->normalizeDate($item['publication_date'] ?? null),
                'summary' => $this->excerpt($fullText),
                '_search_text' => $fullText,
            ];
        }

        return $jobs;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function parseJobicy(array $items): array
    {
        $jobs = [];
        foreach ($items as $item) {
            if (empty($item['url']) || empty($item['jobTitle'])) {
                continue;
            }
            $rawTypes = (array) ($item['jobType'] ?? []);
            $rawTags = array_merge((array) ($item['jobIndustry'] ?? []), $rawTypes);
            $summaryText = $this->stripToPlainText((string) ($item['jobExcerpt'] ?? $item['jobDescription'] ?? ''));
            $fullText = $this->stripToPlainText((string) ($item['jobDescription'] ?? $item['jobExcerpt'] ?? ''));
            $jobs[] = [
                'title' => html_entity_decode(trim((string) $item['jobTitle']), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'company' => html_entity_decode(trim((string) ($item['companyName'] ?? 'Unknown Company')), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'location' => trim((string) ($item['jobGeo'] ?? 'Remote')) ?: 'Remote',
                'url' => trim((string) $item['url']),
                'source' => 'jobicy',
                'remote' => true,
                'job_type' => implode(', ', array_filter(array_map('strval', $rawTypes))),
                'salary' => '',
                'tags' => array_values(array_slice(array_filter(array_map('strval', $rawTags)), 0, 5)),
                'published_at' => $this->normalizeDate($item['pubDate'] ?? null),
                'summary' => $this->excerpt($summaryText),
                '_search_text' => $fullText,
            ];
        }

        return $jobs;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function parseArbeitnow(array $items): array
    {
        $jobs = [];
        foreach ($items as $item) {
            if (empty($item['url']) || empty($item['title'])) {
                continue;
            }
            $isRemote = (bool) ($item['remote'] ?? false);
            $location = trim((string) ($item['location'] ?? ''));
            if ($location === '' && $isRemote) {
                $location = 'Remote';
            }
            $published = isset($item['created_at']) && is_numeric($item['created_at'])
                ? gmdate('Y-m-d', (int) $item['created_at'])
                : $this->normalizeDate($item['created_at'] ?? null);
            $fullText = $this->stripToPlainText((string) ($item['description'] ?? ''));

            $jobs[] = [
                'title' => trim((string) $item['title']),
                'company' => trim((string) ($item['company_name'] ?? 'Unknown Company')),
                'location' => $location ?: 'Unspecified',
                'url' => trim((string) $item['url']),
                'source' => 'arbeitnow',
                'remote' => $isRemote,
                'job_type' => implode(', ', array_filter(array_map('strval', (array) ($item['job_types'] ?? [])))),
                'salary' => '',
                'tags' => array_values(array_slice(array_filter(array_map('strval', (array) ($item['tags'] ?? []))), 0, 5)),
                'published_at' => $published,
                'summary' => $this->excerpt($fullText),
                '_search_text' => $fullText,
            ];
        }

        return $jobs;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function parseSerper(array $items, string $location, bool $remoteOnly): array
    {
        $jobs = [];
        foreach ($items as $item) {
            $url = trim((string) ($item['link'] ?? ''));
            $title = trim((string) ($item['title'] ?? ''));
            if ($url === '' || $title === '') {
                continue;
            }
            $host = preg_replace('/^www\./i', '', (string) parse_url($url, PHP_URL_HOST)) ?: 'Web';
            $jobs[] = [
                'title' => $title,
                'company' => $host,
                'location' => $location !== '' ? $location : ($remoteOnly ? 'Remote' : 'Web'),
                'url' => $url,
                'source' => 'serper',
                'remote' => $remoteOnly,
                'job_type' => '',
                'salary' => '',
                'tags' => [],
                'published_at' => $this->normalizeDate($item['date'] ?? null),
                'summary' => $this->excerpt($this->stripToPlainText((string) ($item['snippet'] ?? ''))),
            ];
        }

        return $jobs;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function parseTavily(array $items, string $location, bool $remoteOnly): array
    {
        $jobs = [];
        foreach ($items as $item) {
            $url = trim((string) ($item['url'] ?? ''));
            $title = trim((string) ($item['title'] ?? ''));
            if ($url === '' || $title === '') {
                continue;
            }
            $host = preg_replace('/^www\./i', '', (string) parse_url($url, PHP_URL_HOST)) ?: 'Web';
            $jobs[] = [
                'title' => $title,
                'company' => $host,
                'location' => $location !== '' ? $location : ($remoteOnly ? 'Remote' : 'Web'),
                'url' => $url,
                'source' => 'tavily',
                'remote' => $remoteOnly,
                'job_type' => '',
                'salary' => '',
                'tags' => [],
                'published_at' => $this->normalizeDate($item['published_date'] ?? null),
                'summary' => $this->excerpt($this->stripToPlainText((string) ($item['content'] ?? ''))),
            ];
        }

        return $jobs;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function parseRemoteOk(array $items): array
    {
        $jobs = [];
        foreach ($items as $item) {
            if (! is_array($item) || empty($item['url']) || empty($item['position'])) {
                continue;
            }
            $salaryMin = isset($item['salary_min']) && is_numeric($item['salary_min']) ? (int) $item['salary_min'] : 0;
            $salaryMax = isset($item['salary_max']) && is_numeric($item['salary_max']) ? (int) $item['salary_max'] : 0;
            $salary = '';
            if ($salaryMin > 0 && $salaryMax > 0) {
                $salary = '$'.number_format($salaryMin).' - $'.number_format($salaryMax);
            } elseif ($salaryMin > 0) {
                $salary = '$'.number_format($salaryMin).'+';
            }

            $fullText = $this->stripToPlainText((string) ($item['description'] ?? ''));
            $jobs[] = [
                'title' => trim((string) $item['position']),
                'company' => trim((string) ($item['company'] ?? 'Unknown Company')) ?: 'Unknown Company',
                'location' => trim((string) ($item['location'] ?? 'Remote')) ?: 'Remote',
                'url' => trim((string) $item['url']),
                'source' => 'remoteok',
                'remote' => true,
                'job_type' => '',
                'salary' => $salary,
                'tags' => array_values(array_slice(array_filter(array_map('strval', (array) ($item['tags'] ?? []))), 0, 5)),
                'published_at' => $this->normalizeDate($item['date'] ?? null),
                'summary' => $this->excerpt($fullText),
                '_search_text' => $fullText,
            ];
        }

        return $jobs;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function parseHimalayas(array $items): array
    {
        $jobs = [];
        foreach ($items as $item) {
            $url = trim((string) ($item['applicationLink'] ?? $item['guid'] ?? ''));
            $title = trim((string) ($item['title'] ?? ''));
            if ($url === '' || $title === '') {
                continue;
            }
            $locList = array_filter(array_map('strval', (array) ($item['locationRestrictions'] ?? [])));
            $location = $locList !== [] ? implode(', ', array_slice($locList, 0, 3)) : 'Worldwide';
            $minSal = isset($item['minSalary']) && is_numeric($item['minSalary']) ? (int) $item['minSalary'] : 0;
            $maxSal = isset($item['maxSalary']) && is_numeric($item['maxSalary']) ? (int) $item['maxSalary'] : 0;
            $currency = trim((string) ($item['currency'] ?? 'USD')) ?: 'USD';
            $salary = ($minSal > 0 && $maxSal > 0) ? "{$currency} ".number_format($minSal).' - '.number_format($maxSal) : '';
            $pubDate = isset($item['pubDate']) && is_numeric($item['pubDate'])
                ? gmdate('Y-m-d', (int) $item['pubDate'])
                : $this->normalizeDate($item['pubDate'] ?? null);
            $fullText = $this->stripToPlainText((string) ($item['description'] ?? $item['excerpt'] ?? ''));

            $jobs[] = [
                'title' => $title,
                'company' => trim((string) ($item['companyName'] ?? 'Unknown Company')) ?: 'Unknown Company',
                'location' => $location,
                'url' => $url,
                'source' => 'himalayas',
                'remote' => true,
                'job_type' => trim((string) ($item['employmentType'] ?? '')),
                'salary' => $salary,
                'tags' => array_values(array_slice(array_filter(array_map('strval', (array) ($item['categories'] ?? []))), 0, 5)),
                'published_at' => $pubDate,
                'summary' => $this->excerpt($this->stripToPlainText((string) ($item['excerpt'] ?? $fullText))),
                '_search_text' => $fullText,
            ];
        }

        return $jobs;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parseWeWorkRemotely(string $xmlBody): array
    {
        if (trim($xmlBody) === '') {
            return [];
        }

        $prev = libxml_use_internal_errors(true);
        $xml = @simplexml_load_string($xmlBody);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $xml || ! isset($xml->channel->item)) {
            return [];
        }

        $jobs = [];
        foreach ($xml->channel->item as $item) {
            $rawTitle = trim((string) $item->title);
            $url = trim((string) $item->link);
            if ($rawTitle === '' || $url === '') {
                continue;
            }

            $company = 'Unknown Company';
            $title = $rawTitle;
            if (str_contains($rawTitle, ':')) {
                [$coPart, $titlePart] = explode(':', $rawTitle, 2);
                if (trim($coPart) !== '' && trim($titlePart) !== '') {
                    $company = trim($coPart);
                    $title = trim($titlePart);
                }
            }

            $fullText = $this->stripToPlainText((string) $item->description);
            $region = trim((string) ($item->region ?? ''));
            $category = trim((string) ($item->category ?? ''));

            $jobs[] = [
                'title' => $title,
                'company' => $company,
                'location' => $region !== '' ? $region : 'Remote',
                'url' => $url,
                'source' => 'weworkremotely',
                'remote' => true,
                'job_type' => '',
                'salary' => '',
                'tags' => $category !== '' ? [$category] : [],
                'published_at' => $this->normalizeDate((string) $item->pubDate),
                'summary' => $this->excerpt($fullText),
                '_search_text' => $fullText,
            ];
        }

        return $jobs;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function parseWorkingNomads(array $items): array
    {
        $jobs = [];
        foreach ($items as $item) {
            if (! is_array($item) || empty($item['url']) || empty($item['title'])) {
                continue;
            }
            $rawTags = $item['tags'] ?? [];
            $tags = is_string($rawTags)
                ? array_values(array_filter(array_map('trim', explode(',', $rawTags))))
                : array_values(array_filter(array_map('strval', (array) $rawTags)));
            $fullText = $this->stripToPlainText((string) ($item['description'] ?? ''));

            $jobs[] = [
                'title' => trim((string) $item['title']),
                'company' => trim((string) ($item['company_name'] ?? 'Unknown Company')) ?: 'Unknown Company',
                'location' => trim((string) ($item['location'] ?? 'Remote')) ?: 'Remote',
                'url' => trim((string) $item['url']),
                'source' => 'workingnomads',
                'remote' => true,
                'job_type' => trim((string) ($item['category_name'] ?? '')),
                'salary' => '',
                'tags' => array_slice($tags, 0, 5),
                'published_at' => $this->normalizeDate($item['pub_date'] ?? null),
                'summary' => $this->excerpt($fullText),
                '_search_text' => $fullText,
            ];
        }

        return $jobs;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parseDuckDuckGo(string $html, string $location, bool $remoteOnly): array
    {
        if (trim($html) === '') {
            return [];
        }

        preg_match_all('/<a[^>]+class="[^"]*result__a[^"]*"[^>]+href="([^"]+)"[^>]*>(.*?)<\/a>/is', $html, $links, PREG_SET_ORDER);
        preg_match_all('/<a[^>]+class="[^"]*result__snippet[^"]*"[^>]*>(.*?)<\/a>/is', $html, $snippets);

        $jobs = [];
        foreach ($links as $idx => $match) {
            $rawHref = html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $url = $rawHref;
            if (str_contains($rawHref, 'uddg=')) {
                parse_str((string) parse_url($rawHref, PHP_URL_QUERY), $qs);
                if (! empty($qs['uddg'])) {
                    $url = (string) $qs['uddg'];
                }
            } elseif (str_starts_with($rawHref, '//')) {
                $url = 'https:'.$rawHref;
            }

            if (filter_var($url, FILTER_VALIDATE_URL) === false) {
                continue;
            }

            $title = trim($this->stripToPlainText($match[2]));
            if ($title === '') {
                continue;
            }

            $host = preg_replace('/^www\./i', '', (string) parse_url($url, PHP_URL_HOST)) ?: 'Web';
            $snippet = $this->stripToPlainText((string) ($snippets[1][$idx] ?? ''));

            $jobs[] = [
                'title' => $title,
                'company' => $host,
                'location' => $location !== '' ? $location : ($remoteOnly ? 'Remote' : 'Web'),
                'url' => $url,
                'source' => 'duckduckgo',
                'remote' => $remoteOnly,
                'job_type' => '',
                'salary' => '',
                'tags' => [],
                'published_at' => null,
                'summary' => $this->excerpt($snippet),
            ];
        }

        return array_slice($jobs, 0, 15);
    }

    /**
     * @param  array<string, mixed>  $job
     * @param  array<int, string>  $tokens
     */
    private function matchesFilters(array $job, array $tokens, string $location, bool $remoteOnly): bool
    {
        if ($remoteOnly && empty($job['remote'])) {
            return false;
        }

        if ($location !== '') {
            $jobLoc = strtolower((string) ($job['location'] ?? ''));
            $needle = strtolower($location);
            $matchedLocation = str_contains($jobLoc, $needle);

            if (! $matchedLocation && ! empty($job['remote'])) {
                if (preg_match('/\b(worldwide|anywhere|global)\b/i', $jobLoc) === 1) {
                    $matchedLocation = true;
                } elseif ($this->isAfricanLocation($location) && preg_match('/\b(africa|emea)\b/i', $jobLoc) === 1) {
                    $matchedLocation = true;
                }
            }

            if (! $matchedLocation) {
                return false;
            }
        }

        if ($tokens !== []) {
            $haystack = strtolower(implode(' ', [
                $job['title'],
                $job['company'],
                $job['location'],
                $job['job_type'],
                implode(' ', (array) ($job['tags'] ?? [])),
                (string) ($job['_search_text'] ?? $job['summary']),
            ]));

            foreach ($tokens as $token) {
                if (! str_contains($haystack, $token)) {
                    return false;
                }
            }
        }

        return true;
    }

    private function isAfricanLocation(string $location): bool
    {
        $needle = strtolower(trim($location));
        if ($needle === '') {
            return false;
        }

        $africanCountries = [
            'algeria', 'angola', 'benin', 'botswana', 'burkina faso', 'burundi',
            'cabo verde', 'cape verde', 'cameroon', 'central african republic', 'chad',
            'comoros', 'congo', 'democratic republic of the congo', 'drc', 'djibouti',
            'egypt', 'equatorial guinea', 'eritrea', 'eswatini', 'swaziland', 'ethiopia',
            'gabon', 'gambia', 'ghana', 'guinea', 'guinea-bissau', 'ivory coast',
            'cote d\'ivoire', 'kenya', 'lesotho', 'liberia', 'libya', 'madagascar',
            'malawi', 'mali', 'mauritania', 'mauritius', 'morocco', 'mozambique',
            'namibia', 'niger', 'nigeria', 'rwanda', 'sao tome and principe',
            'senegal', 'seychelles', 'sierra leone', 'somalia', 'south africa',
            'south sudan', 'sudan', 'tanzania', 'togo', 'tunisia', 'uganda',
            'zambia', 'zimbabwe', 'africa',
        ];

        foreach ($africanCountries as $country) {
            if ($needle === $country || str_contains($needle, $country)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    private function keywordTokens(string $keywords): array
    {
        $parts = preg_split('/[\s,]+/', strtolower(trim($keywords))) ?: [];

        return array_values(array_unique(array_filter(
            $parts,
            fn (string $word) => strlen($word) >= 2
        )));
    }

    private function stripToPlainText(string $html): string
    {
        $text = preg_replace('/<(script|style)[^>]*>.*?<\/\1>/is', ' ', $html) ?? $html;
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    private function excerpt(string $plainText): string
    {
        return mb_strlen($plainText) > 500 ? mb_substr($plainText, 0, 497).'...' : $plainText;
    }

    private function normalizeDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }
        $ts = strtotime($value);

        return $ts ? gmdate('Y-m-d', $ts) : null;
    }
}
