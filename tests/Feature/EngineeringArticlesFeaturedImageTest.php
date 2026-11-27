<?php

namespace Tests\Feature;

use App\Models\BlogBuilderPost;
use App\Models\BlogCategory;
use App\Models\User;
use App\Services\SeoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EngineeringArticlesFeaturedImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_physical_image_files_exist_and_meet_specifications(): void
    {
        $expectedFiles = [
            'laravel-n1-query-optimization.webp',
            'laravel-api-authentication-sanctum-vs-jwt.webp',
            'laravel-queue-jobs-retry-timeout-handling.webp',
            'laravel-eloquent-memory-optimization.webp',
            'laravel-middleware-pipeline-architecture.webp',
            'secure-file-uploads-laravel.webp',
            'laravel-webhook-signature-verification-idempotency.webp',
            'php-83-fibers-concurrency.webp',
            'building-dynamic-xml-sitemap-laravel.webp',
            'preventing-ssrf-in-laravel.webp',
        ];

        foreach ($expectedFiles as $filename) {
            $path = public_path('uploads/blog/' . $filename);
            $this->assertFileExists($path, "Image file {$filename} must exist in public/uploads/blog/");

            $info = @getimagesize($path);
            $this->assertIsArray($info, "Image {$filename} must be valid readable image");
            $this->assertSame(1200, $info[0], "{$filename} width must be 1200px");
            $this->assertSame(630, $info[1], "{$filename} height must be 630px");
            $this->assertSame('image/webp', $info['mime'], "{$filename} format must be webp");
        }
    }

    public function test_post_featured_image_accessors_and_schema_integration(): void
    {
        $user = User::create([
            'name' => 'Brijesh Verma',
            'email' => 'brijesh@cypherlab.in',
            'password' => bcrypt('secret123'),
            'is_admin' => true,
        ]);

        $category = BlogCategory::create([
            'name' => 'Backend Engineering',
            'slug' => 'backend-engineering',
        ]);

        $post = BlogBuilderPost::create([
            'user_id' => $user->id,
            'title' => 'Laravel N+1 Query Problem: How to Detect, Debug and Optimize Eloquent Queries',
            'slug' => 'laravel-n1-query-problem',
            'category_id' => $category->id,
            'featured_image' => 'laravel-n1-query-optimization.webp',
            'settings' => [
                'alt_text' => 'Diagram illustrating the Laravel N+1 query problem and how Eloquent eager loading reduces database queries.',
            ],
            'status' => 'draft',
            'published_at' => null,
            'html' => '<p>Article content</p>',
        ]);

        $this->assertSame(
            asset('uploads/blog/laravel-n1-query-optimization.webp'),
            $post->featured_image_url
        );
        $this->assertSame(
            'Diagram illustrating the Laravel N+1 query problem and how Eloquent eager loading reduces database queries.',
            $post->featured_image_alt
        );

        $schema = SeoService::generateArticleSchema($post);
        $this->assertStringContainsString($post->featured_image_url, $schema);
    }
}
