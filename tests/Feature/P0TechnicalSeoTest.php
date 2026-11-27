<?php

namespace Tests\Feature;

use App\Models\BlogBuilderPost;
use App\Models\BlogCategory;
use App\Models\User;
use App\Services\SeoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class P0TechnicalSeoTest extends TestCase
{
    use RefreshDatabase;

    protected User $author;
    protected BlogCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = User::create([
            'name' => 'Brijesh Verma',
            'email' => 'author_seo@example.com',
            'password' => bcrypt('password123'),
            'is_admin' => true,
        ]);

        $this->category = BlogCategory::create([
            'name' => 'Engineering',
            'slug' => 'engineering',
        ]);
    }

    /**
     * P0-02: Legacy /article/{slug} redirects with HTTP 301 to /blog/{slug}.
     */
    public function test_legacy_article_slug_redirects_301_to_blog_slug(): void
    {
        $response = $this->get('/article/test-article-slug');

        $response->assertStatus(301);
        $response->assertRedirect(route('blog.show', 'test-article-slug'));
    }

    /**
     * P0-02: Legacy /article/{slug} preserves query parameters when redirecting.
     */
    public function test_legacy_article_slug_redirects_301_preserving_query_string(): void
    {
        $response = $this->get('/article/test-article-slug?utm_source=twitter&ref=devto');

        $response->assertStatus(301);
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith(route('blog.show', 'test-article-slug') . '?', $location);
        $this->assertStringContainsString('utm_source=twitter', $location);
        $this->assertStringContainsString('ref=devto', $location);
    }

    /**
     * P0-02: Legacy article redirect destination resolves to a valid 200 blog page.
     */
    public function test_legacy_article_redirect_destination_resolves_to_valid_200_blog_page(): void
    {
        $post = BlogBuilderPost::create([
            'user_id' => $this->author->id,
            'title' => 'Sample Live Article',
            'slug' => 'sample-live-article',
            'category_id' => $this->category->id,
            'status' => 'published',
            'published_at' => now(),
            'html' => '<p>Live content</p>',
        ]);

        // 1. Hit legacy URL and verify 301 redirect
        $redirectResponse = $this->get('/article/' . $post->slug);
        $redirectResponse->assertStatus(301);
        $redirectResponse->assertRedirect(route('blog.show', $post->slug));

        // 2. Follow redirect and verify destination returns 200 OK
        $destinationResponse = $this->followRedirects($redirectResponse);
        $destinationResponse->assertStatus(200);
        $destinationResponse->assertSee('Sample Live Article');
    }

    /**
     * P0-02: Legacy article route with non-existent slug redirects to /blog/{slug} which returns 404.
     */
    public function test_legacy_article_with_nonexistent_slug_redirects_and_resolves_to_404(): void
    {
        $redirectResponse = $this->get('/article/non-existent-article-slug');
        $redirectResponse->assertStatus(301);
        $redirectResponse->assertRedirect(route('blog.show', 'non-existent-article-slug'));

        $destinationResponse = $this->followRedirects($redirectResponse);
        $destinationResponse->assertStatus(404);
    }

    /**
     * P0-02: Blog pages use self-referencing canonical URLs matching the current /blog/{slug} route.
     */
    public function test_blog_page_uses_self_referencing_canonical_url(): void
    {
        $post = BlogBuilderPost::create([
            'user_id' => $this->author->id,
            'title' => 'Self Referencing Canonical Test',
            'slug' => 'self-referencing-canonical-test',
            'category_id' => $this->category->id,
            'status' => 'published',
            'published_at' => now(),
            'html' => '<p>Canonical content</p>',
        ]);

        $response = $this->get(route('blog.show', $post->slug));
        $response->assertStatus(200);

        $expectedCanonical = route('blog.show', $post->slug);
        $response->assertSee('<link rel="canonical" href="' . $expectedCanonical . '">', false);
        $response->assertDontSee('/article/' . $post->slug);
    }

    /**
     * P0-02: No redirect loop exists on canonical /blog/{slug} route.
     */
    public function test_no_redirect_loop_exists_on_blog_show_route(): void
    {
        $post = BlogBuilderPost::create([
            'user_id' => $this->author->id,
            'title' => 'Loop Prevention Test',
            'slug' => 'loop-prevention-test',
            'category_id' => $this->category->id,
            'status' => 'published',
            'published_at' => now(),
            'html' => '<p>Loop content</p>',
        ]);

        // Direct request to canonical URL must return 200 OK directly, without any redirect
        $response = $this->get(route('blog.show', $post->slug));
        $response->assertStatus(200);
        $response->assertHeaderMissing('Location');
    }

    /**
     * P0-02: Sitemap contains only preferred canonical URLs and zero /article/ routes.
     */
    public function test_sitemap_contains_only_preferred_canonical_urls_and_no_article_routes(): void
    {
        $post = BlogBuilderPost::create([
            'user_id' => $this->author->id,
            'title' => 'Sitemap Canonical Check',
            'slug' => 'sitemap-canonical-check',
            'category_id' => $this->category->id,
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        $response = $this->get('/sitemap.xml');
        $response->assertStatus(200);

        // Must see preferred canonical URL
        $response->assertSee('<loc>' . route('blog.show', $post->slug) . '</loc>', false);

        // Must NOT see any /article/ or /articles URLs in sitemap
        $response->assertDontSee('/article/' . $post->slug);
        $response->assertDontSee('<loc>' . url('/articles') . '</loc>', false);
    }

    /**
     * P0-02: Legacy /articles route redirects with HTTP 301 to /blog.
     */
    public function test_legacy_articles_index_redirects_301_to_blog_index(): void
    {
        $response = $this->get('/articles');

        $response->assertStatus(301);
        $response->assertRedirect(route('blog.index'));
    }

    /**
     * P0-03: Canonical URL resolves safely when canonical_url is null or empty.
     */
    public function test_canonical_url_defaults_to_blog_show_when_null(): void
    {
        $post = BlogBuilderPost::create([
            'user_id' => $this->author->id,
            'title' => 'Default Canonical Test',
            'slug' => 'default-canonical-test',
            'category_id' => $this->category->id,
            'canonical_url' => null,
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->assertEquals(route('blog.show', 'default-canonical-test'), $post->resolveCanonicalUrl());
    }

    /**
     * P0-03: Corrupt canonical URL pointing to an internal tool is rejected and falls back safely.
     */
    public function test_corrupt_canonical_url_pointing_to_tool_falls_back_to_blog_show(): void
    {
        $post = BlogBuilderPost::create([
            'user_id' => $this->author->id,
            'title' => 'How to Compress Images Online',
            'slug' => 'how-to-compress-images-online-reduce-image-size-without-losing-quality',
            'category_id' => $this->category->id,
            'canonical_url' => 'https://cypherlab.in/image-compressor',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->assertEquals(
            route('blog.show', 'how-to-compress-images-online-reduce-image-size-without-losing-quality'),
            $post->resolveCanonicalUrl()
        );
    }

    /**
     * P0-03: Corrupt canonical URL pointing to a mismatched slug is rejected and falls back safely.
     */
    public function test_corrupt_canonical_url_with_mismatched_slug_falls_back_to_blog_show(): void
    {
        $post = BlogBuilderPost::create([
            'user_id' => $this->author->id,
            'title' => 'Free QR Code Generator Online',
            'slug' => 'free-qr-code-generator-online-create-custom-qr-codes-cypherlabs',
            'category_id' => $this->category->id,
            'canonical_url' => 'https://cypherlab.in/blog/free-custom-qr-code-generator',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->assertEquals(
            route('blog.show', 'free-qr-code-generator-online-create-custom-qr-codes-cypherlabs'),
            $post->resolveCanonicalUrl()
        );
    }

    /**
     * P0-03: Valid canonical URL matching the post route is preserved.
     */
    public function test_valid_canonical_url_is_preserved(): void
    {
        $post = BlogBuilderPost::create([
            'user_id' => $this->author->id,
            'title' => 'Valid Canonical Test',
            'slug' => 'valid-canonical-post',
            'category_id' => $this->category->id,
            'canonical_url' => 'https://cypherlab.in/blog/valid-canonical-post',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->assertEquals('https://cypherlab.in/blog/valid-canonical-post', $post->resolveCanonicalUrl());
    }

    /**
     * P0-03: Legitimate external syndication canonical URL (Medium, Dev.to) is preserved.
     */
    public function test_legitimate_external_syndication_canonical_url_is_preserved(): void
    {
        $post = BlogBuilderPost::create([
            'user_id' => $this->author->id,
            'title' => 'Syndicated Engineering Guide',
            'slug' => 'syndicated-engineering-guide',
            'category_id' => $this->category->id,
            'canonical_url' => 'https://medium.com/@programmerbrijesh/syndicated-engineering-guide-12345',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->assertEquals(
            'https://medium.com/@programmerbrijesh/syndicated-engineering-guide-12345',
            $post->resolveCanonicalUrl()
        );
        $status = $post->getCanonicalAuditStatus();
        $this->assertEquals('external_syndication', $status['status']);
        $this->assertTrue($status['is_valid']);
    }

    /**
     * P0-03: Internal canonical URL with HTTP or WWW subdomain is normalized to HTTPS non-WWW.
     */
    public function test_internal_canonical_url_with_inconsistent_protocol_or_subdomain_is_normalized(): void
    {
        $post = BlogBuilderPost::create([
            'user_id' => $this->author->id,
            'title' => 'Protocol Normalization Test',
            'slug' => 'protocol-normalization-test',
            'category_id' => $this->category->id,
            'canonical_url' => 'http://www.cypherlab.in/blog/protocol-normalization-test',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->assertEquals(
            'https://cypherlab.in/blog/protocol-normalization-test',
            $post->resolveCanonicalUrl()
        );

        $status = $post->getCanonicalAuditStatus();
        $this->assertEquals('inconsistent_protocol_or_subdomain', $status['status']);
        $this->assertFalse($status['is_valid']);
    }

    /**
     * P0-03: getCanonicalAuditStatus accurately flags tool references, mismatched slugs and legacy routes.
     */
    public function test_canonical_audit_status_detects_all_database_anomalies(): void
    {
        // 1. Tool reference
        $toolPost = BlogBuilderPost::create([
            'user_id' => $this->author->id,
            'title' => 'Tool Ref Test',
            'slug' => 'tool-ref-test',
            'category_id' => $this->category->id,
            'canonical_url' => 'https://cypherlab.in/image-compressor',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $this->assertEquals('tool_reference', $toolPost->getCanonicalAuditStatus()['status']);

        // 2. Mismatched slug
        $mismatchPost = BlogBuilderPost::create([
            'user_id' => $this->author->id,
            'title' => 'Mismatch Test',
            'slug' => 'actual-post-slug',
            'category_id' => $this->category->id,
            'canonical_url' => 'https://cypherlab.in/blog/different-slug-404',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $this->assertEquals('mismatched_slug', $mismatchPost->getCanonicalAuditStatus()['status']);

        // 3. Legacy article route
        $legacyPost = BlogBuilderPost::create([
            'user_id' => $this->author->id,
            'title' => 'Legacy Route Test',
            'slug' => 'legacy-route-test',
            'category_id' => $this->category->id,
            'canonical_url' => 'https://cypherlab.in/article/legacy-route-test',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $this->assertEquals('legacy_article_route', $legacyPost->getCanonicalAuditStatus()['status']);

        // 4. Clean default (null)
        $cleanPost = BlogBuilderPost::create([
            'user_id' => $this->author->id,
            'title' => 'Clean Post',
            'slug' => 'clean-post',
            'category_id' => $this->category->id,
            'canonical_url' => null,
            'status' => 'published',
            'published_at' => now(),
        ]);
        $this->assertEquals('clean_default', $cleanPost->getCanonicalAuditStatus()['status']);
    }

    /**
     * P0-05: Title avoids duplicate branding suffixes and double HTML entity escaping.
     */
    public function test_title_avoids_duplicate_branding_and_double_entity_escaping(): void
    {
        $meta1 = SeoService::renderMeta([
            'title' => 'Free QR Code Generator | CypherLabs',
        ]);
        $this->assertStringContainsString('<title>Free QR Code Generator | CypherLab</title>', $meta1);
        $this->assertStringNotContainsString('CypherLabs | CypherLab', $meta1);
        $this->assertStringNotContainsString('CypherLab | CypherLab', $meta1);

        $meta2 = SeoService::renderMeta([
            'title' => 'Global Microsoft Outage: Outlook, Teams &amp; Copilot Disrupted',
        ]);
        $this->assertStringContainsString('<title>Global Microsoft Outage: Outlook, Teams &amp; Copilot Disrupted | CypherLab</title>', $meta2);
        $this->assertStringNotContainsString('&amp;amp;', $meta2);
    }

    /**
     * P0-05: JSON-LD Article Schema is valid JSON and contains clean values.
     */
    public function test_article_schema_produces_valid_json_ld(): void
    {
        $post = BlogBuilderPost::create([
            'user_id' => $this->author->id,
            'title' => 'Microsoft Outage: Teams & Copilot',
            'slug' => 'microsoft-outage-teams-copilot',
            'category_id' => $this->category->id,
            'excerpt' => 'Investigation into cloud outage with "complex" factors.',
            'html' => '<p>Article body content.</p>',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $schemaTag = SeoService::generateArticleSchema($post);

        $this->assertStringStartsWith('<script type="application/ld+json">', $schemaTag);
        $this->assertStringEndsWith('</script>', $schemaTag);

        $jsonString = str_replace(['<script type="application/ld+json">', '</script>'], '', $schemaTag);
        $decoded = json_decode($jsonString, true);

        $this->assertIsArray($decoded);
        $this->assertEquals('https://schema.org', $decoded['@context']);
        $this->assertEquals('Article', $decoded['@type']);
        $this->assertEquals('Microsoft Outage: Teams & Copilot', $decoded['headline']);
        $this->assertStringNotContainsString('&amp;amp;', $decoded['headline']);
        $this->assertEquals(route('blog.show', 'microsoft-outage-teams-copilot'), $decoded['mainEntityOfPage']['@id']);
    }

    /**
     * P0-01 & P0-03: Sitemap outputs safe canonical URLs even when DB contains corrupt canonical values.
     */
    public function test_sitemap_outputs_safe_canonical_urls_for_corrupt_posts(): void
    {
        $post = BlogBuilderPost::create([
            'user_id' => $this->author->id,
            'title' => 'How to Compress Images Online',
            'slug' => 'how-to-compress-images-online-reduce-image-size-without-losing-quality',
            'category_id' => $this->category->id,
            'canonical_url' => 'https://cypherlab.in/image-compressor',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        $response = $this->get('/sitemap.xml');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        // Must contain the safe blog URL
        $response->assertSee(route('blog.show', $post->slug));
    }
}
