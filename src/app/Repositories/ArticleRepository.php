<?php

namespace App\Repositories;

use App\Models\Article;

class ArticleRepository
{
    /**
     * Find article by ID.
     */
    public function findById(int $id): ?Article
    {
        return Article::with(['source', 'category'])->find($id);
    }

    /**
     * Create or update article.
     */
    public function createOrUpdate(array $data): Article
    {
        return Article::updateOrCreate(
            ['external_id' => $data['external_id']],
            $data
        );
    }
}
