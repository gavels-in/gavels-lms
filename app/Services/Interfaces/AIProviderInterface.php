<?php

namespace App\Services\Interfaces;

interface AIProviderInterface
{
    /**
     * Generate a response based on a prompt.
     *
     * @param string $prompt
     * @return array
     */
    public function generate(string $prompt): array;
}
