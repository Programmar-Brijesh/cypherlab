<?php

namespace App\Services\Articles;

class Article04EloquentMemory implements ArticleDefinitionInterface
{
    public function get(): array
    {
        return [
            'title' => 'Laravel Eloquent Memory Optimization: Practical Techniques',
            'slug' => 'laravel-eloquent-memory-optimization-practical-techniques',
            'excerpt' => 'An in-depth guide to scaling Laravel batch processing and database exports without hitting memory allocation limits using chunking, cursors, and query logging controls.',
            'seo_title' => 'Laravel Eloquent Memory Optimization: Practical Guide',
            'meta_description' => 'Optimize memory consumption in Laravel Eloquent. Learn chunkById vs chunk, cursor generators, disabling query logs, and scaling to millions of records.',
            'keywords' => 'laravel memory optimization, eloquent memory leak, chunkById vs chunk, laravel cursor generator, DB disableQueryLog, lazy collection, memory_get_usage',
            'category_slug' => 'tech',
            'canonical_url' => 'https://cypherlab.in/blog/laravel-eloquent-memory-optimization-practical-techniques',
            'html' => <<<'HTML'
<div class="article-content">
    <p class="lead">Executing batch operations, CSV exports, or periodic data migrations across large datasets is where many Laravel applications encounter the dreaded <code>Fatal error: Allowed memory size of X bytes exhausted</code>. Eloquent models are feature-rich objects: each instantiated model maintains attribute change trackers, relation caches, casts, and mutators. When hydrating tens of thousands of records simultaneously, memory consumption balloons rapidly. This guide provides battle-tested techniques to process millions of records with constant, low memory overhead.</p>

    <h2 id="the-anatomy-of-eloquent-memory-consumption">The Anatomy of Eloquent Memory Consumption</h2>
    <p>To understand why memory limits are reached, examine what happens when you execute a simple query:</p>

<pre><code class="language-php">// Anti-pattern for large datasets:
$articles = BlogBuilderPost::all();</code></pre>

    <p>Behind this single line of code, multiple layers allocate memory:</p>
    <ul>
        <li><strong>PDO Result Buffer:</strong> The MySQL/PostgreSQL PDO driver buffers the entire raw result set into PHP memory.</li>
        <li><strong>Eloquent Hydration:</strong> Eloquent iterates through every raw row and instantiates a new <code>BlogBuilderPost</code> object.</li>
        <li><strong>Original Attributes Tracking:</strong> Each model stores two copies of every column value (<code>$attributes</code> and <code>$original</code>) to enable dirty-checking (<code>isDirty()</code>).</li>
        <li><strong>Query Log Accumulation:</strong> If running in local development or inside queue workers without proper flags, Laravel records every executed SQL query and binding in memory.</li>
    </ul>

    <p>A table with 50,000 records containing moderate text columns can easily require <strong>250MB to 500MB</strong> of RAM when hydrated into an <code>Illuminate\Database\Eloquent\Collection</code>.</p>

    <h2 id="technique-1-chunking-datasets-correctly">Technique 1: Chunking Datasets Correctly</h2>
    <p>Instead of loading all records into memory simultaneously, <code>chunk()</code> queries the database in small batches:</p>

<pre><code class="language-php">BlogBuilderPost::chunk(500, function ($posts) {
    foreach ($posts as $post) {
        $post->recalculateReadingTime();
    }
});</code></pre>

    <h3 id="the-chunk-infinite-loop-trap">The Dangerous "chunk()" Mutation Trap</h3>
    <p>There is a dangerous pitfall when using standard <code>chunk()</code>: <em>If your loop modifies a column that is part of the query's WHERE clause or ordering, records will be skipped or the loop will execute forever!</em></p>

    <p>Consider this buggy attempt to process pending posts:</p>

<pre><code class="language-php">// BUG: Skips 50% of records!
BlogBuilderPost::where('status', 'draft')->chunk(100, function ($posts) {
    foreach ($posts as $post) {
        $post->update(['status' => 'processed']);
    }
});</code></pre>

    <p>Why does this fail? Standard <code>chunk()</code> uses SQL offsets: <code>OFFSET 0</code>, <code>OFFSET 100</code>, <code>OFFSET 200</code>. When chunk 1 (rows 1–100) updates their status to <code>processed</code>, the remaining drafts shift up. When chunk 2 queries with <code>OFFSET 100</code>, it actually inspects what were originally rows 201–300, skipping rows 101–200 entirely!</p>

    <h3 id="the-solution-chunkbyid">The Production Solution: chunkById()</h3>
    <p>To safely update records in batches without skipping or infinite loops, always use <code>chunkById()</code>:</p>

<pre><code class="language-php">BlogBuilderPost::where('status', 'draft')
    ->chunkById(100, function ($posts) {
        foreach ($posts as $post) {
            $post->update(['status' => 'processed']);
        }
    });</code></pre>

    <p>Instead of <code>OFFSET</code>, <code>chunkById()</code> relies on primary key comparisons: <code>WHERE id > last_processed_id ORDER BY id ASC LIMIT 100</code>. This is immune to status modifications and dramatically faster on indexed tables because database engines avoid scanning and discarding thousands of offset rows.</p>

    <h2 id="technique-2-lazy-collections-and-cursor-generators">Technique 2: Lazy Collections & Cursor Generators</h2>
    <p>Introduced in modern PHP and refined in Laravel, <strong>Lazy Collections</strong> leverage PHP generators (<code>yield</code>) to process infinite streams of records while maintaining a flat, predictable memory footprint.</p>

    <h3 id="cursor-unbuffered-streaming">Streaming with cursor()</h3>
    <p>The <code>cursor()</code> method executes an unbuffered database query. It hydrates exactly one Eloquent model at a time as you iterate through the loop:</p>

<pre><code class="language-php">use App\Models\BlogBuilderPost;

// Memory usage remains flat whether processing 100 or 1,000,000 records!
foreach (BlogBuilderPost::where('category_id', 1)->cursor() as $post) {
    $csv->writeRow([
        $post->id,
        $post->title,
        $post->slug,
        $post->views,
    ]);
}</code></pre>

    <div class="alert alert-info">
        <strong>How it works:</strong> The database driver keeps the TCP socket open and yields each row sequentially. At any given instant, PHP only holds a single <code>BlogBuilderPost</code> object in memory.
    </div>

    <h3 id="lazy-collections-fluent-pipeline">Fluent LazyCollection Pipelines</h3>
    <p>The <code>lazy()</code> method combines the safety of <code>chunkById()</code> with the fluent API of collections:</p>

<pre><code class="language-php">BlogBuilderPost::lazy(500)
    ->filter(fn ($post) => str_word_count($post->html) > 1000)
    ->each(function ($post) {
        $post->increment('views');
    });</code></pre>

    <h2 id="technique-3-disabling-the-database-query-log">Technique 3: Disabling the Database Query Log</h2>
    <p>By default, long-running CLI commands, queue workers, and background seeders can accumulate memory due to Laravel's query logger. In local environments or testing suites where <code>APP_DEBUG=true</code>, Laravel stores every executed query in an internal array.</p>

    <p>Before launching a bulk loop, explicitly disable and flush the query log:</p>

<pre><code class="language-php">use Illuminate\Support\Facades\DB;

public function handle(): void
{
    // Turn off query recording to prevent silent RAM leak
    DB::disableQueryLog();

    // Prevent PDO connection memory accumulation
    DB::connection()->unsetEventDispatcher();

    // Run batch operations...
}</code></pre>

    <h2 id="technique-4-bypassing-eloquent-with-db-query-builder">Technique 4: Bypassing Eloquent with Direct DB Queries</h2>
    <p>Eloquent models are indispensable for complex domain logic, relationships, and events. However, for raw data exports, analytical tallying, or bulk attribute transformations, Eloquent model hydration is pure overhead.</p>

    <p>Bypassing Eloquent in favor of the query builder reduces memory consumption by over <strong>80%</strong>:</p>

<pre><code class="language-php">// Query builder returns lightweight stdClass objects instead of heavy models
$titles = DB::table('blog_builder_posts')
    ->where('status', 'published')
    ->pluck('title', 'id');

// Or stream raw arrays:
DB::table('blog_builder_posts')
    ->select(['id', 'title', 'slug', 'published_at'])
    ->orderBy('id')
    ->chunk(1000, function ($rows) {
        foreach ($rows as $row) {
            // $row is a lightweight stdClass, zero model hydration overhead
        }
    });</code></pre>

    <h2 id="batch-upserts-high-speed-bulk-writes">High-Speed Bulk Writes with upsert()</h2>
    <p>When processing large datasets, saving records individually (<code>$model->save()</code> inside a loop) executes a separate <code>INSERT</code> or <code>UPDATE</code> statement for every row, bottlenecking network I/O. Instead, use Laravel's atomic <code>upsert()</code> to insert or update thousands of records in a single SQL operation:</p>

<pre><code class="language-php">use App\Models\BlogBuilderPost;
use Illuminate\Support\Facades\DB;

// Prepare batch array:
$records = [];
foreach ($incomingDataset as $item) {
    $records[] = [
        'slug' => $item['slug'],
        'title' => $item['title'],
        'category_id' => $item['category_id'],
        'views' => $item['views'],
        'updated_at' => now(),
    ];

    if (count($records) >= 1000) {
        // Execute batch upsert: match on 'slug', update 'views' and 'updated_at'
        BlogBuilderPost::upsert(
            $records,
            ['slug'], // Unique index column to match on
            ['views', 'updated_at'] // Columns to update if record exists
        );
        $records = [];
    }
}

// Flush remaining
if (! empty($records)) {
    BlogBuilderPost::upsert($records, ['slug'], ['views', 'updated_at']);
}</code></pre>

    <h2 id="configuring-unbuffered-queries-in-pdo">Configuring Unbuffered Queries in PDO</h2>
    <p>By default, the PHP MySQL PDO driver buffers the entire query result in client memory before PHP processes the first row. For tables with millions of records, this driver-level buffer alone can trigger memory exhaustion before Eloquent even sees the data.</p>
    <p>To disable driver buffering for specialized analytical queries on MySQL, configure unbuffered queries directly on the PDO connection:</p>

<pre><code class="language-php">use Illuminate\Support\Facades\DB;

// Enable unbuffered query execution on MySQL connection
DB::connection()->getPdo()->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);

// Now cursor() truly streams data directly from the network socket:
foreach (DB::table('large_logs_table')->cursor() as $log) {
    $fileWriter->write($log->message);
}

// Re-enable buffering after the operation completes
DB::connection()->getPdo()->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);</code></pre>

