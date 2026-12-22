<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Cms\Models\BlogTopic;

class BlogTopicsSeeder extends Seeder
{
    public function run(): void
    {
        $topics = config('blog_topics.topics', []);

        foreach ($topics as $item) {
            BlogTopic::firstOrCreate(
                ['topic' => $item['topic']],
                [
                    'category' => $item['category'] ?? 'Rental Guide',
                    'is_used' => false,
                    'used_at' => null,
                ]
            );
        }
    }
}
