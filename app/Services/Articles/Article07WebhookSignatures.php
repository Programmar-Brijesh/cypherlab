<?php

namespace App\Services\Articles;

class Article07WebhookSignatures implements ArticleDefinitionInterface
{
    public function get(): array
    {
        return [
            'title' => 'Laravel Webhook Signature Verification: Complete Implementation',
            'slug' => 'laravel-webhook-signature-verification-implementation',
            'excerpt' => 'A production guide to securing incoming webhooks from Stripe, GitHub, and Shopify using HMAC-SHA256 signatures, constant-time verification, and replay attack prevention.',
            'seo_title' => 'Laravel Webhook Signature Verification: Production Guide',
            'meta_description' => 'Secure incoming webhooks in Laravel. Learn HMAC-SHA256 verification, raw payload handling with getContent(), hash_equals timing defense, and idempotent processing.',
            'keywords' => 'laravel webhook verification, hmac sha256 signature, stripe webhook laravel, timing attack prevention, hash_equals php, idempotent webhook processing, raw payload getContent',
            'category_slug' => 'tech',
            'canonical_url' => 'https://cypherlab.in/blog/laravel-webhook-signature-verification-implementation',
            'html' => <<<'HTML'
<div class="article-content">
    <p class="lead">Webhooks are the primary mechanism for receiving asynchronous event notifications from third-party payment gateways (Stripe, Razorpay), commerce engines (Shopify), and developer platforms (GitHub, GitLab). However, an unauthenticated webhook endpoint is an open vulnerability: anyone on the internet can POST forged payloads to your server, triggering false order completions, elevated privileges, or corrupted balances. This guide walks through implementing cryptographically secure HMAC signature verification, timing attack prevention, and idempotent event processing in Laravel.</p>

    <h2 id="the-anatomy-of-a-secure-webhook-flow">The Anatomy of a Secure Webhook Flow</h2>
    <p>When an event occurs on an external platform, the service performs the following cryptographic steps before transmitting the HTTP POST request:</p>

    <ol>
        <li><strong>Payload Serialization:</strong> The provider serializes the event details into an exact JSON string.</li>
        <li><strong>Timestamp Generation:</strong> The current UNIX epoch timestamp is recorded to mitigate replay attacks.</li>
        <li><strong>HMAC Signature Creation:</strong> The provider computes a Hash-based Message Authentication Code (HMAC) using a shared secret known only to the provider and your server:
            <br><code>Signature = HMAC-SHA256(timestamp + "." + rawPayload, secretKey)</code>
        </li>
        <li><strong>HTTP Transmission:</strong> The request is sent with the signature and timestamp embedded in an HTTP header (e.g., <code>Stripe-Signature</code> or <code>X-Hub-Signature-256</code>).</li>
    </ol>

    <p>Upon receiving the request, your server must recreate this exact signature from the raw request payload and verify that the two signatures match identically before executing any business logic.</p>

    <h2 id="the-raw-payload-trap-why-request-all-fails">The Raw Payload Trap: Why $request->all() Breaks Verification</h2>
    <p>The single most frequent mistake when implementing webhook verification in Laravel is attempting to re-encode the request data:</p>

<pre><code class="language-php">// FATAL BUG: Signature verification will fail intermittently!
$payloadString = json_encode($request->all());
$signature = hash_hmac('sha256', $payloadString, $secret);</code></pre>

    <p>Why does this fail? JSON serialization is non-deterministic regarding whitespace, key ordering, float formatting, and Unicode escaping. If the provider sent <code>{"amount":100,"currency":"usd"}</code> and your <code>json_encode()</code> outputs <code>{"currency":"usd","amount":100}</code>, the resulting HMAC hash will be completely different!</p>

    <div class="alert alert-warning">
        <strong>The Golden Webhook Rule:</strong> You MUST verify the signature against the <em>exact, raw, unparsed byte stream</em> received over the HTTP socket using <code>$request->getContent()</code>. Never parse the JSON into an array prior to signature verification.
    </div>

    <h2 id="step-by-step-implementation-reusable-middleware">Step-by-Step Implementation: Reusable Webhook Middleware</h2>
    <p>Let's construct a dedicated, enterprise-grade webhook verification middleware that validates signatures, guards against timing attacks, and rejects stale replayed requests.</p>

    <h3 id="crafting-the-verification-middleware">1. Creating the Middleware</h3>
<pre><code class="language-php">namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class VerifyWebhookSignature
{
    /**
     * Tolerance window in seconds for replay attack protection (5 minutes).
     */
    protected const TIMESTAMP_TOLERANCE_SECONDS = 300;

    public function handle(Request $request, Closure $next, string $provider): Response
    {
        $secret = config("services.webhooks.{$provider}.secret");

        if (empty($secret)) {
            throw new \RuntimeException("Webhook signing secret for [{$provider}] is not configured.");
        }

        // Retrieve the raw unparsed payload body
        $rawPayload = $request->getContent();

        if (empty($rawPayload)) {
            throw new AccessDeniedHttpException('Empty webhook payload.');
        }

        match ($provider) {
            'stripe' => $this->verifyStripeSignature($request, $rawPayload, $secret),
            'github' => $this->verifyGitHubSignature($request, $rawPayload, $secret),
            default => throw new \InvalidArgumentException("Unsupported webhook provider: [{$provider}]"),
        };

        return $next($request);
    }

    /**
     * Verify Stripe webhook signature format: t=1614000000,v1=abc123...
     */
    protected function verifyStripeSignature(Request $request, string $rawPayload, string $secret): void
    {
        $sigHeader = $request->header('Stripe-Signature');

        if (empty($sigHeader)) {
            throw new AccessDeniedHttpException('Missing Stripe-Signature header.');
        }

        // Parse key-value items in the signature header
        $items = [];
        foreach (explode(',', $sigHeader) as $part) {
            $elements = explode('=', trim($part), 2);
            if (count($elements) === 2) {
                $items[$elements[0]][] = $elements[1];
            }
        }

        $timestamp = (int) ($items['t'][0] ?? 0);
        $signatures = $items['v1'] ?? [];

        // 1. Replay Attack Defense: Check timestamp tolerance
        if ($timestamp === 0 || (time() - $timestamp) > self::TIMESTAMP_TOLERANCE_SECONDS) {
            throw new AccessDeniedHttpException('Webhook timestamp expired or outside tolerance window.');
        }

        // 2. Recompute expected HMAC-SHA256
        $signedPayload = "{$timestamp}.{$rawPayload}";
        $expectedSignature = hash_hmac('sha256', $signedPayload, $secret);

        // 3. Constant-Time Comparison to prevent timing attacks
        $matched = false;
        foreach ($signatures as $candidate) {
            if (hash_equals($expectedSignature, $candidate)) {
                $matched = true;
                break;
            }
        }

        if (! $matched) {
            throw new AccessDeniedHttpException('Invalid Stripe webhook signature.');
        }
    }

    /**
     * Verify Shopify webhook signature format: X-Shopify-Hmac-Sha256
     */
    protected function verifyShopifySignature(Request $request, string $rawPayload, string $secret): void
    {
        $signatureHeader = $request->header('X-Shopify-Hmac-Sha256');

        if (empty($signatureHeader)) {
            throw new AccessDeniedHttpException('Missing X-Shopify-Hmac-Sha256 header.');
        }

        // Shopify uses base64-encoded HMAC-SHA256 of raw body
        $expectedSignature = base64_encode(hash_hmac('sha256', $rawPayload, $secret, true));

        if (! hash_equals($expectedSignature, $signatureHeader)) {
            throw new AccessDeniedHttpException('Invalid Shopify webhook signature.');
        }
    }

    /**
     * Verify Razorpay webhook signature format: X-Razorpay-Signature
     */
    protected function verifyRazorpaySignature(Request $request, string $rawPayload, string $secret): void
    {
        $signatureHeader = $request->header('X-Razorpay-Signature');

        if (empty($signatureHeader)) {
            throw new AccessDeniedHttpException('Missing X-Razorpay-Signature header.');
        }

        $expectedSignature = hash_hmac('sha256', $rawPayload, $secret);

        if (! hash_equals($expectedSignature, $signatureHeader)) {
            throw new AccessDeniedHttpException('Invalid Razorpay webhook signature.');
        }
    }

    /**
     * Verify GitHub webhook signature format: sha256=abc123...
     */
    protected function verifyGitHubSignature(Request $request, string $rawPayload, string $secret): void
    {
        $signatureHeader = $request->header('X-Hub-Signature-256');

        if (empty($signatureHeader) || ! str_starts_with($signatureHeader, 'sha256=')) {
            throw new AccessDeniedHttpException('Missing or invalid X-Hub-Signature-256 header.');
        }

        $signature = substr($signatureHeader, 7);
        $expectedSignature = hash_hmac('sha256', $rawPayload, $secret);

        if (! hash_equals($expectedSignature, $signature)) {
            throw new AccessDeniedHttpException('Invalid GitHub webhook signature.');
        }
    }
}</code></pre>

    <h2 id="mitigating-timing-attacks-with-hash-equals">Mitigating Timing Attacks with hash_equals()</h2>
    <p>A standard string comparison (<code>$expected === $received</code>) terminates as soon as the first non-matching byte is encountered. This allows an attacker on the same network to measure microscopic differences in response latency to deduce the correct signature byte-by-byte (a <strong>timing attack</strong>).</p>
    <p>PHP's <code>hash_equals()</code> performs a <strong>constant-time comparison</strong>, inspecting every byte regardless of whether early characters differ, completely closing this timing side-channel.</p>

    <h2 id="exempting-webhooks-from-csrf-validation">Exempting Webhooks from CSRF Validation</h2>
    <p>Because external webhooks are cross-origin server-to-server POST requests, Laravel's default CSRF middleware will reject them with an HTTP 419 error. You must exempt webhook endpoints in <code>bootstrap/app.php</code>:</p>

<pre><code class="language-php">// In bootstrap/app.php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->validateCsrfTokens(except: [
            'api/webhooks/*',
            'stripe/webhook',
        ]);
    })
    ->create();</code></pre>

    <h2 id="idempotent-processing-preventing-double-charges">Idempotent Processing: Preventing Double Charges</h2>
    <p>Providers frequently retry webhook deliveries if network congestion delays your HTTP 200 response. If your webhook handler processes payments or fulfills digital downloads, processing the same event twice results in customer dissatisfaction or financial discrepancy.</p>

    <p>Implement an <strong>idempotent event log</strong> using a dedicated database table:</p>

