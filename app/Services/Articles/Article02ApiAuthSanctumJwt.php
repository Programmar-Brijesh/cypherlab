<?php

namespace App\Services\Articles;

class Article02ApiAuthSanctumJwt implements ArticleDefinitionInterface
{
    public function get(): array
    {
        return [
            'title' => 'Laravel API Authentication: Sanctum vs JWT',
            'slug' => 'laravel-api-authentication-sanctum-vs-jwt',
            'excerpt' => 'An architectural comparison and implementation guide evaluating Laravel Sanctum against JSON Web Tokens (JWT) for mobile applications, SPAs, and third-party APIs.',
            'seo_title' => 'Laravel API Authentication: Sanctum vs JWT Architecture Guide',
            'meta_description' => 'Compare Laravel Sanctum and JWT for API authentication. Learn token storage mechanics, SPA session integration, revocation strategies, and security tradeoffs.',
            'keywords' => 'laravel api authentication, laravel sanctum vs jwt, sanctum token abilities, json web tokens laravel, stateless auth, api security, refresh token rotation',
            'category_slug' => 'tech',
            'canonical_url' => 'https://cypherlab.in/blog/laravel-api-authentication-sanctum-vs-jwt',
            'html' => <<<'HTML'
<div class="article-content">
    <p class="lead">Choosing an authentication strategy for a modern API is an architectural decision with long-term security and scalability ramifications. In the Laravel ecosystem, developers primarily weigh two options: <strong>Laravel Sanctum</strong>, the first-party lightweight authentication package, and <strong>JSON Web Tokens (JWT)</strong>, the stateless, industry-standard cryptographic token standard. This guide provides an objective architectural comparison, real-world code implementations, and actionable criteria to help you select the optimal solution for your application.</p>

    <h2 id="core-architectural-differences">Core Architectural Differences: State vs Cryptography</h2>
    <p>The philosophical divide between Sanctum and standard JWT revolves around how authentication state is validated on each incoming HTTP request.</p>

    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Dimension</th>
                <th>Laravel Sanctum</th>
                <th>JSON Web Tokens (JWT)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Token Type</strong></td>
                <td>Opaque, cryptographically hashed database-backed token (Personal Access Token) OR encrypted cookie session.</td>
                <td>Self-contained, digitally signed JSON string containing claims (RFC 7519).</td>
            </tr>
            <tr>
                <td><strong>Validation Mechanism</strong></td>
                <td>Database query to match SHA-256 hashed token against <code>personal_access_tokens</code> table.</td>
                <td>Local cryptographic verification using secret key (HS256) or public key (RS256). Zero DB query required.</td>
            </tr>
            <tr>
                <td><strong>Revocation Speed</strong></td>
                <td><strong>Instantaneous:</strong> Deleting or expiring the database record immediately terminates authorization.</td>
                <td><strong>Complex:</strong> Valid tokens cannot be revoked before expiration without maintaining a server-side blacklist or Redis cache.</td>
            </tr>
            <tr>
                <td><strong>First-Party SPA Support</strong></td>
                <td>Native, zero-token, secure HTTP-only cookie-based authentication with CSRF protection.</td>
                <td>Requires client to manually handle tokens in localStorage or cookies, increasing XSS vulnerability risks.</td>
            </tr>
            <tr>
                <td><strong>Cross-Domain Microservices</strong></td>
                <td>Requires shared database connection or central auth service lookup.</td>
                <td>Decentralized: Any service possessing the public key can verify authenticity independently.</td>
            </tr>
        </tbody>
    </table>

    <h2 id="laravel-sanctum-deep-dive">Laravel Sanctum: Architecture & Implementation</h2>
    <p>Sanctum offers a dual-mode system: stateful cookie-based authentication for first-party Single Page Applications (Vue, React, Next.js), and lightweight personal access tokens for third-party consumers and mobile clients.</p>

    <h3 id="sanctum-mobile-token-workflow">1. Personal Access Token Implementation</h3>
    <p>First, ensure the <code>HasApiTokens</code> trait is attached to your authenticatable model:</p>

<pre><code class="language-php">namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = ['name', 'email', 'password'];
    protected $hidden = ['password', 'remember_token'];
}</code></pre>

    <p>When an API client submits credentials, validate them and issue a plain-text token. Sanctum securely stores a SHA-256 hash in the database while returning the plain token string once to the client:</p>

<pre><code class="language-php">namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function issueToken(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'required|string|max:100',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials do not match our records.'],
            ]);
        }

        // Issue token with granular abilities
        $token = $user->createToken(
            $request->device_name,
            ['articles:read', 'articles:write']
        );

        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $token->plainTextToken,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }
}</code></pre>

    <h3 id="sanctum-token-abilities">2. Protecting Routes with Token Abilities</h3>
    <p>Sanctum allows assigning granular scopes or permissions to individual tokens. You can protect routes using the <code>ability</code> or <code>abilities</code> middleware:</p>

