<?php

namespace App\Console\Commands;

use App\Models\BlogBuilderPost;
use App\Models\BlogCategory;
use App\Models\User;
use App\Services\Articles\Article01NPlusOne;
use App\Services\Articles\Article02ApiAuthSanctumJwt;
use App\Services\Articles\Article03QueueJobs;
use App\Services\Articles\Article04EloquentMemory;
use App\Services\Articles\Article05MiddlewareLifecycle;
use App\Services\Articles\Article06SecureFileUploads;
use App\Services\Articles\Article07WebhookSignatures;
use App\Services\Articles\Article08PhpFibers;
use App\Services\Articles\Article09DynamicXmlSitemap;
use App\Services\Articles\Article10SsrfPrevention;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateEngineeringArticlesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'blog:generate-engineering-articles {--dry-run : Run validation and calculations without database insertion}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate and store 10 comprehensive, original engineering articles in the database as drafts.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting generation of 10 engineering articles...');

        $articleClasses = [
            Article01NPlusOne::class,
            Article02ApiAuthSanctumJwt::class,
            Article03QueueJobs::class,
            Article04EloquentMemory::class,
            Article05MiddlewareLifecycle::class,
            Article06SecureFileUploads::class,
            Article07WebhookSignatures::class,
            Article08PhpFibers::class,
            Article09DynamicXmlSitemap::class,
            Article10SsrfPrevention::class,
        ];

        // 1. Resolve Author User (prefer admin user)
        $author = User::where('is_admin', true)->first()
            ?? User::find(9)
            ?? User::first();

        if (! $author) {
            $this->error('No valid user found to assign as author. Please seed or create a user first.');
            return self::FAILURE;
        }

        // 2. Resolve Category (Tech)
        $category = BlogCategory::where('slug', 'tech')->first()
            ?? BlogCategory::firstOrCreate(
                ['slug' => 'tech'],
                ['name' => 'Tech', 'description' => 'Software engineering, developer guides, and architecture insights.']
            );

        $isDryRun = (bool) $this->option('dry-run');
        $results = [];
        $existingCount = 0;

        // Verify duplicates before transaction
        foreach ($articleClasses as $class) {
            $instance = new $class();
            $data = $instance->get();

            if (BlogBuilderPost::where('slug', $data['slug'])->exists()) {
                $this->warn("Article with slug [{$data['slug']}] already exists in database. Skipping duplicate.");
                $existingCount++;
            }
        }

        if ($existingCount > 0 && ! $isDryRun) {
            $this->warn("Found {$existingCount} existing articles. Only new unique articles will be stored.");
        }

        DB::beginTransaction();

        try {
            foreach ($articleClasses as $class) {
                $instance = new $class();
                $data = $instance->get();

                $wordCount = str_word_count(strip_tags($data['html']));
                $readingTime = max(1, (int) ceil($wordCount / 200));

                $existingPost = BlogBuilderPost::where('slug', $data['slug'])->first();

                if ($existingPost) {
                    $results[] = [
                        'id' => $existingPost->id,
                        'title' => $existingPost->title,
                        'slug' => $existingPost->slug,
                        'words' => $wordCount,
                        'reading_time' => "{$readingTime} min",
                        'status' => $existingPost->status,
                        'note' => 'Existing Record (Kept Intact)',
                    ];
                    continue;
                }

                if ($isDryRun) {
                    $results[] = [
                        'id' => 'DRY-RUN',
                        'title' => $data['title'],
                        'slug' => $data['slug'],
                        'words' => $wordCount,
                        'reading_time' => "{$readingTime} min",
                        'status' => 'draft',
                        'note' => 'Validated (Not Saved)',
                    ];
                    continue;
                }

                // Create new Eloquent post
                $post = new BlogBuilderPost();
                $post->user_id = $author->id;
                $post->category_id = $category->id;
                $post->title = $data['title'];
                $post->slug = $data['slug'];
                $post->excerpt = $data['excerpt'];
                $post->html = $data['html'];
                $post->css = null;
                $post->js = null;
                $post->featured_image = null;
                $post->seo_title = $data['seo_title'];
                $post->meta_description = $data['meta_description'];
                $post->canonical_url = $data['canonical_url'];
                $post->og_image = null;
                $post->keywords = $data['keywords'];
                $post->reading_time = $readingTime;
                $post->schema_type = 'Article';
                $post->settings = ['preview' => 'desktop'];
                $post->views = 0;
                $post->is_featured = false;
                $post->status = 'draft'; // Strictly DRAFT
                $post->published_at = null; // Strictly NULL for drafts
                $post->save();

                $results[] = [
                    'id' => $post->id,
                    'title' => $post->title,
                    'slug' => $post->slug,
                    'words' => $wordCount,
                    'reading_time' => "{$readingTime} min",
                    'status' => $post->status,
                    'note' => 'Newly Created Draft',
                ];
            }

            if (! $isDryRun) {
                DB::commit();
                $this->info('Database transaction committed successfully.');
            } else {
                DB::rollBack();
                $this->info('Dry-run completed. Zero database changes made.');
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Exception encountered during article generation: ' . $e->getMessage());
            $this->error($e->getTraceAsString());
            return self::FAILURE;
        }

        $this->table(
            ['ID', 'Title', 'Slug', 'Words', 'Read Time', 'Status', 'Note'],
            $results
        );

        return self::SUCCESS;
    }
}
