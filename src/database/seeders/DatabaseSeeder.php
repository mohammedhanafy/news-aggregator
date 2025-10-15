<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Source;
use App\Models\Category;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed Categories
        $categories = [
            ['name' => 'General', 'slug' => 'general', 'description' => 'General news and updates'],
            ['name' => 'Technology', 'slug' => 'technology', 'description' => 'Technology and innovation news'],
            ['name' => 'Business', 'slug' => 'business', 'description' => 'Business and economic news'],
            ['name' => 'Sports', 'slug' => 'sports', 'description' => 'Sports news and updates'],
            ['name' => 'Entertainment', 'slug' => 'entertainment', 'description' => 'Entertainment and celebrity news'],
            ['name' => 'Health', 'slug' => 'health', 'description' => 'Health and wellness news'],
            ['name' => 'Science', 'slug' => 'science', 'description' => 'Science and research news'],
            ['name' => 'Politics', 'slug' => 'politics', 'description' => 'Political news and analysis'],
            ['name' => 'World', 'slug' => 'world', 'description' => 'International news'],
            ['name' => 'US', 'slug' => 'us', 'description' => 'United States news'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }

        $this->command->info('Categories seeded successfully!');

        // Seed Sources
        $sources = [
            [
                'name' => 'NewsAPI',
                'slug' => 'newsapi',
                'type' => 'newsapi',
                'url' => 'https://newsapi.org',
                'description' => 'NewsAPI provides access to articles from over 70,000 news sources worldwide',
                'is_active' => true,
            ],
            [
                'name' => 'The Guardian',
                'slug' => 'the-guardian',
                'type' => 'guardian',
                'url' => 'https://www.theguardian.com',
                'description' => 'The Guardian is a British daily newspaper with a global online presence',
                'is_active' => true,
            ],
            [
                'name' => 'The New York Times',
                'slug' => 'the-new-york-times',
                'type' => 'nyt',
                'url' => 'https://www.nytimes.com',
                'description' => 'The New York Times is an American newspaper with worldwide influence',
                'is_active' => true,
            ],
        ];

        foreach ($sources as $source) {
            Source::updateOrCreate(
                ['slug' => $source['slug']],
                $source
            );
        }

        $this->command->info('Sources seeded successfully!');
    }
}
