<?php

namespace App\Repositories;

use App\Models\Source;
use Illuminate\Database\Eloquent\Collection;

class SourceRepository
{
    /**
     * Get all sources.
     */
    public function getAll(): Collection
    {
        return Source::all();
    }

    /**
     * Find source by type.
     */
    public function findByType(string $type): ?Source
    {
        return Source::where('type', $type)->first();
    }

    /**
     * Create or update source.
     */
    public function createOrUpdate(array $data): Source
    {
        return Source::updateOrCreate(
            ['slug' => $data['slug']],
            $data
        );
    }
}
