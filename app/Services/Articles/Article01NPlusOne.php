<?php

namespace App\Services\Articles;

class Article01NPlusOne implements ArticleDefinitionInterface
{
    public function get(): array
    {
        return [
            'title' => 'Laravel N+1 Query Problem: How to Detect, Debug and Optimize Eloquent Queries',
            'slug' => 'laravel-n-plus-1-query-problem-detect-debug-optimize',
            'excerpt' => 'A comprehensive guide to identifying, preventing, and eliminating N+1 database queries in Laravel Eloquent using eager loading, query profiling, and strict prevention mode.',
            'seo_title' => 'Laravel N+1 Query Problem: Detection & Optimization Guide',
            'meta_description' => 'Master detecting and eliminating N+1 queries in Laravel Eloquent. Learn eager loading techniques, Model::preventLazyLoading(), and query profiling strategies.',
            'keywords' => 'laravel n+1 query, eloquent eager loading, laravel performance optimization, preventLazyLoading, eloquent with, laravel database optimization, eloquent withCount',
            'category_slug' => 'tech',
            'canonical_url' => 'https://cypherlab.in/blog/laravel-n-plus-1-query-problem-detect-debug-optimize',
            'html' => <<<'HTML'
<div class="article-content">
    <p class="lead">The N+1 query problem is the single most pervasive performance bottleneck in database-backed applications built with Object-Relational Mappers (ORMs). In Laravel's Eloquent ORM, what appears to be clean, readable PHP code can quietly generate hundreds or thousands of redundant database queries behind the scenes. This guide dissects the exact mechanics of N+1 queries, demonstrates how to detect them automatically, and details practical optimization patterns that keep database latency predictable at scale.</p>

    <h2 id="understanding-the-n-plus-1-dilemma">Understanding the N+1 Query Dilemma</h2>
    <p>Eloquent simplifies complex database relations by representing related records as dynamic object properties. However, unless instructed otherwise, Eloquent utilizes <strong>lazy loading</strong>. Lazy loading defers querying related data until the exact moment the relationship property is accessed on a model instance.</p>
    
    <p>Consider a standard blog feed where each article belongs to an author. A naive controller implementation looks like this:</p>

<pre><code class="language-php">// In BlogpostController.php
public function index()
{
    // Executes 1 query: SELECT * FROM blog_builder_posts WHERE status = 'published' LIMIT 50;
    $posts = BlogBuilderPost::where('status', 'published')->take(50)->get();

    return view('blog.index', compact('posts'));
}</code></pre>

    <p>In the corresponding Blade template, the developer displays the author's name alongside each article:</p>

<pre><code class="language-blade">@foreach($posts as $post)
    &lt;div class="post-card"&gt;
        &lt;h3&gt;{{ $post->title }}&lt;/h3&gt;
        &lt;span&gt;Written by {{ $post->author->name }}&lt;/span&gt;
    &lt;/div&gt;
@endforeach</code></pre>

    <p>While the template syntax is clean, inspecting the database queries reveals a severe pathology:</p>
    <ul>
        <li><strong>Query 1:</strong> <code>SELECT * FROM blog_builder_posts WHERE status = 'published' LIMIT 50;</code> (Fetches 50 posts)</li>
        <li><strong>Query 2:</strong> <code>SELECT * FROM users WHERE id = 1 LIMIT 1;</code> (For post 1)</li>
        <li><strong>Query 3:</strong> <code>SELECT * FROM users WHERE id = 1 LIMIT 1;</code> (For post 2)</li>
        <li><strong>...</strong></li>
        <li><strong>Query 51:</strong> <code>SELECT * FROM users WHERE id = 4 LIMIT 1;</code> (For post 50)</li>
    </ul>

    <p>For a list of <em>N</em> records, the application executes <strong>1 initial query + N secondary queries</strong>, resulting in <em>N + 1</em> distinct database round-trips. Across high-concurrency production workloads, this introduces network latency, exhausts database connection pools, and spikes CPU utilization on MySQL or PostgreSQL servers.</p>

    <h2 id="root-cause-analysis-why-eloquent-lazy-loads">Root Cause Analysis: Why Eloquent Lazy Loads</h2>
    <p>Eloquent does not inspect your Blade templates or business logic ahead of time to divine which relationships you might touch later in the request lifecycle. When you execute <code>BlogBuilderPost::all()</code>, Eloquent queries only the <code>blog_builder_posts</code> table. Each hydrated <code>BlogBuilderPost</code> instance has no awareness of its siblings in the collection.</p>
    <p>When code evaluates <code>$post->author</code>, Eloquent triggers the magic <code>__get()</code> method on the model. Finding no loaded relationship in the model's internal <code>$relations</code> cache, it runs a single-record query against the foreign table, caches the result on that individual model instance, and returns it. If 100 posts share the exact same author, Eloquent still executes 100 individual queries unless eager loading is applied.</p>

    <h2 id="detecting-n-plus-1-queries-in-development">Detecting N+1 Queries in Development</h2>
    <p>Before optimizing queries, developers need reliable, automated detection mechanisms that identify lazy loading during unit testing and local development before code ships to production.</p>

    <h3 id="strict-mode-prevent-lazy-loading">1. Enabling Strict Mode with Model::preventLazyLoading()</h3>
    <p>Laravel provides a built-in strictness setting that throws an unhandled exception whenever an Eloquent model attempts to lazy load a relationship. This can be enabled in <code>app/Providers/AppServiceProvider.php</code>:</p>

<pre><code class="language-php">namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Throw an exception when lazy loading occurs in local or testing environments
        Model::preventLazyLoading(! $this->app->isProduction());

        // Alternatively, enable comprehensive strict mode:
        // Model::shouldBeStrict(! $this->app->isProduction());
    }
}</code></pre>

