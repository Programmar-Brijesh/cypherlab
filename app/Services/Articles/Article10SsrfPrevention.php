<?php

namespace App\Services\Articles;

class Article10SsrfPrevention implements ArticleDefinitionInterface
{
    public function get(): array
    {
        return [
            'title' => 'Preventing SSRF Attacks in PHP Applications',
            'slug' => 'preventing-ssrf-attacks-php-applications',
            'excerpt' => 'An essential cybersecurity guide to defending PHP and Laravel applications against Server-Side Request Forgery (SSRF), DNS rebinding, alternative IP encodings, and cloud metadata theft.',
            'seo_title' => 'Preventing SSRF Attacks in PHP Applications: Security Guide',
            'meta_description' => 'Defend PHP applications against Server-Side Request Forgery (SSRF). Learn DNS rebinding mitigations, IP blacklist bypasses, CURLOPT_RESOLVE, and Guzzle hardening.',
            'keywords' => 'ssrf prevention php, server side request forgery, dns rebinding attack, cloud metadata 169.254.169.254, curlopt_resolve php, guzzle ssrf middleware, filter_flag_no_priv_range',
            'category_slug' => 'tech',
            'canonical_url' => 'https://cypherlab.in/blog/preventing-ssrf-attacks-php-applications',
            'html' => <<<'HTML'
<div class="article-content">
    <p class="lead">Server-Side Request Forgery (SSRF) has evolved into one of the most critical vulnerability classes in modern web security, securing a dedicated spot in the <strong>OWASP Top 10</strong>. An SSRF flaw occurs whenever an application accepts an untrusted URL from an end user and instructs the backend server to make an HTTP request to that URL. In cloud environments (AWS, GCP, Azure), an unmitigated SSRF vulnerability allows an attacker to exfiltrate IAM role credentials from instance metadata endpoints, port-scan internal VPC networks, or execute remote commands on unauthenticated microservices. This guide breaks down the attack mechanics and constructs a resilient defense in PHP and Laravel.</p>

    <h2 id="anatomy-of-an-ssrf-vulnerability">Anatomy of an SSRF Vulnerability</h2>
    <p>Consider a commonplace application feature: "Import Profile Photo from Web URL" or "Webhook Delivery Tester":</p>

<pre><code class="language-php">// VULNERABLE CONTROLLER:
public function importAvatar(Request $request)
{
    $url = $request->input('image_url');

    // Server blindly makes an HTTP request to an untrusted URL:
    $imageContent = file_get_contents($url);

    Storage::disk('public')->put('avatar.jpg', $imageContent);
}</code></pre>

    <p>If an attacker provides an internal target URL instead of a public image:</p>
    <ul>
        <li><code>http://169.254.169.254/latest/meta-data/iam/security-credentials/</code> (AWS EC2 Instance Metadata)</li>
        <li><code>http://metadata.google.internal/computeMetadata/v1/</code> (Google Cloud Metadata)</li>
        <li><code>http://127.0.0.1:6379/</code> (Local Redis server executing commands via HTTP carriage returns)</li>
        <li><code>http://192.168.1.50:8080/admin</code> (Internal microservice behind the firewall)</li>
    </ul>

    <p>Because the request originates from your trusted web server inside the VPC, firewalls allow the traffic, and the attacker receives raw internal infrastructure data.</p>

    <h2 id="why-naive-validations-fail">Why Naive Validations Fail: Attack Bypass Techniques</h2>
    <p>Many developers attempt simple regex checks or naive IP filters. Attackers routinely bypass these defenses using well-documented techniques:</p>

    <h3 id="alternative-ip-encodings">1. Alternative IP Encodings</h3>
    <p>Operating systems and networking stacks interpret numbers in diverse notations. If a filter only blocks <code>127.0.0.1</code>, all of the following resolve to localhost on Linux and macOS:</p>
    <ul>
        <li><strong>Decimal / Dword:</strong> <code>http://2130706433/</code></li>
        <li><strong>Hexadecimal:</strong> <code>http://0x7f000001/</code></li>
        <li><strong>Octal:</strong> <code>http://017700000001/</code></li>
        <li><strong>IPv6 Localhost:</strong> <code>http://[::1]/</code> or <code>http://[::ffff:127.0.0.1]/</code></li>
    </ul>

    <h3 id="the-dns-rebinding-race-condition">2. DNS Rebinding Attacks (Time-of-Check vs Time-of-Use)</h3>
    <p>A developer might write code that resolves the domain to an IP address, verifies that the IP is not private, and then executes cURL:</p>

<pre><code class="language-php">// FLAWED DEFENSE: Vulnerable to DNS Rebinding!
$ip = gethostbyname($host);

if (isPrivateIp($ip)) {
    abort(403, 'Internal IP prohibited');
}

// cURL resolves the domain a SECOND time when making the socket connection!
$response = Http::get($url);</code></pre>

    <p>In a <strong>DNS Rebinding attack</strong>, the attacker controls the authoritative nameserver for their domain (e.g., <code>evil.attacker.com</code>). With a Time-To-Live (TTL) of 0 seconds:</p>
    <ol>
        <li>When your PHP code calls <code>gethostbyname()</code>, the attacker's DNS server responds with a harmless public IP: <code>93.184.216.34</code>. The check passes!</li>
        <li>Milliseconds later, when cURL initiates the connection, the socket performs a fresh DNS lookup. The attacker's DNS server now responds with <code>169.254.169.254</code>!</li>
        <li>cURL connects directly to the internal metadata service, completely bypassing the validation check!</li>
    </ol>

    <h3 id="http-redirect-bypasses">3. HTTP Redirect Bypasses (CURLOPT_FOLLOWLOCATION)</h3>
    <p>If your application validates that <code>https://example.com/image.png</code> is a public IP, but enables cURL redirect following (<code>CURLOPT_FOLLOWLOCATION</code>), <code>example.com</code> can issue an HTTP 302 redirect pointing to <code>http://169.254.169.254/</code>. The client follows the redirect internally without re-validating the destination!</p>

    <h2 id="building-a-bulletproof-ssrf-validator">Building a Bulletproof SSRF Validator in PHP</h2>
    <p>A comprehensive SSRF defense requires:
        (1) Protocol whitelisting,
        (2) Comprehensive IP validation across IPv4 and IPv6,
        (3) Pinning the resolved IP address in cURL via <code>CURLOPT_RESOLVE</code> to defeat DNS rebinding, and
        (4) Disabling automated redirect following or recursively validating each redirect target.
    </p>

<pre><code class="language-php">namespace App\Services\Security;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class SafeHttpClient
{
    /**
     * Fetch external URL safely, immune to SSRF, DNS Rebinding, and Redirect bypasses.
     */
    public function get(string $url): string
    {
        $parsed = parse_url($url);

        // 1. Strict Protocol Whitelist: Allow only HTTP and HTTPS
        $scheme = strtolower($parsed['scheme'] ?? '');
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new BadRequestHttpException('Invalid URL scheme. Only HTTP and HTTPS are permitted.');
        }

        $host = strtolower($parsed['host'] ?? '');
        $port = $parsed['port'] ?? ($scheme === 'https' ? 443 : 80);

        if (empty($host)) {
            throw new BadRequestHttpException('Missing host in URL.');
        }

        // 2. Resolve Host to IP Addresses
        $ips = gethostbynamel($host);
        if ($ips === false || empty($ips)) {
            throw new BadRequestHttpException("Unable to resolve DNS for host: [{$host}]");
        }

        // 3. Inspect every resolved IP against private & reserved ranges
        foreach ($ips as $ip) {
            $this->assertIpIsPublic($ip);
        }

        $targetIp = $ips[0];

        // Format IP for CURLOPT_RESOLVE: IPv6 addresses MUST be enclosed in square brackets [::1]
        $formattedIp = filter_var($targetIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)
            ? "[{$targetIp}]"
            : $targetIp;

        // 4. Execute cURL with CURLOPT_RESOLVE to defeat DNS Rebinding!
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_CONNECTTIMEOUT => 4,
            // CRITICAL: Disable automated redirects to prevent redirect bypasses
            CURLOPT_FOLLOWLOCATION => false,
            // PIN HOST TO RESOLVED IP: format is "host:port:address" (supports IPv4 and [IPv6])
            CURLOPT_RESOLVE => ["{$host}:{$port}:{$formattedIp}"],
            CURLOPT_USERAGENT => 'CypherLab-Security-Agent/1.0',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $body = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new \RuntimeException("cURL request failed: {$error}");
        }

        if ($httpCode >= 300 && $httpCode < 400) {
            throw new BadRequestHttpException('HTTP redirects are prohibited on external resource fetch.');
        }

        return $body;
    }

    /**
     * Verify that an IP address is strictly public and non-reserved.
     */
    protected function assertIpIsPublic(string $ip): void
    {
        // filter_var flags reject 10.0.0.0/8, 172.16.0.0/12, 192.168.0.0/16, 127.0.0.0/8, 169.254.0.0/16
        $isPublic = filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );

        if (! $isPublic) {
            throw new BadRequestHttpException("Target IP [{$ip}] belongs to a private or reserved network range.");
        }

        // Explicit safeguard against Cloud Metadata IPv4: 169.254.169.254
        if ($ip === '169.254.169.254') {
            throw new BadRequestHttpException('Access to cloud instance metadata is strictly forbidden.');
        }
    }
}</code></pre>

    <h2 id="hardening-guzzle-http-client-with-ssrf-middleware">Hardening Guzzle HTTP Client with Custom SSRF Middleware</h2>
    <p>Many modern Laravel applications use the <code>Illuminate\Support\Facades\Http</code> client (which wraps Guzzle) rather than raw cURL. You can create a reusable Guzzle middleware to inspect all outgoing HTTP calls centrally across the entire application:</p>