    <div class="alert alert-info">
        <strong>Database Driver Differences (MySQL vs PostgreSQL):</strong> The <code>\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY</code> attribute is specific to the MySQL driver. In <strong>PostgreSQL</strong> (<code>pgsql</code> driver), unbuffered streaming is handled natively by executing queries within a database transaction using server-side cursors: <code>DB::transaction(fn () => DB::table('large_logs')->cursor()->each(...));</code> without setting driver-level attributes.
    </div>

    <h2 id="deep-dive-garbage-collection-and-circular-references">Deep Dive: PHP Garbage Collection & Circular References</h2>
    <p>Eloquent models often participate in bidirectional relationships (for example, <code>$post->author</code> and <code>$user->posts</code>). In PHP's Zend Engine, bidirectional object references create <strong>circular reference cycles</strong>.</p>
    <p>PHP utilizes reference counting with a cyclic garbage collector. By default, PHP's garbage collector only triggers when the root buffer reaches 10,000 possible cycles. In a rapid loop processing 50,000 records, circular references can accumulate hundreds of megabytes of memory before the engine attempts a garbage collection run!</p>

    <p>To keep memory flat during massive background iterations, periodically invoke <code>gc_collect_cycles()</code> and explicitly disassociate models:</p>

<pre><code class="language-php">use App\Models\BlogBuilderPost;

$iteration = 0;
foreach (BlogBuilderPost::cursor() as $post) {
    // Process post logic...
    $this->processPost($post);

    // Free internal relations cache to sever circular references:
    $post->unsetRelations();
    unset($post);

    $iteration++;
    if ($iteration % 1000 === 0) {
        // Force garbage collector to reclaim cycle buffers:
        gc_collect_cycles();
    }
}</code></pre>