<pre><code class="language-php">// In routes/api.php
Route::middleware(['auth:sanctum', 'ability:articles:write'])->group(function () {
    Route::post('/articles', [ArticleController::class, 'store']);
    Route::put('/articles/{id}', [ArticleController::class, 'update']);
});

Route::middleware(['auth:sanctum', 'ability:articles:read'])->group(function () {
    Route::get('/articles', [ArticleController::class, 'index']);
});</code></pre>

    <h3 id="sanctum-token-revocation">3. Immediate Token Revocation</h3>
    <p>Unlike JWTs, terminating a user's session with Sanctum is as simple as deleting the database record:</p>

<pre><code class="language-php">public function logout(Request $request)
{
    // Revoke the specific token that authenticated the current request
    $request->user()->currentAccessToken()->delete();

    // Or revoke all tokens across all devices (force global logout):
    // $request->user()->tokens()->delete();

    return response()->json(['message' => 'Tokens successfully revoked.']);
}</code></pre>

    <h2 id="jwt-architecture-and-implementation">JWT Architecture: The Stateless Route</h2>
    <p>A JSON Web Token is composed of three Base64URL-encoded components separated by dots: <code>Header.Payload.Signature</code>.</p>
    <ul>
        <li><strong>Header:</strong> Algorithmic metadata (e.g., <code>{"alg": "HS256", "typ": "JWT"}</code>).</li>
        <li><strong>Payload:</strong> The claims—user identity, issue timestamp, expiration (<code>exp</code>), and issuer (<code>iss</code>).</li>
        <li><strong>Signature:</strong> Cryptographic hash created by signing the header and payload with a private server secret.</li>
    </ul>

    <h3 id="stateless-verification-mechanics">1. Cryptographic Verification Without Database Lookups</h3>
    <p>When a request arrives bearing a Bearer token in the <code>Authorization</code> header, the server takes the header and payload, recomputes the signature using its private secret, and compares it in constant time with the incoming signature. If they match and the expiration timestamp is in the future, the request is authenticated instantly without hitting the database.</p>

<pre><code class="language-php">// Conceptual signature check:
$validSignature = hash_hmac(
    'sha256', 
    $base64UrlHeader . "." . $base64UrlPayload, 
    config('app.jwt_secret'), 
    true
);

