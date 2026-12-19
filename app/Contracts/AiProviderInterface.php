<?php

namespace App\Contracts;

interface AiProviderInterface
{
    public function name(): string;

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $options
     */
    public function chat(array $messages, array $options = []): string;
}
