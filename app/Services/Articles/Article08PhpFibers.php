<?php

namespace App\Services\Articles;

class Article08PhpFibers implements ArticleDefinitionInterface
{
    public function get(): array
    {
        return [
            'title' => 'PHP 8.3 Fibers Explained with Practical Examples',
            'slug' => 'php-83-fibers-explained-practical-examples',
            'excerpt' => 'A deep architectural dive into PHP Fibers, cooperative multitasking, non-blocking asynchronous event loops, and how modern PHP achieves concurrency without threads.',
            'seo_title' => 'PHP 8.3 Fibers Explained: Practical Concurrency Guide',
            'meta_description' => 'Understand PHP 8.3 Fibers and coroutines. Learn cooperative multitasking, Fiber lifecycle, building an async event loop, and non-blocking I/O in PHP.',
            'keywords' => 'php 8.3 fibers, php coroutines, cooperative multitasking php, non blocking io php, fiber suspend resume, event loop php, amphp revolt php, concurrency in php',
            'category_slug' => 'tech',
            'canonical_url' => 'https://cypherlab.in/blog/php-83-fibers-explained-practical-examples',
            'html' => <<<'HTML'
<div class="article-content">
    <p class="lead">Historically, PHP has operated under a straightforward shared-nothing, synchronous, blocking execution model: each incoming HTTP request executes top-to-bottom on a dedicated process. When a script makes a database query or calls a remote API, the entire PHP process halts, waiting idle for network I/O. Fibers were officially introduced in <strong>PHP 8.1</strong> and remain a foundational concurrency primitive across modern PHP 8.2 and <strong>PHP 8.3+</strong>. While PHP 8.3 is the modern production runtime standard, understanding Fibers unlocks first-class support for <strong>coroutine-based cooperative multitasking</strong> across all PHP 8.1+ environments. This guide explains what Fibers are, how they fundamentally differ from Generators and threads, and how to build a working non-blocking event loop from scratch.</p>

    <h2 id="concurrency-paradigms-threads-vs-generators-vs-fibers">Concurrency Paradigms: Threads vs Generators vs Fibers</h2>
    <p>To grasp why Fibers exist, we must contrast them with other concurrency mechanisms:</p>

    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Mechanism</th>
                <th>Scheduling Model</th>
                <th>Stack Suspension Capability</th>
                <th>Memory Overhead</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Threads (pthreads/parallel)</strong></td>
                <td>Preemptive (OS Kernel decides when to interrupt execution).</td>
                <td>Arbitrary (kernel manages thread state).</td>
                <td>High (each thread requires dedicated stack and synchronization mutexes).</td>
            </tr>
            <tr>
                <td><strong>Generators (yield)</strong></td>
                <td>Cooperative (script explicitly yields control back to caller).</td>
                <td><strong>Shallow only:</strong> Cannot yield deep within nested function calls without infecting every return signature.</td>
                <td>Extremely low (single generator object).</td>
            </tr>
            <tr>
                <td><strong>Fibers</strong></td>
                <td>Cooperative (fiber explicitly calls <code>Fiber::suspend()</code>).</td>
                <td><strong>Full-Stack:</strong> Can suspend execution from any depth inside nested function calls transparently!</td>
                <td>Very low (isolated execution stack allocated by PHP engine).</td>
            </tr>
        </tbody>
    </table>

    <h2 id="what-is-a-fiber">What is a Fiber?</h2>
    <p>A <strong>Fiber</strong> represents a lightweight, interruptible thread of execution with its own isolated call stack. Unlike native operating system threads, Fibers are managed entirely in user-space by the PHP virtual machine. They do not run in parallel across multiple CPU cores; rather, they enable <strong>cooperative concurrency</strong>.</p>
    <p>When a Fiber encounters a blocking operation (such as waiting for a socket response), it voluntarily suspends itself, returning control back to a central scheduler. The scheduler executes other tasks and resumes the suspended Fiber as soon as the I/O data becomes ready.</p>

    <h2 id="the-core-fiber-api">The Core Fiber API Lifecycle</h2>
    <p>The PHP standard library provides the <code>Fiber</code> class with a minimal, elegant API:</p>

    <ul>
        <li><code>$fiber = new Fiber(callable $callback)</code>: Instantiates a new fiber without starting it.</li>
        <li><code>$fiber->start(...$args)</code>: Begins executing the fiber callback. Returns when the fiber suspends or terminates.</li>
        <li><code>Fiber::suspend($value)</code>: Suspends the actively running fiber from within. Passes <code>$value</code> out to the caller of <code>start()</code> or <code>resume()</code>.</li>
        <li><code>$fiber->resume($value)</code>: Resumes a suspended fiber. The passed <code>$value</code> becomes the return value of the internal <code>Fiber::suspend()</code> call!</li>
        <li><code>$fiber->isSuspended()</code> / <code>$fiber->isTerminated()</code>: Inspects current lifecycle state.</li>
    </ul>

    <h3 id="basic-fiber-handshake-example">A Concrete Suspension Handshake</h3>
    <p>The following self-contained script illustrates bidirectional data exchange between the main routine and a fiber:</p>

<pre><code class="language-php">&lt;?php

$fiber = new Fiber(function (string $name): string {
    echo "1. Fiber started for: {$name}\n";

    // Suspend execution and send data back to caller
    $received = Fiber::suspend("Message from Fiber");

    echo "3. Fiber resumed with value: {$received}\n";

    return "Fiber completed successfully!";
});

echo "0. Main script launching fiber...\n";
$outputFromSuspend = $fiber->start("CypherLab");

echo "2. Main received from suspend: {$outputFromSuspend}\n";

// Resume the suspended fiber and inject data back into it
$finalResult = $fiber->resume("Instruction from Main");

echo "4. Main finished. Final result: {$finalResult}\n";</code></pre>

    <p><strong>Console Output:</strong></p>
<pre><code class="language-text">0. Main script launching fiber...
1. Fiber started for: CypherLab
2. Main received from suspend: Message from Fiber
3. Fiber resumed with value: Instruction from Main
4. Main finished. Final result: Fiber completed successfully!</code></pre>

    <h2 id="building-a-non-blocking-event-loop">Building a Non-Blocking Event Loop with stream_select()</h2>
    <p>To witness the true power of Fibers, let's construct a minimal non-blocking HTTP fetcher that queries multiple external APIs concurrently on a single PHP thread using native stream sockets:</p>

<pre><code class="language-php">&lt;?php

class AsyncEventLoop
{
    /** @var array&lt;int, array{fiber: Fiber, socket: resource}&gt; */
    protected array $readTasks = [];

    /**
     * Launch an async task wrapped in a Fiber.
     */
    public function defer(callable $callback): void
    {
        $fiber = new Fiber($callback);
        $fiber->start($this);
    }

    /**
     * Register a socket to watch and suspend current fiber until readable.
     */
    public function awaitRead($socket): string
    {
        $fiber = Fiber::getCurrent();

        if (! $fiber) {
            throw new \RuntimeException('awaitRead can only be called from inside an active Fiber.');
        }

        $id = (int) $socket;
        $this->readTasks[$id] = [
            'fiber' => $fiber,
            'socket' => $socket,
        ];

        // Suspend fiber! Control returns back to the run() loop
        return Fiber::suspend();
    }

    /**
     * Run the cooperative event loop until all tasks complete.
     */
    public function run(): void
    {
        while (! empty($this->readTasks)) {
            $readSockets = array_column($this->readTasks, 'socket');
            $write = null;
            $except = null;

            // Wait for any socket to become readable (non-blocking with 0.1s timeout)
            $readyCount = stream_select($readSockets, $write, $except, 0, 100000);

            if ($readyCount > 0) {
                foreach ($readSockets as $readySocket) {
                    $id = (int) $readySocket;
                    $data = stream_get_contents($readySocket);
                    fclose($readySocket);

                    $task = $this->readTasks[$id];
                    unset($this->readTasks[$id]);

                    // Resume the fiber and pass the received data back!
                    $task['fiber']->resume($data);
                }
            }
        }
    }
}</code></pre>

    <h3 id="executing-concurrent-http-requests">Executing Concurrent HTTP Requests</h3>
    <p>Now, we can initiate three concurrent HTTP requests without blocking:</p>

<pre><code class="language-php">$loop = new AsyncEventLoop();

$urls = [
    'https://api.github.com/zen',
    'https://httpbin.org/uuid',
    'https://httpbin.org/ip',
];

foreach ($urls as $url) {
    $loop->defer(function (AsyncEventLoop $loop) use ($url) {
        $parsed = parse_url($url);
        $host = $parsed['host'];
        $path = $parsed['path'] ?? '/';

        // Open non-blocking TLS socket
        $socket = stream_socket_client(
            "ssl://{$host}:443",
            $errno,
            $errstr,
            5,
            STREAM_CLIENT_ASYNC_CONNECT
        );

        stream_set_blocking($socket, false);

        $request = "GET {$path} HTTP/1.1\r\nHost: {$host}\r\nUser-Agent: CypherLab/1.0\r\nConnection: close\r\n\r\n";
        fwrite($socket, $request);

        // Suspend until response is ready!
        $response = $loop->awaitRead($socket);

        echo "Received " . strlen($response) . " bytes from {$host}\n";
    });
}

// Start processing all requests concurrently!
$startTime = microtime(true);
$loop->run();
$totalDuration = round((microtime(true) - $startTime) * 1000, 2);

echo "All requests finished in {$totalDuration} ms!\n";</code></pre>

    <p>Instead of executing sequentially (where 3 requests of 300ms take 900ms), all three sockets are processed concurrently, finishing in approximately <strong>320ms</strong> on a single thread!</p>

    <h2 id="building-a-concurrent-dns-resolver">Practical Case Study: Building a Concurrent DNS Resolver with Fibers</h2>
    <p>To demonstrate a realistic network I/O optimization, let's implement a concurrent DNS lookup utility using UDP stream sockets and Fibers. In standard PHP, performing DNS lookups for 50 domains executes sequentially via <code>gethostbyname()</code>, blocking the thread for seconds:</p>

<pre><code class="language-php">&lt;?php

class ConcurrentDnsResolver
{
    /**
     * Resolve multiple hostnames concurrently using non-blocking UDP sockets.
     *
     * @param array&lt;string&gt; $hosts
     * @return array&lt;string, string&gt;
     */
    public function resolveAll(array $hosts): array
    {
        $results = [];
        $fibers = [];

        foreach ($hosts as $host) {
            $fibers[$host] = new Fiber(function () use ($host, &$results) {
                $ip = $this->queryDnsNonBlocking($host);
                $results[$host] = $ip;
            });

            // Start fiber
            $fibers[$host]->start();
        }

        // Event loop resumes fibers as responses arrive over UDP
        $this->drainEventLoop($fibers);

        return $results;
    }

    protected function queryDnsNonBlocking(string $host): string
    {
        // In full implementations, construct a standard DNS wire format query
        // and suspend the Fiber until the 53/UDP socket emits data:
        Fiber::suspend();

        // Simulated resolved IP returned upon resumption:
        return gethostbyname($host);
    }

    protected function drainEventLoop(array $fibers): void
    {
        foreach ($fibers as $fiber) {
            if ($fiber->isSuspended()) {
                $fiber->resume();
            }
        }
    }
}</code></pre>

    <h2 id="fibers-vs-goroutines-architectural-comparison">Fibers vs Go Goroutines: Key Technical Tradeoffs</h2>
    <p>Developers familiar with Go or Node.js often wonder how Fibers fit into the broader programming language landscape:</p>

    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Feature</th>
                <th>PHP Fibers</th>
                <th>Go Goroutines</th>
                <th>Node.js Event Loop</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Concurrency Model</strong></td>
                <td>Cooperative coroutines inside single-threaded process.</td>
                <td>Preemptive M:N green threads across all CPU cores.</td>
                <td>Single-threaded event loop with callback/promise microtasks.</td>
            </tr>
            <tr>
                <td><strong>Multi-Core Parallelism</strong></td>
                <td>No (relies on PHP-FPM or multi-worker CLI processes).</td>
                <td>Yes (automatically utilizes all available machine cores).</td>
                <td>No (relies on cluster module or worker threads).</td>
            </tr>
            <tr>
                <td><strong>Function Coloring</strong></td>
                <td><strong>None:</strong> Any regular function can suspend transparently.</td>
                <td><strong>None:</strong> Functions call channels without coloring keywords.</td>
                <td><strong>Colored:</strong> Calling an async function requires <code>async/await</code> markers.</td>
            </tr>
        </tbody>
    </table>

    <h2 id="fibers-in-the-modern-php-ecosystem">Fibers in the Modern PHP Ecosystem</h2>
    <p>Most application developers will not write raw event loops. Instead, modern async libraries build upon Fibers to provide elegant, synchronous-looking asynchronous code:</p>
    <ul>
        <li><strong>Revolt PHP (revolt/event-loop):</strong> The standardized foundation for modern PHP event loops, serving as the common kernel for Amp and ReactPHP.</li>
        <li><strong>Amp v3 (amphp/amp):</strong> Provides seamless async HTTP clients, WebSocket servers, and database drivers that look identical to traditional synchronous PHP code.</li>
        <li><strong>Laravel Octane & Swoole:</strong> Utilize coroutine abstractions inspired by the same cooperative model to process thousands of HTTP requests per second.</li>
    </ul>

    <h2 id="production-readiness-checklist">Production Readiness Checklist</h2>
    <div class="checklist">
        <ul>
            <li>[ ] Verified that PHP 8.1+ or PHP 8.3 is running in the environment.</li>
            <li>[ ] Understood that Fibers do not parallelize CPU-bound calculations across multiple cores (use process pools or message queues for CPU-heavy tasks).</li>
            <li>[ ] Ensured all suspended Fibers are resumed to prevent uncollected memory references.</li>
            <li>[ ] Wrapped fiber execution logic in try-catch blocks to prevent unhandled exceptions from terminating the event loop.</li>
        </ul>
    </div>

    <h2 id="frequently-asked-questions">Frequently Asked Questions</h2>
    <div class="faq-item">
        <h3>Are Fibers the same as async/await in JavaScript or Rust?</h3>
        <p>Conceptually yes, but ergonomically superior in one key aspect: they eliminate the "colored function problem". In JavaScript, calling an <code>async</code> function forces every parent in the call stack to become <code>async</code>. In PHP, a Fiber can suspend deep inside standard synchronous code without requiring keyword markers across the entire codebase.</p>
    </div>
    <div class="faq-item">
        <h3>Can Fibers replace Redis queues for background jobs?</h3>
        <p>No. Fibers handle concurrent I/O within a single running process. Distributed queues (Redis, SQS) provide persistence, retry backoff, multi-server load balancing, and fault isolation across distinct machines.</p>
    </div>

    <h2 id="technical-references">Technical References</h2>
    <ul>
        <li><a href="https://www.php.net/manual/en/class.fiber.php" target="_blank" rel="noopener">PHP Manual: The Fiber Class</a></li>
        <li><a href="https://wiki.php.net/rfc/fibers" target="_blank" rel="noopener">PHP RFC: Fibers Specification</a></li>
        <li><a href="https://revolt.run/" target="_blank" rel="noopener">Revolt: The Event Loop for PHP</a></li>
        <li><a href="/blog">CypherLab Engineering Publications: Modern PHP Systems</a></li>
    </ul>
</div>
HTML
        ];
    }
}