<pre><code class="language-php">namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\ProcessedWebhook;

class StripeWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $data = $request->json()->all();
        $eventId = $data['id'] ?? null;
        $eventType = $data['type'] ?? 'unknown';

        if (! $eventId) {
            return response()->json(['error' => 'Invalid event structure'], 400);
        }

        // Atomic check-and-insert using unique constraint on event_id
        $isFirstTime = DB::transaction(function () use ($eventId, $eventType) {
            $inserted = DB::table('processed_webhooks')->insertOrIgnore([
                'event_id' => $eventId,
                'event_type' => $eventType,
                'created_at' => now(),
            ]);

            return $inserted > 0;
        });

        if (! $isFirstTime) {
            // Already processed this event; return immediate HTTP 200 acknowledge
            return response()->json(['status' => 'already_processed']);
        }

        // Dispatch background job for heavy processing to return HTTP 200 in <50ms
        dispatch(new \App\Jobs\ProcessStripeEventJob($data));

        return response()->json(['status' => 'received']);
    }
}</code></pre>

    <h2 id="automated-testing-for-webhook-signatures">Automated Testing: Simulating Signed Webhooks in PHPUnit</h2>
    <p>A mission-critical payment endpoint must be rigorously tested with both valid and tampered signatures to guarantee security before reaching production.</p>

