<?php

namespace App\Services\Articles;

class Article09DynamicXmlSitemap implements ArticleDefinitionInterface
{
    public function get(): array
    {
        return [
            'title' => 'Building a Dynamic XML Sitemap in Laravel',
            'slug' => 'building-dynamic-xml-sitemap-laravel',
            'excerpt' => 'A step-by-step engineering tutorial on generating an automated, performant, dynamic XML sitemap in Laravel with cache invalidation, canonical resolution, and zero stale files.',
            'seo_title' => 'Building a Dynamic XML Sitemap in Laravel: Production Guide',
            'meta_description' => 'Build a dynamic, on-demand XML sitemap in Laravel. Learn sitemap XML schema conventions, cache tagging, canonical URL resolution, and robots.txt integration.',
            'keywords' => 'laravel dynamic xml sitemap, sitemap.xml laravel controller, sitemaps protocol, canonical url sitemap, cache invalidation sitemap, seo sitemap laravel, sitemapindex pagination',
            'category_slug' => 'tech',
            'canonical_url' => 'https://cypherlab.in/blog/building-dynamic-xml-sitemap-laravel',
            'html' => <<<'HTML'
<div class="article-content">
    <p class="lead">An XML sitemap is a foundational contract between your web application and search engine crawlers (Googlebot, Bingbot). It provides a structured index of your site's canonical URLs, their relative priority, and the exact timestamp when each document was last modified. Relying on static, pre-generated XML files on disk frequently leads to stale indices, deployment conflicts, and crawler errors when content is published or deleted. This guide demonstrates how to architect a high-performance, dynamic on-demand XML sitemap in Laravel with smart caching, self-healing canonical URLs, and crawler compliance.</p>

    <h2 id="the-limitations-of-static-sitemap-generators">The Pitfalls of Static File Generators</h2>
    <p>Many Laravel applications rely on packages or scheduled cron tasks that write a <code>public/sitemap.xml</code> file directly onto disk. While straightforward, this strategy breaks down in production environments:</p>

    <ul>
        <li><strong>Stale Content Lag:</strong> When an author publishes a breaking technical article, it does not appear in the sitemap until the next scheduled cron run (which may be 24 hours later).</li>
        <li><strong>Deleted / Draft Leaks:</strong> If an article is unpublished, soft-deleted, or has its slug renamed, static files continue advertising the dead 404 URL until regenerated.</li>
        <li><strong>Container & Multi-Server Discrepancy:</strong> In autoscaled Kubernetes or multi-server Docker environments, generating a static file on Server A leaves Server B and Server C serving out-of-sync files.</li>
        <li><strong>Filesystem Permission Lockouts:</strong> Web server worker processes running as <code>www-data</code> often encounter permission errors attempting to overwrite root-owned files in <code>public/</code>.</li>
    </ul>

    <h2 id="architecting-the-dynamic-sitemap-pipeline">Architecting the Dynamic Sitemap Pipeline</h2>
    <p>An on-demand dynamic architecture eliminates these drawbacks completely:</p>
    <ol>
        <li>Search engine requests <code>https://cypherlab.in/sitemap.xml</code>.</li>
        <li>Laravel routes the request to a dedicated <code>SitemapController</code>.</li>
        <li>The controller checks Laravel's cache (Redis or Memcached).</li>
        <li>If cached, it returns the compiled XML with an <code>application/xml; charset=utf-8</code> header in under <strong>5ms</strong>.</li>
        <li>If a cache miss occurs (or when a post is created/updated), the controller queries only published, non-deleted models, constructs the canonical URLs, formats ISO-8601 timestamps, renders a Blade template, stores it in cache, and returns the response.</li>
    </ol>

    <h2 id="step-by-step-implementation">Step-by-Step Implementation</h2>

    <h3 id="step-1-defining-the-route">Step 1: Declaring the Route</h3>
    <p>Define a clean GET route at the root of <code>routes/web.php</code>. Ensure no static <code>public/sitemap.xml</code> file exists in the directory so the web server passes the request to PHP:</p>

<pre><code class="language-php">// In routes/web.php
use App\Http\Controllers\SitemapController;

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');</code></pre>

    <h3 id="step-2-crafting-the-sitemap-controller">Step 2: Crafting the SitemapController</h3>
    <p>The controller handles model querying, canonical resolution, and response formatting:</p>

<pre><code class="language-php">namespace App\Http\Controllers;

use App\Models\BlogBuilderPost;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    /**
     * Cache TTL in seconds (1 hour).
     */
    protected const CACHE_TTL_SECONDS = 3600;

    public function index(): Response
    {
        // Cache the compiled XML output for high concurrency
        $xmlContent = Cache::remember('cypherlab_dynamic_sitemap', self::CACHE_TTL_SECONDS, function () {
            // 1. Fetch only published, non-soft-deleted blog posts
            $posts = BlogBuilderPost::query()
                ->where('status', 'published')
                ->whereNotNull('published_at')
                ->where('published_at', '&lt;=', now())
                ->latest('updated_at')
                ->get(['id', 'title', 'slug', 'canonical_url', 'updated_at', 'published_at']);

            // 2. Define core static and tool landing routes
            $staticPages = [
                [
                    'url' => route('home'),
                    'lastmod' => now()->toIso8601String(),
                    'changefreq' => 'daily',
                    'priority' => '1.0',
                ],
                [
                    'url' => route('blog.index'),
                    'lastmod' => $posts->first()?->updated_at?->toIso8601String() ?? now()->toIso8601String(),
                    'changefreq' => 'daily',
                    'priority' => '0.9',
                ],
                [
                    'url' => route('tools.qr-generator'),
                    'lastmod' => '2026-11-20T00:00:00+00:00',
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ],
                [
                    'url' => route('tools.image-compressor'),
                    'lastmod' => '2026-11-20T00:00:00+00:00',
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ],
                [
                    'url' => route('tools.json-alchemist'),
                    'lastmod' => '2026-11-20T00:00:00+00:00',
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ],
            ];

            // 3. Render XML Blade template
            return view('sitemap.index', [
                'staticPages' => $staticPages,
                'posts' => $posts,
            ])->render();
        });

        // 4. Return valid XML response with strict headers
        return response($xmlContent, 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
            'X-Robots-Tag' => 'noindex, follow', // Do not index the XML file itself as content
        ]);
    }
}</code></pre>