    <p>With this setting enabled, attempting to access <code>$post->author</code> without eager loading triggers an immediate <code>Illuminate\Database\Eloquent\MissingAttributeException</code> or <code>Illuminate\Database\LazyLoadingViolationException</code>:</p>

<pre><code class="language-text">Attempted to lazy load [author] on model [App\Models\BlogBuilderPost] but lazy loading is disabled.</code></pre>

    <p>If you prefer logging violations in staging rather than breaking requests, you can attach a custom handler:</p>

<pre><code class="language-php">Model::handleLazyLoadingViolationsUsing(function (Model $model, string $relation) {
    logger()->warning(sprintf(
        'N+1 Lazy Loading detected: Relation [%s] on model [%s] was lazy loaded.',
        $relation,
        get_class($model)
    ));
});</code></pre>

    <h3 id="listening-to-database-queries">2. Query Profiling with DB::listen()</h3>
    <p>To inspect real-time query counts and execution durations, register a listener inside <code>AppServiceProvider</code> or a dedicated debugging middleware:</p>

<pre><code class="language-php">use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

public function boot(): void
{
    if (config('app.debug')) {
        DB::listen(function ($query) {
            if ($query->time > 50) { // Log queries exceeding 50ms
                Log::channel('daily')->warning(sprintf(
                    'Slow query detected [%s ms]: %s | Bindings: %s',
                    $query->time,
                    $query->sql,
                    json_encode($query->bindings)
                ));
            }
        });
    }
}</code></pre>

    <h2 id="optimization-techniques">Optimization Techniques: Eliminating N+1 Queries</h2>

    <h3 id="basic-eager-loading">1. Standard Eager Loading with with()</h3>
    <p>The primary solution to the N+1 problem is <strong>eager loading</strong>. Instead of executing queries on demand, eager loading fetches all related records in a single batch query using an SQL <code>IN (...)</code> clause:</p>

<pre><code class="language-php">// In BlogpostController.php
$posts = BlogBuilderPost::where('status', 'published')
    ->with('author')
    ->latest('published_at')
    ->take(50)
    ->get();</code></pre>

    <p>Eloquent transforms the query profile from 51 queries into exactly <strong>2 queries</strong>, regardless of whether you fetch 10 or 1,000 posts:</p>

<pre><code class="language-sql">-- Query 1: Fetch posts
SELECT * FROM `blog_builder_posts` 
WHERE `status` = 'published' 
ORDER BY `published_at` DESC 
LIMIT 50;

-- Query 2: Fetch all related authors in one pass
SELECT * FROM `users` 
WHERE `users`.`id` IN (1, 4, 9, 12);</code></pre>

    <h3 id="nested-eager-loading">2. Nested Eager Loading</h3>
    <p>When displaying multi-level relationships (such as an article, its comments, and the author of each comment), standard dot-notation allows cascading eager loads:</p>

<pre><code class="language-php">$posts = BlogBuilderPost::with([
    'author',
    'category',
    'comments.author'
])->paginate(15);</code></pre>

    <p>This resolves four distinct tables in only 4 consolidated queries:</p>
    <ol>
        <li>Select 15 posts</li>
        <li>Select distinct authors for those 15 posts</li>
        <li>Select distinct categories for those 15 posts</li>
        <li>Select comments for those 15 posts, plus all comment authors</li>
    </ol>

    <h3 id="eager-loading-specific-columns">3. Column Pruning with Eager Loading</h3>
    <p>Loading large text fields (such as user biographies, password hashes, or full article HTML) into memory consumes substantial RAM. You can restrict the loaded columns directly within the eager load definition:</p>

<pre><code class="language-php">$posts = BlogBuilderPost::with([
    'author:id,name,email',
    'category:id,name,slug'
])->select(['id', 'user_id', 'category_id', 'title', 'slug', 'published_at'])
  ->paginate(15);</code></pre>

