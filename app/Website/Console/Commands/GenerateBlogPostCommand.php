<?php

namespace App\Website\Console\Commands;

use App\Cms\Models\BlogPost;
use App\Cms\Models\BlogTopic;
use App\Core\Ai\ClaudeBlogService;
use Database\Seeders\BlogTopicsSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

class GenerateBlogPostCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'blog:generate 
                            {--dry-run : Print generated post details only without writing to database or LinkedIn}
                            {--publish : Publish the post immediately upon generation}
                            {--topic= : Specify a custom topic instead of picking from the database}
                            {--allow-mock : Allow realistic mock generation when Anthropic API key is not configured}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate an SEO-optimized blog post with Claude and queue or draft LinkedIn caption';

    /**
     * Execute the console command.
     */
    public function handle(ClaudeBlogService $claudeService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $publish = (bool) $this->option('publish');
        $customTopic = $this->option('topic');
        $allowMock = (bool) $this->option('allow-mock');

        $this->info("=================================================");
        $this->info("   Housing365 Automated Blog Generator (Claude)  ");
        $this->info("=================================================");

        // 1. Ensure blog topics exist
        if (BlogTopic::count() === 0) {
            $this->comment("Blog topics table is empty. Pre-loading 40+ topics from config/blog_topics.php...");
            (new BlogTopicsSeeder())->run();
        }

        // 2. Select topic
        $topicModel = null;
        if (!empty($customTopic)) {
            $topic = trim($customTopic);
            $topicModel = BlogTopic::firstOrCreate(
                ['topic' => $topic],
                ['category' => 'Rental Guide', 'is_used' => false]
            );
            $this->line("Using custom topic: <comment>{$topic}</comment>");
        } else {
            $topicModel = BlogTopic::where('is_used', false)->orderBy('id')->first();

            if (!$topicModel) {
                $this->warn("All pre-loaded blog topics have already been used!");
                if ($this->confirm("Would you like to reset used status on existing topics to allow recycling?", false)) {
                    BlogTopic::query()->update(['is_used' => false, 'used_at' => null]);
                    $topicModel = BlogTopic::orderBy('id')->first();
                } else {
                    $this->error("No available topic found. Use --topic=\"Your Topic\" to generate with a custom topic.");
                    return Command::FAILURE;
                }
            }

            $topic = $topicModel->topic;
            $this->line("Selected topic [ID: {$topicModel->id} | {$topicModel->category}]: <comment>{$topic}</comment>");
        }

        // 3. Call Claude Blog Service
        $this->info("Requesting content generation from Claude (model: " . config('services.anthropic.model', 'claude-sonnet-5-5') . ")...");

        try {
            $generated = $claudeService->generate($topic, [
                'allow_mock' => $allowMock || empty(config('services.anthropic.key')),
            ]);
        } catch (Throwable $e) {
            $this->error("Generation failed: " . $e->getMessage());
            return Command::FAILURE;
        }

        // 4. Handle Dry Run
        if ($dryRun) {
            $this->newLine();
            $this->warn(">>> DRY RUN MODE ACTIVATED (No database writes or LinkedIn actions) <<<");
            $this->table(
                ['Field', 'Content Preview'],
                [
                    ['Title', $generated['title']],
                    ['Slug', $generated['slug']],
                    ['Meta Description', $generated['meta_description'] . ' (' . strlen($generated['meta_description']) . ' chars)'],
                    ['Category', $topicModel?->category ?? 'Rental Guide'],
                    ['Excerpt', Str::limit($generated['excerpt'], 140)],
                    ['Tags', implode(', ', (array) $generated['tags'])],
                    ['Body Length', strlen($generated['body']) . ' characters (~' . str_word_count(strip_tags($generated['body'])) . ' words)'],
                    ['Will Publish', $publish ? 'Yes' : 'No (Draft)'],
                ]
            );

            $this->newLine();
            $this->info("LinkedIn Caption Preview:");
            $this->line($generated['linkedin_caption']);
            $this->newLine();

            $this->info("Dry run finished successfully. Pass without --dry-run to commit to database.");
            return Command::SUCCESS;
        }

        // 5. Save to database
        $post = BlogPost::create([
            'title' => $generated['title'],
            'slug' => $generated['slug'],
            'meta_description' => $generated['meta_description'],
            'excerpt' => $generated['excerpt'],
            'body' => $generated['body'],
            'content' => $generated['body'],
            'category' => $topicModel?->category ?? 'Rental Guide',
            'tags' => $generated['tags'],
            'author_name' => 'Housing365 Editorial',
            'read_time' => max(3, ceil(str_word_count(strip_tags($generated['body'])) / 220)) . ' min read',
            'is_published' => $publish,
            'published_at' => $publish ? now() : null,
            'linkedin_caption' => $generated['linkedin_caption'],
            'linkedin_status' => 'draft',
        ]);

        // 6. Mark topic as used
        if ($topicModel) {
            $topicModel->update([
                'is_used' => true,
                'used_at' => now(),
                'blog_post_id' => $post->id,
            ]);
        }

        $this->newLine();
        $this->info("SUCCESS! Blog post created [ID: {$post->id}]");
        $this->table(
            ['Property', 'Value'],
            [
                ['Post ID', $post->id],
                ['Title', $post->title],
                ['Slug', $post->slug],
                ['Status', $post->is_published ? 'Published' : 'Draft'],
                ['Public URL', url("/blog/{$post->slug}")],
                ['Admin Edit URL', url("/admin/blog-posts/{$post->id}/edit")],
                ['Topic Marked Used', $topicModel ? "Yes (Topic ID: {$topicModel->id})" : 'N/A'],
                ['LinkedIn Status', $post->linkedin_status],
            ]
        );

        return Command::SUCCESS;
    }
}