    <h3 id="step-3-the-xml-blade-template">Step 3: The XML Blade Template</h3>
    <p>Create the view in <code>resources/views/sitemap/index.blade.php</code> adhering strictly to the <a href="https://www.sitemaps.org/protocol.html" target="_blank" rel="noopener">Sitemaps XML Protocol 0.9</a>:</p>

<pre><code class="language-blade">{!! '&lt;?xml version="1.0" encoding="UTF-8"?&gt;' !!}
&lt;urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"&gt;
    {{-- Static Pages & Developer Tools --}}
    @foreach ($staticPages as $page)
        &lt;url&gt;
            &lt;loc&gt;{{ $page['url'] }}&lt;/loc&gt;
            &lt;lastmod&gt;{{ $page['lastmod'] }}&lt;/lastmod&gt;
            &lt;changefreq&gt;{{ $page['changefreq'] }}&lt;/changefreq&gt;
            &lt;priority&gt;{{ $page['priority'] }}&lt;/priority&gt;
        &lt;/url&gt;
    @endforeach

    {{-- Dynamic Published Blog Posts --}}
    @foreach ($posts as $post)
        &lt;url&gt;
            &lt;loc&gt;{{ $post->resolveCanonicalUrl() }}&lt;/loc&gt;
            &lt;lastmod&gt;{{ ($post->updated_at ?? $post->published_at ?? now())->toIso8601String() }}&lt;/lastmod&gt;
            &lt;changefreq&gt;weekly&lt;/changefreq&gt;
            &lt;priority&gt;0.7&lt;/priority&gt;
        &lt;/url&gt;
    @endforeach
&lt;/urlset&gt;</code></pre>