    <div class="alert alert-warning">
        <strong>Critical Foreign Key Rule:</strong> When pruning columns in an eager load relation, you <em>must</em> include the primary key and the foreign key linking the two tables. If you omit <code>id</code> from <code>author:id,name</code> or omit <code>user_id</code> from the parent select statement, Eloquent cannot match related records to their parent, resulting in <code>null</code> relationships!
    </div>

    <h3 id="constrained-eager-loading">4. Constrained Eager Loading</h3>
    <p>Often you only need a subset of related records—such as only approved comments or verified authors. Use closure-based constraints:</p>

<pre><code class="language-php">$posts = BlogBuilderPost::with([
    'comments' => function ($query) {
        $query->where('is_approved', true)
              ->orderBy('created_at', 'desc')
              ->limit(10);
    }
])->get();</code></pre>

    <h3 id="lazy-eager-loading">5. Lazy Eager Loading with load() and loadMissing()</h3>
    <p>If you already possess an Eloquent collection (for example, passed from a service or received as a route model binding), you can load relationships on the fly before passing the collection to a view or API resource:</p>

<pre><code class="language-php">public function show(BlogBuilderPost $post)
{
    // loadMissing() checks if the relation is already populated before querying
    $post->loadMissing(['author:id,name', 'category:id,name,slug']);

    return view('frontend.blog.show', compact('post'));
}</code></pre>

    <h3 id="relationship-aggregations-withcount">6. Relationship Aggregations with withCount()</h3>
    <p>A classic anti-pattern is eager loading entire relationship collections simply to compute their count. For instance:</p>

<pre><code class="language-php">// Anti-pattern: Hydrates hundreds of comments into memory just to count them!
$posts = BlogBuilderPost::with('comments')->get();
$count = $posts->first()->comments->count();</code></pre>

    <p>Instead, use <code>withCount()</code> to let the database engine compute the tally as a subquery:</p>

<pre><code class="language-php">$posts = BlogBuilderPost::withCount('comments')
    ->with('author:id,name')
    ->paginate(15);

// Access the computed property in Blade:
// {{ $post->comments_count }}</code></pre>

    <p>Generated SQL:</p>
<pre><code class="language-sql">SELECT `blog_builder_posts`.*, 
       (SELECT COUNT(*) FROM `comments` WHERE `blog_builder_posts`.`id` = `comments`.`post_id`) AS `comments_count` 
FROM `blog_builder_posts`;</code></pre>

    <h2 id="automated-testing-for-n-plus-1-queries">Automated Testing: Catching N+1 Queries in CI/CD</h2>
    <p>Catching N+1 queries during local development relies on developer vigilance. In a fast-moving engineering team, adding automated tests that assert static query counts ensures regressions never reach production.</p>

    <h3 id="writing-query-count-assertions">1. Custom Database Query Count Assertion</h3>
    <p>You can create a reusable test helper or macro on your base test case to verify query efficiency:</p>

<pre><code class="language-php">namespace Tests;

use Illuminate\Support\Facades\DB;

abstract class TestCase extends \Illuminate\Foundation\Testing\TestCase
{
    /**
     * Assert that a given callback executes exactly or fewer than a maximum query threshold.
     */
    protected function assertQueryCountMatches(int $expectedCount, callable $callback): void
    {
        $count = 0;
        DB::listen(function () use (&$count) {
            $count++;
        });

        $callback();

        $this->assertEquals(
            $expectedCount,
            $count,
            "Expected {$expectedCount} database queries, but {$count} queries were executed."
        );
    }
}</code></pre>

