<?php

namespace Tests\Feature;

use App\Models\BlogBuilderPost;
use App\Models\BlogCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EngineeringArticlesDraftStorageTest extends TestCase
{
    use RefreshDatabase;

    protected User $author;
    protected BlogCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = User::create([
            'name' => 'Brijesh Verma',
            'email' => 'author_eng@example.com',
            'password' => bcrypt('password123'),
            'is_admin' => true,
        ]);

        $this->category = BlogCategory::create([
            'name' => 'Tech',
            'slug' => 'tech',
            'description' => 'Software engineering insights and developer guides.',
        ]);
    }

    /**
     * Test that the Artisan command generates all 10 articles with draft status.
     */
    public function test_artisan_command_generates_ten_draft_engineering_articles(): void
    {
        $this->artisan('blog:generate-engineering-articles')
            ->assertExitCode(0);

        $this->assertEquals(10, BlogBuilderPost::count());

        $expectedSlugs = [
            'laravel-n-plus-1-query-problem-detect-debug-optimize',
            'laravel-api-authentication-sanctum-vs-jwt',
            'laravel-queue-jobs-retry-timeout-failed-job-handling',
            'laravel-eloquent-memory-optimization-practical-techniques',
            'laravel-middleware-execution-order-request-lifecycle',
            'secure-file-uploads-laravel-validation-security',
            'laravel-webhook-signature-verification-implementation',
            'php-83-fibers-explained-practical-examples',
            'building-dynamic-xml-sitemap-laravel',
            'preventing-ssrf-attacks-php-applications',
        ];

        foreach ($expectedSlugs as $slug) {
            $post = BlogBuilderPost::where('slug', $slug)->first();
            $this->assertNotNull($post, "Expected article with slug [{$slug}] not found.");
            $this->assertEquals('draft', $post->status);
            $this->assertNull($post->published_at);
            $this->assertEquals($this->author->id, $post->user_id);
            $this->assertEquals($this->category->id, $post->category_id);
            $this->assertNotEmpty($post->html);
            $this->assertNotEmpty($post->seo_title);
            $this->assertNotEmpty($post->meta_description);
            $this->assertStringContainsString("cypherlab.in/blog/{$slug}", $post->resolveCanonicalUrl());

            // Test view rendering
            $view = view('frontend.blog.show', compact('post'))->render();
            $this->assertStringContainsString($post->title, $view);
            $this->assertStringContainsString($post->resolveCanonicalUrl(), $view);
        }
    }

    /**
     * Test that draft articles do NOT leak to the public XML sitemap.
     */
    public function test_draft_articles_do_not_leak_to_sitemap(): void
    {
        $this->artisan('blog:generate-engineering-articles')->assertExitCode(0);

        $response = $this->get('/sitemap.xml');
        $response->assertStatus(200);

        $content = $response->getContent();

        $posts = BlogBuilderPost::all();
        foreach ($posts as $post) {
            $this->assertStringNotContainsString(
                "<loc>{$post->resolveCanonicalUrl()}</loc>",
                $content,
                "Draft article [{$post->slug}] leaked to sitemap.xml!"
            );
        }
    }

    /**
     * Test that draft articles do NOT appear in the public blog feed.
     */
    public function test_draft_articles_do_not_appear_in_public_blog_index(): void
    {
        $this->artisan('blog:generate-engineering-articles')->assertExitCode(0);

        $response = $this->get('/blog');
        $response->assertStatus(200);

        $content = $response->getContent();

        $posts = BlogBuilderPost::all();
        foreach ($posts as $post) {
            $this->assertStringNotContainsString(
                $post->title,
                $content,
                "Draft article [{$post->title}] leaked to public blog index!"
            );
        }
    }

    /**
     * Test re-running the command does not duplicate or overwrite records.
     */
    public function test_re_running_command_preserves_idempotency_and_prevents_duplicates(): void
    {
        $this->artisan('blog:generate-engineering-articles')->assertExitCode(0);
        $this->assertEquals(10, BlogBuilderPost::count());

        // Re-run
        $this->artisan('blog:generate-engineering-articles')->assertExitCode(0);
        $this->assertEquals(10, BlogBuilderPost::count());
    }
}
