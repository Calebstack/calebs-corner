<?php

namespace App\Contracts;

interface JobSourceInterface
{
    /**
     * Extract structured job listing fields from the given input (e.g. URL).
     *
     * @return array{title: ?string, company: ?string, location: ?string, description: ?string, url: string, source: string}
     */
    public function fetch(string $input): array;
}