<pre><code class="language-php">namespace App\Http\Middleware;

use Psr\Http\Message\RequestInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class GuzzleSsrfGuardMiddleware
{
    public static function create(): \Closure
    {
        return function (callable $handler) {
            return function (RequestInterface $request, array $options) use ($handler) {
                $uri = $request->getUri();
                $host = $uri->getHost();

                // 1. Resolve host to IPs
                $ips = gethostbynamel($host);
                if (! $ips) {
                    throw new AccessDeniedHttpException("DNS lookup failed for: {$host}");
                }

                // 2. Reject private or loopback ranges
                foreach ($ips as $ip) {
                    $isPublic = filter_var(
                        $ip,
                        FILTER_VALIDATE_IP,
                        FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
                    );

                    if (! $isPublic || $ip === '169.254.169.254') {
                        throw new AccessDeniedHttpException("Outgoing connection to prohibited internal IP [{$ip}] blocked.");
                    }
                }

                return $handler($request, $options);
            };
        };
    }
}</code></pre>

    <h2 id="automated-testing-for-ssrf-defenses">Automated Testing: Verifying SSRF Protection in CI</h2>
    <p>Add security regression tests asserting that private IPs, cloud metadata endpoints, and alternate hex/decimal encodings are categorically rejected:</p>