    <h2 id="smart-cache-invalidation-with-eloquent-observers">Smart Cache Invalidation with Model Observers</h2>
    <p>Caching the sitemap for one hour is performant, but what if an editor publishes a breaking post immediately? We can achieve instant updates using an Eloquent Model Observer or model events in <code>BlogBuilderPost.php</code>:</p>

<pre><code class="language-php">namespace App\Observers;

use App\Models\BlogBuilderPost;
use Illuminate\Support\Facades\Cache;

class BlogBuilderPostObserver
{
    public function saved(BlogBuilderPost $post): void
    {
        // Flush cached sitemap whenever a post is created, updated, or status changes
        Cache::forget('cypherlab_dynamic_sitemap');
    }

    public function deleted(BlogBuilderPost $post): void
    {
        Cache::forget('cypherlab_dynamic_sitemap');
    }
}</code></pre>

    <h2 id="handling-50000-urls-sitemap-indexes">Scaling to Millions: Sitemap Indexes (&lt;sitemapindex&gt;)</h2>
    <p>The official Sitemaps Protocol imposes two strict limitations on a single XML file:</p>
    <ul>
        <li>Maximum <strong>50,000 URLs</strong></li>
        <li>Maximum uncompressed file size of <strong>50 Megabytes</strong></li>
    </ul>

    <p>If your application exceeds these thresholds, paginate the sitemap into a <strong>Sitemap Index</strong> structure:</p>

<pre><code class="language-xml">&lt;?xml version="1.0" encoding="UTF-8"?&gt;
&lt;sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"&gt;
    &lt;sitemap&gt;
        &lt;loc&gt;https://cypherlab.in/sitemap-static.xml&lt;/loc&gt;
        &lt;lastmod&gt;2026-11-27T12:00:00+00:00&lt;/lastmod&gt;
    &lt;/sitemap&gt;
    &lt;sitemap&gt;
        &lt;loc&gt;https://cypherlab.in/sitemap-blogs-1.xml&lt;/loc&gt;
        &lt;lastmod&gt;2026-11-27T12:00:00+00:00&lt;/lastmod&gt;
    &lt;/sitemap&gt;
&lt;/sitemapindex&gt;</code></pre>

    <h2 id="robots-txt-integration">Robots.txt Integration</h2>
    <p>Finally, inform web crawlers of the sitemap location by referencing it in <code>public/robots.txt</code>:</p>

<pre><code class="language-text">User-agent: *
Allow: /

# Sitemap Index Entrypoint
Sitemap: https://cypherlab.in/sitemap.xml</code></pre>