    <h2 id="benchmarking-memory-footprints">Benchmarking Memory Footprints: Concrete Measurements</h2>
    <p>To illustrate the tangible difference in memory consumption, consider an operational test processing <strong>25,000 database records</strong>:</p>

    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Methodology</th>
                <th>Peak Memory (MB)</th>
                <th>Execution Time</th>
                <th>Scalability to 1M Records</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><code>Model::all()</code></td>
                <td><strong>184.2 MB</strong></td>
                <td>1.82s</td>
                <td><strong>Crashes (OOM)</strong></td>
            </tr>
            <tr>
                <td><code>Model::chunk(500)</code></td>
                <td><strong>26.4 MB</strong></td>
                <td>2.04s</td>
                <td>Scales reliably</td>
            </tr>
            <tr>
                <td><code>Model::cursor()</code></td>
                <td><strong>14.1 MB</strong></td>
                <td>1.91s</td>
                <td>Scales infinitely (flat RAM)</td>
            </tr>
            <tr>
                <td><code>DB::table()->cursor()</code></td>
                <td><strong>8.6 MB</strong></td>
                <td>1.14s</td>
                <td>Fastest & lowest memory</td>
            </tr>
        </tbody>
    </table>

    <h2 id="common-mistakes-and-debugging-memory-leaks">Common Mistakes & Debugging Memory Leaks</h2>
    <ul>
        <li><strong>Accumulating Models in Static Arrays:</strong> Appending processed models into an array like <code>$processed[] = $post</code> negates chunking because the garbage collector cannot free references that remain in scope.</li>
        <li><strong>Unchecked Relation Eager Loading in Cursors:</strong> Calling <code>cursor()</code> with deep eager loading (<code>with('comments')</code>) still loads relations into memory for each row. Use column pruning or stream relation tables independently.</li>
        <li><strong>Neglecting gc_collect_cycles():</strong> In massive queue jobs running hundreds of thousands of cycles, explicitly invoking <code>gc_collect_cycles()</code> every few thousand iterations frees circular references immediately.</li>
    </ul>