<pre><code class="language-php">namespace Tests\Feature;

use App\Services\Security\SafeHttpClient;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Tests\TestCase;

class SsrfProtectionSecurityTest extends TestCase
{
    protected SafeHttpClient $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = new SafeHttpClient();
    }

    public function test_blocks_cloud_metadata_service_ip(): void
    {
        $this->expectException(BadRequestHttpException::class);
        $this->client->get('http://169.254.169.254/latest/meta-data/');
    }

    public function test_blocks_localhost_loopback(): void
    {
        $this->expectException(BadRequestHttpException::class);
        $this->client->get('http://127.0.0.1:8000/admin');
    }

    public function test_blocks_private_subnet_ips(): void
    {
        $this->expectException(BadRequestHttpException::class);
        $this->client->get('http://192.168.1.1/router-config');
    }

    public function test_blocks_prohibited_schemes(): void
    {
        $this->expectException(BadRequestHttpException::class);
        $this->client->get('file:///etc/passwd');
    }
}</code></pre>

    <h2 id="cloud-infrastructure-hardening-imds-v2">Cloud Infrastructure Hardening: Enforcing IMDSv2</h2>
    <p>While application-level defenses are mandatory, infrastructure-level hardening provides a critical safety net:</p>

    <div class="alert alert-info">
        <strong>Enforce AWS IMDSv2:</strong> In AWS, switch EC2 instances from IMDSv1 to IMDSv2. IMDSv2 requires a <code>PUT</code> request with a special header (<code>X-aws-ec2-metadata-token</code>) to obtain a session token before accessing metadata. Standard SSRF attacks using <code>GET</code> requests are completely incapable of retrieving credentials from IMDSv2!
    </div>

