<?php

namespace App\Contracts;

interface NewsApiInterface
{
    /**
     * Fetch articles from the news source.
     *
     * @param array $params Query parameters
     * @return array
     */
    public function fetchArticles(array $params = []): array;

    /**
     * Get the source name/identifier.
     *
     * @return string
     */
    public function getSourceName(): string;

    /**
     * Transform API response to standardized format.
     *
     * @param array $data
     * @return array
     */
    public function transformArticles(array $data): array;
}