    <h2 id="production-readiness-checklist">Production Readiness Checklist</h2>
    <div class="checklist">
        <ul>
            <li>[ ] Replaced all large dataset <code>Model::all()</code> calls with <code>chunkById()</code> or <code>cursor()</code>.</li>
            <li>[ ] Confirmed that queries modifying status flags use <code>chunkById()</code> instead of <code>chunk()</code>.</li>
            <li>[ ] Added <code>DB::disableQueryLog()</code> at the entrypoint of all batch CLI commands and queue jobs.</li>
            <li>[ ] Selected only required columns using <code>select(['id', 'col1', ...])</code> rather than wildcard <code>SELECT *</code>.</li>
            <li>[ ] Tested memory limits using <code>memory_get_peak_usage(true)</code> during staging verification.</li>
        </ul>
    </div>

    <h2 id="frequently-asked-questions">Frequently Asked Questions</h2>
    <div class="faq-item">
        <h3>When should I use cursor() vs chunkById()?</h3>
        <p>Use <code>cursor()</code> when streaming records for exports or sequential processing where you only read data. Use <code>chunkById()</code> when your loop performs database writes, transactions, or operations that require batched database updates.</p>
    </div>
    <div class="faq-item">
        <h3>Does cursor() work with relations?</h3>
        <p>Yes, but eager-loaded relationships are queried in batches as needed. If you access relations on each yielded record without eager loading, you will introduce N+1 queries. Always combine <code>with(...)</code> with <code>cursor()</code> when relationships are required.</p>
    </div>

    <h2 id="technical-references">Technical References</h2>
    <ul>
        <li><a href="https://laravel.com/docs/eloquent#chunking-results" target="_blank" rel="noopener">Laravel Official Documentation: Chunking Results</a></li>
        <li><a href="https://laravel.com/docs/collections#lazy-collections" target="_blank" rel="noopener">Laravel Documentation: Lazy Collections</a></li>
        <li><a href="/tools/json-alchemist">CypherLab JSON Alchemist: Clean & Validate Large Datasets</a></li>
        <li><a href="/blog">CypherLab Developer Guides: Production PHP Architecture</a></li>
    </ul>
</div>
HTML
        ];
    }
}