<pre><code class="language-bash"># Enforce IMDSv2 on an existing AWS EC2 instance:
aws ec2 modify-instance-metadata-options \
    --instance-id i-0123456789abcdef0 \
    --http-tokens required \
    --http-endpoint enabled</code></pre>

    <p>To understand why IMDSv2 stops SSRF in its tracks, compare how code requests credentials between versions:</p>

<pre><code class="language-php">// Vulnerable under IMDSv1: A simple GET request leaks credentials:
// GET http://169.254.169.254/latest/meta-data/iam/security-credentials/admin-role

// Secure under IMDSv2: Requires a stateful session token handshake:
// Step 1: Request session token (PUT only, with special header):
$token = Http::withHeaders([
    'X-aws-ec2-metadata-token-ttl-seconds' => '60',
])->put('http://169.254.169.254/latest/api/token')->body();

// Step 2: Use token in header to access metadata:
$credentials = Http::withHeaders([
    'X-aws-ec2-metadata-token' => $token,
])->get('http://169.254.169.254/latest/meta-data/iam/security-credentials/app-role')->json();</code></pre>

    <p>Because typical SSRF vulnerabilities in user avatar imports or webhook testers only allow the attacker to issue standard <code>GET</code> or <code>POST</code> requests without custom headers, they cannot initiate the <code>PUT</code> handshake to obtain an IMDSv2 session token.</p>

    <h2 id="production-readiness-checklist">Production Readiness Checklist</h2>
    <div class="checklist">
        <ul>
            <li>[ ] Enforced strict protocol whitelisting (HTTP/HTTPS only; blocked <code>file://</code>, <code>gopher://</code>, <code>dict://</code>).</li>
            <li>[ ] Validated resolved IP addresses using <code>FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE</code>.</li>
            <li>[ ] Defeated DNS Rebinding using <code>CURLOPT_RESOLVE</code> to pin connections to the validated IP.</li>
            <li>[ ] Disabled automated redirect following (<code>CURLOPT_FOLLOWLOCATION => false</code>).</li>
            <li>[ ] Migrated AWS workloads to require IMDSv2.</li>
            <li>[ ] Tested endpoints against decimal, octal, and hex IP encoding variants.</li>
        </ul>
    </div>

    <h2 id="frequently-asked-questions">Frequently Asked Questions</h2>
    <div class="faq-item">
        <h3>Can I use Guzzle HTTP client with SSRF protection?</h3>
        <p>Yes. You can write a custom Guzzle Handler / Middleware that resolves DNS and configures <code>curl</code> options (including <code>CURLOPT_RESOLVE</code>) prior to sending requests.</p>
    </div>
    <div class="faq-item">
        <h3>Does file_get_contents() support CURLOPT_RESOLVE?</h3>
        <p>No. <code>file_get_contents()</code> uses PHP stream wrappers, which do not expose socket-level DNS pinning. Always use cURL or Guzzle with custom socket controls for fetching user-supplied external URLs.</p>
    </div>

    <h2 id="technical-references">Technical References</h2>
    <ul>
        <li><a href="https://owasp.org/www-community/attacks/Server_Side_Request_Forgery" target="_blank" rel="noopener">OWASP: Server-Side Request Forgery Prevention Cheat Sheet</a></li>
        <li><a href="https://docs.aws.amazon.com/AWSEC2/latest/UserGuide/configuring-instance-metadata-service.html" target="_blank" rel="noopener">AWS EC2 Documentation: Transitioning to IMDSv2</a></li>
        <li><a href="/tools/uri-envoy">CypherLab URI Envoy: URL Parsing & Validation Studio</a></li>
        <li><a href="/blog">CypherLab Cybersecurity Series: Threat Modeling in PHP</a></li>
    </ul>
</div>
HTML
        ];
    }
}
