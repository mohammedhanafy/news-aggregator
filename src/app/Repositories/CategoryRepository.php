<?php

namespace App\Repositories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;

class CategoryRepository
{
    /**
     * Get all categories.
     */
    public function getAll(): Collection
    {
        return Category::all();
    }

    /**
     * Find category by slug.
     */
    public function findBySlug(string $slug): ?Category
    {
        return Category::where('slug', $slug)->first();
    }

    /**
     * Create or update category.
     */
    public function createOrUpdate(array $data): Category
    {
        return Category::updateOrCreate(
            ['slug' => $data['slug']],
            $data
        );
    }
}