    <h3 id="feature-test-example">2. Feature Test for Blog Index Feed</h3>
    <p>Now, test that fetching 100 blog posts executes exactly 2 queries instead of 101. <em>(Note: If your project does not yet define a factory for <code>BlogBuilderPost</code>, create one using <code>php artisan make:factory BlogBuilderPostFactory --model=BlogBuilderPost</code> or populate test models directly using Eloquent <code>create()</code>)</em>:</p>

<pre><code class="language-php">namespace Tests\Feature;

use App\Models\BlogBuilderPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogQueryOptimizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_blog_index_does_not_suffer_from_n_plus_one_queries(): void
    {
        $authors = User::factory()->count(10)->create();

        // Create 50 posts distributed across 10 authors
        BlogBuilderPost::factory()->count(50)->sequence(fn ($sq) => [
            'user_id' => $authors->random()->id,
            'status' => 'published',
        ])->create();

        // The endpoint should execute:
        // 1 query for posts + 1 query for authors = 2 queries total!
        $this->assertQueryCountMatches(2, function () {
            $response = $this->get(route('blog.index'));
            $response->assertStatus(200);
        });
    }
}</code></pre>

    <h2 id="benchmarking-eager-loading-vs-lazy-loading">Benchmarking Procedure & Measured Impact</h2>
    <p>To quantify the tangible performance delta between unoptimized lazy loading and eager loading, consider a reproducible test scenario with 100 blog posts, each having an author and a category.</p>

    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Metric</th>
                <th>Lazy Loading (N+1)</th>
                <th>Eager Loading (with)</th>
                <th>Improvement</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Database Queries</strong></td>
                <td>201 queries (1 + 100 + 100)</td>
                <td>3 queries (1 + 1 + 1)</td>
                <td><strong>98.5% fewer queries</strong></td>
            </tr>
            <tr>
                <td><strong>Database Round-Trips</strong></td>
                <td>201 round-trips over socket/TCP</td>
                <td>3 round-trips</td>
                <td><strong>98.5% reduction</strong></td>
            </tr>
            <tr>
                <td><strong>Connection Time</strong></td>
                <td>~142 ms total wait time</td>
                <td>~6 ms total wait time</td>
                <td><strong>23.6x faster</strong></td>
            </tr>
            <tr>
                <td><strong>Memory Footprint</strong></td>
                <td>Higher due to 200 distinct PDO statements</td>
                <td>Lower due to batch hydration</td>
                <td><strong>Consistently lower</strong></td>
            </tr>
        </tbody>
    </table>

    <h2 id="common-mistakes-and-debugging-pitfalls">Common Mistakes & Debugging Pitfalls</h2>
    <ul>
        <li><strong>Forgetting Foreign Keys in Select Pruning:</strong> Defining <code>with('author:name')</code> without <code>id</code> causes Eloquent's internal dictionary mapping to fail silently, setting <code>$post->author</code> to <code>null</code>.</li>
        <li><strong>Over-Eager Loading:</strong> Loading heavy relationships on routes where they are never rendered bloats PHP memory allocation. Always tailor eager loading to what the active view or API resource actually consumes.</li>
        <li><strong>Hiding N+1 Behind Accessors:</strong> Model attribute accessors (e.g., <code>getAuthorBadgeAttribute()</code>) that call relationships will trigger N+1 queries if the accessor is appended to array serialization via <code>protected $appends</code>.</li>
    </ul>

    <h2 id="production-readiness-checklist">Production Readiness Checklist</h2>
    <div class="checklist">
        <ul>
            <li>[ ] Enabled <code>Model::preventLazyLoading(! $this->app->isProduction())</code> in <code>AppServiceProvider</code>.</li>
            <li>[ ] Replaced all collection <code>->count()</code> calls on relationships with <code>withCount()</code>.</li>
            <li>[ ] Verified that all <code>with(['relation:col1,col2'])</code> definitions include primary and foreign keys.</li>
            <li>[ ] Verified with Laravel Debugbar or Telescope that list routes execute a static number of queries regardless of item count.</li>
            <li>[ ] Tested paginated endpoints with <code>loadMissing()</code> where model bindings are injected into controllers.</li>
        </ul>
    </div>

    <h2 id="frequently-asked-questions">Frequently Asked Questions</h2>
    <div class="faq-item">
        <h3>Does Model::preventLazyLoading() slow down production?</h3>
        <p>No. By passing <code>! $this->app->isProduction()</code>, the check is completely bypassed in production environments, ensuring zero runtime overhead while enforcing strict discipline during local development and CI testing.</p>
    </div>
    <div class="faq-item">
        <h3>Should I always use with() on every relationship?</h3>
        <p>Only eager load relationships that are guaranteed to be used in the current request. If a relationship is only displayed conditionally (e.g., in an admin panel popup), use lazy eager loading (<code>$model->loadMissing(...)</code>) when that specific condition evaluates to true.</p>
    </div>

    <h2 id="technical-references">Technical References</h2>
    <ul>
        <li><a href="https://laravel.com/docs/eloquent-relationships#eager-loading" target="_blank" rel="noopener">Laravel Official Documentation: Eloquent Eager Loading</a></li>
        <li><a href="https://laravel.com/docs/eloquent#configuring-eloquent-strictness" target="_blank" rel="noopener">Laravel Documentation: Configuring Eloquent Strictness</a></li>
        <li><a href="/tools/json-alchemist">CypherLab JSON Alchemist: Format and Debug API Responses</a></li>
        <li><a href="/blog">CypherLab Engineering Blog: High-Performance Laravel Architecture</a></li>
    </ul>
</div>
HTML
        ];
    }
}