<pre><code class="language-php">namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookSignatureSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected string $signingSecret = 'whsec_test_secret_key_12345';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.webhooks.stripe.secret' => $this->signingSecret]);
    }

    public function test_valid_signed_webhook_is_accepted(): void
    {
        $payload = json_encode([
            'id' => 'evt_test_charge_success_001',
            'type' => 'payment_intent.succeeded',
            'data' => ['object' => ['amount' => 5000, 'currency' => 'usd']],
        ]);

        $timestamp = time();
        $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", $this->signingSecret);

        $response = $this->call(
            'POST',
            '/api/webhooks/stripe',
            [],
            [],
            [],
            [
                'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
                'CONTENT_TYPE' => 'application/json',
            ],
            $payload // Raw content body!
        );

        $response->assertStatus(200);
        $this->assertDatabaseHas('processed_webhooks', [
            'event_id' => 'evt_test_charge_success_001',
        ]);
    }

    public function test_tampered_payload_is_rejected_with_403(): void
    {
        $payload = json_encode(['id' => 'evt_legit', 'type' => 'invoice.paid']);
        $timestamp = time();
        $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", $this->signingSecret);

        // Attacker alters the payload body after signing:
        $tamperedPayload = json_encode(['id' => 'evt_legit', 'type' => 'admin.grant_access']);

        $response = $this->call(
            'POST',
            '/api/webhooks/stripe',
            [],
            [],
            [],
            ['HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}"],
            $tamperedPayload
        );

        $response->assertStatus(403);
    }

    public function test_expired_timestamp_replay_attack_is_rejected(): void
    {
        $payload = json_encode(['id' => 'evt_stale', 'type' => 'payment.captured']);
        $staleTimestamp = time() - 600; // 10 minutes ago (exceeds 300s tolerance)
        $signature = hash_hmac('sha256', "{$staleTimestamp}.{$payload}", $this->signingSecret);

        $response = $this->call(
            'POST',
            '/api/webhooks/stripe',
            [],
            [],
            [],
            ['HTTP_STRIPE_SIGNATURE' => "t={$staleTimestamp},v1={$signature}"],
            $payload
        );

        $response->assertStatus(403);
    }
}</code></pre>

    <h2 id="production-readiness-checklist">Production Readiness Checklist</h2>
    <div class="checklist">
        <ul>
            <li>[ ] Exempted webhook routes from CSRF verification in <code>bootstrap/app.php</code>.</li>
            <li>[ ] Accessed raw body exclusively via <code>$request->getContent()</code> before validation.</li>
            <li>[ ] Verified signatures using constant-time <code>hash_equals()</code>.</li>
            <li>[ ] Implemented timestamp tolerance window (300 seconds) to block replay attacks.</li>
            <li>[ ] Enforced idempotency via atomic database unique constraints on event IDs.</li>
            <li>[ ] Returned immediate HTTP 200 responses and offloaded processing to background queue jobs.</li>
        </ul>
    </div>

    <h2 id="frequently-asked-questions">Frequently Asked Questions</h2>
    <div class="faq-item">
        <h3>Why should I return HTTP 200 before processing the webhook logic?</h3>
        <p>Third-party platforms typically enforce strict timeout thresholds (e.g., Stripe times out after 10 seconds). If your application performs slow database queries or sends emails synchronously, the provider assumes delivery failed and retries, triggering duplicate executions. Offload event handling to a queue and respond immediately.</p>
    </div>
    <div class="faq-item">
        <h3>How can I test webhooks locally?</h3>
        <p>Use official CLI tools like the Stripe CLI (<code>stripe listen --forward-to localhost:8000/api/webhooks/stripe</code>) or GitHub Webhook forwarder, which sign test payloads with a local test secret.</p>
    </div>

    <h2 id="technical-references">Technical References</h2>
    <ul>
        <li><a href="https://stripe.com/docs/webhooks/signatures" target="_blank" rel="noopener">Stripe Documentation: Checking Webhook Signatures</a></li>
        <li><a href="https://docs.github.com/en/webhooks/using-webhooks/validating-webhook-deliveries" target="_blank" rel="noopener">GitHub Docs: Validating Webhook Deliveries</a></li>
        <li><a href="/tools/json-alchemist">CypherLab JSON Alchemist: Format and Debug JSON Payloads</a></li>
        <li><a href="/tools/base64-vanguard">CypherLab Base64 Vanguard: Verify Encoded Keys</a></li>
    </ul>
</div>
HTML
        ];
    }
}