    <h2 id="automated-testing-for-dynamic-sitemaps">Automated Testing: Validating the XML Sitemap in CI</h2>
    <p>Because search engines depend on strict adherence to the XML standard, adding automated feature tests guarantees that no malformed XML or broken URLs reach production.</p>

<pre><code class="language-php">namespace Tests\Feature;

use App\Models\BlogBuilderPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DynamicSitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_returns_valid_xml_and_includes_only_published_posts(): void
    {
        $publishedPost = BlogBuilderPost::factory()->create([
            'title' => 'Building Secure APIs in Laravel',
            'slug' => 'building-secure-apis-laravel',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        $draftPost = BlogBuilderPost::factory()->create([
            'title' => 'Secret Unfinished Article',
            'slug' => 'secret-unfinished-article',
            'status' => 'draft',
            'published_at' => null,
        ]);

        $response = $this->get('/sitemap.xml');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/xml; charset=utf-8');

        $content = $response->getContent();

        // 1. Verify XML Schema & Declaration
        $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', trim($content));
        $this->assertStringContainsString('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $content);

        // 2. Published post MUST appear with canonical URL
        $this->assertStringContainsString(
            "<loc>{$publishedPost->resolveCanonicalUrl()}</loc>",
            $content
        );

        // 3. Draft post MUST NEVER appear in sitemap
        $this->assertStringNotContainsString(
            $draftPost->slug,
            $content
        );

        // 4. Validate parsing using PHP SimpleXML (fails on malformed XML syntax)
        $xml = simplexml_load_string($content);
        $this->assertNotFalse($xml, 'Sitemap response could not be parsed as valid XML.');
        $this->assertGreaterThanOrEqual(1, count($xml->url));
    }
}</code></pre>

    <h2 id="search-console-ping-and-indexnow-integration">Search Console Ping & IndexNow Automation</h2>
    <p>Whenever you publish high-priority technical tutorials, you can proactively notify search engine crawlers rather than waiting for them to rediscover your sitemap during scheduled crawls:</p>

<pre><code class="language-php">namespace App\Services\Seo;

use Illuminate\Support\Facades\Http;

class SearchEngineNotifier
{
    /**
     * Submit published URL to IndexNow protocol (supported by Bing, Yandex, Seznam).
     */
    public static function notifyIndexNow(string $canonicalUrl): void
    {
        try {
            Http::timeout(5)->post('https://api.indexnow.org/indexnow', [
                'host' => 'cypherlab.in',
                'key' => config('services.indexnow.key'),
                'keyLocation' => 'https://cypherlab.in/' . config('services.indexnow.key') . '.txt',
                'urlList' => [$canonicalUrl],
            ]);
        } catch (\Throwable $e) {
            \Log::channel('daily')->warning('IndexNow ping failed: ' . $e->getMessage());
        }
    }
}</code></pre>

    <h2 id="production-readiness-checklist">Production Readiness Checklist</h2>
    <div class="checklist">
        <ul>
            <li>[ ] Deleted any legacy static <code>public/sitemap.xml</code> file from git and disk.</li>
            <li>[ ] Tested that unpublished, draft, and soft-deleted articles are excluded.</li>
            <li>[ ] Ensured all URLs use canonical HTTPS protocol without www/non-www discrepancies.</li>
            <li>[ ] Formatted all <code>&lt;lastmod&gt;</code> timestamps as valid ISO-8601 strings (e.g. <code>2026-11-27T08:30:00+00:00</code>).</li>
            <li>[ ] Returned <code>Content-Type: application/xml; charset=utf-8</code> header.</li>
            <li>[ ] Configured cache eviction in model observers upon post creation or publication.</li>
        </ul>
    </div>

    <h2 id="frequently-asked-questions">Frequently Asked Questions</h2>
    <div class="faq-item">
        <h3>Should draft articles appear in sitemap.xml?</h3>
        <p>Never. Search engine crawlers interpret URLs listed in a sitemap as high-priority canonical pages ready for indexation. Serving 404 or draft login walls to Googlebot burns crawl budget and harms site authority.</p>
    </div>
    <div class="faq-item">
        <h3>Do changefreq and priority tags affect ranking?</h3>
        <p>Google has officially stated that Googlebot largely ignores <code>&lt;priority&gt;</code> and <code>&lt;changefreq&gt;</code>, prioritizing <code>&lt;lastmod&gt;</code> to detect fresh content. Maintaining accurate modification timestamps is the most critical element of the sitemap.</p>
    </div>

    <h2 id="technical-references">Technical References</h2>
    <ul>
        <li><a href="https://www.sitemaps.org/protocol.html" target="_blank" rel="noopener">Sitemaps.org XML Protocol Specification</a></li>
        <li><a href="https://developers.google.com/search/docs/crawling-indexing/sitemaps/build-sitemap" target="_blank" rel="noopener">Google Search Central: Build and Submit a Sitemap</a></li>
        <li><a href="/tools/uri-envoy">CypherLab URI Envoy: Verify URL Parameters & Slashes</a></li>
        <li><a href="/blog">CypherLab Technical SEO & Engineering</a></li>
    </ul>
</div>
HTML
        ];
    }
}
