<?php

namespace App\Services\Jobs;

use App\Contracts\JobSourceInterface;
use App\Services\AiRouter;
use App\Services\WebPageFetcher;

class UrlJobSource implements JobSourceInterface
{
    public function __construct(
        private WebPageFetcher $fetcher,
        private AiRouter $router
    ) {}

    public function fetch(string $input): array
    {
        $text = $this->fetcher->fetchText($input);

        $extraction = $this->router->extractJson([
            [
                'role' => 'system',
                'content' => 'Extract job listing details from the provided webpage text. Return ONLY JSON with keys: title, company, location, description. Use null for missing values.',
            ],
            [
                'role' => 'user',
                'content' => "URL: {$input}\n\nPage text:\n{$text}",
            ],
        ]);

        if (! is_array($extraction['result'])) {
            throw new \RuntimeException($extraction['error'] ?? 'Could not extract job details from the URL.');
        }

        $data = $extraction['result'];

        return [
            'title' => isset($data['title']) ? trim((string) $data['title']) : null,
            'company' => isset($data['company']) ? trim((string) $data['company']) : null,
            'location' => isset($data['location']) ? trim((string) $data['location']) : null,
            'description' => isset($data['description']) ? trim((string) $data['description']) : null,
            'url' => $input,
            'source' => 'url_extract',
        ];
    }
}