if (! hash_equals($validSignature, $incomingSignature)) {
    throw new UnauthorizedException('Tampered or invalid token signature.');
}</code></pre>

    <h3 id="the-jwt-revocation-dilemma">2. The Revocation Dilemma & Refresh Token Rotation</h3>
    <p>Because JWTs are self-contained and stateless, <em>you cannot revoke an active JWT before its expiration date</em> unless you introduce a state store (such as Redis) to record invalidated token IDs (<code>jti</code> claims). Doing so, however, eliminates the primary benefit of statelessness.</p>
    <p>The standard architectural pattern to mitigate this risk is <strong>Short-Lived Access Tokens + Refresh Token Rotation</strong>:</p>
    <ol>
        <li><strong>Access Token:</strong> Valid for 5 to 15 minutes. Sent on every API request.</li>
        <li><strong>Refresh Token:</strong> Stored securely in an HTTP-only, secure cookie with 7 to 30 days validity. Used solely to request a new access token.</li>
        <li><strong>Rotation:</strong> Whenever a refresh token is used, it is invalidated and replaced with a newly generated one. If an old refresh token is reused, the auth server detects a replay attack and immediately revokes all family tokens for that user.</li>
    </ol>

    <h2 id="client-side-integration-patterns">Client-Side Integration: Next.js & React Examples</h2>
    <p>A crucial factor in choosing between Sanctum and JWT is how frontend clients interact with the authentication endpoints.</p>

    <h3 id="sanctum-cookie-flow-in-spa">1. Sanctum Stateful Cookie Handshake (React / Vue)</h3>
    <p>For first-party SPAs, the client never touches a token. The browser manages encrypted, HttpOnly session cookies. Before submitting credentials, the client must request a CSRF cookie:</p>

<pre><code class="language-javascript">// Using Axios with Sanctum SPA mode
import axios from 'axios';

const api = axios.create({
    baseURL: 'https://cypherlab.in/api',
    withCredentials: true, // Crucial: instructs browser to transmit cookies across requests!
    headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    }
});

// Step 1: Initialize CSRF protection
export async function login(email, password) {
    // Request CSRF cookie from Laravel
    await axios.get('https://cypherlab.in/sanctum/csrf-cookie', { withCredentials: true });

    // Step 2: Post login credentials
    const response = await api.post('/login', { email, password });
    return response.data;
}</code></pre>

    <h3 id="jwt-axios-interceptor-auto-refresh">2. JWT Axios Interceptor with Silent Token Refresh</h3>
    <p>With JWTs, the client must store the access token in memory and use an Axios response interceptor to transparently request a new access token when encountering an HTTP 401 error:</p>

<pre><code class="language-javascript">import axios from 'axios';

let accessToken = null; // Stored in memory, never in localStorage!

const apiClient = axios.create({
    baseURL: 'https://api.cypherlab.in/v1',
});

// Attach Authorization header to every outgoing request
apiClient.interceptors.request.use((config) => {
    if (accessToken) {
        config.headers.Authorization = `Bearer ${accessToken}`;
    }
    return config;
});

