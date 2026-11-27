<?php

namespace App\Services\Articles;

class Article03QueueJobs implements ArticleDefinitionInterface
{
    public function get(): array
    {
        return [
            'title' => 'Laravel Queue Jobs: Retry, Timeout and Failed Job Handling',
            'slug' => 'laravel-queue-jobs-retry-timeout-failed-job-handling',
            'excerpt' => 'A production engineering guide to building resilient asynchronous queue pipelines in Laravel, covering exponential backoff, worker timeouts, idempotency locks, and dead-letter recovery.',
            'seo_title' => 'Laravel Queue Jobs: Retry, Timeout & Failed Job Mastery',
            'meta_description' => 'Master resilient queue architecture in Laravel. Learn exponential backoffs, worker vs job timeouts, failed job callbacks, and atomic lock idempotency.',
            'keywords' => 'laravel queue jobs, laravel failed jobs, queue retry backoff, queue timeout, horizon supervision, atomic locks, idempotent jobs, dead letter queue',
            'category_slug' => 'tech',
            'canonical_url' => 'https://cypherlab.in/blog/laravel-queue-jobs-retry-timeout-failed-job-handling',
            'html' => <<<'HTML'
<div class="article-content">
    <p class="lead">Asynchronous queue processing is the backbone of high-throughput web applications. Offloading compute-heavy tasks—such as PDF compilation, webhook dispatches, video transcoding, and third-party API synchronizations—keeps HTTP request-response cycles sub-100ms. However, without meticulous failure handling, background workers can silently drop tasks, trigger cascading timeout loops, or cause destructive duplicate executions. This guide details how to build fault-tolerant, resilient queue architectures in Laravel.</p>

    <h2 id="job-lifecycle-and-state-transitions">The Queue Job Lifecycle & State Transitions</h2>
    <p>When you dispatch an Eloquent-backed job in Laravel, the application serializes the job class instance into a JSON payload and pushes it onto a message transport (Redis, Amazon SQS, RabbitMQ, or a database table). A dedicated queue worker process (<code>php artisan queue:work</code>) polls the transport, retrieves the payload, deserializes it, reconstructs model instances via the <code>SerializesModels</code> trait, and invokes the <code>handle()</code> method.</p>

    <p>During execution, a job can experience one of four lifecycle outcomes:</p>
    <ul>
        <li><strong>Success:</strong> The <code>handle()</code> method terminates without unhandled exceptions; the worker acknowledges the transport and pops the job permanently.</li>
        <li><strong>Release (Retry):</strong> An exception occurs or code explicitly calls <code>$this->release($delay)</code>, placing the job back into the queue for a subsequent attempt.</li>
        <li><strong>Timeout:</strong> The job exceeds its configured execution window, causing the supervisor or PHP process manager to terminate execution via a POSIX <code>SIGKILL</code> signal.</li>
        <li><strong>Permanent Failure:</strong> The job exceeds its retry count (<code>$tries</code>) or hits an unrecoverable exception, triggering the <code>failed()</code> callback and moving to the <code>failed_jobs</code> database table.</li>
    </ul>

    <h2 id="configuring-retries-and-backoff-strategies">Configuring Retries & Backoff Strategies</h2>
    <p>A naive queue job blindly retrying on failure often hammers failing downstream APIs, triggering rate-limit bans or cascading outages. Laravel provides sophisticated retry controls directly on the job class.</p>

    <h3 id="exponential-backoff-arrays">1. Exponential Backoff Arrays</h3>
    <p>Instead of retrying immediately, define an array on the <code>$backoff</code> property to space out retry attempts progressively:</p>

<pre><code class="language-php">namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Throwable;

class SyncExternalCustomerProfile implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Maximum number of times the job may be attempted.
     */
    public int $tries = 4;

    /**
     * Progressive delay in seconds between retries:
     * Attempt 1 fails -> wait 10s -> Attempt 2 fails -> wait 30s -> Attempt 3 fails -> wait 120s
     */
    public array $backoff = [10, 30, 120];

    /**
     * Maximum number of unhandled exceptions allowed before failing.
     */
    public int $maxExceptions = 3;

    public function __construct(public int $customerId) {}

    public function handle(): void
    {
        $response = Http::timeout(10)->post('https://api.partner.com/v1/sync', [
            'customer_id' => $this->customerId,
        ]);

        if ($response->serverError()) {
            // Throw exception to trigger backoff retry
            throw new \RuntimeException('Upstream server error: ' . $response->status());
        }
    }
}</code></pre>

    <h3 id="dynamic-retry-until">2. Time-Based Retries with retryUntil()</h3>
    <p>For jobs with a strict delivery deadline (such as sending a real-time ride-hailing notification or auction bid), retrying after 30 minutes is useless. Use <code>retryUntil()</code> to set a hard expiration timestamp:</p>

<pre><code class="language-php">use DateTime;

/**
 * Determine the time at which the job should timeout.
 */
public function retryUntil(): DateTime
{
    // Continuously retry if transient failures occur, but abort if not successful within 5 minutes
    return now()->addMinutes(5);
}</code></pre>

    <h2 id="demystifying-worker-timeout-vs-job-timeout">Demystifying Worker Timeout vs Job Timeout</h2>
    <p>One of the most frequent sources of production queue incidents is a misunderstanding of how timeouts are enforced between the worker CLI and the job class.</p>

    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Configuration Level</th>
                <th>Syntax / Location</th>
                <th>Behavior & Mechanism</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Job Level</strong></td>
                <td><code>public int $timeout = 30;</code> inside Job class</td>
                <td>Enforced via PHP process timer (pcntl alarm). Triggers a <code>MaxAttemptsExceededException</code> or timeout exception within the PHP worker.</td>
            </tr>
            <tr>
                <td><strong>Worker CLI Level</strong></td>
                <td><code>php artisan queue:work --timeout=60</code></td>
                <td>Enforced by the parent CLI process. If the child process handling the job does not finish within 60 seconds, the parent issues a <code>SIGKILL</code> to kill the worker.</td>
            </tr>
        </tbody>
    </table>

    <div class="alert alert-danger">
        <strong>The Golden Timeout Rule:</strong> Your worker CLI timeout (<code>--timeout</code>) MUST always be comfortably higher than your individual job timeout (<code>$timeout</code>). For example, if a job has <code>public $timeout = 60;</code>, your worker must be started with <code>--timeout=75</code> or higher. If the worker timeout is lower, the worker process is killed abruptly by the OS before Laravel has the opportunity to record the failed job in the database!
    </div>

    <h2 id="production-supervisor-configuration">Production Process Supervision with Supervisor</h2>
    <p>In production Linux environments, queue workers must be kept continuously alive, restarted upon failure, and gracefully terminated during deployments. The industry standard tool for managing worker processes is <strong>Supervisor</strong>.</p>

    <h3 id="supervisor-conf-template">1. Production /etc/supervisor/conf.d/laravel-worker.conf</h3>
<pre><code class="language-ini">[program:cypherlab-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/cypherlab/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600 --max-jobs=1000 --timeout=90
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=4
redirect_stderr=true
stdout_logfile=/var/www/cypherlab/storage/logs/worker.log
stopwaitsecs=100</code></pre>

    <p>Notice three critical production flags in this configuration:</p>
    <ul>
        <li><code>--max-time=3600</code>: Restarts each worker every hour to eliminate long-term memory leaks.</li>
        <li><code>--max-jobs=1000</code>: Restarts the process after processing 1,000 jobs, preventing circular reference memory accumulation.</li>
        <li><code>stopwaitsecs=100</code>: When deploying or restarting, Supervisor waits up to 100 seconds (longer than our 90s worker timeout) to allow in-flight jobs to complete gracefully before issuing a forceful <code>SIGKILL</code>.</li>
    </ul>

    <h2 id="circuit-breaker-pattern-for-downstream-apis">The Circuit Breaker Pattern for External APIs</h2>
    <p>When an external provider (such as an SMS gateway or payment processor) suffers a major outage, thousands of queued jobs will rapidly fail, consuming all your retries and polluting the <code>failed_jobs</code> table. Implementing a <strong>Circuit Breaker</strong> pauses queue processing for that provider automatically:</p>

<pre><code class="language-php">namespace App\Services;

use Illuminate\Support\Facades\Cache;

class CircuitBreaker
{
    public static function isOpen(string $serviceName): bool
    {
        return Cache::has("circuit_breaker:{$serviceName}:open");
    }

    public static function recordFailure(string $serviceName, int $failureThreshold = 5, int $cooldownSeconds = 120): void
    {
        $key = "circuit_breaker:{$serviceName}:failures";
        $failures = Cache::increment($key);

        if ($failures === 1) {
            Cache::put($key, 1, 60); // 1-minute tracking window
        }

        if ($failures >= $failureThreshold) {
            // Trip the circuit breaker for 2 minutes
            Cache::put("circuit_breaker:{$serviceName}:open", true, $cooldownSeconds);
            Cache::forget($key);
        }
    }

    public static function reset(string $serviceName): void
    {
        Cache::forget("circuit_breaker:{$serviceName}:open");
        Cache::forget("circuit_breaker:{$serviceName}:failures");
    }
}</code></pre>

    <p>Inside your job class, check the circuit breaker before executing:</p>

<pre><code class="language-php">public function handle(): void
{
    if (CircuitBreaker::isOpen('payment_gateway')) {
        // Circuit open: release back to queue for 60 seconds without consuming a retry attempt!
        $this->release(60);
        return;
    }

    try {
        $this->callExternalPaymentProvider();
        CircuitBreaker::reset('payment_gateway');
    } catch (\Throwable $e) {
        CircuitBreaker::recordFailure('payment_gateway');
        throw $e;
    }
}</code></pre>

    <h2 id="achieving-idempotency-with-atomic-locks">Achieving Idempotency with Atomic Locks</h2>
    <p>Queues in distributed systems guarantee <strong>at-least-once delivery</strong>, not exactly-once delivery. Network partitions or worker restarts can cause a job to be picked up twice. If a job charges a credit card or generates an invoice, duplicate execution is catastrophic.</p>

    <h3 id="implementing-cache-locks">1. Guarding Jobs with Cache::lock()</h3>
    <p>Use atomic Redis cache locks to guarantee that duplicate dispatches cannot execute simultaneously:</p>

<pre><code class="language-php">use Illuminate\Support\Facades\Cache;

public function handle(): void
{
    $lockKey = 'process_order_lock_' . $this->orderId;

    // Acquire lock for 60 seconds with no blocking wait
    $lock = Cache::lock($lockKey, 60);

    if (! $lock->get()) {
        // Another worker is actively processing this order; release back to queue
        $this->release(10);
        return;
    }

    try {
        // Perform critical transaction
        $this->executeBilling();
    } finally {
        $lock->release();
    }
}</code></pre>

    <h3 id="shouldbeunique-interface">2. Native ShouldBeUnique Interface</h3>
    <p>Laravel provides first-party unique job contracts. Implementing <code>ShouldBeUnique</code> prevents duplicate jobs with the same key from being queued simultaneously:</p>

<pre><code class="language-php">use Illuminate\Contracts\Queue\ShouldBeUnique;

class ProcessMonthlySubscription implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $uniqueFor = 3600; // Unique lock held for 1 hour

    public function uniqueId(): string
    {
        return (string) $this->subscriptionId;
    }

    public function handle(): void
    {
        // Executes strictly once per hour per subscription
    }
}</code></pre>

    <h2 id="handling-failed-jobs-gracefully">Handling Failed Jobs Gracefully</h2>
    <p>When a job exhausts all retries, Laravel triggers the <code>failed()</code> method on the job class. This is your hook to clean up state, notify operators, and alert stakeholders:</p>

<pre><code class="language-php">use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use App\Notifications\CriticalQueueJobFailedNotification;

/**
 * Handle a job failure.
 */
public function failed(?Throwable $exception): void
{
    // 1. Mark domain entity as failed in database
    Order::where('id', $this->orderId)->update([
        'status' => 'payment_failed',
        'failure_reason' => $exception?->getMessage(),
    ]);

    // 2. Alert engineering team via Slack/PagerDuty
    Notification::route('slack', config('services.slack.webhook_url'))
        ->notify(new CriticalQueueJobFailedNotification($this->orderId, $exception));

    Log::channel('critical')->error(sprintf(
        'Queue Job [%s] permanently failed for Order #%d: %s',
        static::class,
        $this->orderId,
        $exception?->getMessage()
    ));
}</code></pre>

    <h2 id="dead-letter-queues-and-manual-retry-cli">Dead-Letter Queues & Manual Retry CLI</h2>
    <p>Failed jobs are recorded in the <code>failed_jobs</code> database table. You can inspect, debug, and replay failed jobs using Artisan commands:</p>

<pre><code class="language-bash"># List all failed jobs
php artisan queue:failed

# Retry a specific failed job by its UUID
php artisan queue:retry 550e8400-e29b-41d4-a716-446655440000

# Retry all failed jobs on the billing queue
php artisan queue:retry --queue=billing

# Purge all failed jobs older than 30 days
php artisan queue:prune-failed --hours=720</code></pre>

    <h2 id="production-readiness-checklist">Production Readiness Checklist</h2>
    <div class="checklist">
        <ul>
            <li>[ ] Configured <code>$tries</code> and progressive <code>$backoff</code> on every queue job.</li>
            <li>[ ] Ensured <code>--timeout</code> on <code>queue:work</code> exceeds individual job <code>$timeout</code> by at least 15 seconds.</li>
            <li>[ ] Guarded financial and destructive jobs with <code>ShouldBeUnique</code> or <code>Cache::lock()</code>.</li>
            <li>[ ] Configured alert notifications inside the <code>failed()</code> lifecycle callback.</li>
            <li>[ ] Added automated pruning for <code>failed_jobs</code> to prevent unbounded database table bloat.</li>
        </ul>
    </div>

    <h2 id="frequently-asked-questions">Frequently Asked Questions</h2>
    <div class="faq-item">
        <h3>Why do my queue workers ignore code changes after deployment?</h3>
        <p>Because <code>queue:work</code> is a long-lived PHP process that holds application code in memory. After deploying code, you must execute <code>php artisan queue:restart</code> to instruct running workers to gracefully terminate after completing their active job, allowing supervisor to spawn new workers running the fresh code.</p>
    </div>
    <div class="faq-item">
        <h3>What is the difference between queue:work and queue:listen?</h3>
        <p><code>queue:work</code> boots the entire Laravel framework once and reuses that in-memory state across multiple jobs for maximum performance. <code>queue:listen</code> boots a brand new PHP process for every single job; while helpful in local development because it automatically picks up file edits, it carries massive overhead and should never be used in production.</p>
    </div>

    <h2 id="technical-references">Technical References</h2>
    <ul>
        <li><a href="https://laravel.com/docs/queues" target="_blank" rel="noopener">Laravel Official Documentation: Queues</a></li>
        <li><a href="https://laravel.com/docs/horizon" target="_blank" rel="noopener">Laravel Horizon Redis Queue Supervision</a></li>
        <li><a href="/tools/json-alchemist">CypherLab JSON Alchemist: Inspect Serialized Payloads</a></li>
        <li><a href="/blog">CypherLab Engineering Publications: Modern Backend Resilience</a></li>
    </ul>
</div>
HTML
        ];
    }
}