// Handle expired tokens automatically
apiClient.interceptors.response.use(
    (response) => response,
    async (error) => {
        const originalRequest = error.config;

        if (error.response?.status === 401 && !originalRequest._retry) {
            originalRequest._retry = true;

            try {
                // Request new access token using HttpOnly refresh cookie
                const refreshResponse = await axios.post(
                    'https://api.cypherlab.in/v1/auth/refresh',
                    {},
                    { withCredentials: true }
                );

                accessToken = refreshResponse.data.access_token;
                originalRequest.headers.Authorization = `Bearer ${accessToken}`;

                // Retry the original failed request
                return apiClient(originalRequest);
            } catch (refreshError) {
                // Refresh token also expired; redirect to login
                window.location.href = '/login';
                return Promise.reject(refreshError);
            }
        }

        return Promise.reject(error);
    }
);</code></pre>

    <h2 id="security-considerations-and-threat-vectors">Security Considerations & Threat Vectors</h2>

    <h3 id="xss-vs-csrf-vulnerabilities">1. Token Storage: XSS vs CSRF</h3>
    <p>Storing JWTs or API tokens in <code>localStorage</code> or <code>sessionStorage</code> in a browser exposes them directly to Cross-Site Scripting (XSS) attacks. If an attacker injects JavaScript via a compromised npm package or unsanitized user input, they can read <code>localStorage.getItem('token')</code> and exfiltrate credentials.</p>
    <p>Sanctum completely avoids this for SPAs by utilizing Laravel's built-in session cookie mechanism with <code>HttpOnly</code>, <code>SameSite=Lax</code>, and <code>Secure</code> flags. The browser automatically attaches the cookie, JavaScript cannot read it, and CSRF protection prevents unauthorized cross-site requests.</p>

    <h3 id="database-scaling-considerations">2. Database Scaling: When Sanctum Becomes a Bottleneck</h3>
    <p>Because Sanctum queries the database on every authenticated request to look up the token hash, applications processing tens of thousands of requests per second can encounter database connection saturation. To mitigate this:</p>
    <ul>
        <li>Cache the token lookup in Redis using a custom guard or caching layer.</li>
        <li>Ensure proper indexing on the <code>personal_access_tokens.token</code> column.</li>
        <li>For distributed microservices with heavy read traffic, JWT's zero-database verification offers an undeniable computational advantage.</li>
    </ul>

    <h2 id="decision-matrix-which-one-should-you-choose">Decision Matrix: Which One Should You Choose?</h2>

    <div class="alert alert-info">
        <strong>Choose Laravel Sanctum if:</strong>
        <ul>
            <li>You are building a monolithic Laravel application with a Vue, React, or Livewire frontend.</li>
            <li>You require instant, guaranteed session revocation (e.g., banking, healthcare, multi-tenant SaaS).</li>
            <li>You need simple, granular token abilities for user-managed personal API tokens.</li>
            <li>Your development team values minimal configuration, official first-party documentation, and automated security patches.</li>
        </ul>
    </div>

    <div class="alert alert-secondary">
        <strong>Choose JWT if:</strong>
        <ul>
            <li>You run a distributed microservice architecture where downstream services must authenticate requests without querying a central database.</li>
            <li>Your API is consumed by native mobile applications running under strict low-bandwidth, high-latency network conditions.</li>
            <li>Your authentication provider is external (e.g., Auth0, AWS Cognito, Keycloak) and issues standard OIDC/OAuth2 JWT tokens.</li>
        </ul>
    </div>

    <h2 id="production-checklist">Production Checklist</h2>
    <div class="checklist">
        <ul>
            <li>[ ] Configured token expiration times in <code>config/sanctum.php</code> (e.g., <code>'expiration' => 60 * 24 * 7</code>).</li>
            <li>[ ] Implemented automated cleanup of expired tokens via <code>php artisan sanctum:prune-expired</code>.</li>
            <li>[ ] Restricted SPA stateful domains in <code>SANCTUM_STATEFUL_DOMAINS</code> strictly to your frontend domain.</li>
            <li>[ ] Ensured all API endpoints reject plaintext passwords and enforce HTTPS in transit.</li>
            <li>[ ] Configured rate limiting (<code>throttle:api</code>) on all token issuance routes to prevent brute-force attacks.</li>
        </ul>
    </div>

    <h2 id="frequently-asked-questions">Frequently Asked Questions</h2>
    <div class="faq-item">
        <h3>Can I use Sanctum for both a React web app and a Flutter mobile app?</h3>
        <p>Yes. Sanctum supports hybrid architectures cleanly. Your React web app communicates via stateful HTTP-only cookies, while your Flutter mobile app requests and stores a Personal Access Token in secure device storage.</p>
    </div>
    <div class="faq-item">
        <h3>Is Laravel Passport required instead of Sanctum or JWT?</h3>
        <p>Laravel Passport is a full OAuth2 server implementation supporting Authorization Code grants, Client Credentials, and third-party developer integrations. If you are not building an OAuth2 provider where third-party apps "Sign in with YourApp", Passport adds unnecessary complexity; Sanctum is the recommended standard.</p>
    </div>

    <h2 id="technical-references">Technical References</h2>
    <ul>
        <li><a href="https://laravel.com/docs/sanctum" target="_blank" rel="noopener">Laravel Official Documentation: Sanctum</a></li>
        <li><a href="https://datatracker.ietf.org/doc/html/rfc7519" target="_blank" rel="noopener">IETF RFC 7519: JSON Web Token (JWT) Specification</a></li>
        <li><a href="/tools/uri-envoy">CypherLab URI Envoy: Inspect URL Parameters & Headers</a></li>
        <li><a href="/tools/base64-vanguard">CypherLab Base64 Vanguard: Encode & Decode Base64 Strings</a></li>
    </ul>
</div>
HTML
        ];
    }
}
